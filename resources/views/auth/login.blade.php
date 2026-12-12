@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="panel-warm p-4">
            <div class="mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Trọ Sinh Viên" class="auth-logo">
                    <span class="fw-bold fs-5">Trọ Sinh Viên</span>
                    <span class="brand-city-pill">Đà Nẵng</span>
                </div>
                <h1 class="h4 fw-bold mb-1">Đăng nhập hệ thống</h1>
                <p class="text-secondary small mb-0">Dành cho Sinh viên, Chủ trọ, Quản lý khu trọ và Quản trị viên.</p>
            </div>

            @isset($lockoutError)
                <div class="alert alert-danger">{{ $lockoutError }}</div>
            @endisset

            <form method="POST" action="{{ route('login.post') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="loginPhone" class="form-label small fw-semibold">Số điện thoại</label>
                    <input type="text" id="loginPhone" name="phone" class="form-control"
                           value="{{ old('phone', $oldPhone ?? '') }}" placeholder="VD: 0904444444" required autocomplete="username">
                </div>
                <div class="mb-3">
                    <label for="loginPass" class="form-label small fw-semibold">Mật khẩu</label>
                    <input type="password" id="loginPass" name="password" class="form-control"
                           placeholder="Nhập mật khẩu" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
            </form>

            <p class="text-center small text-secondary mt-3 mb-0">
                Chưa có tài khoản? <a href="{{ route('register') }}" class="fw-semibold">Đăng ký ngay</a>
            </p>

            <div class="panel-soft-sand p-3 mt-4 small">
                <strong class="d-block mb-1">Tài khoản thử nghiệm (mật khẩu: <code>123456</code>)</strong>
                <ul class="mb-0 ps-3 text-secondary">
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
