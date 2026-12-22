<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Services\ProfitCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private readonly ProfitCalculatorService $profitService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopId();
        $query = Order::where('shop_id', $shopId)->with('items.product');

        $search = $this->queryString($request, 'search');
        if ($search !== '') {
            $escaped = $this->escapeLike($search);
            $query->where(function ($q) use ($escaped) {
                $q->where('order_code', 'like', "%{$escaped}%")
                  ->orWhere('customer_name', 'like', "%{$escaped}%")
                  ->orWhere('customer_phone', 'like', "%{$escaped}%");
            });
        }

        $status = $this->queryString($request, 'status');
        if ($status !== '' && array_key_exists($status, Order::STATUSES)) {
            $query->where('status', $status);
        }

        $channel = $this->queryString($request, 'channel');
        if ($channel !== '' && array_key_exists($channel, Order::CHANNELS)) {
            $query->where('channel', $channel);
        }

        $from = $this->parseStrictDate($this->queryString($request, 'date_from'));
        if ($from) {
            $query->whereDate('order_date', '>=', $from->toDateString());
        }

        $to = $this->parseStrictDate($this->queryString($request, 'date_to'));
        if ($to) {
            $query->whereDate('order_date', '<=', $to->toDateString());
        }

        // Chi tong hop doanh thu thuan & loi nhuan tren don da hoan thanh / da hoan hang (khong tinh pending/cancelled)
        $summaryQuery = (clone $query)->whereIn('status', Order::REPORTABLE_STATUSES);
        $summaryRevenue = (float) (clone $summaryQuery)->sum('net_revenue');
        $summaryProfit = (float) (clone $summaryQuery)->sum('total_profit');
        $summaryOrders = (int) (clone $summaryQuery)->count();

        $orders = $query->orderByDesc('order_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('orders.index', compact('orders', 'summaryRevenue', 'summaryProfit', 'summaryOrders'));
    }

    public function create()
    {
        $products = Product::where('shop_id', $this->currentShopId())
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();

        return view('orders.create', compact('products'));
    }

    public function store(Request $request)
    {
        $shopId = $this->currentShopId();

        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'channel' => ['required', Rule::in(array_keys(Order::CHANNELS))],
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'status' => ['nullable', Rule::in(['completed', 'pending'])],
            'order_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'platform_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'note' => ['nullable', 'string', 'max:1000'],
            'products' => ['required', 'array', 'min:1', 'max:100'],
            'products.*.id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('shop_id', $shopId)
                    ->whereNull('deleted_at'),
            ],
            'products.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'products.required' => 'Vui lòng chọn ít nhất 1 sản phẩm.',
            'products.*.id.required' => 'Vui lòng chọn sản phẩm.',
            'products.*.id.exists' => 'Sản phẩm không hợp lệ hoặc không thuộc cửa hàng.',
            'products.*.quantity.min' => 'Số lượng phải lớn hơn 0.',
        ]);

        // Gop cac dong trung product_id de kiem tra ton kho chinh xac & khong tinh trung
        $aggregated = [];
        foreach ($validated['products'] as $row) {
            $productId = (int) $row['id'];
            $aggregated[$productId] = ($aggregated[$productId] ?? 0) + (int) $row['quantity'];
        }

        $discountAmount = (float) ($validated['discount_amount'] ?? 0);
        $shippingFee = (float) ($validated['shipping_fee'] ?? 0);
        $platformFee = (float) ($validated['platform_fee'] ?? 0);
        $initialStatus = $validated['status'] ?? 'completed';
        $orderDate = !empty($validated['order_date'])
            ? Carbon::parse($validated['order_date'])
            : now();

        $order = DB::transaction(function () use (
            $shopId,
            $validated,
            $aggregated,
            $discountAmount,
            $shippingFee,
            $platformFee,
            $initialStatus,
            $orderDate
        ) {
            $subtotalAmount = 0;
            $totalCost = 0;
            $itemsToInsert = [];

            foreach ($aggregated as $productId => $quantity) {
                $product = Product::where('id', $productId)
                    ->where('shop_id', $shopId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'products' => "Sản phẩm '{$product->name}' không đủ tồn kho (hiện còn: {$product->stock_quantity}, cần: {$quantity}).",
                    ]);
                }

                $costPrice = (float) $product->cost_price;
                $sellingPrice = (float) $product->selling_price;
                $lineAmount = round($sellingPrice * $quantity, 2);
                $lineCost = round($costPrice * $quantity, 2);
                $lineProfit = round($lineAmount - $lineCost, 2);

                $subtotalAmount += $lineAmount;
                $totalCost += $lineCost;

                // Giu ton kho ngay khi tao don (du pending hay completed) va hoan lai neu huy don
                $product->decrement('stock_quantity', $quantity);

                $itemsToInsert[] = [
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'quantity' => $quantity,
                    'returned_quantity' => 0,
                    'unit_cost_price' => $costPrice,
                    'unit_selling_price' => $sellingPrice,
                    'subtotal_amount' => $lineAmount,
                    'subtotal_profit' => $lineProfit,
                ];
            }

            if ($discountAmount > $subtotalAmount) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Số tiền giảm giá không được lớn hơn tổng tiền hàng (' . number_format($subtotalAmount) . 'đ).',
                ]);
            }

            $metrics = $this->profitService->calculateOrderMetrics(
                $subtotalAmount,
                $discountAmount,
                0.0,
                $totalCost,
                0.0,
                $platformFee,
                $shippingFee
            );

            $order = Order::create([
                'shop_id' => $shopId,
                'user_id' => Auth::id(),
                'order_code' => Order::generateOrderCode($shopId, $orderDate),
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'channel' => $validated['channel'],
                'payment_method' => $validated['payment_method'],
                'subtotal_amount' => $subtotalAmount,
                'discount_amount' => $discountAmount,
                'refund_amount' => 0,
                'shipping_fee' => $shippingFee,
                'platform_fee' => $platformFee,
                'total_amount' => $metrics['total_amount'],
                'net_revenue' => $metrics['net_revenue'],
                'total_cost' => $totalCost,
                'returned_cost' => 0,
                'total_profit' => $metrics['total_profit'],
                'status' => $initialStatus,
                'note' => $validated['note'] ?? null,
                'order_date' => $orderDate,
            ]);

            foreach ($itemsToInsert as $item) {
                $order->items()->create($item);
            }

            return $order;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Đã tạo đơn hàng {$order->order_code} thành công!");
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load(['items.product', 'user', 'returns.items.orderItem', 'returns.user']);

        return view('orders.show', compact('order'));
    }

    public function complete(Order $order)
    {
        $this->authorize('complete', $order);
        $shopId = $this->currentShopId();

        DB::transaction(function () use ($order, $shopId) {
            $lockedOrder = Order::where('id', $order->id)
                ->where('shop_id', $shopId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ có thể xác nhận hoàn tất cho đơn hàng đang ở trạng thái Đang xử lý.',
                ]);
            }

            $metrics = $this->profitService->calculateOrderMetrics(
                (float) $lockedOrder->subtotal_amount,
                (float) $lockedOrder->discount_amount,
                (float) $lockedOrder->refund_amount,
                (float) $lockedOrder->total_cost,
                (float) $lockedOrder->returned_cost,
                (float) $lockedOrder->platform_fee,
                (float) $lockedOrder->shipping_fee
            );

            $lockedOrder->update([
                'status' => 'completed',
                'total_amount' => $metrics['total_amount'],
                'net_revenue' => $metrics['net_revenue'],
                'total_profit' => $metrics['total_profit'],
            ]);
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Đã hoàn tất đơn hàng {$order->order_code}. Doanh thu và lợi nhuận đã được ghi nhận!");
    }

    public function storeReturn(Request $request, Order $order)
    {
        $this->authorize('returnItems', $order);
        $shopId = $this->currentShopId();

        $validated = $request->validate([
            'return_date' => ['nullable', 'date'],
            'restock_items' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
            'refund_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $restockItems = $request->boolean('restock_items', true);
        $returnDate = !empty($validated['return_date'])
            ? Carbon::parse($validated['return_date'])
            : now();

        DB::transaction(function () use ($order, $shopId, $validated, $restockItems, $returnDate) {
            $lockedOrder = Order::where('id', $order->id)
                ->where('shop_id', $shopId)
                ->with(['items' => fn ($q) => $q->lockForUpdate()])
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'completed') {
                throw ValidationException::withMessages([
                    'return' => 'Chỉ có thể tạo phiếu hoàn hàng cho đơn đã hoàn tất (và chưa hoàn hết).',
                ]);
            }

            $itemsById = $lockedOrder->items->keyBy('id');
            $requestedQtyByItem = [];
            foreach ($validated['items'] as $row) {
                $qty = (int) $row['quantity'];
                if ($qty <= 0) {
                    continue;
                }
                $itemId = (int) $row['order_item_id'];
                if (!$itemsById->has($itemId)) {
                    throw ValidationException::withMessages([
                        'items' => 'Có sản phẩm hoàn không thuộc đơn hàng này.',
                    ]);
                }
                $requestedQtyByItem[$itemId] = ($requestedQtyByItem[$itemId] ?? 0) + $qty;
            }

            if (empty($requestedQtyByItem)) {
                throw ValidationException::withMessages([
                    'items' => 'Vui lòng nhập số lượng hoàn lớn hơn 0 cho ít nhất 1 sản phẩm.',
                ]);
            }

            $subtotalOrder = (float) $lockedOrder->subtotal_amount;
            $discountRatio = $subtotalOrder > 0 ? ((float) $lockedOrder->discount_amount / $subtotalOrder) : 0.0;

            $suggestedRefund = 0.0;
            $returnedCostTotal = 0.0;
            $returnLines = [];

            foreach ($requestedQtyByItem as $itemId => $returnQty) {
                $orderItem = $itemsById->get($itemId);
                $remaining = (int) $orderItem->quantity - (int) $orderItem->returned_quantity;

                if ($returnQty > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Sản phẩm '{$orderItem->display_name}' chỉ còn có thể hoàn tối đa {$remaining} cái.",
                    ]);
                }

                // Gia hoan goi y = gia ban sau phan bo ty le giam gia cua don
                $unitRefund = round((float) $orderItem->unit_selling_price * (1 - $discountRatio), 2);
                $lineRefund = round($unitRefund * $returnQty, 2);
                $lineCost = round((float) $orderItem->unit_cost_price * $returnQty, 2);

                $suggestedRefund += $lineRefund;
                if ($restockItems) {
                    $returnedCostTotal += $lineCost;
                }

                $orderItem->increment('returned_quantity', $returnQty);

                if ($restockItems && $orderItem->product_id) {
                    Product::withTrashed()
                        ->where('id', $orderItem->product_id)
                        ->where('shop_id', $shopId)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $returnQty);
                }

                $returnLines[] = [
                    'order_item_id' => $orderItem->id,
                    'quantity' => $returnQty,
                    'unit_refund_amount' => $unitRefund,
                    'unit_cost_price' => (float) $orderItem->unit_cost_price,
                    'subtotal_refund' => $lineRefund,
                    'subtotal_cost' => $restockItems ? $lineCost : 0.0,
                ];
            }

            $refundableRemaining = round(max(0, (float) $lockedOrder->total_amount - (float) $lockedOrder->refund_amount), 2);
            $actualRefund = array_key_exists('refund_amount', $validated) && $validated['refund_amount'] !== null
                ? round((float) $validated['refund_amount'], 2)
                : round(min($suggestedRefund, $refundableRemaining), 2);

            if ($actualRefund > $refundableRemaining) {
                throw ValidationException::withMessages([
                    'refund_amount' => 'Số tiền hoàn (' . number_format($actualRefund) . 'đ) vượt quá số tiền còn có thể hoàn của đơn (' . number_format($refundableRemaining) . 'đ).',
                ]);
            }

            $orderReturn = OrderReturn::create([
                'shop_id' => $shopId,
                'order_id' => $lockedOrder->id,
                'user_id' => Auth::id(),
                'return_code' => OrderReturn::generateReturnCode($shopId, $returnDate),
                'refund_amount' => $actualRefund,
                'returned_cost' => $returnedCostTotal,
                'restock_items' => $restockItems,
                'reason' => $validated['reason'] ?? null,
                'return_date' => $returnDate,
            ]);

            foreach ($returnLines as $line) {
                $orderReturn->items()->create($line);
            }

            $newRefundTotal = round((float) $lockedOrder->refund_amount + $actualRefund, 2);
            $newReturnedCost = round((float) $lockedOrder->returned_cost + $returnedCostTotal, 2);

            $metrics = $this->profitService->calculateOrderMetrics(
                (float) $lockedOrder->subtotal_amount,
                (float) $lockedOrder->discount_amount,
                $newRefundTotal,
                (float) $lockedOrder->total_cost,
                $newReturnedCost,
                (float) $lockedOrder->platform_fee,
                (float) $lockedOrder->shipping_fee
            );

            $allReturned = $lockedOrder->items()->get()->every(function ($item) {
                return (int) $item->returned_quantity >= (int) $item->quantity;
            });

            $lockedOrder->update([
                'refund_amount' => $newRefundTotal,
                'returned_cost' => $newReturnedCost,
                'net_revenue' => $metrics['net_revenue'],
                'total_profit' => $metrics['total_profit'],
                'status' => $allReturned ? 'returned' : 'completed',
            ]);
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Đã ghi nhận phiếu hoàn hàng và cập nhật doanh thu thuần / lợi nhuận chính xác!');
    }

    public function cancel(Order $order)
    {
        $this->authorize('cancel', $order);
        $shopId = $this->currentShopId();

        DB::transaction(function () use ($order, $shopId) {
            $lockedOrder = Order::where('id', $order->id)
                ->where('shop_id', $shopId)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng này đã được hủy trước đó.',
                ]);
            }

            if ((float) $lockedOrder->refund_amount > 0 || $lockedOrder->returns()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng đã phát sinh hoàn hàng, không thể hủy toàn bộ. Vui lòng tạo phiếu hoàn cho phần sản phẩm còn lại.',
                ]);
            }

            foreach ($lockedOrder->items as $item) {
                if ($item->product_id) {
                    Product::withTrashed()
                        ->where('id', $item->product_id)
                        ->where('shop_id', $shopId)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                }
            }

            $lockedOrder->update(['status' => 'cancelled']);
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Đã hủy đơn hàng {$order->order_code} và hoàn lại số lượng tồn kho!");
    }
}
