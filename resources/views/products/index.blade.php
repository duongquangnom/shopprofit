@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Danh sách sản phẩm</span>
                    <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">Thêm sản phẩm</a>
                </div>

                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Tên sản phẩm</th>
                                <th>SKU</th>
                                <th>Giá vốn</th>
                                <th>Giá bán</th>
                                <th>Tồn kho</th>
                                <th>Lợi nhuận dự kiến/SP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td>{{ $product->sku }}</td>
                                    <td>{{ number_format($product->cost_price) }}đ</td>
                                    <td>{{ number_format($product->selling_price) }}đ</td>
                                    <td>{{ $product->stock_quantity }}</td>
                                    <td>{{ number_format($product->selling_price - $product->cost_price) }}đ</td>
                                </tr>
                            @endforeach
                            @if($products->isEmpty())
                                <tr>
                                    <td colspan="6" class="text-center">Chưa có sản phẩm nào.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
