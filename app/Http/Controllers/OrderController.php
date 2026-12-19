<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopId();
        $query = Order::where('shop_id', $shopId)->with('items');

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel'));
        }

        if ($request->filled('date_from')) {
            try {
                $from = Carbon::createFromFormat('Y-m-d', $request->string('date_from')->toString());
                $query->whereDate('order_date', '>=', $from->toDateString());
            } catch (\Throwable $e) {
                // Bỏ qua tham số ngày không hợp lệ trên URL
            }
        }

        if ($request->filled('date_to')) {
            try {
                $to = Carbon::createFromFormat('Y-m-d', $request->string('date_to')->toString());
                $query->whereDate('order_date', '<=', $to->toDateString());
            } catch (\Throwable $e) {
                // Bỏ qua tham số ngày không hợp lệ trên URL
            }
        }

        $summaryQuery = (clone $query)->where('status', 'completed');
        $summaryRevenue = (float) $summaryQuery->sum('total_amount');
        $summaryProfit = (float) $summaryQuery->sum('total_profit');
        $summaryOrders = (int) $summaryQuery->count();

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
            'order_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'platform_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'note' => ['nullable', 'string', 'max:1000'],
            'products' => ['required', 'array', 'min:1'],
            'products.*.id' => [
                'required',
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

        // Gop cac dong trung product_id de kiem tra ton kho chinh xac
        $aggregated = [];
        foreach ($validated['products'] as $row) {
            $productId = (int) $row['id'];
            $aggregated[$productId] = ($aggregated[$productId] ?? 0) + (int) $row['quantity'];
        }

        $discountAmount = (float) ($validated['discount_amount'] ?? 0);
        $shippingFee = (float) ($validated['shipping_fee'] ?? 0);
        $platformFee = (float) ($validated['platform_fee'] ?? 0);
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
                $lineAmount = $sellingPrice * $quantity;
                $lineCost = $costPrice * $quantity;
                $lineProfit = $lineAmount - $lineCost;

                $subtotalAmount += $lineAmount;
                $totalCost += $lineCost;

                $product->decrement('stock_quantity', $quantity);

                $itemsToInsert[] = [
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'quantity' => $quantity,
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

            $totalAmount = $subtotalAmount - $discountAmount;
            $totalProfit = $totalAmount - $totalCost - $platformFee - $shippingFee;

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
                'shipping_fee' => $shippingFee,
                'platform_fee' => $platformFee,
                'total_amount' => $totalAmount,
                'total_cost' => $totalCost,
                'total_profit' => $totalProfit,
                'status' => 'completed',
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
        $order->load(['items.product', 'user']);

        return view('orders.show', compact('order'));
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
