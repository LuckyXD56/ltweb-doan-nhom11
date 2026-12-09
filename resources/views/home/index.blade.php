@extends('layouts.app')

@section('title', 'Tìm phòng trọ sinh viên - LTW19')

@section('content')
<section class="hero-banner p-4 p-lg-5 mb-4 shadow-sm">
    <div class="row align-items-center g-3">
        <div class="col-lg-7">
            <h1 class="h2 fw-bold mb-2">Tìm Phòng Trọ Sinh Viên Quanh Trường</h1>
            <p class="mb-0 opacity-75">Tìm phòng trống theo khu vực, giá, diện tích, khoảng cách Haversine đến {{ config('services.school.name') }} và đặt lịch xem phòng trực tuyến.</p>
        </div>
        <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2">
            <div class="hero-stat-box text-center">
                <div class="fs-4 fw-bold">{{ $stats['total_motels'] }}</div>
                <div class="small">Khu trọ</div>
            </div>
            <div class="hero-stat-box text-center">
                <div class="fs-4 fw-bold">{{ $stats['vacant_rooms'] }}</div>
                <div class="small">Phòng trống</div>
            </div>
            <div class="hero-stat-box text-center">
                <div class="fs-4 fw-bold">{{ $stats['min_price'] > 0 ? number_format($stats['min_price'] / 1000000, 1) . ' tr' : '—' }}</div>
                <div class="small">Giá từ</div>
            </div>
        </div>
    </div>
</section>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <h2 class="h6 fw-bold mb-0">🗺️ Bản đồ vị trí các khu trọ còn phòng trống (Leaflet + OpenStreetMap)</h2>
            <span class="text-muted small">Mốc trường học: {{ config('services.school.name') }}</span>
        </div>
        <div id="motelMap" class="map-box"
             data-center-lat="{{ config('services.school.lat') }}"
             data-center-lng="{{ config('services.school.lng') }}"
             data-motels='@json($mapMotels)'></div>
    </div>
</div>

<div class="row g-4">
    <aside class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">🔍 Bộ lọc tìm kiếm</h2>
                <form method="GET" action="{{ route('home') }}">
                    <div class="mb-3">
                        <label for="filter-q" class="form-label small fw-semibold">Từ khóa (có/không dấu)</label>
                        <input type="text" id="filter-q" name="q" class="form-control form-control-sm"
                               value="{{ $q }}" placeholder="VD: ton duc thang, P102...">
                    </div>

                    <div class="mb-3">
                        <label for="filter-area" class="form-label small fw-semibold">Quận / Khu vực</label>
                        <select id="filter-area" name="khu_vuc_id" class="form-select form-select-sm">
                            <option value="0">Tất cả khu vực</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->id }}" {{ (int) $khuVucId === (int) $area->id ? 'selected' : '' }}>
                                    {{ $area->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter-pmin" class="form-label small fw-semibold">Giá từ (đ)</label>
                            <input type="number" id="filter-pmin" name="price_min" class="form-control form-control-sm"
                                   value="{{ $priceMin }}" min="0" step="100000" placeholder="1500000">
                        </div>
                        <div class="col-6">
                            <label for="filter-pmax" class="form-label small fw-semibold">Đến (đ)</label>
                            <input type="number" id="filter-pmax" name="price_max" class="form-control form-control-sm"
                                   value="{{ $priceMax }}" min="0" step="100000" placeholder="3500000">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter-area-min" class="form-label small fw-semibold">Diện tích ≥ (m²)</label>
                            <input type="number" id="filter-area-min" name="area_min" class="form-control form-control-sm"
                                   value="{{ $areaMin }}" min="0" step="1" placeholder="18">
                        </div>
                        <div class="col-6">
                            <label for="filter-dist" class="form-label small fw-semibold">Cách trường ≤ km</label>
                            <input type="number" id="filter-dist" name="max_distance" class="form-control form-control-sm"
                                   value="{{ $maxDistance }}" min="0" step="0.5" placeholder="5">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="filter-sort" class="form-label small fw-semibold">Sắp xếp theo</label>
                        <select id="filter-sort" name="sort" class="form-select form-select-sm">
                            <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Mới nhất</option>
                            <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Giá thấp đến cao</option>
                            <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Giá cao đến thấp</option>
                            <option value="area_desc" {{ $sort === 'area_desc' ? 'selected' : '' }}>Diện tích lớn nhất</option>
                            <option value="distance_asc" {{ $sort === 'distance_asc' ? 'selected' : '' }}>Gần trường nhất</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <span class="form-label small fw-semibold d-block">Tiện ích phòng (N–N)</span>
                        @foreach($utilities as $util)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="tien_ich[]"
                                       value="{{ $util->id }}" id="util-{{ $util->id }}"
                                       {{ in_array($util->id, $selectedUtils, true) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="util-{{ $util->id }}">
                                    {{ $util->icon }} {{ $util->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Áp dụng bộ lọc</button>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm w-100 mt-2">Đặt lại bộ lọc</a>
                </form>
            </div>
        </div>
    </aside>

    <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h2 class="h5 fw-bold mb-0">Phòng đang trống ({{ $rooms->total() }} kết quả)</h2>
            <span class="text-muted small">Trang {{ $rooms->currentPage() }} / {{ $rooms->lastPage() }}</span>
        </div>

        @if($rooms->isEmpty())
            <div class="card border-0 shadow-sm text-center p-4">
                <p class="text-muted mb-3">Không tìm thấy phòng trống nào phù hợp tiêu chí của bạn.</p>
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm">Xem tất cả phòng trống</a>
            </div>
        @else
            <div class="row g-3">
                @foreach($rooms as $room)
                    <div class="col-md-6 col-xl-4">
                        <article class="card room-card h-100 shadow-sm">
                            @php
                                $imgSrc = $room->primaryImage ? asset($room->primaryImage->image_url) : asset('images/rooms/room-1.svg');
                            @endphp
                            <img src="{{ $imgSrc }}" class="room-thumb card-img-top" alt="Ảnh phòng {{ $room->room_name }}">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h3 class="h6 fw-bold mb-0">{{ $room->room_name }} · {{ $room->motel->name }}</h3>
                                    <span class="badge bg-success">Trống</span>
                                </div>
                                <div class="text-danger fw-bold fs-5 mb-2">{{ \App\Support\VietnameseHelper::money($room->price) }}/tháng</div>
                                <p class="small text-muted mb-1">📍 {{ $room->motel->address }}, {{ $room->motel->area->name }}</p>
                                <p class="small text-muted mb-2">
                                    📏 {{ $room->area }} m² · 👥 Tối đa {{ $room->max_occupants }} người · 🏫 {{ $room->motel->distance_to_school_km }} km
                                </p>
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @foreach($room->utilities->take(4) as $u)
                                        <span class="badge bg-light text-dark border">{{ $u->icon }} {{ $u->name }}</span>
                                    @endforeach
                                </div>
                                <a href="{{ route('rooms.show', $room->id) }}" class="btn btn-primary btn-sm mt-auto w-100">Xem chi tiết &amp; Đặt lịch</a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 d-flex justify-content-center">
                {{ $rooms->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
