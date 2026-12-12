<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'Tìm phòng trọ sinh viên Đà Nẵng gần ĐH Sư phạm, Bách khoa, Kinh tế — giá minh bạch, bản đồ Leaflet, đặt lịch xem phòng và quản lý hóa đơn điện nước.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trọ Sinh Viên Đà Nẵng')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="sticky-top">
    <nav class="navbar navbar-expand-lg navbar-light navbar-site" aria-label="Điều hướng chính">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 py-1" href="{{ route('home') }}">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Trọ Sinh Viên" class="brand-logo">
                <span>Trọ Sinh Viên</span>
                <span class="brand-city-pill">Đà Nẵng</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu điều hướng">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1 ms-lg-2">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home', 'rooms.show') ? 'active' : '' }}" href="{{ route('home') }}">Tìm phòng</a>
                    </li>
                    @auth
                        @if(auth()->user()->role === 'sinh_vien')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('student.*') ? 'active' : '' }}" href="{{ route('student.dashboard') }}">Phòng &amp; Hóa đơn</a>
                            </li>
                        @elseif(in_array(auth()->user()->role, ['chu_tro', 'quan_ly'], true))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('landlord.dashboard', 'manager.dashboard', 'manager.rooms') ? 'active' : '' }}"
                                   href="{{ route(auth()->user()->dashboardRoute()) }}">Khu trọ</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.appointments') ? 'active' : '' }}" href="{{ route('manager.appointments') }}">Lịch hẹn</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.invoices*') ? 'active' : '' }}" href="{{ route('manager.invoices') }}">Hóa đơn</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.incidents*') ? 'active' : '' }}" href="{{ route('manager.incidents') }}">Sự cố</a>
                            </li>
                        @elseif(auth()->user()->role === 'admin')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Quản trị</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('manager.invoices*') ? 'active' : '' }}" href="{{ route('manager.invoices') }}">Hóa đơn</a>
                            </li>
                        @endif
                    @endauth
                </ul>
                <div class="d-flex align-items-center gap-2 flex-wrap flex-lg-nowrap text-nowrap ms-lg-2">
                    @auth
                        @php
                            $u = auth()->user();
                            $displayName = str_contains($u->fullname, '(') ? $u->fullname : ($u->fullname . ' · ' . $u->roleLabel());
                        @endphp
                        <span class="small text-secondary navbar-user-name" title="{{ $displayName }}">{{ $displayName }}</span>
                        <a href="{{ route('password.form') }}" class="btn btn-outline-secondary btn-sm">Đổi mật khẩu</a>
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Đăng xuất</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>

@yield('top_strip')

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
        <div><strong>Trọ Sinh Viên</strong> · Hệ thống tìm phòng trọ và quản lý nhà trọ (LTW19 — Nhóm W11)</div>
        <div>Khu vực Đà Nẵng · Quanh ĐH Sư phạm – ĐH Đà Nẵng</div>
    </div>
</footer>
<button type="button" id="backToTopBtn" class="btn btn-primary btn-sm back-to-top-btn d-none" aria-label="Lên đầu trang" title="Lên đầu trang">↑ Đầu trang</button>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
