@extends('layouts.app')

@section('title', 'Chi tiết phòng ' . $room->room_name)

@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm mb-2">← Quay lại tìm phòng</a>
        <h1 class="h3 fw-bold mb-1">{{ $room->room_name }} — {{ $room->motel->name }}</h1>
        <p class="text-muted mb-0">
            📍 {{ $room->motel->address }}, {{ $room->motel->area->name }}
            · 🏫 Cách {{ config('services.school.name') }} <strong>{{ $room->motel->distance_to_school_km }} km</strong>
        </p>
    </div>
    <div>
        @if($room->status === 'trong')
            <span class="badge bg-success fs-6">Đang trống</span>
        @elseif($room->status === 'da_thue')
            <span class="badge bg-warning text-dark fs-6">Đã cho thuê</span>
        @else
            <span class="badge bg-secondary fs-6">Đang bảo trì</span>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                @php
                    $firstImg = $room->images->first() ? asset($room->images->first()->image_url) : asset('images/rooms/room-1.svg');
                @endphp
                <img id="mainRoomImage" src="{{ $firstImg }}" class="gallery-main" alt="Ảnh chính phòng {{ $room->room_name }}">
                @if($room->images->count() > 1)
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        @foreach($room->images as $img)
                            <img src="{{ asset($img->image_url) }}" class="gallery-thumb js-thumb-img" alt="Ảnh thu nhỏ phòng {{ $room->room_name }}">
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 fw-bold">Mô tả phòng &amp; Tiện ích</h2>
                <p>{{ $room->description ?: 'Phòng sạch sẽ, thoáng mát, phù hợp sinh viên.' }}</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach($room->utilities as $util)
                        <span class="badge bg-light text-dark border px-3 py-2">{{ $util->icon }} {{ $util->name }}</span>
                    @endforeach
                </div>
                <hr>
                <h3 class="h6 fw-bold">Thông tin khu trọ</h3>
                <p class="text-muted mb-2">{{ $room->motel->description }}</p>
                @php
                    $singleMarker = [[
                        'name' => $room->motel->name,
                        'address' => $room->motel->address,
                        'lat' => $room->motel->latitude,
                        'lng' => $room->motel->longitude,
                        'distance' => $room->motel->distance_to_school_km,
                        'vacant' => $room->status === 'trong' ? 1 : 0,
                        'min_price' => \App\Support\VietnameseHelper::money($room->price),
                    ]];
                @endphp
                <div id="motelMap" class="map-box-sm"
                     data-center-lat="{{ $room->motel->latitude }}"
                     data-center-lng="{{ $room->motel->longitude }}"
                     data-motels='@json($singleMarker)'></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">⭐ Đánh giá khu trọ</h2>
                    @if($avgRating)
                        <span class="badge bg-warning text-dark">{{ number_format($avgRating, 1) }} / 5 sao</span>
                    @endif
                </div>
                @forelse($room->motel->reviews as $rev)
                    <div class="border-bottom pb-2 mb-2">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $rev->student->fullname }}</strong>
                            <span class="text-warning">{{ str_repeat('★', $rev->rating) }}</span>
                        </div>
                        <p class="small text-muted mb-0">{{ $rev->comment }}</p>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Chưa có đánh giá nào cho khu trọ này.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="text-danger fw-bold fs-3 mb-3">{{ \App\Support\VietnameseHelper::money($room->price) }} / tháng</div>
                <ul class="list-group list-group-flush mb-3">
                    <li class="list-group-item d-flex justify-content-between px-0"><span>Diện tích</span><strong>{{ $room->area }} m²</strong></li>
                    <li class="list-group-item d-flex justify-content-between px-0"><span>Số người tối đa</span><strong>{{ $room->max_occupants }} người</strong></li>
                    <li class="list-group-item d-flex justify-content-between px-0"><span>Giá điện</span><strong>{{ \App\Support\VietnameseHelper::money($room->electric_price) }} / kWh</strong></li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Giá nước</span>
                        <strong>{{ \App\Support\VietnameseHelper::money($room->water_price) }} / {{ $room->water_calc_type === 'theo_nguoi' ? 'người/tháng' : 'm³' }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0"><span>Phí dịch vụ</span><strong>{{ \App\Support\VietnameseHelper::money($room->service_fee) }} / tháng</strong></li>
                    @php
                        $contact = $room->motel->manager ?? $room->motel->landlord;
                    @endphp
                    <li class="list-group-item d-flex justify-content-between px-0"><span>Phụ trách khu trọ</span><strong>{{ $contact->fullname }} ({{ $contact->phone }})</strong></li>
                </ul>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">📅 Đặt lịch xem phòng</h2>
                @if($room->status !== 'trong')
                    <div class="alert alert-info mb-0">Phòng này hiện không ở trạng thái trống.</div>
                @elseif(!auth()->check())
                    <p class="text-muted small">Đăng nhập bằng tài khoản <strong>Sinh viên</strong> để đặt lịch xem phòng.</p>
                    <a href="{{ route('login') }}" class="btn btn-primary w-100">Đăng nhập để đặt lịch</a>
                @elseif(auth()->user()->role !== 'sinh_vien')
                    <div class="alert alert-info mb-0">Bạn đang đăng nhập với vai trò {{ auth()->user()->roleLabel() }}. Chỉ Sinh viên mới đặt lịch xem phòng.</div>
                @else
                    <form id="bookingForm" method="POST" action="{{ route('appointments.book') }}" class="needs-validation" novalidate>
                        @csrf
                        <input type="hidden" name="phong_tro_id" value="{{ $room->id }}">
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="bookDate" class="form-label small fw-semibold">Ngày hẹn</label>
                                <input type="date" id="bookDate" name="appointment_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label for="bookTime" class="form-label small fw-semibold">Giờ hẹn</label>
                                <input type="time" id="bookTime" name="appointment_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="bookNote" class="form-label small fw-semibold">Ghi chú cho chủ trọ</label>
                            <textarea id="bookNote" name="note" class="form-control" rows="2" placeholder="VD: Em muốn xem phòng sáng mai..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-semibold">Xác nhận đặt lịch</button>
                        <div id="bookingFeedback" class="alert d-none mt-3" role="alert"></div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
