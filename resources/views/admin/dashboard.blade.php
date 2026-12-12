@extends('layouts.app')

@section('title', 'Quản trị hệ thống')

@section('content')
<div class="page-header-warm d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Quản trị toàn hệ thống</h1>
        <p class="text-secondary small mb-0">Duyệt tài khoản Chủ trọ, duyệt tin phòng đăng mới, quản lý danh mục khu vực/tiện ích và thống kê.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpi-tile">
            <div class="text-secondary small fw-semibold mb-1">Người dùng</div>
            <div class="fs-4 fw-bold">{{ $stats['users'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile">
            <div class="text-secondary small fw-semibold mb-1">Khu trọ / Phòng trọ</div>
            <div class="fs-4 fw-bold">{{ $stats['motels'] }} / {{ $stats['rooms'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile kpi-success">
            <div class="text-secondary small fw-semibold mb-1">Hợp đồng hiệu lực</div>
            <div class="fs-4 fw-bold">{{ $stats['active_contracts'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile kpi-success">
            <div class="text-secondary small fw-semibold mb-1">Doanh thu đã thu</div>
            <div class="fs-5 fw-bold text-success">{{ \App\Support\VietnameseHelper::money($stats['paid_revenue']) }}</div>
        </div>
    </div>
</div>

<div class="panel-warm p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Doanh thu toàn hệ thống</h2>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2 align-items-center flex-wrap">
            <label for="aFrom" class="small text-secondary">Từ</label>
            <input type="date" id="aFrom" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm w-auto">
            <label for="aTo" class="small text-secondary">Đến</label>
            <input type="date" id="aTo" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm w-auto">
            <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
        </form>
    </div>
    <div class="chart-wrap">
        <canvas id="revenueChart" data-chart='@json($chartData)'></canvas>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="panel-warm p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Chủ trọ chờ duyệt ({{ $pendingLandlords->count() }})</h2>
            @forelse($pendingLandlords as $ll)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <strong>{{ $ll->fullname }}</strong><br>
                        <small class="text-secondary">{{ $ll->phone }} · {{ $ll->email }}</small>
                    </div>
                    <form method="POST" action="{{ route('admin.landlords.approve', $ll->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">Duyệt chủ trọ</button>
                    </form>
                </div>
            @empty
                <p class="text-secondary small mb-0">Không có tài khoản chủ trọ nào đang chờ duyệt.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel-warm p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Tin phòng chờ duyệt ({{ $pendingRooms->count() }})</h2>
            @forelse($pendingRooms as $pr)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <strong>{{ $pr->room_name }}</strong> — {{ $pr->motel->name }}<br>
                        <small class="text-secondary">{{ \App\Support\VietnameseHelper::money($pr->price) }} · Chủ trọ: {{ $pr->motel->landlord->fullname }}</small>
                    </div>
                    <form method="POST" action="{{ route('admin.rooms.approve', $pr->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">Duyệt tin</button>
                    </form>
                </div>
            @empty
                <p class="text-secondary small mb-0">Không có tin phòng nào đang chờ duyệt.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="panel-warm p-4">
            <h2 class="h5 fw-bold mb-3">Quản lý Danh mục Khu vực</h2>
            <form method="POST" action="{{ route('admin.areas.store') }}" class="d-flex gap-2 mb-3">
                @csrf
                <input type="text" name="name" class="form-control form-control-sm" placeholder="Tên quận/huyện mới" required>
                <button type="submit" class="btn btn-primary btn-sm">Thêm</button>
            </form>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light"><tr><th>Khu vực</th><th>Số khu trọ</th><th></th></tr></thead>
                    <tbody>
                        @foreach($areas as $area)
                            <tr>
                                <td>{{ $area->name }}</td>
                                <td>{{ $area->motels_count }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.areas.destroy', $area->id) }}" data-confirm="Xóa khu vực {{ $area->name }}?">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-warm p-4">
            <h2 class="h5 fw-bold mb-3">Quản lý Danh mục Tiện ích</h2>
            <form method="POST" action="{{ route('admin.utilities.store') }}" class="row g-2 mb-3">
                @csrf
                <div class="col-3"><input type="text" name="icon" class="form-control form-control-sm" value="+" required></div>
                <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Tên tiện ích" required></div>
                <div class="col-3"><button type="submit" class="btn btn-primary btn-sm w-100">Thêm</button></div>
            </form>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light"><tr><th>Tiện ích</th><th>Số phòng</th><th></th></tr></thead>
                    <tbody>
                        @foreach($utilities as $util)
                            <tr>
                                <td>{{ $util->name }}</td>
                                <td>{{ $util->rooms_count }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.utilities.destroy', $util->id) }}" data-confirm="Xóa tiện ích {{ $util->name }}?">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="panel-warm p-4">
    <h2 class="h5 fw-bold mb-3">Tài khoản người dùng</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>SĐT / Email</th>
                    <th>Vai trò</th>
                    <th>Duyệt / Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>#{{ $u->id }}</td>
                        <td><strong>{{ $u->fullname }}</strong></td>
                        <td>{{ $u->phone }}<br><span class="text-secondary">{{ $u->email }}</span></td>
                        <td><span class="tag-muted">{{ $u->roleLabel() }}</span></td>
                        <td>
                            <span class="badge rounded-pill px-2 py-1 {{ $u->is_approved ? 'badge-sage' : 'badge-sand' }}">{{ $u->is_approved ? 'Đã duyệt' : 'Chờ duyệt' }}</span>
                            <span class="badge rounded-pill px-2 py-1 {{ $u->is_active ? 'badge-sage' : 'badge-terra' }}">{{ $u->is_active ? 'Hoạt động' : 'Đã khóa' }}</span>
                        </td>
                        <td>
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle', $u->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ $u->is_active ? 'Khóa' : 'Mở khóa' }}</button>
                                </form>
                            @else
                                <span class="text-secondary">Đang đăng nhập</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
