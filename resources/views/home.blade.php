@extends('layouts.app')

@section('title', 'Tổng quan kinh doanh — Shoprofit')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --sp-bg: #F8FAFC;
        --sp-card: #FFFFFF;
        --sp-card-hover: #FFFFFF;
        --sp-border: #E2E8F0;
        --sp-text: #0F172A;
        --sp-muted: #64748B;
        --sp-subtle: #F1F5F9;
        --sp-emerald: #10B981;
        --sp-emerald-soft: rgba(16, 185, 129, 0.12);
        --sp-indigo: #4F46E5;
        --sp-indigo-soft: rgba(79, 70, 229, 0.10);
        --sp-rose: #F43F5E;
        --sp-rose-soft: rgba(244, 63, 94, 0.10);
        --sp-amber: #F59E0B;
        --sp-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 6px 20px -4px rgba(15, 23, 42, 0.06);
        --sp-shadow-hover: 0 10px 28px -6px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.05);
    }

    .sp-dark {
        --sp-bg: #0B1120;
        --sp-card: #111827;
        --sp-card-hover: #151E30;
        --sp-border: #1F2937;
        --sp-text: #F1F5F9;
        --sp-muted: #94A3B8;
        --sp-subtle: #1E293B;
        --sp-emerald-soft: rgba(16, 185, 129, 0.16);
        --sp-indigo-soft: rgba(99, 102, 241, 0.16);
        --sp-rose-soft: rgba(244, 63, 94, 0.16);
        --sp-shadow: 0 1px 3px rgba(0, 0, 0, 0.35), 0 8px 24px -6px rgba(0, 0, 0, 0.45);
        --sp-shadow-hover: 0 14px 32px -6px rgba(0, 0, 0, 0.55);
    }

    body {
        background-color: var(--sp-bg);
        transition: background-color 0.25s ease;
    }

    .sp-wrap {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--sp-text);
        transition: color 0.25s ease;
    }

    .sp-card {
        background: var(--sp-card);
        border: 1px solid var(--sp-border);
        border-radius: 1rem;
        box-shadow: var(--sp-shadow);
        transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.25s ease, border-color 0.25s ease;
    }

    .sp-kpi:hover {
        transform: translateY(-3px);
        box-shadow: var(--sp-shadow-hover);
        background: var(--sp-card-hover);
    }

    .sp-kpi-highlight {
        border: 1.5px solid rgba(16, 185, 129, 0.45);
        background: linear-gradient(145deg, var(--sp-card) 0%, var(--sp-emerald-soft) 100%);
    }

    .sp-kpi-highlight-neg {
        border: 1.5px solid rgba(244, 63, 94, 0.45);
        background: linear-gradient(145deg, var(--sp-card) 0%, var(--sp-rose-soft) 100%);
    }

    .sp-muted { color: var(--sp-muted); }

    .sp-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sp-tabs {
        background: var(--sp-subtle);
        border: 1px solid var(--sp-border);
        border-radius: 12px;
        padding: 4px;
        display: inline-flex;
        gap: 2px;
        flex-wrap: wrap;
    }

    .sp-tab {
        border: 0;
        background: transparent;
        color: var(--sp-muted);
        font-size: 0.8125rem;
        font-weight: 500;
        padding: 6px 12px;
        border-radius: 8px;
        text-decoration: none;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .sp-tab:hover { color: var(--sp-text); }

    .sp-tab.active {
        background: var(--sp-card);
        color: var(--sp-indigo);
        font-weight: 600;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }

    .sp-search {
        background: var(--sp-card);
        border: 1px solid var(--sp-border);
        border-radius: 12px;
        color: var(--sp-text);
        padding: 7px 12px 7px 36px;
        font-size: 0.85rem;
        width: 100%;
        outline: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .sp-search:focus {
        border-color: var(--sp-indigo);
        box-shadow: 0 0 0 3px var(--sp-indigo-soft);
    }

    .sp-date-input {
        background: var(--sp-card);
        border: 1px solid var(--sp-border);
        border-radius: 10px;
        color: var(--sp-text);
        padding: 5px 10px;
        font-size: 0.8rem;
        outline: none;
    }

    .sp-btn-toggle {
        background: var(--sp-card);
        border: 1px solid var(--sp-border);
        color: var(--sp-text);
        border-radius: 12px;
        padding: 7px 12px;
        font-size: 0.8125rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .sp-btn-toggle:hover {
        border-color: var(--sp-indigo);
        transform: translateY(-1px);
    }

    .sp-badge-up {
        background: var(--sp-emerald-soft);
        color: #059669;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 3px 8px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }
    .sp-dark .sp-badge-up { color: #34D399; }

    .sp-badge-down {
        background: var(--sp-rose-soft);
        color: #E11D48;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 3px 8px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }
    .sp-dark .sp-badge-down { color: #FB7185; }

    .sp-progress-track {
        height: 7px;
        border-radius: 999px;
        background: var(--sp-subtle);
        overflow: hidden;
    }
    .sp-progress-bar {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #10B981 0%, #34D399 100%);
        transition: width 0.6s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .sp-feed-item {
        border: 1px solid var(--sp-border);
        background: var(--sp-card);
        border-radius: 12px;
        padding: 11px 13px;
        transition: transform 0.2s ease, border-color 0.2s ease, background-color 0.25s ease;
    }
    .sp-feed-item:hover {
        border-color: rgba(79, 70, 229, 0.35);
        transform: translateX(2px);
    }

    .sp-thumb {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.85rem;
        flex-shrink: 0;
        background: var(--sp-indigo-soft);
        color: var(--sp-indigo);
    }

    .sp-tabular { font-variant-numeric: tabular-nums; }
    .sp-spark { width: 100%; height: 42px; display: block; }
</style>
@endpush

@section('content')
@php
    $totalAllCosts = round((float) $cogs + (float) $orderFees + (float) $totalExpenses, 2);
    $expenseRatio = $revenue > 0 ? round(($totalAllCosts / $revenue) * 100, 1) : 0;
    $topProductProfitSum = (float) $topProducts->sum(fn ($item) => max(0, (float) $item->total_profit));

    $topProductsPayload = $topProducts->map(function ($item) use ($topProductProfitSum) {
        $profit = (float) $item->total_profit;
        $words = preg_split('/\s+/', trim($item->product_name ?: 'SP'));
        $abbr = mb_strtoupper(mb_substr($words[0] ?? 'S', 0, 1) . mb_substr($words[1] ?? ($words[0] ?? 'P'), 0, 1));
        $share = $topProductProfitSum > 0 && $profit > 0
            ? round(($profit / $topProductProfitSum) * 100)
            : 0;
        return [
            'name' => $item->product_name,
            'abbr' => $abbr,
            'qty' => (int) $item->total_qty,
            'sales' => (float) $item->total_sales,
            'profit' => $profit,
            'share' => $share,
        ];
    })->values();

    $recentOrdersPayload = $recentOrders->map(function ($order) {
        return [
            'id' => $order->id,
            'code' => $order->order_code ?: '#' . $order->id,
            'url' => route('orders.show', $order),
            'customer' => $order->customer_name ?: 'Khách lẻ',
            'channel' => $order->channel_label,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'revenue' => (float) ($order->net_revenue ?? $order->total_amount),
            'profit' => (float) $order->total_profit,
            'time' => $order->order_date?->format('d/m/Y H:i') ?? '—',
        ];
    })->values();
@endphp

<div x-data="shoprofitRealDashboard()" x-init="init()" :class="{ 'sp-dark': darkMode }" class="sp-wrap">
    <!-- 1. HEADER TINH GỌN -->
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="sp-icon-box text-white" style="background: linear-gradient(135deg, #4F46E5 0%, #10B981 100%); width: 44px; height: 44px; border-radius: 14px;">
                <i data-lucide="trending-up" style="width:22px;height:22px;"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0" style="letter-spacing: -0.02em;">Shoprofit <span class="sp-muted fw-medium fs-6">/ Tổng quan kinh doanh</span></h4>
                <div class="sp-muted" style="font-size: 0.8rem;">
                    Kỳ báo cáo: <strong>{{ $startDate->format('d/m/Y') }}</strong> – <strong>{{ $endDate->format('d/m/Y') }}</strong>
                    @if ($chartTruncated)
                        <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Biểu đồ: 31 ngày gần nhất</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Tìm kiếm nhanh trên danh sách hiển thị -->
            <div class="position-relative" style="min-width: 220px; flex: 1;">
                <i data-lucide="search" class="sp-muted position-absolute" style="width:15px;height:15px;left:12px;top:50%;transform:translateY(-50%);"></i>
                <input type="text" x-model="searchQuery" class="sp-search" placeholder="Lọc đơn hàng, sản phẩm...">
            </div>

            <!-- Dark Mode Toggle -->
            <button type="button" @click="toggleDark()" class="sp-btn-toggle" :title="darkMode ? 'Chuyển sang giao diện sáng' : 'Chuyển sang Dark Mode'">
                <i data-lucide="sun" x-show="darkMode" style="width:16px;height:16px;"></i>
                <i data-lucide="moon" x-show="!darkMode" style="width:16px;height:16px;"></i>
                <span class="d-none d-sm-inline" x-text="darkMode ? 'Sáng' : 'Tối'"></span>
            </button>
        </div>
    </div>

    <!-- Bộ lọc thời gian thực tế + Quick Actions -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="sp-tabs" role="tablist" aria-label="Bộ lọc thời gian">
                <a href="{{ route('home', ['range' => 'today']) }}" class="sp-tab {{ $range === 'today' ? 'active' : '' }}">Hôm nay</a>
                <a href="{{ route('home', ['range' => '7days']) }}" class="sp-tab {{ $range === '7days' ? 'active' : '' }}">7 ngày qua</a>
                <a href="{{ route('home', ['range' => 'this_month']) }}" class="sp-tab {{ $range === 'this_month' ? 'active' : '' }}">Tháng này</a>
                <a href="{{ route('home', ['range' => 'last_month']) }}" class="sp-tab {{ $range === 'last_month' ? 'active' : '' }}">Tháng trước</a>
            </div>

            <form method="GET" action="{{ route('home') }}" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="range" value="custom">
                <input type="date" name="date_from" class="sp-date-input" value="{{ $startDate->toDateString() }}">
                <span class="sp-muted small">đến</span>
                <input type="date" name="date_to" class="sp-date-input" value="{{ $endDate->toDateString() }}">
                <button type="submit" class="btn btn-sm fw-semibold" style="background: var(--sp-indigo-soft); color: #4F46E5; border-radius: 10px; padding: 6px 12px;">Xem</button>
            </form>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('orders.create') }}" class="btn btn-sm fw-semibold text-white d-inline-flex align-items-center gap-1" style="background: #10B981; border-radius: 10px; padding: 7px 14px;">
                <i data-lucide="plus" style="width:15px;height:15px;"></i> Tạo đơn nhanh
            </a>
            <a href="{{ route('expenses.create') }}" class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1" style="background: var(--sp-rose-soft); color: #E11D48; border-radius: 10px; padding: 7px 14px;">
                <i data-lucide="minus-circle" style="width:15px;height:15px;"></i> Ghi chi phí
            </a>
        </div>
    </div>

    <!-- 2. HÀNG 4 THẺ KPI THỰC TẾ -->
    <div class="row g-3 mb-4">
        <!-- Doanh thu thuần -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sp-card sp-kpi p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="sp-muted fw-medium" style="font-size: 0.8rem;">Doanh thu thuần</div>
                            <div class="fs-4 fw-bold sp-tabular mt-1" style="color: #4F46E5;" x-text="formatVND(display.revenue)">{{ number_format($revenue) }}đ</div>
                        </div>
                        <div class="sp-icon-box" style="background: var(--sp-indigo-soft); color: #4F46E5;">
                            <i data-lucide="wallet" style="width:19px;height:19px;"></i>
                        </div>
                    </div>
                    <div class="sp-muted mb-2" style="font-size: 0.74rem;">
                        {{ number_format($orderCount) }} đơn hoàn tất
                        @if ($totalRefund > 0)
                            · Hoàn: <span class="text-danger">{{ number_format($totalRefund) }}đ</span>
                        @endif
                    </div>
                </div>
                <svg class="sp-spark" viewBox="0 0 180 42" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="sparkIndigo" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#4F46E5" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="#4F46E5" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path :d="sparkAreaPath(chartRevenue)" fill="url(#sparkIndigo)"></path>
                    <path :d="sparkLinePath(chartRevenue)" fill="none" stroke="#4F46E5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </div>
        </div>

        <!-- Lợi nhuận ròng -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sp-card sp-kpi {{ $netProfit >= 0 ? 'sp-kpi-highlight' : 'sp-kpi-highlight-neg' }} p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-semibold" style="font-size: 0.8rem; color: {{ $netProfit >= 0 ? '#059669' : '#E11D48' }};">LỢI NHUẬN RÒNG</div>
                            <div class="fs-4 sp-tabular mt-1" style="color: {{ $netProfit >= 0 ? '#10B981' : '#F43F5E' }}; font-weight: 800;" x-text="formatVND(display.netProfit)">{{ number_format($netProfit) }}đ</div>
                        </div>
                        <div class="sp-icon-box text-white" style="background: {{ $netProfit >= 0 ? '#10B981' : '#F43F5E' }};">
                            <i data-lucide="sparkles" style="width:19px;height:19px;"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="{{ $netProfit >= 0 ? 'sp-badge-up' : 'sp-badge-down' }}">
                            Biên lãi ròng: {{ number_format($profitMargin, 1) }}%
                        </span>
                    </div>
                </div>
                <svg class="sp-spark" viewBox="0 0 180 42" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="sparkEmerald" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="{{ $netProfit >= 0 ? '#10B981' : '#F43F5E' }}" stop-opacity="0.32"/>
                            <stop offset="100%" stop-color="{{ $netProfit >= 0 ? '#10B981' : '#F43F5E' }}" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path :d="sparkAreaPath(chartNetProfit)" fill="url(#sparkEmerald)"></path>
                    <path :d="sparkLinePath(chartNetProfit)" fill="none" stroke="{{ $netProfit >= 0 ? '#10B981' : '#F43F5E' }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </div>
        </div>

        <!-- Lợi nhuận gộp (sau phí bán) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sp-card sp-kpi p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="sp-muted fw-medium" style="font-size: 0.8rem;">Lợi nhuận gộp (sau phí bán)</div>
                            <div class="fs-4 fw-bold sp-tabular mt-1" style="color: #10B981;" x-text="formatVND(display.grossProfit)">{{ number_format($grossProfit) }}đ</div>
                        </div>
                        <div class="sp-icon-box" style="background: var(--sp-emerald-soft); color: #10B981;">
                            <i data-lucide="line-chart" style="width:19px;height:19px;"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="sp-badge-up">Biên gộp: {{ number_format($grossMargin, 1) }}%</span>
                    </div>
                </div>
                <div class="d-flex justify-content-between gap-2 pt-2" style="border-top: 1px dashed var(--sp-border); font-size: 0.74rem;">
                    <div>
                        <div class="sp-muted">Giảm giá</div>
                        <div class="fw-semibold sp-tabular">{{ number_format($totalDiscount) }}đ</div>
                    </div>
                    <div class="text-end">
                        <div class="sp-muted">Phí sàn & ship</div>
                        <div class="fw-semibold sp-tabular">{{ number_format($orderFees) }}đ</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chi phí vận hành & Giá vốn -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sp-card sp-kpi p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="sp-muted fw-medium" style="font-size: 0.8rem;">Chi phí vận hành</div>
                            <div class="fs-4 fw-bold sp-tabular mt-1" style="color: #F43F5E;" x-text="formatVND(display.expenses)">{{ number_format($totalExpenses) }}đ</div>
                        </div>
                        <div class="sp-icon-box" style="background: var(--sp-rose-soft); color: #F43F5E;">
                            <i data-lucide="receipt" style="width:19px;height:19px;"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="sp-badge-down">{{ $expenseRatio }}% tổng CP/DT</span>
                    </div>
                </div>
                <div class="d-flex justify-content-between gap-2 pt-2" style="border-top: 1px dashed var(--sp-border); font-size: 0.74rem;">
                    <div>
                        <div class="sp-muted">Giá vốn (COGS)</div>
                        <div class="fw-semibold sp-tabular">{{ number_format($cogs) }}đ</div>
                    </div>
                    <div class="text-end">
                        <div class="sp-muted">Tổng chi phí</div>
                        <div class="fw-semibold sp-tabular text-danger">{{ number_format($totalAllCosts) }}đ</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. BIỂU ĐỒ TRUNG TÂM (2 CỘT) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="sp-card p-3 p-md-4 h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Doanh thu & Lợi nhuận theo ngày</h6>
                        <div class="sp-muted" style="font-size: 0.78rem;">Dữ liệu thực tế từ các đơn hàng hoàn tất & đã hoàn</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 0.78rem;">
                        <span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:3px;background:#4F46E5;display:inline-block;"></span> Doanh thu thuần</span>
                        <span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:3px;background:#10B981;display:inline-block;"></span> Lợi nhuận gộp</span>
                        <span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:3px;background:#F59E0B;display:inline-block;"></span> Lợi nhuận ròng</span>
                    </div>
                </div>
                <div style="height: 295px; position: relative;">
                    <canvas id="spAreaChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="sp-card p-3 p-md-4 h-100 d-flex flex-column">
                <div class="mb-3">
                    <h6 class="fw-bold mb-0">Cơ cấu chi phí thực tế</h6>
                    <div class="sp-muted" style="font-size: 0.78rem;">Tổng hợp Giá vốn, Phí sàn/ship & Chi phí vận hành</div>
                </div>
                <div style="height: 195px; position: relative;" class="mb-3">
                    <canvas id="spDonutChart"></canvas>
                    <div x-show="totalAllCosts <= 0" class="position-absolute top-50 start-50 translate-middle text-center sp-muted small w-100 px-3">
                        Chưa có dữ liệu chi phí trong kỳ này.
                    </div>
                </div>
                <div class="mt-auto d-flex flex-column gap-2">
                    <template x-for="item in costBreakdownList()" :key="item.label">
                        <div class="d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                            <span class="d-inline-flex align-items-center gap-2">
                                <span :style="`width:9px;height:9px;border-radius:99px;background:${item.color};display:inline-block;`"></span>
                                <span x-text="item.label"></span>
                            </span>
                            <span class="fw-semibold sp-tabular">
                                <span x-text="formatVND(item.value)"></span>
                                <span class="sp-muted fw-normal" x-text="` (${item.pct}%)`"></span>
                            </span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. DỮ LIỆU THỰC TẾ PHÍA DƯỚI -->
    <div class="row g-3 mb-3">
        <!-- Top sản phẩm sinh lời cao nhất -->
        <div class="col-12 col-lg-7">
            <div class="sp-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Top sản phẩm sinh lời cao nhất</h6>
                        <div class="sp-muted" style="font-size: 0.78rem;">Tính theo số lượng thực bán (giá bán − giá vốn)</div>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-decoration-none fw-semibold" style="font-size: 0.8rem; color: #4F46E5;">Xem tất cả →</a>
                </div>

                <div class="d-flex flex-column gap-3">
                    <template x-for="product in filteredProducts()" :key="product.name">
                        <div class="d-flex align-items-center gap-3">
                            <div class="sp-thumb" x-text="product.abbr"></div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1">
                                    <div class="fw-semibold text-truncate" style="font-size: 0.88rem;" x-text="product.name"></div>
                                    <div class="fw-bold sp-tabular flex-shrink-0" :style="`color:${product.profit >= 0 ? '#10B981' : '#F43F5E'};font-size:0.88rem;`" x-text="(product.profit >= 0 ? '+' : '') + formatVND(product.profit)"></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sp-progress-track flex-grow-1">
                                        <div class="sp-progress-bar" :style="`width: ${product.share}%`"></div>
                                    </div>
                                    <span class="sp-muted sp-tabular flex-shrink-0" style="font-size: 0.74rem; min-width: 90px; text-align: right;" x-text="product.qty + ' SP · ' + product.share + '%'"></span>
                                </div>
                            </div>
                        </div>
                    </template>
                    <div x-show="filteredProducts().length === 0" class="text-center sp-muted py-4 small">
                        Chưa có dữ liệu bán hàng trong kỳ này.
                    </div>
                </div>
            </div>
        </div>

        <!-- Đơn hàng gần đây (thực tế) -->
        <div class="col-12 col-lg-5">
            <div class="sp-card p-3 p-md-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Đơn hàng gần đây</h6>
                        <div class="sp-muted" style="font-size: 0.78rem;">6 đơn hàng mới nhất trong cửa hàng</div>
                    </div>
                    <a href="{{ route('orders.index') }}" class="text-decoration-none fw-semibold" style="font-size: 0.8rem; color: #4F46E5;">Xem tất cả →</a>
                </div>

                <div class="d-flex flex-column gap-2">
                    <template x-for="order in filteredOrders()" :key="order.id">
                        <a :href="order.url" class="sp-feed-item text-decoration-none" style="color: inherit;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div class="fw-semibold" style="font-size: 0.82rem;">
                                    <span style="color: #4F46E5;" x-text="order.code"></span>
                                    <span class="sp-muted fw-normal">·</span>
                                    <span x-text="order.customer"></span>
                                </div>
                                <span class="badge rounded-pill flex-shrink-0" :class="statusBadgeClass(order.status)" style="font-size: 0.68rem;" x-text="order.status_label"></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center" style="font-size: 0.76rem;">
                                <span class="sp-muted" x-text="order.time + ' · ' + order.channel"></span>
                                <span class="fw-bold sp-tabular" :style="`color:${order.status === 'cancelled' ? '#94A3B8' : (order.profit >= 0 ? '#10B981' : '#F43F5E')};`" x-text="formatVND(order.profit)"></span>
                            </div>
                        </a>
                    </template>
                    <div x-show="filteredOrders().length === 0" class="text-center sp-muted py-4 small">
                        Chưa có đơn hàng nào.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. CẢNH BÁO SẮP HẾT HÀNG -->
    <div class="sp-card p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0 d-flex align-items-center gap-2">
                <i data-lucide="alert-triangle" style="width:17px;height:17px;color:#F59E0B;"></i>
                Cảnh báo sắp hết hàng
            </h6>
            <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-decoration-none fw-semibold" style="font-size: 0.8rem; color: #4F46E5;">Xem tất cả →</a>
        </div>
        @if ($lowStockProducts->isNotEmpty())
            <div class="row g-2">
                @foreach ($lowStockProducts as $product)
                    <div class="col-12 col-md-6 col-xl-4">
                        <a href="{{ route('products.edit', $product) }}" class="sp-feed-item d-flex justify-content-between align-items-center text-decoration-none" style="color: inherit;">
                            <div class="min-w-0 me-2">
                                <div class="fw-semibold small text-truncate">{{ $product->name }}</div>
                                <div class="sp-muted" style="font-size: 0.72rem;">Ngưỡng cảnh báo: {{ $product->low_stock_threshold }}</div>
                            </div>
                            <span class="badge {{ $product->stock_quantity <= 0 ? 'bg-danger' : 'bg-warning text-dark' }} flex-shrink-0">
                                Còn {{ $product->stock_quantity }}
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center sp-muted py-2 small">
                Tồn kho các sản phẩm đều ổn định.
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>

<script>
function shoprofitRealDashboard() {
    let areaChartInstance = null;
    let donutChartInstance = null;

    const real = {
        revenue: {{ (float) $revenue }},
        grossProfit: {{ (float) $grossProfit }},
        netProfit: {{ (float) $netProfit }},
        expenses: {{ (float) $totalExpenses }},
        cogs: {{ (float) $cogs }},
        orderFees: {{ (float) $orderFees }},
        totalAllCosts: {{ (float) $totalAllCosts }},
        chartLabels: @json($chartLabels),
        chartRevenue: @json($chartRevenue),
        chartGrossProfit: @json($chartGrossProfit),
        chartNetProfit: @json($chartNetProfit),
        products: @json($topProductsPayload),
        orders: @json($recentOrdersPayload),
    };

    return {
        darkMode: false,
        searchQuery: '',
        totalAllCosts: real.totalAllCosts,
        chartRevenue: real.chartRevenue,
        chartNetProfit: real.chartNetProfit,
        display: {
            revenue: real.revenue,
            grossProfit: real.grossProfit,
            netProfit: real.netProfit,
            expenses: real.expenses,
        },

        init() {
            this.darkMode = localStorage.getItem('sp_dark') === '1';
            this.$nextTick(() => {
                if (window.lucide) lucide.createIcons();
                this.animateNumbers();
                this.renderCharts();
            });
        },

        toggleDark() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('sp_dark', this.darkMode ? '1' : '0');
            this.$nextTick(() => {
                if (window.lucide) lucide.createIcons();
                this.renderCharts();
            });
        },

        costBreakdownList() {
            const total = real.cogs + real.orderFees + real.expenses;
            const pct = (v) => total > 0 ? Math.round((v / total) * 100) : 0;
            return [
                { label: 'Giá vốn (COGS)', value: real.cogs, pct: pct(real.cogs), color: '#4F46E5' },
                { label: 'Phí sàn & Ship', value: real.orderFees, pct: pct(real.orderFees), color: '#F59E0B' },
                { label: 'Chi phí vận hành', value: real.expenses, pct: pct(real.expenses), color: '#F43F5E' },
            ];
        },

        filteredProducts() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return real.products;
            return real.products.filter(p => (p.name || '').toLowerCase().includes(q));
        },

        filteredOrders() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return real.orders;
            return real.orders.filter(o =>
                (o.code || '').toLowerCase().includes(q) ||
                (o.customer || '').toLowerCase().includes(q) ||
                (o.channel || '').toLowerCase().includes(q)
            );
        },

        statusBadgeClass(status) {
            if (status === 'completed') return 'bg-success-subtle text-success-emphasis';
            if (status === 'returned') return 'bg-info-subtle text-info-emphasis';
            if (status === 'cancelled') return 'bg-secondary-subtle text-secondary-emphasis';
            return 'bg-warning-subtle text-warning-emphasis';
        },

        formatVND(val) {
            return new Intl.NumberFormat('vi-VN').format(Math.round(val || 0)) + 'đ';
        },

        animateNumbers() {
            const duration = 500;
            const start = performance.now();
            const to = {
                revenue: real.revenue,
                grossProfit: real.grossProfit,
                netProfit: real.netProfit,
                expenses: real.expenses,
            };
            const step = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                this.display.revenue = to.revenue * eased;
                this.display.grossProfit = to.grossProfit * eased;
                this.display.netProfit = to.netProfit * eased;
                this.display.expenses = to.expenses * eased;
                if (progress < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        },

        sparkLinePath(points) {
            if (!points || points.length === 0) return 'M0,38 L180,38';
            if (points.length === 1) return 'M0,22 L180,22';
            const max = Math.max(...points);
            const min = Math.min(...points);
            const range = max - min || 1;
            const stepX = 180 / (points.length - 1);
            return points.map((p, i) => {
                const x = (i * stepX).toFixed(1);
                const y = (38 - ((p - min) / range) * 32).toFixed(1);
                return (i === 0 ? 'M' : 'L') + x + ',' + y;
            }).join(' ');
        },

        sparkAreaPath(points) {
            return this.sparkLinePath(points) + ' L180,42 L0,42 Z';
        },

        renderCharts() {
            const textColor = this.darkMode ? '#94A3B8' : '#64748B';
            const gridColor = this.darkMode ? 'rgba(148,163,184,0.12)' : 'rgba(148,163,184,0.18)';

            const areaCanvas = document.getElementById('spAreaChart');
            if (areaCanvas) {
                const ctx = areaCanvas.getContext('2d');
                if (areaChartInstance) areaChartInstance.destroy();

                const gradRev = ctx.createLinearGradient(0, 0, 0, 290);
                gradRev.addColorStop(0, 'rgba(79, 70, 229, 0.25)');
                gradRev.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

                const gradGross = ctx.createLinearGradient(0, 0, 0, 290);
                gradGross.addColorStop(0, 'rgba(16, 185, 129, 0.22)');
                gradGross.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

                areaChartInstance = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: real.chartLabels,
                        datasets: [
                            {
                                label: 'Doanh thu thuần',
                                data: real.chartRevenue,
                                borderColor: '#4F46E5',
                                backgroundColor: gradRev,
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2.5,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                            },
                            {
                                label: 'Lợi nhuận gộp',
                                data: real.chartGrossProfit,
                                borderColor: '#10B981',
                                backgroundColor: gradGross,
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2.2,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                            },
                            {
                                label: 'Lợi nhuận ròng',
                                data: real.chartNetProfit,
                                borderColor: '#F59E0B',
                                backgroundColor: 'transparent',
                                borderDash: [5, 5],
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 2,
                                pointHoverRadius: 5,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: this.darkMode ? '#1E293B' : '#0F172A',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (c) => ` ${c.dataset.label}: ${new Intl.NumberFormat('vi-VN').format(c.parsed.y)}đ`
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor, font: { size: 11 } } },
                            y: {
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: {
                                    color: textColor,
                                    font: { size: 11 },
                                    callback: (v) => new Intl.NumberFormat('vi-VN').format(v) + 'đ'
                                }
                            }
                        }
                    }
                });
            }

            const donutCanvas = document.getElementById('spDonutChart');
            if (donutCanvas && real.totalAllCosts > 0) {
                const ctx = donutCanvas.getContext('2d');
                if (donutChartInstance) donutChartInstance.destroy();
                const items = this.costBreakdownList();

                donutChartInstance = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: items.map(i => i.label),
                        datasets: [{
                            data: items.map(i => i.value),
                            backgroundColor: items.map(i => i.color),
                            borderWidth: 2,
                            borderColor: this.darkMode ? '#111827' : '#FFFFFF',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: this.darkMode ? '#1E293B' : '#0F172A',
                                padding: 10,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (c) => ` ${c.label}: ${new Intl.NumberFormat('vi-VN').format(c.parsed)}đ`
                                }
                            }
                        }
                    }
                });
            }
        }
    };
}
</script>
@endpush
