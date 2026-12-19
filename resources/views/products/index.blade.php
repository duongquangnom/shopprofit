@extends('layouts.app')

@section('title', 'Sản phẩm & Tồn kho')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Danh sách sản phẩm</h4>
        <div class="text-muted small">
            Quản lý giá vốn, giá bán, tồn kho và lợi nhuận dự kiến từng sản phẩm
            @if ($lowStockCount > 0)
                · <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-danger fw-semibold">{{ $lowStockCount }} sản phẩm sắp hết hàng</a>
            @endif
        </div>
    </div>
    <a href="{{ route('products.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm
    </a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('products.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Tìm theo tên hoặc SKU</label>
                <input type="text" name="search" class="form-control" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="Nhập tên sản phẩm, mã SKU...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Danh mục</label>
                <select name="category_id" class="form-select">
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ is_string(request('category_id')) && request('category_id') === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="low_stock" name="low_stock" value="1" {{ request()->boolean('low_stock') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="low_stock">Chỉ hàng sắp hết</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Sản phẩm</th>
                        <th>Danh mục</th>
                        <th class="text-end">Giá vốn</th>
                        <th class="text-end">Giá bán</th>
                        <th class="text-end">Lãi/SP</th>
                        <th class="text-center">Tồn kho</th>
                        <th class="text-end pe-3" style="width: 130px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php $profit = $product->profit_per_unit; @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $product->name }}</div>
                                @if ($product->sku)
                                    <div class="small text-muted">SKU: {{ $product->sku }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($product->category)
                                    <span class="badge bg-light text-dark border">{{ $product->category->name }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($product->cost_price) }}đ</td>
                            <td class="text-end fw-semibold">{{ number_format($product->selling_price) }}đ</td>
                            <td class="text-end {{ $profit >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                                {{ number_format($profit) }}đ
                            </td>
                            <td class="text-center">
                                @if ($product->stock_quantity <= 0)
                                    <span class="badge bg-danger">Hết hàng (0)</span>
                                @elseif ($product->is_low_stock)
                                    <span class="badge bg-warning text-dark">Sắp hết ({{ $product->stock_quantity }})</span>
                                @else
                                    <span class="badge bg-success-subtle text-success-emphasis">{{ $product->stock_quantity }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa sản phẩm này? Lịch sử đơn hàng cũ vẫn được giữ nguyên.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-box-seam fs-1 d-block mb-2 opacity-50"></i>
                                Không tìm thấy sản phẩm nào. <a href="{{ route('products.create') }}">Thêm sản phẩm đầu tiên</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($products->hasPages())
        <div class="card-footer bg-white">
            {{ $products->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
