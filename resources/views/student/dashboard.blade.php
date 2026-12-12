@extends('layouts.app')

@section('title', 'Phòng & Hóa đơn của tôi')

@section('content')
<div class="page-header-warm d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Không gian Sinh viên</h1>
        <p class="text-secondary small mb-0">Theo dõi hóa đơn điện nước hằng tháng, hợp đồng thuê phòng, lịch hẹn và phản ánh sự cố.</p>
    </div>
    <a href="{{ route('home') }}" class="btn btn-primary btn-sm">Tìm phòng trọ khác</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="kpi-tile">
            <div class="text-secondary small fw-semibold mb-1">Hợp đồng đang thuê</div>
            <div class="fs-4 fw-bold">{{ $activeContracts->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile {{ $unpaidInvoices->count() > 0 ? 'kpi-danger' : 'kpi-success' }}">
            <div class="text-secondary small fw-semibold mb-1">Hóa đơn chưa thu</div>
            <div class="fs-4 fw-bold">{{ $unpaidInvoices->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile kpi-warn">
            <div class="text-secondary small fw-semibold mb-1">Tổng tiền chưa thanh toán</div>
            <div class="fs-5 fw-bold room-price-text">{{ \App\Support\VietnameseHelper::money($unpaidInvoices->sum('total_amount')) }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kpi-tile">
            <div class="text-secondary small fw-semibold mb-1">Phản ánh sự cố</div>
            <div class="fs-4 fw-bold">{{ $incidents->count() }}</div>
        </div>
    </div>
</div>

<div class="panel-warm overflow-hidden">
    <div class="px-3 pt-2 bg-white">
        <ul class="nav nav-tabs nav-tabs-warm" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#sv-invoices" type="button">Hóa đơn ({{ $invoices->count() }})</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#sv-contracts" type="button">Hợp đồng ({{ $contracts->count() }})</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#sv-appointments" type="button">Lịch hẹn ({{ $appointments->count() }})</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#sv-incidents" type="button">Báo sự cố ({{ $incidents->count() }})</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#sv-reviews" type="button">Đánh giá khu trọ</button></li>
        </ul>
    </div>
    <div class="p-4 tab-content">
        <div class="tab-pane fade show active" id="sv-invoices">
            @if($invoices->isEmpty())
                <p class="text-secondary mb-0">Bạn chưa có hóa đơn điện nước nào.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kỳ</th>
                                <th>Phòng / Khu trọ</th>
                                <th>Chi tiết khoản thu</th>
                                <th>Tổng cộng</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $inv)
                                <tr>
                                    <td><strong>T{{ $inv->thang }}/{{ $inv->nam }}</strong></td>
                                    <td><strong>{{ $inv->room->room_name }}</strong><br><small class="text-secondary">{{ $inv->motel->name }}</small></td>
                                    <td>
                                        <ul class="list-unstyled small mb-0">
                                            @foreach($inv->items as $item)
                                                <li>{{ $item->description }}: <strong>{{ \App\Support\VietnameseHelper::money($item->amount) }}</strong></li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="room-price-text">{{ \App\Support\VietnameseHelper::money($inv->total_amount) }}</td>
                                    <td>
                                        @if($inv->status === 'da_thu')
                                            <span class="badge badge-sage rounded-pill px-2 py-1">Đã thanh toán</span>
                                        @else
                                            <span class="badge badge-terra rounded-pill px-2 py-1">Chưa thu</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <a href="{{ route('invoices.show', $inv->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">Xem / In</a>
                                            @if($inv->status === 'chua_thu' && $vnpayConfigured)
                                                <form method="POST" action="{{ route('vnpay.create', $inv->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-accent btn-sm">Thanh toán VNPay</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="tab-pane fade" id="sv-contracts">
            @if($contracts->isEmpty())
                <p class="text-secondary mb-0">Chưa có hợp đồng thuê phòng nào.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Phòng / Khu trọ</th>
                                <th>Thời hạn</th>
                                <th>Giá thuê</th>
                                <th>Tiền cọc</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($contracts as $con)
                                <tr>
                                    <td><strong>{{ $con->room->room_name }}</strong> — {{ $con->room->motel->name }}</td>
                                    <td>{{ $con->start_date->format('d/m/Y') }} → {{ $con->end_date?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{{ \App\Support\VietnameseHelper::money($con->monthly_rent) }}</td>
                                    <td>{{ \App\Support\VietnameseHelper::money($con->deposit) }}</td>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1 {{ $con->status === 'active' ? 'badge-sage' : 'badge-sand' }}">
                                            {{ $con->status === 'active' ? 'Đang hiệu lực' : 'Đã kết thúc' }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('contracts.show', $con->id) }}" target="_blank" class="btn btn-primary btn-sm">Xem hợp đồng</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="tab-pane fade" id="sv-appointments">
            @if($appointments->isEmpty())
                <p class="text-secondary mb-0">Bạn chưa đặt lịch hẹn xem phòng nào.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Phòng / Khu trọ</th>
                                <th>Ngày &amp; Giờ</th>
                                <th>Ghi chú</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($appointments as $a)
                                <tr>
                                    <td><a href="{{ route('rooms.show', $a->phong_tro_id) }}" class="fw-bold text-decoration-none">{{ $a->room->room_name }}</a> — {{ $a->room->motel->name }}</td>
                                    <td>{{ $a->appointment_date->format('d/m/Y') }} {{ $a->appointment_time }}</td>
                                    <td>{{ $a->note ?: '—' }}</td>
                                    <td>
                                        @if($a->status === 'cho_duyet')<span class="badge badge-sand rounded-pill px-2 py-1">Chờ duyệt</span>
                                        @elseif($a->status === 'da_duyet')<span class="badge badge-sage rounded-pill px-2 py-1">Đã duyệt</span>
                                        @elseif($a->status === 'hoan_thanh')<span class="badge badge-sage rounded-pill px-2 py-1">Đã xem</span>
                                        @else<span class="badge badge-terra rounded-pill px-2 py-1">Đã hủy</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($a->status === 'cho_duyet')
                                            <form method="POST" action="{{ route('student.appointments.cancel', $a->id) }}" data-confirm="Bạn chắc chắn muốn hủy lịch hẹn này?">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Hủy lịch</button>
                                            </form>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="tab-pane fade" id="sv-incidents">
            <div class="row g-4">
                <div class="col-lg-5">
                    <h2 class="h6 fw-bold mb-3">Gửi báo sự cố kèm ảnh</h2>
                    @if($activeContracts->isEmpty())
                        <div class="panel-soft-sand p-3 small text-secondary mb-0">Bạn cần có hợp đồng đang thuê để gửi yêu cầu sửa chữa.</div>
                    @else
                        <form method="POST" action="{{ route('student.incidents.store') }}" enctype="multipart/form-data" class="needs-validation" novalidate>
                            @csrf
                            <div class="mb-2">
                                <label for="incRoom" class="form-label small fw-semibold">Phòng đang thuê</label>
                                <select id="incRoom" name="phong_tro_id" class="form-select form-select-sm" required>
                                    <option value="">-- Chọn phòng đang thuê --</option>
                                    @foreach($activeContracts as $ac)
                                        <option value="{{ $ac->phong_tro_id }}">{{ $ac->room->room_name }} — {{ $ac->room->motel->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="incPriority" class="form-label small fw-semibold">Mức độ ưu tiên</label>
                                <select id="incPriority" name="priority" class="form-select form-select-sm">
                                    <option value="binh_thuong">Bình thường</option>
                                    <option value="khan_cap">Khẩn cấp (mất điện, vỡ ống nước...)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="incTitle" class="form-label small fw-semibold">Tiêu đề sự cố</label>
                                <input type="text" id="incTitle" name="title" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label for="incDesc" class="form-label small fw-semibold">Mô tả chi tiết</label>
                                <textarea id="incDesc" name="description" class="form-control form-control-sm" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="incImg" class="form-label small fw-semibold">Ảnh minh họa (JPG/PNG/WEBP ≤ 5MB)</label>
                                <input type="file" id="incImg" name="image" class="form-control form-control-sm" accept="image/*">
                            </div>
                            <button type="submit" class="btn btn-accent btn-sm w-100">Gửi báo sự cố</button>
                        </form>
                    @endif
                </div>
                <div class="col-lg-7">
                    <h2 class="h6 fw-bold mb-3">Lịch sử phản ánh của bạn</h2>
                    @forelse($incidents as $inc)
                        <div class="panel-soft-sand p-3 mb-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <strong>{{ $inc->title }}</strong>
                                    <span class="badge rounded-pill px-2 py-1 ms-1 {{ $inc->priority === 'khan_cap' ? 'badge-terra' : 'badge-sand' }}">
                                        {{ $inc->priority === 'khan_cap' ? 'Khẩn cấp' : 'Bình thường' }}
                                    </span>
                                    <div class="small text-secondary">{{ $inc->room->room_name }} · {{ $inc->motel->name }}</div>
                                </div>
                                @if($inc->status === 'hoan_thanh')<span class="badge badge-sage rounded-pill px-2 py-1">Hoàn thành</span>
                                @elseif($inc->status === 'dang_xu_ly')<span class="badge badge-sand rounded-pill px-2 py-1">Đang xử lý</span>
                                @else<span class="badge badge-terra rounded-pill px-2 py-1">Chờ xử lý</span>
                                @endif
                            </div>
                            <p class="small mb-1 mt-2">{{ $inc->description }}</p>
                            @if($inc->image_path)
                                <a href="{{ asset($inc->image_path) }}" target="_blank">
                                    <img src="{{ asset($inc->image_path) }}" class="incident-thumb mt-1" alt="Ảnh sự cố">
                                </a>
                            @endif
                            @if($inc->manager_note)
                                <div class="small fw-semibold mt-2">Phản hồi từ quản lý: {{ $inc->manager_note }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="text-secondary small">Chưa có phản ánh sự cố nào.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="sv-reviews">
            <h2 class="h6 fw-bold mb-3">Đánh giá khu trọ từ hợp đồng thuê của bạn</h2>
            @if($reviewableContracts->isEmpty())
                <p class="text-secondary small mb-0">Bạn đã đánh giá tất cả khu trọ đã thuê hoặc chưa có hợp đồng nào.</p>
            @else
                <form method="POST" action="{{ route('student.reviews.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-5">
                        <label for="revCon" class="form-label small fw-semibold">Chọn hợp đồng khu trọ</label>
                        <select id="revCon" name="hop_dong_id" class="form-select form-select-sm" required>
                            <option value="">-- Chọn hợp đồng khu trọ --</option>
                            @foreach($reviewableContracts as $rc)
                                <option value="{{ $rc->id }}">{{ $rc->room->motel->name }} (Phòng {{ $rc->room->room_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="revStar" class="form-label small fw-semibold">Số sao</label>
                        <select id="revStar" name="rating" class="form-select form-select-sm">
                            <option value="5">5 điểm - Rất tốt</option>
                            <option value="4">4 điểm - Tốt</option>
                            <option value="3">3 điểm - Bình thường</option>
                            <option value="2">2 điểm - Kém</option>
                            <option value="1">1 điểm - Rất kém</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label for="revComment" class="form-label small fw-semibold">Nhận xét</label>
                        <textarea id="revComment" name="comment" class="form-control form-control-sm" rows="2" placeholder="Chia sẻ trải nghiệm về an ninh, điện nước, quản lý..."></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm">Gửi đánh giá</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
