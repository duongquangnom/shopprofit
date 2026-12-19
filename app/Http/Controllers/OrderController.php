<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with('items.product')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('orders.index', compact('orders'));
    }

    public function create()
    {
        $products = Product::where('user_id', Auth::id())
            ->where('stock_quantity', '>', 0)
            ->get();

        return view('orders.create', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            $totalAmount = 0;
            $totalProfit = 0;
            $itemsToInsert = [];

            foreach ($request->products as $item) {
                $product = Product::where('id', $item['id'])
                    ->where('user_id', Auth::id())
                    ->firstOrFail();

                if ($product->stock_quantity < $item['quantity']) {
                    return back()->withErrors(["Sản phẩm '{$product->name}' không đủ số lượng trong kho! (Tồn: {$product->stock_quantity})"]);
                }

                $quantity = $item['quantity'];
                $costPrice = $product->cost_price;
                $sellingPrice = $product->selling_price;

                $itemSubtotal = $sellingPrice * $quantity;
                $itemProfit = ($sellingPrice - $costPrice) * $quantity;

                $totalAmount += $itemSubtotal;
                $totalProfit += $itemProfit;

                // Trừ tồn kho
                $product->decrement('stock_quantity', $quantity);

                $itemsToInsert[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost_price' => $costPrice,
                    'unit_selling_price' => $sellingPrice,
                    'subtotal_profit' => $itemProfit,
                ];
            }

            // Tạo đơn hàng
            $order = Order::create([
                'user_id' => Auth::id(),
                'customer_name' => $request->customer_name,
                'total_amount' => $totalAmount,
                'total_profit' => $totalProfit,
                'status' => 'completed',
                'order_date' => now(),
            ]);

            // Thêm chi tiết đơn hàng
            foreach ($itemsToInsert as $item) {
                $order->items()->create($item);
            }

            DB::commit();

            return redirect()->route('orders.index')->with('success', 'Đơn hàng đã được tạo thành công!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Đã có lỗi xảy ra khi tạo đơn hàng: ' . $e->getMessage()]);
        }
    }
}

