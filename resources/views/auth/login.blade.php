@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm p-4">
            <h1 class="h4 fw-bold text-center mb-1">Đăng Nhập Hệ Thống</h1>
            <p class="text-muted text-center small mb-4">Tìm phòng trọ &amp; Quản lý nhà trọ (LTW19)</p>

            @isset($lockoutError)
                <div class="alert alert-danger">{{ $lockoutError }}</div>
            @endisset

            <form method="POST" action="{{ route('login.post') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="loginPhone" class="form-label fw-semibold">Số điện thoại</label>
                    <input type="text" id="loginPhone" name="phone" class="form-control"
                           value="{{ old('phone', $oldPhone ?? '') }}" placeholder="VD: 0904444444" required autocomplete="username">
                </div>
                <div class="mb-3">
                    <label for="loginPass" class="form-label fw-semibold">Mật khẩu</label>
                    <input type="password" id="loginPass" name="password" class="form-control"
                           placeholder="Nhập mật khẩu" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold">Đăng Nhập</button>
            </form>

            <p class="text-center small text-muted mt-3 mb-0">
                Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a>
            </p>

            <div class="alert alert-light border mt-3 mb-0 small">
                <strong>Tài khoản thử nghiệm (mật khẩu: <code>123456</code>):</strong>
                <ul class="mb-0 mt-1 ps-3">
                    <li>Admin: <code>0900000001</code></li>
                    <li>Chủ trọ 1: <code>0901111111</code> · Chủ trọ 2: <code>0901222222</code></li>
                    <li>Quản lý Khu A: <code>0902222222</code> · Khu B: <code>0903333333</code></li>
                    <li>Sinh viên: <code>0904444444</code> (đang thuê P101)</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
