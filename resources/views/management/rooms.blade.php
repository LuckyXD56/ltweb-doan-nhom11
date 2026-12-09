@extends('layouts.app')

@section('title', 'Quản lý phòng - ' . $motel->name)

@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="btn btn-outline-secondary btn-sm mb-2">← Quay lại khu trọ</a>
        <h1 class="h3 fw-bold mb-1">Phòng &amp; Hợp đồng — {{ $motel->name }}</h1>
        <p class="text-muted mb-0">📍 {{ $motel->address }}, {{ $motel->area->name }}</p>
    </div>
    <a href="{{ route('manager.invoices', ['motel_id' => $motel->id]) }}" class="btn btn-success btn-sm">⚡💧 Ghi điện nước khu này</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 fw-bold mb-3">➕ Thêm phòng trọ mới</h2>
        <form method="POST" action="{{ route('manager.rooms.store', $motel->id) }}" enctype="multipart/form-data" class="needs-validation" novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="rName" class="form-label small fw-semibold">Tên phòng</label>
                    <input type="text" id="rName" name="room_name" class="form-control form-control-sm" placeholder="P103" required>
                </div>
                <div class="col-md-3">
                    <label for="rPrice" class="form-label small fw-semibold">Giá thuê (đ/tháng)</label>
                    <input type="number" id="rPrice" name="price" class="form-control form-control-sm" min="100000" required>
                </div>
                <div class="col-md-3">
                    <label for="rArea" class="form-label small fw-semibold">Diện tích (m²)</label>
                    <input type="number" id="rArea" name="area" class="form-control form-control-sm" step="0.5" min="5" required>
                </div>
                <div class="col-md-3">
                    <label for="rOcc" class="form-label small fw-semibold">Số người tối đa</label>
                    <input type="number" id="rOcc" name="max_occupants" class="form-control form-control-sm" value="2" min="1" max="10" required>
                </div>
                <div class="col-md-3">
                    <label for="rElec" class="form-label small fw-semibold">Giá điện (đ/kWh)</label>
                    <input type="number" id="rElec" name="electric_price" class="form-control form-control-sm" value="3500" min="0" required>
                </div>
                <div class="col-md-3">
                    <label for="rWaterType" class="form-label small fw-semibold">Cách tính nước</label>
                    <select id="rWaterType" name="water_calc_type" class="form-select form-select-sm">
                        <option value="theo_khoi">Theo khối (m³)</option>
                        <option value="theo_nguoi">Theo đầu người</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="rWater" class="form-label small fw-semibold">Giá nước (đ)</label>
                    <input type="number" id="rWater" name="water_price" class="form-control form-control-sm" value="15000" min="0" required>
                </div>
                <div class="col-md-3">
                    <label for="rSvc" class="form-label small fw-semibold">Phí dịch vụ (đ/tháng)</label>
                    <input type="number" id="rSvc" name="service_fee" class="form-control form-control-sm" value="100000" min="0" required>
                </div>
                <div class="col-md-6">
                    <label for="rDesc" class="form-label small fw-semibold">Mô tả</label>
                    <input type="text" id="rDesc" name="description" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label for="rImg" class="form-label small fw-semibold">Ảnh phòng (JPG/PNG/WEBP ≤ 5MB)</label>
                    <input type="file" id="rImg" name="image" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-12">
                    <span class="small fw-semibold d-block mb-1">Tiện ích phòng (N–N):</span>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($utilities as $u)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="utilities[]" value="{{ $u->id }}" id="new-u-{{ $u->id }}">
                                <label class="form-check-label small" for="new-u-{{ $u->id }}">{{ $u->icon }} {{ $u->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm">Thêm phòng mới</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    @foreach($rooms as $room)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h5 fw-bold mb-0">{{ $room->room_name }}</h3>
                        <div>
                            @if(!$room->is_approved)
                                <span class="badge bg-secondary">Chờ Admin duyệt</span>
                            @endif
                            @if($room->status === 'trong')
                                <span class="badge bg-success">Trống</span>
                            @elseif($room->status === 'da_thue')
                                <span class="badge bg-warning text-dark">Đã thuê</span>
                            @else
                                <span class="badge bg-secondary">Bảo trì</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-danger fw-bold mb-1">{{ \App\Support\VietnameseHelper::money($room->price) }}/tháng · {{ $room->area }} m²</div>
                    <p class="small text-muted mb-2">⚡ {{ \App\Support\VietnameseHelper::money($room->electric_price) }}/kWh · 💧 {{ \App\Support\VietnameseHelper::money($room->water_price) }}/{{ $room->water_calc_type === 'theo_nguoi' ? 'người' : 'm³' }} · 🛠️ {{ \App\Support\VietnameseHelper::money($room->service_fee) }}</p>

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach($room->utilities as $u)
                            <span class="badge bg-light text-dark border">{{ $u->icon }} {{ $u->name }}</span>
                        @endforeach
                    </div>

                    @if($room->activeContract)
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            👤 Đang thuê: <strong>{{ $room->activeContract->student->fullname }}</strong> ({{ $room->activeContract->student->phone }})<br>
                            Từ {{ $room->activeContract->start_date->format('d/m/Y') }} · Cọc {{ \App\Support\VietnameseHelper::money($room->activeContract->deposit) }}
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        @if($room->status === 'trong')
                            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#contract-{{ $room->id }}">📝 Tạo Hợp đồng</button>
                        @elseif($room->activeContract)
                            <a href="{{ route('contracts.show', $room->activeContract->id) }}" target="_blank" class="btn btn-primary btn-sm">🖨️ In Hợp đồng</a>
                            <form method="POST" action="{{ route('manager.contracts.end', $room->activeContract->id) }}" data-confirm="Xác nhận thanh lý hợp đồng và trả phòng về Trống?">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">Thanh lý HĐ</button>
                            </form>
                        @endif

                        <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $room->id }}">✏️ Sửa</button>

                        @if(!$room->activeContract)
                            <form method="POST" action="{{ route('manager.rooms.destroy', $room->id) }}" data-confirm="Bạn chắc chắn muốn xóa phòng {{ $room->room_name }}?">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">🗑️ Xóa</button>
                            </form>
                        @endif
                    </div>

                    @if($room->status === 'trong')
                        <div class="collapse mt-3 border-top pt-3" id="contract-{{ $room->id }}">
                            <h4 class="h6 fw-bold">Lập hợp đồng thuê phòng {{ $room->room_name }}</h4>
                            <form method="POST" action="{{ route('manager.contracts.store', $room->id) }}" class="row g-2">
                                @csrf
                                <div class="col-6">
                                    <label class="form-label small">SĐT Sinh viên</label>
                                    <input type="text" name="student_phone" class="form-control form-control-sm" placeholder="0904444444" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Số CCCD</label>
                                    <input type="text" name="student_cccd" class="form-control form-control-sm">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Ngày bắt đầu</label>
                                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Số tháng</label>
                                    <input type="number" name="months" class="form-control form-control-sm" value="12" min="1" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Tiền cọc (đ)</label>
                                    <input type="number" name="deposit" class="form-control form-control-sm" value="{{ $room->price }}" min="0" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Số người ở</label>
                                    <input type="number" name="num_occupants" class="form-control form-control-sm" value="1" min="1" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Điện ban đầu</label>
                                    <input type="number" name="initial_electric_index" class="form-control form-control-sm" value="0" min="0" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Nước ban đầu</label>
                                    <input type="number" name="initial_water_index" class="form-control form-control-sm" value="0" min="0" required>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-success btn-sm w-100">Lưu Hợp đồng</button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <div class="collapse mt-3 border-top pt-3" id="edit-{{ $room->id }}">
                        <h4 class="h6 fw-bold">Cập nhật phòng {{ $room->room_name }}</h4>
                        <form method="POST" action="{{ route('manager.rooms.update', $room->id) }}" class="row g-2">
                            @csrf
                            <div class="col-4">
                                <label class="form-label small">Tên phòng</label>
                                <input type="text" name="room_name" class="form-control form-control-sm" value="{{ $room->room_name }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Giá thuê</label>
                                <input type="number" name="price" class="form-control form-control-sm" value="{{ $room->price }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Diện tích</label>
                                <input type="number" step="0.5" name="area" class="form-control form-control-sm" value="{{ $room->area }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Số người tối đa</label>
                                <input type="number" name="max_occupants" class="form-control form-control-sm" value="{{ $room->max_occupants }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Giá điện</label>
                                <input type="number" name="electric_price" class="form-control form-control-sm" value="{{ $room->electric_price }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Phí dịch vụ</label>
                                <input type="number" name="service_fee" class="form-control form-control-sm" value="{{ $room->service_fee }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Tính nước</label>
                                <select name="water_calc_type" class="form-select form-select-sm">
                                    <option value="theo_khoi" {{ $room->water_calc_type === 'theo_khoi' ? 'selected' : '' }}>Theo khối</option>
                                    <option value="theo_nguoi" {{ $room->water_calc_type === 'theo_nguoi' ? 'selected' : '' }}>Theo người</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Giá nước</label>
                                <input type="number" name="water_price" class="form-control form-control-sm" value="{{ $room->water_price }}" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small">Trạng thái</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="trong" {{ $room->status === 'trong' ? 'selected' : '' }}>Trống</option>
                                    <option value="da_thue" {{ $room->status === 'da_thue' ? 'selected' : '' }}>Đã thuê</option>
                                    <option value="bao_tri" {{ $room->status === 'bao_tri' ? 'selected' : '' }}>Bảo trì</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small">Mô tả</label>
                                <input type="text" name="description" class="form-control form-control-sm" value="{{ $room->description }}">
                            </div>
                            <div class="col-12 d-flex flex-wrap gap-2">
                                @php $roomUtilIds = $room->utilities->pluck('id')->all(); @endphp
                                @foreach($utilities as $u)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="utilities[]" value="{{ $u->id }}" id="eu-{{ $room->id }}-{{ $u->id }}" {{ in_array($u->id, $roomUtilIds, true) ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="eu-{{ $room->id }}-{{ $u->id }}">{{ $u->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-sm w-100">Lưu thay đổi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
