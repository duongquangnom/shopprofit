@extends('layouts.app')

@section('title', 'Đơn hàng')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Lịch sử đơn hàng</h4>
        <div class="text-muted small">Theo dõi doanh thu, giá vốn, chi phí bán hàng và lợi nhuận từng đơn</div>
    </div>
    <a href="{{ route('orders.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tạo đơn hàng mới
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Đơn hoàn tất (theo bộ lọc)</div>
            <div class="fs-4 fw-bold">{{ number_format($summaryOrders) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Tổng doanh thu</div>
            <div class="fs-4 fw-bold text-primary">{{ number_format($summaryRevenue) }}đ</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Tổng lợi nhuận gộp</div>
            <div class="fs-4 fw-bold {{ $summaryProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($summaryProfit) }}đ</div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Tìm kiếm</label>
                <input type="text" name="search" class="form-control" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="Mã đơn, tên, SĐT khách...">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach (\App\Models\Order::STATUSES as $key => $label)
                        <option value="{{ $key }}" {{ is_string(request('status')) && request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Kênh bán</label>
                <select name="channel" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach (\App\Models\Order::CHANNELS as $key => $label)
                        <option value="{{ $key }}" {{ is_string(request('channel')) && request('channel') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Từ ngày</label>
                <input type="date" name="date_from" class="form-control" value="{{ is_string(request('date_from')) ? request('date_from') : '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Đến ngày</label>
                <input type="date" name="date_to" class="form-control" value="{{ is_string(request('date_to')) ? request('date_to') : '' }}">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-outline-primary flex-grow-1" title="Lọc"><i class="bi bi-search"></i></button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary" title="Xóa lọc"><i class="bi bi-x-lg"></i></a>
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
                        <th class="ps-3">Mã đơn / Ngày</th>
                        <th>Khách hàng</th>
                        <th>Sản phẩm</th>
                        <th>Kênh / Trạng thái</th>
                        <th class="text-end">Doanh thu</th>
                        <th class="text-end">Lợi nhuận</th>
                        <th class="text-end pe-3">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="{{ $order->status === 'cancelled' ? 'opacity-75' : '' }}">
                            <td class="ps-3">
                                <a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">
                                    {{ $order->order_code ?: '#' . $order->id }}
                                </a>
                                <div class="small text-muted">{{ $order->order_date?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                <div>{{ $order->customer_name ?: 'Khách lẻ' }}</div>
                                @if ($order->customer_phone)
                                    <div class="small text-muted">{{ $order->customer_phone }}</div>
                                @endif
                            </td>
                            <td>
                                <ul class="list-unstyled mb-0 small">
                                    @foreach ($order->items as $item)
                                        <li>{{ $item->display_name }} <span class="text-muted">(x{{ $item->quantity }})</span></li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <div class="small mb-1">{{ $order->channel_label }}</div>
                                @if ($order->status === 'completed')
                                    <span class="badge bg-success-subtle text-success-emphasis">Hoàn tất</span>
                                @elseif ($order->status === 'cancelled')
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis">Đã hủy</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis">{{ $order->status_label }}</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">{{ number_format($order->total_amount) }}đ</td>
                            <td class="text-end fw-bold {{ $order->status === 'cancelled' ? 'text-muted text-decoration-line-through' : ($order->total_profit >= 0 ? 'text-success' : 'text-danger') }}">
                                {{ number_format($order->total_profit) }}đ
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt fs-1 d-block mb-2 opacity-50"></i>
                                Chưa có đơn hàng nào. <a href="{{ route('orders.create') }}">Tạo đơn hàng đầu tiên</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($orders->hasPages())
        <div class="card-footer bg-white">
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
