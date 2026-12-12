@extends('layouts.app')

@section('title', $room->room_name . ' - ' . $room->motel->name)

@section('content')
<div class="page-header-warm d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb" class="small mb-1">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Tìm phòng</a></li>
                <li class="breadcrumb-item"><a href="{{ route('home', ['khu_vuc_id' => $room->motel->khu_vuc_id]) }}">{{ $room->motel->area->name }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $room->room_name }}</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-1">{{ $room->room_name }} — {{ $room->motel->name }}</h1>
        <p class="text-secondary mb-0">
            {{ $room->motel->address }}, {{ $room->motel->area->name }}
            · Cách {{ config('services.school.name') }} <strong>{{ $room->motel->distance_to_school_km }} km</strong>
        </p>
    </div>
    <div>
        @if($room->status === 'trong')
            <span class="badge badge-sage rounded-pill px-3 py-2">Còn trống</span>
        @elseif($room->status === 'da_thue')
            <span class="badge badge-terra rounded-pill px-3 py-2">Đã cho thuê</span>
        @else
            <span class="badge badge-sand rounded-pill px-3 py-2">Đang bảo trì</span>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel-warm p-3 mb-4">
            @php
                $firstImg = $room->images->first() ? asset($room->images->first()->image_url) : asset('images/rooms/room-1.jpg');
            @endphp
            <img id="mainRoomImage" src="{{ $firstImg }}" class="gallery-main" alt="Ảnh phòng {{ $room->room_name }}">
            @if($room->images->count() > 1)
                <div class="d-flex flex-wrap gap-2 mt-2" role="group" aria-label="Chọn ảnh phòng">
                    @foreach($room->images as $img)
                        <button type="button" class="thumb-btn js-thumb-btn {{ $loop->first ? 'active' : '' }}"
                                data-src="{{ asset($img->image_url) }}"
                                aria-label="Xem ảnh {{ $loop->iteration }} của phòng {{ $room->room_name }}">
                            <img src="{{ asset($img->image_url) }}" class="gallery-thumb" alt="Ảnh thu nhỏ {{ $loop->iteration }} phòng {{ $room->room_name }}">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="panel-warm p-4 mb-4">
            <h2 class="h5 fw-bold mb-2">Không gian &amp; Tiện ích phòng</h2>
            <p class="mb-3 text-secondary">{{ $room->description ?: 'Phòng sạch sẽ, thoáng mát, phù hợp sinh viên.' }}</p>
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($room->utilities as $util)
                    <span class="tag-muted">{{ $util->name }}</span>
                @endforeach
            </div>
            <hr class="my-3">
            <h3 class="h6 fw-bold mb-1">Về khu trọ {{ $room->motel->name }}</h3>
            <p class="text-secondary small mb-3">{{ $room->motel->description }}</p>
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

        <div class="panel-warm p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Đánh giá từ sinh viên đã thuê</h2>
                @if($avgRating)
                    <span class="badge-sage rounded-pill px-3 py-1 small">{{ number_format($avgRating, 1) }} / 5 điểm</span>
                @endif
            </div>
            @forelse($room->motel->reviews as $rev)
                <div class="border-bottom pb-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong>{{ $rev->student->fullname }}</strong>
                        <span class="badge-sand rounded-pill px-2 py-1 small">{{ $rev->rating }}/5 điểm</span>
                    </div>
                    <p class="small text-secondary mb-0">{{ $rev->comment }}</p>
                </div>
            @empty
                <p class="text-secondary small mb-0">Chưa có đánh giá nào cho khu trọ này.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel-warm p-4 mb-4">
            <div class="small text-secondary mb-1">Giá thuê hằng tháng</div>
            <div class="room-price-text fs-3 mb-3">{{ \App\Support\VietnameseHelper::money($room->price) }} / tháng</div>
            <div class="panel-soft-sand p-3">
                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Diện tích phòng</span><strong>{{ $room->area }} m²</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Số người tối đa</span><strong>{{ $room->max_occupants }} người</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Giá điện</span><strong>{{ \App\Support\VietnameseHelper::money($room->electric_price) }} / kWh</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Giá nước</span>
                        <strong>{{ \App\Support\VietnameseHelper::money($room->water_price) }} / {{ $room->water_calc_type === 'theo_nguoi' ? 'người/tháng' : 'm³' }}</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Phí dịch vụ</span><strong>{{ \App\Support\VietnameseHelper::money($room->service_fee) }} / tháng</strong>
                    </li>
                    @php
                        $contact = $room->motel->manager ?? $room->motel->landlord;
                    @endphp
                    <li class="d-flex justify-content-between align-items-center pt-2 gap-2 flex-wrap">
                        <span class="text-secondary">Liên hệ xem phòng</span>
                        <a href="tel:{{ $contact->phone }}" class="fw-bold text-decoration-none">{{ $contact->fullname }} ({{ $contact->phone }})</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="panel-warm p-4">
            <h2 class="h5 fw-bold mb-2">Đặt lịch xem phòng</h2>
            @if($room->status !== 'trong')
                <div class="panel-soft-sand p-3 small text-secondary mb-0">Phòng này hiện không ở trạng thái trống.</div>
            @elseif(!auth()->check())
                <p class="text-secondary small mb-3">Đăng nhập bằng tài khoản Sinh viên để đặt lịch hẹn xem phòng trực tiếp với người quản lý.</p>
                <a href="{{ route('login') }}" class="btn btn-accent w-100">Đăng nhập để đặt lịch</a>
            @elseif(auth()->user()->role !== 'sinh_vien')
                <div class="panel-soft-sand p-3 small text-secondary mb-0">Bạn đang đăng nhập với vai trò {{ auth()->user()->roleLabel() }}. Chỉ Sinh viên mới đặt lịch xem phòng.</div>
            @else
                <p class="text-secondary small mb-3">Chọn ngày giờ phù hợp để qua xem phòng trực tiếp.</p>
                <form id="bookingForm" method="POST" action="{{ route('appointments.book') }}" class="needs-validation" novalidate>
                    @csrf
                    <input type="hidden" name="phong_tro_id" value="{{ $room->id }}">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="bookDate" class="form-label small fw-semibold">Ngày hẹn</label>
                            <input type="date" id="bookDate" name="appointment_date" class="form-control"
                                   value="{{ date('Y-m-d', strtotime('+1 day')) }}" min="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label for="bookTime" class="form-label small fw-semibold">Giờ hẹn</label>
                            <input type="time" id="bookTime" name="appointment_time" class="form-control" value="09:00" required>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                        <span class="small text-secondary me-1">Giờ gợi ý:</span>
                        @foreach(['09:00', '14:00', '16:30', '18:00'] as $presetTime)
                            <button type="button" class="area-chip js-time-chip {{ $presetTime === '09:00' ? 'active' : '' }}"
                                    data-target="#bookTime" data-time="{{ $presetTime }}">{{ $presetTime }}</button>
                        @endforeach
                    </div>
                    <div class="mb-3">
                        <label for="bookNote" class="form-label small fw-semibold">Ghi chú cho người quản lý</label>
                        <textarea id="bookNote" name="note" class="form-control" rows="2" placeholder="VD: Em muốn qua xem phòng vào buổi sáng..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-accent w-100">Xác nhận đặt lịch</button>
                    <div id="bookingFeedback" class="alert d-none mt-3" role="alert"></div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
