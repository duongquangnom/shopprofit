@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Lịch sử đơn hàng</span>
                    <a href="{{ route('orders.create') }}" class="btn btn-primary btn-sm">Tạo đơn hàng mới</a>
                </div>

                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Ngày</th>
                                <th>Khách hàng</th>
                                <th>Sản phẩm</th>
                                <th>Tổng thu</th>
                                <th>Tổng lời</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $order->customer_name ?: 'Khách lẻ' }}</td>
                                    <td>
                                        <ul class="list-unstyled mb-0">
                                            @foreach ($order->items as $item)
                                                <li>{{ $item->product->name }} (x{{ $item->quantity }})</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>{{ number_format($order->total_amount) }}đ</td>
                                    <td class="text-success fw-bold">{{ number_format($order->total_profit) }}đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
