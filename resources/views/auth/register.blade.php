@extends('layouts.app')

@section('title', 'Đăng ký tài khoản')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm p-4">
            <h1 class="h4 fw-bold text-center mb-1">Đăng Ký Tài Khoản</h1>
            <p class="text-muted text-center small mb-4">Tài khoản Chủ trọ mới sẽ được Quản trị viên xét duyệt trước khi đăng phòng</p>

            <form method="POST" action="{{ route('register.post') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="regRole" class="form-label fw-semibold">Vai trò</label>
                    <select id="regRole" name="role" class="form-select">
                        <option value="sinh_vien" {{ old('role') === 'sinh_vien' ? 'selected' : '' }}>Sinh viên (Tìm / Thuê phòng)</option>
                        <option value="chu_tro" {{ old('role') === 'chu_tro' ? 'selected' : '' }}>Chủ trọ (Cho thuê nhà trọ)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="regName" class="form-label fw-semibold">Họ và tên</label>
                    <input type="text" id="regName" name="fullname" class="form-control" value="{{ old('fullname') }}" required>
                </div>
                <div class="mb-3">
                    <label for="regPhone" class="form-label fw-semibold">Số điện thoại</label>
                    <input type="text" id="regPhone" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="09xxxxxxxx" required>
                </div>
                <div class="mb-3">
                    <label for="regEmail" class="form-label fw-semibold">Email (nhận thông báo hóa đơn)</label>
                    <input type="email" id="regEmail" name="email" class="form-control" value="{{ old('email') }}" placeholder="email@sv.udn.vn">
                </div>
                <div class="mb-3">
                    <label for="regPass" class="form-label fw-semibold">Mật khẩu (tối thiểu 6 ký tự)</label>
                    <input type="password" id="regPass" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label for="regPassConf" class="form-label fw-semibold">Nhập lại mật khẩu</label>
                    <input type="password" id="regPassConf" name="password_confirmation" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-success w-100 fw-semibold">Đăng Ký</button>
            </form>

            <p class="text-center small text-muted mt-3 mb-0">
                Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a>
            </p>
        </div>
    </div>
</div>
@endsection
