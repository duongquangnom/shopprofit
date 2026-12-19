@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Tạo đơn hàng mới</div>

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('orders.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Tên khách hàng (tùy chọn)</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name') }}">
                        </div>

                        <hr>
                        <h5>Chọn sản phẩm bán</h5>
                        
                        <div id="product-list">
                            <div class="row mb-3 product-item">
                                <div class="col-md-7">
                                    <select name="products[0][id]" class="form-control" required>
                                        <option value="">-- Chọn sản phẩm --</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}">
                                                {{ $product->name }} (Giá: {{ number_format($product->selling_price) }}đ - Tồn: {{ $product->stock_quantity }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="number" name="products[0][quantity]" class="form-control" placeholder="Số lượng" value="1" min="1" required>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success mt-3">Hoàn tất đơn hàng</button>
                        <a href="{{ route('orders.index') }}" class="btn btn-secondary mt-3">Quay lại</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
