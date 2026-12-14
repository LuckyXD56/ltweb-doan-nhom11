@extends('layouts.app')

@section('title', 'Quên mật khẩu')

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
                <h1 class="h4 fw-bold mb-1">Quên mật khẩu</h1>
                <p class="text-secondary small mb-0">Nhập số điện thoại và email đã đăng ký để nhận mã OTP 6 chữ số đặt lại mật khẩu.</p>
            </div>

            <form method="POST" action="{{ route('password.forgot.post') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="forgotPhone" class="form-label small fw-semibold">Số điện thoại</label>
                    <input type="text" id="forgotPhone" name="phone" class="form-control"
                           value="{{ old('phone') }}" placeholder="VD: 0904444444" required>
                </div>
                <div class="mb-3">
                    <label for="forgotEmail" class="form-label small fw-semibold">Email đã đăng ký</label>
                    <input type="email" id="forgotEmail" name="email" class="form-control"
                           value="{{ old('email') }}" placeholder="VD: phimmasone@sv.udn.vn" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Gửi mã OTP đặt lại mật khẩu</button>
            </form>

            <p class="text-center small text-secondary mt-3 mb-0">
                Đã nhớ mật khẩu? <a href="{{ route('login') }}" class="fw-semibold">Quay lại đăng nhập</a>
                · <a href="{{ route('password.reset.form') }}" class="fw-semibold">Đã có mã OTP?</a>
            </p>

            <div class="panel-soft-sand p-3 mt-4 small">
                <strong class="d-block mb-1">Gợi ý kiểm thử nhanh (tài khoản mẫu)</strong>
                <div class="text-secondary">
                    Sinh viên P101: SĐT <code>0904444444</code> · Email <code>phimmasone@sv.udn.vn</code><br>
                    Chủ trọ 1: SĐT <code>0901111111</code> · Email <code>chutro1@trosinhvien.vn</code>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
