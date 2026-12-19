@extends('layouts.app')

@section('title', 'ShopProfit - Quản lý đơn hàng & lợi nhuận')

@section('content')
<div class="row align-items-center py-5">
    <div class="col-lg-6 mb-4 mb-lg-0">
        <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2 mb-3">
            <i class="bi bi-stars me-1"></i>Dành cho cửa hàng nhỏ & bán hàng online
        </span>
        <h1 class="display-5 fw-bold mb-3">
            Biết rõ <span class="text-primary">lãi thật</span> sau mỗi đơn hàng và mỗi tháng
        </h1>
        <p class="lead text-muted mb-4">
            ShopProfit giúp bạn quản lý sản phẩm, tồn kho, đơn hàng, chi phí vận hành và tự động tính lợi nhuận gộp & lợi nhuận ròng hoàn toàn dễ hiểu.
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">
                <i class="bi bi-rocket-takeoff me-1"></i>Tạo cửa hàng miễn phí
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg px-4">
                Đăng nhập
            </a>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="row g-3">
            <div class="col-sm-6">
                <div class="card p-3 h-100">
                    <div class="text-primary fs-3 mb-2"><i class="bi bi-box-seam"></i></div>
                    <h6 class="fw-bold">Quản lý sản phẩm & tồn kho</h6>
                    <p class="text-muted small mb-0">Theo dõi giá vốn, giá bán, lợi nhuận/SP và cảnh báo khi sắp hết hàng.</p>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="card p-3 h-100">
                    <div class="text-success fs-3 mb-2"><i class="bi bi-receipt-cutoff"></i></div>
                    <h6 class="fw-bold">Tạo đơn & tính lãi tự động</h6>
                    <p class="text-muted small mb-0">Hỗ trợ nhiều sản phẩm, giảm giá, phí sàn, tự trừ kho và hoàn kho khi hủy.</p>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="card p-3 h-100">
                    <div class="text-warning fs-3 mb-2"><i class="bi bi-wallet2"></i></div>
                    <h6 class="fw-bold">Ghi nhận chi phí vận hành</h6>
                    <p class="text-muted small mb-0">Lưu tiền mặt bằng, quảng cáo, đóng gói, lương để ra lợi nhuận ròng chính xác.</p>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="card p-3 h-100">
                    <div class="text-info fs-3 mb-2"><i class="bi bi-bar-chart-line"></i></div>
                    <h6 class="fw-bold">Dashboard trực quan</h6>
                    <p class="text-muted small mb-0">Xem doanh thu, lợi nhuận theo ngày/tháng và top sản phẩm bán chạy.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
