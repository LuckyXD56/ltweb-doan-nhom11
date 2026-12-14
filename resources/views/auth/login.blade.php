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
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="loginPass" class="form-label small fw-semibold mb-0">Mật khẩu</label>
                        <a href="{{ route('password.forgot') }}" class="small fw-semibold">Quên mật khẩu?</a>
                    </div>
                    <div class="input-group">
                        <input type="password" id="loginPass" name="password" class="form-control"
                               placeholder="Nhập mật khẩu" required autocomplete="current-password">
                        <button type="button" class="btn btn-outline-secondary js-toggle-password"
                                data-target="#loginPass" aria-label="Hiện hoặc ẩn mật khẩu">Hiện</button>
                    </div>
                </div>
                <button type="submit" id="loginSubmitBtn" class="btn btn-primary w-100">Đăng nhập</button>
            </form>

            <p class="text-center small text-secondary mt-3 mb-0">
                Chưa có tài khoản? <a href="{{ route('register') }}" class="fw-semibold">Đăng ký ngay</a>
            </p>

            <div class="panel-soft-sand p-3 mt-4 small">
                <strong class="d-block mb-2">Điền nhanh tài khoản thử nghiệm (mật khẩu: <code>123456</code>)</strong>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <button type="button" class="btn btn-outline-primary btn-sm js-demo-fill"
                            data-phone="0904444444" data-password="123456">Sinh viên (P101)</button>
                    <button type="button" class="btn btn-outline-primary btn-sm js-demo-fill"
                            data-phone="0901111111" data-password="123456">Chủ trọ 1</button>
                    <button type="button" class="btn btn-outline-primary btn-sm js-demo-fill"
                            data-phone="0902222222" data-password="123456">Quản lý Khu A</button>
                    <button type="button" class="btn btn-outline-primary btn-sm js-demo-fill"
                            data-phone="0900000001" data-password="123456">Admin</button>
                </div>
                <div id="demoFillHint" class="text-secondary small">Bấm nút vai trò bất kỳ để tự động điền thông tin đăng nhập.</div>
            </div>
        </div>
    </div>
</div>
@endsection
