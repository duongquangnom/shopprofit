@extends('layouts.app')

@section('title', 'Chi tiết đơn ' . ($order->order_code ?: '#' . $order->id))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">
            Đơn hàng {{ $order->order_code ?: '#' . $order->id }}
            @if ($order->status === 'completed')
                <span class="badge bg-success fs-6 align-middle ms-1">Hoàn tất</span>
            @elseif ($order->status === 'cancelled')
                <span class="badge bg-secondary fs-6 align-middle ms-1">Đã hủy</span>
            @else
                <span class="badge bg-warning text-dark fs-6 align-middle ms-1">{{ $order->status_label }}</span>
            @endif
        </h4>
        <div class="text-muted small">
            Ngày bán: {{ $order->order_date?->format('d/m/Y H:i') }}
            @if ($order->user) · Người tạo: {{ $order->user->name }} @endif
        </div>
    </div>
    <div class="d-flex gap-2">
        @if ($order->status !== 'cancelled')
            <form action="{{ route('orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Hủy đơn hàng này và hoàn lại số lượng sản phẩm vào kho?');">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-x-circle me-1"></i>Hủy đơn & hoàn kho
                </button>
            </form>
        @endif
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Quay lại</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header py-3">Danh sách sản phẩm</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Sản phẩm</th>
                                <th class="text-center">SL</th>
                                <th class="text-end">Giá vốn</th>
                                <th class="text-end">Giá bán</th>
                                <th class="text-end">Thành tiền</th>
                                <th class="text-end pe-3">Lãi gộp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $item->display_name }}</td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-end">{{ number_format($item->unit_cost_price) }}đ</td>
                                    <td class="text-end">{{ number_format($item->unit_selling_price) }}đ</td>
                                    <td class="text-end">{{ number_format($item->subtotal_amount ?: ($item->unit_selling_price * $item->quantity)) }}đ</td>
                                    <td class="text-end pe-3 {{ $item->subtotal_profit >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                                        {{ number_format($item->subtotal_profit) }}đ
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($order->note)
            <div class="card mt-3">
                <div class="card-header py-2">Ghi chú</div>
                <div class="card-body">{{ $order->note }}</div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header py-3">Thông tin khách & bán hàng</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Khách hàng:</span>
                    <span class="fw-semibold">{{ $order->customer_name ?: 'Khách lẻ' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Số điện thoại:</span>
                    <span>{{ $order->customer_phone ?: '—' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Kênh bán:</span>
                    <span>{{ $order->channel_label }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Thanh toán:</span>
                    <span>{{ $order->payment_method_label }}</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header py-3">Tổng kết tài chính đơn</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tiền hàng:</span>
                    <span>{{ number_format($order->subtotal_amount) }}đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Giảm giá:</span>
                    <span class="text-danger">-{{ number_format($order->discount_amount) }}đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2 fw-bold">
                    <span>Doanh thu đơn:</span>
                    <span class="text-primary">{{ number_format($order->total_amount) }}đ</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tổng giá vốn:</span>
                    <span>-{{ number_format($order->total_cost) }}đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Phí sàn / GD:</span>
                    <span>-{{ number_format($order->platform_fee) }}đ</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Phí ship shop chịu:</span>
                    <span>-{{ number_format($order->shipping_fee) }}đ</span>
                </div>
                <div class="d-flex justify-content-between p-2 rounded {{ $order->status === 'cancelled' ? 'bg-light' : 'bg-success-subtle' }}">
                    <span class="fw-semibold">Lợi nhuận đơn:</span>
                    <span class="fw-bold fs-5 {{ $order->status === 'cancelled' ? 'text-muted text-decoration-line-through' : ($order->total_profit >= 0 ? 'text-success' : 'text-danger') }}">
                        {{ number_format($order->total_profit) }}đ
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
