<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trọ Sinh Viên LTW19')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-ltw shadow-sm" aria-label="Điều hướng chính">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('home') }}">
                🏠 Trọ Sinh Viên <span class="badge bg-light text-primary ms-1">LTW19</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu điều hướng">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home', 'rooms.show') ? 'active fw-semibold' : '' }}" href="{{ route('home') }}">Tìm phòng</a>
                    </li>
                    @auth
                        @if(auth()->user()->role === 'sinh_vien')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('student.*') ? 'active fw-semibold' : '' }}" href="{{ route('student.dashboard') }}">Phòng &amp; Hóa đơn của tôi</a>
                            </li>
                        @elseif(in_array(auth()->user()->role, ['chu_tro', 'quan_ly'], true))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('landlord.dashboard', 'manager.dashboard', 'manager.rooms') ? 'active fw-semibold' : '' }}"
                                   href="{{ route(auth()->user()->dashboardRoute()) }}">Khu trọ &amp; Thống kê</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.appointments') ? 'active fw-semibold' : '' }}" href="{{ route('manager.appointments') }}">Lịch hẹn</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.invoices*') ? 'active fw-semibold' : '' }}" href="{{ route('manager.invoices') }}">Hóa đơn điện nước</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.incidents*') ? 'active fw-semibold' : '' }}" href="{{ route('manager.incidents') }}">Sự cố</a>
                            </li>
                        @elseif(auth()->user()->role === 'admin')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.dashboard') }}">Quản trị hệ thống</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.invoices*') ? 'active fw-semibold' : '' }}" href="{{ route('manager.invoices') }}">Hóa đơn</a>
                            </li>
                        @endif
                    @endauth
                </ul>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @auth
                        <span class="badge bg-success">{{ auth()->user()->roleLabel() }}</span>
                        <span class="text-white small fw-semibold">{{ auth()->user()->fullname }}</span>
                        <a href="{{ route('password.form') }}" class="btn btn-outline-light btn-sm">Đổi mật khẩu</a>
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-light btn-sm text-primary fw-semibold">Đăng xuất</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-success btn-sm fw-semibold">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>

<main class="container py-4 flex-grow-1">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer py-3 mt-5">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div><strong>🏠 Trọ Sinh Viên — LTW19</strong> · Nhóm W11 (Laravel MVC + MySQL + Bootstrap 5)</div>
        <div class="text-secondary">Hai phân hệ trên cùng dữ liệu · Hóa đơn điện nước hằng tháng · Phân quyền theo khu trọ</div>
    </div>
</footer>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
