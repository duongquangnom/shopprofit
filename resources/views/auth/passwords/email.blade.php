@extends('layouts.app')

@section('title', 'Quên mật khẩu')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header py-3 text-center fs-5">
                <i class="bi bi-key text-primary me-1"></i>Đặt lại mật khẩu
            </div>
            <div class="card-body p-4">
                @if (session('status'))
                    <div class="alert alert-success" role="alert">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Địa chỉ email</label>
                        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                        @error('email')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Gửi liên kết đặt lại mật khẩu</button>
                    </div>
                    <div class="text-center mt-3 small">
                        <a href="{{ route('login') }}">Quay lại đăng nhập</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
