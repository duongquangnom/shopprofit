@extends('layouts.app')

@section('title', 'Tạo đơn hàng mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Tạo đơn hàng mới</h4>
    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Quay lại</a>
</div>

@if ($products->isEmpty())
    <div class="card p-4 text-center">
        <i class="bi bi-exclamation-circle text-warning fs-1 mb-2"></i>
        <h5>Chưa có sản phẩm còn tồn kho</h5>
        <p class="text-muted">Vui lòng thêm sản phẩm hoặc cập nhật số lượng tồn kho trước khi tạo đơn hàng.</p>
        <div>
            <a href="{{ route('products.create') }}" class="btn btn-primary">Thêm sản phẩm ngay</a>
        </div>
    </div>
@else
<form method="POST" action="{{ route('orders.store') }}" id="order-form">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header py-3">Thông tin đơn hàng</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="customer_name" class="form-label">Tên khách hàng</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" placeholder="Để trống nếu khách lẻ">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="customer_phone" class="form-label">Số điện thoại</label>
                            <input type="text" class="form-control" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="channel" class="form-label">Kênh bán</label>
                            <select class="form-select" id="channel" name="channel" required>
                                @foreach (\App\Models\Order::CHANNELS as $key => $label)
                                    <option value="{{ $key }}" {{ old('channel', 'pos') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="payment_method" class="form-label">Thanh toán</label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                @foreach (\App\Models\Order::PAYMENT_METHODS as $key => $label)
                                    <option value="{{ $key }}" {{ old('payment_method', 'cash') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="order_date" class="form-label">Thời gian bán</label>
                            <input type="datetime-local" class="form-control" id="order_date" name="order_date" value="{{ old('order_date', now()->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="note" class="form-label">Ghi chú đơn hàng</label>
                        <textarea class="form-control" id="note" name="note" rows="2" placeholder="VD: Giao giờ hành chính...">{{ old('note') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <span>Chọn sản phẩm bán</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="add-product-row">
                        <i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm
                    </button>
                </div>
                <div class="card-body">
                    @php
                        $oldProducts = old('products');
                        if (!is_array($oldProducts) || empty($oldProducts)) {
                            $oldProducts = [['id' => '', 'quantity' => 1]];
                        }
                        $oldProducts = array_values($oldProducts);
                    @endphp
                    <div id="product-list" data-next-index="{{ count($oldProducts) }}">
                        @foreach ($oldProducts as $idx => $oldItem)
                            <div class="row g-2 mb-2 product-item align-items-center">
                                <div class="col-md-7">
                                    <select name="products[{{ $idx }}][id]" class="form-select product-select" required>
                                        <option value="" data-cost="0" data-price="0" data-stock="0">-- Chọn sản phẩm --</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}"
                                                    data-cost="{{ (float) $product->cost_price }}"
                                                    data-price="{{ (float) $product->selling_price }}"
                                                    data-stock="{{ $product->stock_quantity }}"
                                                    {{ (string) ($oldItem['id'] ?? '') === (string) $product->id ? 'selected' : '' }}>
                                                {{ $product->name }} — Bán: {{ number_format($product->selling_price) }}đ (Tồn: {{ $product->stock_quantity }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="small text-danger mt-1 stock-warning d-none"></div>
                                </div>
                                <div class="col-md-3">
                                    <input type="number" name="products[{{ $idx }}][quantity]" class="form-control product-qty" value="{{ $oldItem['quantity'] ?? 1 }}" min="1" max="1000000" placeholder="Số lượng" required>
                                </div>
                                <div class="col-md-2 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-row" {{ count($oldProducts) <= 1 ? 'disabled' : '' }} title="Xóa dòng">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="small text-muted mt-2">
                        <i class="bi bi-info-circle me-1"></i>Giá vốn và giá bán sẽ được lưu cố định tại thời điểm tạo đơn để báo cáo lịch sử luôn chính xác.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 80px;">
                <div class="card-header py-3">Tạm tính & Lợi nhuận đơn</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="discount_amount" class="form-label small">Giảm giá cho khách (VNĐ)</label>
                        <input type="number" step="0.01" min="0" class="form-control fee-input" id="discount_amount" name="discount_amount" value="{{ old('discount_amount', 0) }}">
                    </div>
                    <div class="mb-3">
                        <label for="platform_fee" class="form-label small">Phí sàn / giao dịch shop chịu (VNĐ)</label>
                        <input type="number" step="0.01" min="0" class="form-control fee-input" id="platform_fee" name="platform_fee" value="{{ old('platform_fee', 0) }}">
                    </div>
                    <div class="mb-3">
                        <label for="shipping_fee" class="form-label small">Phí ship shop hỗ trợ (VNĐ)</label>
                        <input type="number" step="0.01" min="0" class="form-control fee-input" id="shipping_fee" name="shipping_fee" value="{{ old('shipping_fee', 0) }}">
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tiền hàng (tạm tính):</span>
                        <span id="summary-subtotal" class="fw-semibold">0đ</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tổng giá vốn:</span>
                        <span id="summary-cost">0đ</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Khách thanh toán:</span>
                        <span id="summary-total" class="fw-bold text-primary fs-5">0đ</span>
                    </div>
                    <div class="d-flex justify-content-between p-2 rounded bg-success-subtle">
                        <span class="fw-semibold">Lợi nhuận gộp ước tính:</span>
                        <span id="summary-profit" class="fw-bold text-success fs-5">0đ</span>
                    </div>

                    <div class="d-grid mt-3">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-circle me-1"></i>Hoàn tất đơn hàng
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<template id="product-row-template">
    <div class="row g-2 mb-2 product-item align-items-center">
        <div class="col-md-7">
            <select name="products[__INDEX__][id]" class="form-select product-select" required>
                <option value="" data-cost="0" data-price="0" data-stock="0">-- Chọn sản phẩm --</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}"
                            data-cost="{{ (float) $product->cost_price }}"
                            data-price="{{ (float) $product->selling_price }}"
                            data-stock="{{ $product->stock_quantity }}">
                        {{ $product->name }} — Bán: {{ number_format($product->selling_price) }}đ (Tồn: {{ $product->stock_quantity }})
                    </option>
                @endforeach
            </select>
            <div class="small text-danger mt-1 stock-warning d-none"></div>
        </div>
        <div class="col-md-3">
            <input type="number" name="products[__INDEX__][quantity]" class="form-control product-qty" value="1" min="1" max="1000000" placeholder="Số lượng" required>
        </div>
        <div class="col-md-2 text-end">
            <button type="button" class="btn btn-outline-danger btn-sm remove-row" title="Xóa dòng">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    </div>
</template>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const productList = document.getElementById('product-list');
    const addBtn = document.getElementById('add-product-row');
    const template = document.getElementById('product-row-template');
    if (!productList || !addBtn || !template) return;

    let rowIndex = parseInt(productList.dataset.nextIndex || '1', 10);

    function formatVND(amount) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(amount)) + 'đ';
    }

    function updateRemoveButtons() {
        const rows = productList.querySelectorAll('.product-item');
        rows.forEach((row) => {
            const btn = row.querySelector('.remove-row');
            if (btn) btn.disabled = rows.length <= 1;
        });
    }

    function recalc() {
        let subtotal = 0;
        let totalCost = 0;
        const selectedTotals = {};

        productList.querySelectorAll('.product-item').forEach((row) => {
            const select = row.querySelector('.product-select');
            const qtyInput = row.querySelector('.product-qty');
            const pid = select.value;
            const qty = Math.max(0, parseInt(qtyInput.value || 0, 10));
            if (pid) {
                selectedTotals[pid] = (selectedTotals[pid] || 0) + qty;
            }
        });

        productList.querySelectorAll('.product-item').forEach((row) => {
            const select = row.querySelector('.product-select');
            const qtyInput = row.querySelector('.product-qty');
            const warningEl = row.querySelector('.stock-warning');
            const opt = select.options[select.selectedIndex];
            const pid = select.value;
            const price = parseFloat(opt?.dataset.price || 0);
            const cost = parseFloat(opt?.dataset.cost || 0);
            const stock = parseInt(opt?.dataset.stock || 0, 10);
            const qty = Math.max(0, parseInt(qtyInput.value || 0, 10));

            subtotal += price * qty;
            totalCost += cost * qty;

            if (warningEl) {
                if (pid && selectedTotals[pid] > stock) {
                    warningEl.textContent = `Tổng số lượng (${selectedTotals[pid]}) vượt tồn kho (${stock}).`;
                    warningEl.classList.remove('d-none');
                } else {
                    warningEl.textContent = '';
                    warningEl.classList.add('d-none');
                }
            }
        });

        const discount = Math.max(0, parseFloat(document.getElementById('discount_amount').value || 0));
        const platformFee = Math.max(0, parseFloat(document.getElementById('platform_fee').value || 0));
        const shippingFee = Math.max(0, parseFloat(document.getElementById('shipping_fee').value || 0));

        const total = Math.max(0, subtotal - discount);
        const profit = total - totalCost - platformFee - shippingFee;

        document.getElementById('summary-subtotal').textContent = formatVND(subtotal);
        document.getElementById('summary-cost').textContent = formatVND(totalCost);
        document.getElementById('summary-total').textContent = formatVND(total);

        const profitEl = document.getElementById('summary-profit');
        profitEl.textContent = formatVND(profit);
        profitEl.classList.toggle('text-success', profit >= 0);
        profitEl.classList.toggle('text-danger', profit < 0);
    }

    addBtn.addEventListener('click', function () {
        const html = template.innerHTML.replace(/__INDEX__/g, rowIndex++);
        productList.insertAdjacentHTML('beforeend', html);
        updateRemoveButtons();
        recalc();
    });

    productList.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-row');
        if (removeBtn && productList.querySelectorAll('.product-item').length > 1) {
            removeBtn.closest('.product-item').remove();
            updateRemoveButtons();
            recalc();
        }
    });

    productList.addEventListener('change', recalc);
    productList.addEventListener('input', recalc);
    document.querySelectorAll('.fee-input').forEach((input) => input.addEventListener('input', recalc));

    recalc();
});
</script>
@endpush
