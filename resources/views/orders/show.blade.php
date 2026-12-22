@extends('layouts.app')

@section('title', 'Chi tiết đơn ' . ($order->order_code ?: '#' . $order->id))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">
            Đơn hàng {{ $order->order_code ?: '#' . $order->id }}
            @if ($order->status === 'completed')
                <span class="badge bg-success fs-6 align-middle ms-1">Hoàn tất</span>
            @elseif ($order->status === 'returned')
                <span class="badge bg-info text-dark fs-6 align-middle ms-1">Đã hoàn toàn bộ</span>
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
        @if ($order->status === 'pending')
            <form action="{{ route('orders.complete', $order) }}" method="POST" onsubmit="return confirm('Xác nhận hoàn tất đơn hàng này? Doanh thu và lợi nhuận sẽ được đưa vào báo cáo.');">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check2-circle me-1"></i>Hoàn tất đơn
                </button>
            </form>
        @endif
        @if ($order->status !== 'cancelled' && $order->status !== 'returned' && (float) $order->refund_amount <= 0)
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
                                    <td class="text-center">
                                        {{ $item->quantity }}
                                        @if ($item->returned_quantity > 0)
                                            <div class="small text-danger">Hoàn: {{ $item->returned_quantity }}</div>
                                        @endif
                                    </td>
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

        @php
            $returnableItems = $order->items->filter(fn ($i) => $i->remaining_quantity > 0);
        @endphp
        @if ($order->status === 'completed' && $returnableItems->isNotEmpty())
            <div class="card mt-3">
                <div class="card-header py-3">Tạo phiếu hoàn hàng</div>
                <div class="card-body">
                    <form action="{{ route('orders.returns.store', $order) }}" method="POST">
                        @csrf
                        <div class="table-responsive mb-3">
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Sản phẩm</th>
                                        <th class="text-center" style="width: 110px;">Còn lại</th>
                                        <th class="text-center" style="width: 130px;">SL hoàn</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($returnableItems as $idx => $item)
                                        <tr>
                                            <td>
                                                {{ $item->display_name }}
                                                <input type="hidden" name="items[{{ $idx }}][order_item_id]" value="{{ $item->id }}">
                                            </td>
                                            <td class="text-center">{{ $item->remaining_quantity }}</td>
                                            <td>
                                                <input type="number" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm text-center" min="0" max="{{ $item->remaining_quantity }}" value="0">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Số tiền hoàn (bỏ trống = tự tính)</label>
                                <input type="number" step="0.01" min="0" max="{{ $order->refundable_amount }}" name="refund_amount" class="form-control form-control-sm" placeholder="Tối đa {{ number_format($order->refundable_amount) }}đ">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Ngày hoàn</label>
                                <input type="datetime-local" name="return_date" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="restock_items" value="1" id="restockItems" checked>
                                    <label class="form-check-label small" for="restockItems">Nhập lại kho</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Lý do hoàn</label>
                                <input type="text" name="reason" class="form-control form-control-sm" maxlength="500" placeholder="VD: Khách đổi ý, hàng lỗi...">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm" onclick="return confirm('Xác nhận ghi nhận phiếu hoàn hàng?');">
                            <i class="bi bi-arrow-return-left me-1"></i>Ghi nhận hoàn hàng
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if ($order->returns->isNotEmpty())
            <div class="card mt-3">
                <div class="card-header py-3">Lịch sử hoàn hàng ({{ $order->returns->count() }})</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Mã phiếu</th>
                                    <th>Ngày hoàn</th>
                                    <th>Lý do</th>
                                    <th class="text-center">Nhập kho</th>
                                    <th class="text-end pe-3">Hoàn tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->returns as $ret)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $ret->return_code }}</td>
                                        <td>{{ $ret->return_date?->format('d/m/Y H:i') }}</td>
                                        <td>{{ $ret->reason ?: '—' }}</td>
                                        <td class="text-center">{{ $ret->restock_items ? 'Có' : 'Không' }}</td>
                                        <td class="text-end pe-3 text-danger fw-semibold">-{{ number_format($ret->refund_amount) }}đ</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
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
                @if ((float) $order->refund_amount > 0)
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Hoàn tiền:</span>
                        <span class="text-danger">-{{ number_format($order->refund_amount) }}đ</span>
                    </div>
                @endif
                <div class="d-flex justify-content-between mb-2 fw-bold">
                    <span>Doanh thu thuần:</span>
                    <span class="text-primary">{{ number_format($order->net_revenue ?? $order->total_amount) }}đ</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Giá vốn thực (COGS):</span>
                    <span>-{{ number_format($order->net_cost) }}đ</span>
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
