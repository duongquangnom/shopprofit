@extends('layouts.app')

@section('title', 'Chi phí vận hành')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Quản lý chi phí vận hành</h4>
        <div class="text-muted small">Ghi nhận mặt bằng, quảng cáo, đóng gói, lương... để tính đúng lợi nhuận ròng</div>
    </div>
    <a href="{{ route('expenses.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Thêm chi phí
    </a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Tìm kiếm</label>
                <input type="text" name="search" class="form-control" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="Nội dung chi, ghi chú...">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Danh mục chi</label>
                <select name="category" class="form-select">
                    <option value="">Tất cả danh mục</option>
                    @foreach (\App\Models\Expense::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" {{ is_string(request('category')) && request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Tháng</label>
                <input type="month" name="month" class="form-control" value="{{ is_string(request('month')) ? request('month') : '' }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card mb-3 p-3 d-flex flex-row justify-content-between align-items-center">
    <span class="text-muted">Tổng chi phí (theo bộ lọc hiện tại):</span>
    <span class="fs-4 fw-bold text-danger">{{ number_format($totalExpense) }}đ</span>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Ngày chi</th>
                        <th>Nội dung</th>
                        <th>Danh mục</th>
                        <th class="text-end">Số tiền</th>
                        <th class="text-end pe-3" style="width: 130px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td class="ps-3">{{ $expense->expense_date?->format('d/m/Y') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $expense->title ?: $expense->category_label }}</div>
                                @if ($expense->description)
                                    <div class="small text-muted">{{ $expense->description }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $expense->category_label }}</span>
                            </td>
                            <td class="text-end fw-semibold text-danger">{{ number_format($expense->amount) }}đ</td>
                            <td class="text-end pe-3">
                                <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('expenses.destroy', $expense) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa khoản chi phí này?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-wallet2 fs-1 d-block mb-2 opacity-50"></i>
                                Chưa có khoản chi phí nào. <a href="{{ route('expenses.create') }}">Thêm chi phí đầu tiên</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($expenses->hasPages())
        <div class="card-footer bg-white">
            {{ $expenses->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
