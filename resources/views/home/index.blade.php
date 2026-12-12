@extends('layouts.app')

@section('title', 'Tìm phòng trọ sinh viên Đà Nẵng')

@section('top_strip')
<section class="search-band-warm py-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Cho thuê phòng trọ sinh viên tại Đà Nẵng</h1>
                <p class="small text-secondary mb-0">
                    Gần ĐH Sư phạm, Bách khoa, Kinh tế — giá minh bạch, đặt lịch xem phòng trực tiếp.
                </p>
            </div>
            <span class="badge-sage rounded-pill px-3 py-1 small">
                {{ $stats['vacant_rooms'] }} phòng trống · {{ $stats['total_motels'] }} khu trọ · Từ {{ $stats['min_price'] > 0 ? \App\Support\VietnameseHelper::money($stats['min_price']) : '—' }}/tháng
            </span>
        </div>

        <form method="GET" action="{{ route('home') }}" class="search-bar-box mb-3">
            @if($priceMin !== null && $priceMin !== '')
                <input type="hidden" name="price_min" value="{{ $priceMin }}">
            @endif
            @if($areaMin !== null && $areaMin !== '')
                <input type="hidden" name="area_min" value="{{ $areaMin }}">
            @endif
            @if($maxDistance !== null && $maxDistance !== '')
                <input type="hidden" name="max_distance" value="{{ $maxDistance }}">
            @endif
            @if($sort !== 'newest')
                <input type="hidden" name="sort" value="{{ $sort }}">
            @endif
            @foreach($selectedUtils as $uid)
                <input type="hidden" name="tien_ich[]" value="{{ $uid }}">
            @endforeach
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <label for="top-q" class="visually-hidden">Từ khóa tìm kiếm</label>
                    <input type="text" id="top-q" name="q" class="form-control form-control-sm"
                           value="{{ $q }}" placeholder="Nhập tên đường, khu trọ, mã phòng (VD: Ton Duc Thang)...">
                </div>
                <div class="col-md-3">
                    <label for="top-area" class="visually-hidden">Quận / Khu vực</label>
                    <select id="top-area" name="khu_vuc_id" class="form-select form-select-sm js-auto-submit">
                        <option value="0">Tất cả quận / khu vực</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ (int) $khuVucId === (int) $area->id ? 'selected' : '' }}>
                                {{ $area->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="top-pmax" class="visually-hidden">Giá tối đa</label>
                    <select id="top-pmax" name="price_max" class="form-select form-select-sm js-auto-submit">
                        <option value="">Mọi mức giá</option>
                        <option value="2000000" {{ (string) $priceMax === '2000000' ? 'selected' : '' }}>Dưới 2 triệu</option>
                        <option value="2500000" {{ (string) $priceMax === '2500000' ? 'selected' : '' }}>Dưới 2,5 triệu</option>
                        <option value="3000000" {{ (string) $priceMax === '3000000' ? 'selected' : '' }}>Dưới 3 triệu</option>
                        <option value="4000000" {{ (string) $priceMax === '4000000' ? 'selected' : '' }}>Dưới 4 triệu</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Tìm phòng</button>
                </div>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small text-secondary me-1">Khu vực nhanh:</span>
            <a href="{{ route('home', array_filter(['q' => $q ?: null, 'price_max' => $priceMax ?: null])) }}"
               class="area-chip {{ (int) $khuVucId === 0 ? 'active' : '' }}">Tất cả</a>
            @foreach($areas as $area)
                <a href="{{ route('home', array_filter(['khu_vuc_id' => $area->id, 'q' => $q ?: null, 'price_max' => $priceMax ?: null])) }}"
                   class="area-chip {{ (int) $khuVucId === (int) $area->id ? 'active' : '' }}">{{ $area->name }}</a>
            @endforeach
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="row g-4">
    <aside class="col-lg-3">
        <div class="panel-warm p-3 sticky-filter-panel">
            <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Lọc chi tiết</h2>
            <form method="GET" action="{{ route('home') }}">
                <input type="hidden" name="q" value="{{ $q }}">
                <input type="hidden" name="khu_vuc_id" value="{{ $khuVucId }}">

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
                        <label for="filter-area-min" class="form-label small fw-semibold">Diện tích ≥ m²</label>
                        <input type="number" id="filter-area-min" name="area_min" class="form-control form-control-sm"
                               value="{{ $areaMin }}" min="0" step="1" placeholder="18">
                    </div>
                    <div class="col-6">
                        <label for="filter-dist" class="form-label small fw-semibold">Cách ĐHSP ≤ km</label>
                        <input type="number" id="filter-dist" name="max_distance" class="form-control form-control-sm"
                               value="{{ $maxDistance }}" min="0" step="0.5" placeholder="5">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="filter-sort" class="form-label small fw-semibold">Sắp xếp</label>
                    <select id="filter-sort" name="sort" class="form-select form-select-sm js-auto-submit">
                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Tin mới nhất</option>
                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Giá thấp đến cao</option>
                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Giá cao đến thấp</option>
                        <option value="area_desc" {{ $sort === 'area_desc' ? 'selected' : '' }}>Diện tích lớn nhất</option>
                        <option value="distance_asc" {{ $sort === 'distance_asc' ? 'selected' : '' }}>Gần trường nhất</option>
                    </select>
                </div>

                <div class="mb-3">
                    <span class="form-label small fw-semibold d-block mb-2">Tiện ích mong muốn</span>
                    <div class="util-chip-list">
                        @foreach($utilities as $util)
                            <div>
                                <input class="util-chip-input" type="checkbox" name="tien_ich[]"
                                       value="{{ $util->id }}" id="util-{{ $util->id }}"
                                       {{ in_array($util->id, $selectedUtils, true) ? 'checked' : '' }}>
                                <label class="util-chip-label" for="util-{{ $util->id }}">
                                    {{ $util->name }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm w-100">Áp dụng bộ lọc</button>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm w-100 mt-2">Xóa bộ lọc</a>
            </form>
        </div>
    </aside>

    <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h2 class="h6 fw-bold mb-0">
                Danh sách phòng trống ({{ $rooms->total() }} kết quả)
            </h2>
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#mapCollapse" aria-expanded="true" aria-controls="mapCollapse">
                    Ẩn / Hiện bản đồ khu trọ
                </button>
                <span class="text-secondary small">Trang {{ $rooms->currentPage() }}/{{ $rooms->lastPage() }}</span>
            </div>
        </div>

        @php
            $hasFilters = $q !== '' || $khuVucId > 0 || ($priceMin !== null && $priceMin !== '') || ($priceMax !== null && $priceMax !== '') || ($areaMin !== null && $areaMin !== '') || ($maxDistance !== null && $maxDistance !== '') || !empty($selectedUtils);
        @endphp
        @if($hasFilters)
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
                <span class="text-secondary fw-semibold">Đang lọc:</span>
                @if($q !== '')
                    <span class="badge-sand rounded-pill px-2 py-1">Từ khóa: {{ $q }}</span>
                @endif
                @if($khuVucId > 0)
                    <span class="badge-sand rounded-pill px-2 py-1">{{ optional($areas->firstWhere('id', $khuVucId))->name }}</span>
                @endif
                @if($priceMin !== null && $priceMin !== '')
                    <span class="badge-sand rounded-pill px-2 py-1">Từ {{ \App\Support\VietnameseHelper::money((int) $priceMin) }}</span>
                @endif
                @if($priceMax !== null && $priceMax !== '')
                    <span class="badge-sand rounded-pill px-2 py-1">Đến {{ \App\Support\VietnameseHelper::money((int) $priceMax) }}</span>
                @endif
                @if($areaMin !== null && $areaMin !== '')
                    <span class="badge-sand rounded-pill px-2 py-1">≥ {{ $areaMin }} m²</span>
                @endif
                @if($maxDistance !== null && $maxDistance !== '')
                    <span class="badge-sand rounded-pill px-2 py-1">≤ {{ $maxDistance }} km</span>
                @endif
                @foreach($utilities->whereIn('id', $selectedUtils) as $selUtil)
                    <span class="badge-sage rounded-pill px-2 py-1">{{ $selUtil->name }}</span>
                @endforeach
                <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm py-0 px-2">Xóa tất cả</a>
            </div>
        @endif

        <div class="collapse show mb-4" id="mapCollapse">
            <div class="panel-warm p-2">
                <div class="d-flex justify-content-between align-items-center px-2 py-1 small text-secondary flex-wrap gap-1">
                    <span>Vị trí các khu trọ còn phòng trống quanh trường</span>
                    <span>Mốc đo: {{ config('services.school.name') }}</span>
                </div>
                <div id="motelMap" class="map-box"
                     data-center-lat="{{ config('services.school.lat') }}"
                     data-center-lng="{{ config('services.school.lng') }}"
                     data-motels='@json($mapMotels)'></div>
            </div>
        </div>

        @if($rooms->isEmpty())
            <div class="panel-warm text-center p-5">
                <p class="text-secondary mb-3">Không tìm thấy phòng trống nào khớp với tiêu chí bạn vừa chọn.</p>
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm">Xem tất cả phòng trống</a>
            </div>
        @else
            <div class="row g-3">
                @foreach($rooms as $room)
                    <div class="col-md-6 col-xl-4">
                        <article class="room-card h-100 d-flex flex-column">
                            @php
                                $imgSrc = $room->primaryImage ? asset($room->primaryImage->image_url) : asset('images/rooms/room-1.jpg');
                            @endphp
                            <a href="{{ route('rooms.show', $room->id) }}" class="room-thumb-wrap" aria-hidden="true" tabindex="-1">
                                <img src="{{ $imgSrc }}" class="room-thumb" alt="Phòng {{ $room->room_name }} tại {{ $room->motel->name }}">
                            </a>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <span class="room-meta-pill">{{ $room->motel->area->name }}</span>
                                    <span class="small text-secondary">{{ $room->area }} m² · {{ $room->motel->distance_to_school_km }} km</span>
                                </div>
                                <h3 class="h6 fw-semibold mb-1">
                                    <a href="{{ route('rooms.show', $room->id) }}" class="text-decoration-none text-dark">
                                        {{ $room->room_name }} — {{ $room->motel->name }}
                                    </a>
                                </h3>
                                <div class="room-price-text mb-1">{{ \App\Support\VietnameseHelper::money($room->price) }} / tháng</div>
                                <p class="small text-secondary mb-1">{{ $room->motel->address }} · Tối đa {{ $room->max_occupants }} người</p>
                                <p class="small text-secondary mb-2">
                                    Điện {{ number_format($room->electric_price / 1000, 1, ',', '') }}k/kWh · Nước {{ number_format($room->water_price / 1000, 0, ',', '') }}k/{{ $room->water_calc_type === 'theo_nguoi' ? 'người' : 'm³' }}
                                </p>
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @foreach($room->utilities->take(3) as $u)
                                        <span class="tag-muted">{{ $u->name }}</span>
                                    @endforeach
                                </div>
                                <a href="{{ route('rooms.show', $room->id) }}" class="btn btn-outline-primary btn-sm mt-auto w-100">Xem chi tiết</a>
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
