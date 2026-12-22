@extends('layouts.app')

@section('title', 'Sửa sản phẩm')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3">Cập nhật sản phẩm: {{ $product->name }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('products.update', $product) }}">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="name" class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $product->name) }}" required autofocus>
                            @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="sku" class="form-label">Mã SKU (tùy chọn)</label>
                            <input type="text" class="form-control @error('sku') is-invalid @enderror" id="sku" name="sku" value="{{ old('sku', $product->sku) }}">
                            @error('sku')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Danh mục</label>
                        <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id">
                            <option value="">-- Không phân loại --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ (string) old('category_id', $product->category_id) === (string) $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="cost_price" class="form-label">Giá vốn (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control @error('cost_price') is-invalid @enderror" id="cost_price" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" required>
                            @error('cost_price')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="selling_price" class="form-label">Giá bán (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control @error('selling_price') is-invalid @enderror" id="selling_price" name="selling_price" value="{{ old('selling_price', $product->selling_price) }}" required>
                            @error('selling_price')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="stock_quantity" class="form-label">Số lượng tồn kho <span class="text-danger">*</span></label>
                            <input type="number" min="0" class="form-control @error('stock_quantity') is-invalid @enderror" id="stock_quantity" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity) }}" required>
                            @error('stock_quantity')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="low_stock_threshold" class="form-label">Ngưỡng cảnh báo sắp hết <span class="text-danger">*</span></label>
                            <input type="number" min="0" class="form-control @error('low_stock_threshold') is-invalid @enderror" id="low_stock_threshold" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" required>
                            @error('low_stock_threshold')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="cost_change_note" class="form-label">Ghi chú thay đổi giá vốn (tùy chọn)</label>
                        <input type="text" class="form-control @error('cost_change_note') is-invalid @enderror" id="cost_change_note" name="cost_change_note" value="{{ old('cost_change_note') }}" maxlength="255" placeholder="VD: Nhà cung cấp tăng giá nhập từ lô mới">
                        @error('cost_change_note')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <div class="form-text">Lợi nhuận các đơn hàng cũ luôn giữ nguyên theo giá vốn tại thời điểm bán.</div>
                    </div>

                    <div class="mt-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Cập nhật</button>
                        <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Quay lại</a>
                    </div>
                </form>
            </div>
        </div>

        @if (isset($costHistories) && $costHistories->isNotEmpty())
            <div class="card mt-3">
                <div class="card-header py-3">Lịch sử thay đổi giá vốn</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Thời điểm</th>
                                    <th class="text-end">Giá cũ</th>
                                    <th class="text-end">Giá mới</th>
                                    <th>Ghi chú</th>
                                    <th class="pe-3">Người sửa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($costHistories as $history)
                                    <tr>
                                        <td class="ps-3">{{ $history->effective_at?->format('d/m/Y H:i') }}</td>
                                        <td class="text-end text-muted">{{ $history->old_cost_price !== null ? number_format($history->old_cost_price) . 'đ' : '—' }}</td>
                                        <td class="text-end fw-semibold">{{ number_format($history->new_cost_price) }}đ</td>
                                        <td>{{ $history->note ?: '—' }}</td>
                                        <td class="pe-3">{{ $history->user?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
