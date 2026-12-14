@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="panel-warm p-4">
            <div class="mb-4">
                <span class="badge-sage rounded-pill px-3 py-1 small d-inline-block mb-2">Khôi phục tài khoản</span>
                <h1 class="h4 fw-bold mb-1">Đặt lại mật khẩu mới</h1>
                <p class="text-secondary small mb-0">Nhập mã OTP gồm 6 chữ số và mật khẩu mới cho tài khoản của bạn.</p>
            </div>

            @if(session('sandboxOtp'))
                <div class="alert alert-info small">
                    <strong>Chế độ thử nghiệm (chưa cấu hình SMTP):</strong> Mã OTP xác nhận của bạn là
                    <code class="fs-6 fw-bold">{{ session('sandboxOtp') }}</code> (hiệu lực 10 phút).
                </div>
            @endif

            <form method="POST" action="{{ route('password.reset.post') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="resetPhone" class="form-label small fw-semibold">Số điện thoại</label>
                    <input type="text" id="resetPhone" name="phone" class="form-control"
                           value="{{ old('phone', $phone ?? '') }}" placeholder="VD: 0904444444" required>
                </div>
                <div class="mb-3">
                    <label for="resetOtp" class="form-label small fw-semibold">Mã OTP (6 chữ số)</label>
                    <input type="text" id="resetOtp" name="otp" class="form-control"
                           value="{{ old('otp', session('sandboxOtp', '')) }}" placeholder="Nhập 6 chữ số OTP" maxlength="6" required>
                </div>
                <div class="mb-3">
                    <label for="resetNewPass" class="form-label small fw-semibold">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                    <div class="input-group">
                        <input type="password" id="resetNewPass" name="password" class="form-control"
                               placeholder="Nhập mật khẩu mới" minlength="6" required autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary js-toggle-password"
                                data-target="#resetNewPass" aria-label="Hiện hoặc ẩn mật khẩu mới">Hiện</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="resetConfPass" class="form-label small fw-semibold">Xác nhận mật khẩu mới</label>
                    <div class="input-group">
                        <input type="password" id="resetConfPass" name="password_confirmation" class="form-control"
                               placeholder="Nhập lại mật khẩu mới" minlength="6" required autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary js-toggle-password"
                                data-target="#resetConfPass" aria-label="Hiện hoặc ẩn mật khẩu xác nhận">Hiện</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">Xác nhận đặt lại mật khẩu</button>
            </form>

            <p class="text-center small text-secondary mt-3 mb-0">
                <a href="{{ route('password.forgot') }}" class="fw-semibold">Gửi lại mã OTP</a>
                · <a href="{{ route('login') }}" class="fw-semibold">Quay lại đăng nhập</a>
            </p>
        </div>
    </div>
</div>
@endsection
