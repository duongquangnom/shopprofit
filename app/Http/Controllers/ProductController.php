<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCostHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $shopId = $this->currentShopId();

        $query = Product::where('shop_id', $shopId)->with('category');

        $search = $this->queryString($request, 'search');
        if ($search !== '') {
            $escaped = $this->escapeLike($search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                  ->orWhere('sku', 'like', "%{$escaped}%");
            });
        }

        $categoryId = $this->queryString($request, 'category_id');
        if ($categoryId !== '' && ctype_digit($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        }

        $products = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $categories = Category::where('shop_id', $shopId)->orderBy('name')->get();

        $lowStockCount = Product::where('shop_id', $shopId)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        return view('products.index', compact('products', 'categories', 'lowStockCount'));
    }

    public function create()
    {
        $categories = Category::where('shop_id', $this->currentShopId())->orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $shopId = $this->currentShopId();
        $validated = $this->validateProduct($request, $shopId);

        DB::transaction(function () use ($shopId, $validated) {
            $product = Product::create([
                'shop_id' => $shopId,
                'user_id' => Auth::id(),
                'category_id' => $validated['category_id'] ?? null,
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?: null,
                'cost_price' => $validated['cost_price'],
                'selling_price' => $validated['selling_price'],
                'stock_quantity' => $validated['stock_quantity'],
                'low_stock_threshold' => $validated['low_stock_threshold'],
            ]);

            ProductCostHistory::create([
                'shop_id' => $shopId,
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'old_cost_price' => null,
                'new_cost_price' => $product->cost_price,
                'note' => ($validated['cost_change_note'] ?? null) ?: 'Giá vốn khởi tạo khi thêm sản phẩm',
                'effective_at' => now(),
            ]);
        });

        return redirect()->route('products.index')->with('success', 'Đã thêm sản phẩm mới!');
    }

    public function edit(Product $product)
    {
        $this->authorize('update', $product);
        $shopId = $this->currentShopId();

        $categories = Category::where('shop_id', $shopId)->orderBy('name')->get();
        $costHistories = $product->costHistories()->with('user')->get();

        return view('products.edit', compact('product', 'categories', 'costHistories'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorize('update', $product);
        $shopId = $this->currentShopId();

        $validated = $this->validateProduct($request, $shopId, $product->id);

        DB::transaction(function () use ($shopId, $product, $validated) {
            $oldCost = (float) $product->cost_price;
            $newCost = (float) $validated['cost_price'];

            $product->update([
                'category_id' => $validated['category_id'] ?? null,
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?: null,
                'cost_price' => $newCost,
                'selling_price' => $validated['selling_price'],
                'stock_quantity' => $validated['stock_quantity'],
                'low_stock_threshold' => $validated['low_stock_threshold'],
            ]);

            // Chi ghi lich su khi gia von thuc su thay doi. Khong sua loi nhuan cac don hang cu!
            if (round($oldCost, 2) !== round($newCost, 2)) {
                ProductCostHistory::create([
                    'shop_id' => $shopId,
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'old_cost_price' => $oldCost,
                    'new_cost_price' => $newCost,
                    'note' => ($validated['cost_change_note'] ?? null) ?: 'Cập nhật giá vốn sản phẩm',
                    'effective_at' => now(),
                ]);
            }
        });

        return redirect()->route('products.index')->with('success', 'Đã cập nhật sản phẩm! (Lợi nhuận các đơn hàng cũ vẫn giữ nguyên theo giá vốn tại thời điểm bán.)');
    }

    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Đã xóa mềm sản phẩm (lịch sử đơn hàng cũ vẫn được giữ nguyên).');
    }

    private function validateProduct(Request $request, int $shopId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('shop_id', $shopId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where('shop_id', $shopId)
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'cost_change_note' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'sku.unique' => 'Mã SKU này đã tồn tại trong cửa hàng.',
            'cost_price.required' => 'Vui lòng nhập giá vốn.',
            'selling_price.required' => 'Vui lòng nhập giá bán.',
            'stock_quantity.required' => 'Vui lòng nhập số lượng tồn kho.',
        ]);
    }
}
