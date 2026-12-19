@extends('layouts.app')

@section('title', 'Tổng quan kinh doanh')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Tổng quan kinh doanh</h4>
        <div class="text-muted small">
            Kỳ báo cáo: <strong>{{ $startDate->format('d/m/Y') }}</strong> – <strong>{{ $endDate->format('d/m/Y') }}</strong>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('orders.create') }}" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i>Tạo đơn nhanh
        </a>
        <a href="{{ route('expenses.create') }}" class="btn btn-outline-danger">
            <i class="bi bi-dash-circle me-1"></i>Ghi chi phí
        </a>
    </div>
</div>

<!-- Bộ lọc thời gian -->
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('home', ['range' => 'today']) }}" class="btn btn-sm {{ $range === 'today' ? 'btn-primary' : 'btn-outline-secondary' }}">Hôm nay</a>
            <a href="{{ route('home', ['range' => '7days']) }}" class="btn btn-sm {{ $range === '7days' ? 'btn-primary' : 'btn-outline-secondary' }}">7 ngày qua</a>
            <a href="{{ route('home', ['range' => 'this_month']) }}" class="btn btn-sm {{ $range === 'this_month' ? 'btn-primary' : 'btn-outline-secondary' }}">Tháng này</a>
            <a href="{{ route('home', ['range' => 'last_month']) }}" class="btn btn-sm {{ $range === 'last_month' ? 'btn-primary' : 'btn-outline-secondary' }}">Tháng trước</a>

            <form method="GET" action="{{ route('home') }}" class="d-flex flex-wrap align-items-center gap-2 ms-lg-auto">
                <input type="hidden" name="range" value="custom">
                <input type="date" name="date_from" class="form-control form-control-sm" style="width: 145px;" value="{{ $startDate->toDateString() }}">
                <span class="text-muted small">đến</span>
                <input type="date" name="date_to" class="form-control form-control-sm" style="width: 145px;" value="{{ $endDate->toDateString() }}">
                <button type="submit" class="btn btn-sm btn-outline-primary">Xem</button>
            </form>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Doanh thu</div>
                    <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($revenue) }}đ</div>
                    <div class="small text-muted mt-1">{{ number_format($orderCount) }} đơn hoàn tất</div>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Lợi nhuận gộp (sau phí bán)</div>
                    <div class="fs-4 fw-bold text-success mt-1">{{ number_format($grossProfit) }}đ</div>
                    <div class="small text-muted mt-1">Biên gộp: <strong>{{ number_format($grossMargin, 1) }}%</strong></div>
                </div>
                <div class="kpi-icon bg-success-subtle text-success">
                    <i class="bi bi-graph-up"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small">Chi phí vận hành</div>
                    <div class="fs-4 fw-bold text-danger mt-1">{{ number_format($totalExpenses) }}đ</div>
                    <div class="small text-muted mt-1">Mặt bằng, quảng cáo, đóng gói...</div>
                </div>
                <div class="kpi-icon bg-danger-subtle text-danger">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border border-2 {{ $netProfit >= 0 ? 'border-success-subtle' : 'border-danger-subtle' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold">LỢI NHUẬN RÒNG</div>
                    <div class="fs-4 fw-bold {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }} mt-1">
                        {{ number_format($netProfit) }}đ
                    </div>
                    <div class="small text-muted mt-1">
                        Biên lãi ròng: <strong>{{ number_format($profitMargin, 1) }}%</strong>
                    </div>
                </div>
                <div class="kpi-icon {{ $netProfit >= 0 ? 'bg-success text-white' : 'bg-danger text-white' }}">
                    <i class="bi bi-piggy-bank"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart & Top Products -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span>Biểu đồ Doanh thu & Lợi nhuận theo ngày</span>
                @if ($chartTruncated)
                    <span class="badge bg-warning-subtle text-warning-emphasis small">Hiển thị 31 ngày gần nhất</span>
                @endif
            </div>
            <div class="card-body">
                <div style="height: 290px;">
                    <canvas id="profitChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header py-3">
                <div>Top sản phẩm sinh lời</div>
                <div class="text-muted fw-normal" style="font-size: 0.72rem;">Tính theo giá bán − giá vốn (trước giảm giá & phí đơn)</div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse ($topProducts as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-semibold small">{{ $item->product_name }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">Đã bán: {{ number_format($item->total_qty) }} SP</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-success small">{{ number_format($item->total_profit) }}đ</div>
                                <div class="text-muted" style="font-size: 0.75rem;">DT: {{ number_format($item->total_sales) }}đ</div>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-center py-4 text-muted small">
                            Chưa có dữ liệu bán hàng trong kỳ này.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders & Low Stock -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span>Đơn hàng gần đây</span>
                <a href="{{ route('orders.index') }}" class="small text-decoration-none">Xem tất cả</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Mã đơn</th>
                                <th>Khách hàng</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Doanh thu</th>
                                <th class="text-end pe-3">Lợi nhuận</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                <tr>
                                    <td class="ps-3">
                                        <a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">
                                            {{ $order->order_code ?: '#' . $order->id }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $order->order_date?->format('d/m H:i') }}</div>
                                    </td>
                                    <td>{{ $order->customer_name ?: 'Khách lẻ' }}</td>
                                    <td>
                                        @if ($order->status === 'completed')
                                            <span class="badge bg-success-subtle text-success-emphasis">Hoàn tất</span>
                                        @elseif ($order->status === 'cancelled')
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis">Đã hủy</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis">{{ $order->status_label }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ number_format($order->total_amount) }}đ</td>
                                    <td class="text-end pe-3 fw-semibold {{ $order->status === 'cancelled' ? 'text-muted' : ($order->total_profit >= 0 ? 'text-success' : 'text-danger') }}">
                                        {{ number_format($order->total_profit) }}đ
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Chưa có đơn hàng nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle text-warning me-1"></i>Cảnh báo sắp hết hàng</span>
                <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="small text-decoration-none">Xem tất cả</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse ($lowStockProducts as $product)
                        <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <div>
                                <a href="{{ route('products.edit', $product) }}" class="fw-semibold small text-decoration-none">{{ $product->name }}</a>
                                <div class="text-muted" style="font-size: 0.75rem;">Ngưỡng cảnh báo: {{ $product->low_stock_threshold }}</div>
                            </div>
                            <span class="badge {{ $product->stock_quantity <= 0 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                Còn {{ $product->stock_quantity }}
                            </span>
                        </li>
                    @empty
                        <li class="list-group-item text-center py-4 text-muted small">
                            <i class="bi bi-check-circle text-success me-1"></i>Tồn kho các sản phẩm đều ổn định.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('profitChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'Doanh thu',
                    data: @json($chartRevenue),
                    backgroundColor: 'rgba(13, 110, 253, 0.25)',
                    borderColor: 'rgba(13, 110, 253, 0.9)',
                    borderWidth: 1,
                    borderRadius: 4,
                    order: 2
                },
                {
                    label: 'Lợi nhuận gộp',
                    data: @json($chartGrossProfit),
                    type: 'line',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    tension: 0.3,
                    borderWidth: 2,
                    order: 1
                },
                {
                    label: 'Lợi nhuận ròng',
                    data: @json($chartNetProfit),
                    type: 'line',
                    borderColor: 'rgba(255, 159, 64, 1)',
                    backgroundColor: 'rgba(255, 159, 64, 0.1)',
                    tension: 0.3,
                    borderWidth: 2,
                    borderDash: [5, 5],
                    order: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value) {
                            return new Intl.NumberFormat('vi-VN').format(value) + 'đ';
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            return context.dataset.label + ': ' + new Intl.NumberFormat('vi-VN').format(context.parsed.y) + 'đ';
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush
