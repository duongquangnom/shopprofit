<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $shopId = $this->currentShopId();
        $categories = Category::where('shop_id', $shopId)
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $shopId = $this->currentShopId();
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('categories', 'name')->where('shop_id', $shopId),
            ],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.unique' => 'Danh mục này đã tồn tại trong cửa hàng.',
        ]);

        Category::create([
            'shop_id' => $shopId,
            'name' => $validated['name'],
        ]);

        return redirect()->route('categories.index')->with('success', 'Đã thêm danh mục mới!');
    }

    public function edit(Category $category)
    {
        abort_if($category->shop_id !== $this->currentShopId(), 403);

        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $shopId = $this->currentShopId();
        abort_if($category->shop_id !== $shopId, 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('categories', 'name')->where('shop_id', $shopId)->ignore($category->id),
            ],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.unique' => 'Danh mục này đã tồn tại trong cửa hàng.',
        ]);

        $category->update(['name' => $validated['name']]);

        return redirect()->route('categories.index')->with('success', 'Đã cập nhật danh mục!');
    }

    public function destroy(Category $category)
    {
        abort_if($category->shop_id !== $this->currentShopId(), 403);

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Đã xóa danh mục!');
    }
}
