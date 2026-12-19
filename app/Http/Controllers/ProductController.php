<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        Product::create([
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

        return redirect()->route('products.index')->with('success', 'Đã thêm sản phẩm mới!');
    }

    public function edit(Product $product)
    {
        $this->authorize('update', $product);
        $shopId = $this->currentShopId();

        $categories = Category::where('shop_id', $shopId)->orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorize('update', $product);
        $shopId = $this->currentShopId();

        $validated = $this->validateProduct($request, $shopId, $product->id);

        $product->update([
            'category_id' => $validated['category_id'] ?? null,
            'name' => $validated['name'],
            'sku' => $validated['sku'] ?: null,
            'cost_price' => $validated['cost_price'],
            'selling_price' => $validated['selling_price'],
            'stock_quantity' => $validated['stock_quantity'],
            'low_stock_threshold' => $validated['low_stock_threshold'],
        ]);

        return redirect()->route('products.index')->with('success', 'Đã cập nhật sản phẩm!');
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
        ], [
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'sku.unique' => 'Mã SKU này đã tồn tại trong cửa hàng.',
            'cost_price.required' => 'Vui lòng nhập giá vốn.',
            'selling_price.required' => 'Vui lòng nhập giá bán.',
            'stock_quantity.required' => 'Vui lòng nhập số lượng tồn kho.',
        ]);
    }
}
