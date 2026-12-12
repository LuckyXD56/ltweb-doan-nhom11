@extends('layouts.app')

@section('title', 'Đổi mật khẩu')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="panel-warm p-4">
            <h1 class="h4 fw-bold mb-1">Đổi mật khẩu</h1>
            <p class="text-secondary small mb-3">Bảo vệ tài khoản của bạn bằng mật khẩu mới tối thiểu 6 ký tự.</p>
            <form method="POST" action="{{ route('password.update') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="curPass" class="form-label small fw-semibold">Mật khẩu hiện tại</label>
                    <input type="password" id="curPass" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="newPass" class="form-label small fw-semibold">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                    <input type="password" id="newPass" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label for="newPassConf" class="form-label small fw-semibold">Xác nhận mật khẩu mới</label>
                    <input type="password" id="newPassConf" name="password_confirmation" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Lưu mật khẩu mới</button>
            </form>
        </div>
    </div>
</div>
@endsection
