@extends('layouts.app')

@section('title', 'Quản lý Khu trọ')

@section('content')
<div class="page-header-warm d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Bảng điều khiển {{ $user->roleLabel() }}</h1>
        <p class="text-secondary small mb-0">Phân quyền theo khu trọ — chỉ hiển thị khu trọ thuộc quyền quản lý của bạn.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('manager.appointments') }}" class="btn btn-outline-secondary btn-sm">Lịch hẹn ({{ $pendingAppointments }} chờ duyệt)</a>
        <a href="{{ route('manager.incidents') }}" class="btn btn-outline-secondary btn-sm">Sự cố ({{ $openIncidents }} mở)</a>
        <a href="{{ route('manager.invoices') }}" class="btn btn-primary btn-sm">Hóa đơn điện nước</a>
    </div>
</div>

@php
    $totalRooms = $motels->sum('total_rooms');
    $vacantRooms = $motels->sum('vacant_rooms');
@endphp

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpi-tile">
            <div class="text-secondary small fw-semibold mb-1">Khu trọ phụ trách</div>
            <div class="fs-4 fw-bold">{{ $motels->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile">
            <div class="text-secondary small fw-semibold mb-1">Phòng trống / Tổng phòng</div>
            <div class="fs-4 fw-bold">{{ $vacantRooms }} / {{ $totalRooms }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile kpi-success">
            <div class="text-secondary small fw-semibold mb-1">Doanh thu đã thu</div>
            <div class="fs-5 fw-bold text-success">{{ \App\Support\VietnameseHelper::money($paidRevenue) }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile kpi-danger">
            <div class="text-secondary small fw-semibold mb-1">Công nợ chưa thu</div>
            <div class="fs-5 fw-bold room-price-text">{{ \App\Support\VietnameseHelper::money($unpaidRevenue) }}</div>
        </div>
    </div>
</div>

<div class="panel-warm p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Thống kê doanh thu theo tháng</h2>
        <form method="GET" action="{{ route($user->role === 'chu_tro' ? 'landlord.dashboard' : 'manager.dashboard') }}" class="d-flex gap-2 align-items-center flex-wrap">
            <label for="fFrom" class="small text-secondary">Từ</label>
            <input type="date" id="fFrom" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm w-auto">
            <label for="fTo" class="small text-secondary">Đến</label>
            <input type="date" id="fTo" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm w-auto">
            <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
        </form>
    </div>
    <div class="chart-wrap">
        <canvas id="revenueChart" data-chart='@json($chartData)'></canvas>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="panel-warm p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Thêm khu trọ mới</h2>
            <form method="POST" action="{{ route('manager.motels.store') }}" class="needs-validation" novalidate>
                @csrf
                <div class="mb-2">
                    <label for="mName" class="form-label small fw-semibold">Tên khu trọ</label>
                    <input type="text" id="mName" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label for="mAddr" class="form-label small fw-semibold">Địa chỉ chi tiết</label>
                    <input type="text" id="mAddr" name="address" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label for="mArea" class="form-label small fw-semibold">Quận / Khu vực</label>
                        <select id="mArea" name="khu_vuc_id" class="form-select form-select-sm" required>
                            <option value="">-- Chọn khu vực --</option>
                            @foreach($areas as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($user->role === 'chu_tro')
                        <div class="col-6">
                            <label for="mMgr" class="form-label small fw-semibold">Giao quản lý</label>
                            <select id="mMgr" name="quan_ly_id" class="form-select form-select-sm">
                                <option value="">-- Tự quản lý --</option>
                                @foreach($managers->where('is_active', true) as $mg)
                                    <option value="{{ $mg->id }}">{{ $mg->fullname }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label for="mLat" class="form-label small fw-semibold">Vĩ độ (Latitude)</label>
                        <input type="number" step="0.000001" id="mLat" name="latitude" class="form-control form-control-sm" value="16.060900">
                    </div>
                    <div class="col-6">
                        <label for="mLng" class="form-label small fw-semibold">Kinh độ (Longitude)</label>
                        <input type="number" step="0.000001" id="mLng" name="longitude" class="form-control form-control-sm" value="108.158300">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="mDesc" class="form-label small fw-semibold">Mô tả</label>
                    <textarea id="mDesc" name="description" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Tạo khu trọ</button>
            </form>
        </div>

        @if($user->role === 'chu_tro')
            <div class="panel-warm p-4">
                <h2 class="h5 fw-bold mb-3">Tạo tài khoản Quản lý</h2>
                <form method="POST" action="{{ route('landlord.managers.store') }}" class="needs-validation" novalidate>
                    @csrf
                    <div class="mb-2">
                        <label for="mgName" class="form-label small fw-semibold">Họ tên</label>
                        <input type="text" id="mgName" name="fullname" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label for="mgPhone" class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" id="mgPhone" name="phone" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label for="mgPass" class="form-label small fw-semibold">Mật khẩu (≥ 6 ký tự)</label>
                        <input type="password" id="mgPass" name="password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Tạo tài khoản Quản lý</button>
                </form>

                @if($managers->isNotEmpty())
                    <hr>
                    <h3 class="h6 fw-bold">Danh sách Quản lý</h3>
                    <ul class="list-group list-group-flush">
                        @foreach($managers as $mg)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <strong>{{ $mg->fullname }}</strong> ({{ $mg->phone }})<br>
                                    <small class="text-secondary">{{ $mg->managed_motels_count }} khu trọ</small>
                                </div>
                                <form method="POST" action="{{ route('landlord.managers.toggle', $mg->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                                        {{ $mg->is_active ? 'Khóa' : 'Mở khóa' }}
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>

    <div class="col-lg-7">
        <div class="panel-warm p-4">
            <h2 class="h5 fw-bold mb-3">Danh sách Khu trọ được phân quyền</h2>
            @forelse($motels as $m)
                <div class="panel-soft-sand p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h3 class="h6 fw-bold mb-1">{{ $m->name }}</h3>
                            <p class="small text-secondary mb-1">{{ $m->address }}, {{ $m->area->name }} · Cách trường {{ $m->distance_to_school_km }} km</p>
                            <p class="small text-secondary mb-0">{{ $m->description }}</p>
                        </div>
                        <span class="badge-sage rounded-pill px-2 py-1 small">{{ $m->vacant_rooms }} trống / {{ $m->total_rooms }} phòng</span>
                    </div>

                    @if($user->role === 'chu_tro')
                        <form method="POST" action="{{ route('landlord.motels.assign', $m->id) }}" class="row g-2 align-items-center mt-2">
                            @csrf
                            <div class="col-auto">
                                <label for="assign-{{ $m->id }}" class="small fw-semibold">Quản lý khu:</label>
                            </div>
                            <div class="col">
                                <select id="assign-{{ $m->id }}" name="quan_ly_id" class="form-select form-select-sm">
                                    <option value="">-- Chưa phân công --</option>
                                    @foreach($managers as $mg)
                                        <option value="{{ $mg->id }}" {{ (int) $m->quan_ly_id === (int) $mg->id ? 'selected' : '' }}>
                                            {{ $mg->fullname }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-primary btn-sm">Lưu quyền</button>
                            </div>
                        </form>
                    @endif

                    <div class="d-flex gap-2 flex-wrap mt-3">
                        <a href="{{ route('manager.rooms', $m->id) }}" class="btn btn-primary btn-sm">Quản lý Phòng &amp; Hợp đồng</a>
                        <a href="{{ route('manager.invoices', ['motel_id' => $m->id]) }}" class="btn btn-outline-primary btn-sm">Lập Hóa đơn tháng</a>
                    </div>
                </div>
            @empty
                <p class="text-secondary mb-0">Chưa có khu trọ nào thuộc quyền bạn.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
