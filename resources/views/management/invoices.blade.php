@extends('layouts.app')

@section('title', 'Hóa đơn điện nước hằng tháng')

@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">⚡💧 Hóa đơn điện nước hằng tháng</h1>
        <p class="text-muted mb-0">Ghi chỉ số điện/nước và lập hóa đơn cho cả khu trọ trong một giao dịch. Hóa đơn đã thu tiền sẽ tự động khóa.</p>
    </div>
    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="btn btn-outline-secondary btn-sm">← Quay lại</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.invoices') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="fMotel" class="form-label small fw-semibold">Khu trọ</label>
                <select id="fMotel" name="motel_id" class="form-select form-select-sm">
                    <option value="0">Tất cả khu trọ được phân quyền</option>
                    @foreach($motels as $m)
                        <option value="{{ $m->id }}" {{ $motelId === $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="fMonth" class="form-label small fw-semibold">Tháng</label>
                <select id="fMonth" name="month" class="form-select form-select-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>Tháng {{ $m }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3">
                <label for="fYear" class="form-label small fw-semibold">Năm</label>
                <input type="number" id="fYear" name="year" class="form-control form-control-sm" value="{{ $year }}" min="2020" max="2100">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Xem kỳ</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 fw-bold mb-3">📝 Ghi chỉ số &amp; Lập hóa đơn hàng loạt kỳ Tháng {{ $month }}/{{ $year }}</h2>
        @if($activeContracts->isEmpty())
            <p class="text-muted mb-0">Không có hợp đồng đang hiệu lực trong khu trọ đã chọn.</p>
        @else
            <form method="POST" action="{{ route('manager.invoices.batch') }}">
                @csrf
                <input type="hidden" name="thang" value="{{ $month }}">
                <input type="hidden" name="nam" value="{{ $year }}">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Phòng / Sinh viên</th>
                                <th>Tiền phòng</th>
                                <th>Điện (Cũ → Mới)</th>
                                <th>Nước (Cũ → Mới)</th>
                                <th>Dịch vụ</th>
                                <th>Phát sinh khác</th>
                                <th>Ghi chú</th>
                                <th>Tạm tính</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeContracts as $idx => $con)
                                @php
                                    $inv = $con->current_invoice;
                                    $locked = $inv && $inv->status === 'da_thu';
                                @endphp
                                <tr class="js-invoice-row"
                                    data-rent="{{ $con->monthly_rent }}"
                                    data-elec-price="{{ $con->electric_price }}"
                                    data-water-price="{{ $con->water_price }}"
                                    data-water-type="{{ $con->water_calc_type }}"
                                    data-occupants="{{ $con->num_occupants }}"
                                    data-service="{{ $con->service_fee }}">
                                    <td>
                                        <strong>{{ $con->room->room_name }}</strong> · {{ $con->room->motel->name }}<br>
                                        <span class="text-muted">{{ $con->student->fullname }}</span>
                                        @if(!$locked)
                                            <input type="hidden" name="rows[{{ $idx }}][hop_dong_id]" value="{{ $con->id }}">
                                        @endif
                                    </td>
                                    <td>{{ \App\Support\VietnameseHelper::money($con->monthly_rent) }}</td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <input type="number" name="rows[{{ $idx }}][electric_old]" class="form-control form-control-sm js-e-old" value="{{ $con->prefill_electric_old }}" min="0" {{ $locked ? 'disabled' : '' }}>
                                            <input type="number" name="rows[{{ $idx }}][electric_new]" class="form-control form-control-sm js-e-new" value="{{ $con->prefill_electric_new }}" min="0" {{ $locked ? 'disabled' : '' }}>
                                        </div>
                                        <div class="text-muted mt-1 js-e-out"></div>
                                    </td>
                                    <td>
                                        @if($con->water_calc_type === 'theo_nguoi')
                                            <span class="badge bg-info text-dark">Theo người ({{ $con->num_occupants }})</span>
                                        @else
                                            <div class="d-flex gap-1">
                                                <input type="number" name="rows[{{ $idx }}][water_old]" class="form-control form-control-sm js-w-old" value="{{ $con->prefill_water_old }}" min="0" {{ $locked ? 'disabled' : '' }}>
                                                <input type="number" name="rows[{{ $idx }}][water_new]" class="form-control form-control-sm js-w-new" value="{{ $con->prefill_water_new }}" min="0" {{ $locked ? 'disabled' : '' }}>
                                            </div>
                                        @endif
                                        <div class="text-muted mt-1 js-w-out"></div>
                                    </td>
                                    <td>{{ \App\Support\VietnameseHelper::money($con->service_fee) }}</td>
                                    <td>
                                        <input type="number" name="rows[{{ $idx }}][other_fee]" class="form-control form-control-sm js-other-fee" value="0" min="0" {{ $locked ? 'disabled' : '' }}>
                                    </td>
                                    <td>
                                        <input type="text" name="rows[{{ $idx }}][note]" class="form-control form-control-sm" value="{{ $inv?->note ?? "Hóa đơn tháng {$month}/{$year}" }}" {{ $locked ? 'disabled' : '' }}>
                                    </td>
                                    <td>
                                        @if($locked)
                                            <span class="badge bg-success">Đã thu (khóa)</span>
                                        @else
                                            <strong class="text-danger js-total-out">{{ \App\Support\VietnameseHelper::money($inv?->total_amount ?? 0) }}</strong>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-success fw-semibold">💾 Lưu &amp; Phát hành hóa đơn kỳ T{{ $month }}/{{ $year }}</button>
            </form>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5 fw-bold mb-3">📋 Lịch sử Hóa đơn ({{ $invoices->total() }})</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead class="table-light">
                    <tr>
                        <th>Kỳ</th>
                        <th>Phòng / Khu trọ</th>
                        <th>Sinh viên</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoices as $inv)
                        <tr>
                            <td><strong>T{{ $inv->thang }}/{{ $inv->nam }}</strong></td>
                            <td><strong>{{ $inv->room->room_name }}</strong><br><span class="text-muted">{{ $inv->motel->name }}</span></td>
                            <td>{{ $inv->student->fullname }}<br><span class="text-muted">{{ $inv->student->phone }}</span></td>
                            <td class="text-danger fw-bold">{{ \App\Support\VietnameseHelper::money($inv->total_amount) }}</td>
                            <td>
                                @if($inv->status === 'da_thu')
                                    <span class="badge bg-success">Đã thu</span><br>
                                    <span class="text-muted">{{ $inv->paid_at?->format('d/m/Y') }}</span>
                                @else
                                    <span class="badge bg-danger">Chưa thu</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    <a href="{{ route('invoices.show', $inv->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">🖨️ In</a>
                                    @if($inv->student->email)
                                        <form method="POST" action="{{ route('manager.invoices.email', $inv->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-secondary btn-sm">✉️ Gửi mail</button>
                                        </form>
                                    @endif
                                    @if($inv->status === 'chua_thu')
                                        <form method="POST" action="{{ route('manager.invoices.collect', $inv->id) }}" data-confirm="Xác nhận đã thu tiền mặt hóa đơn này?">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Xác nhận đã thu</button>
                                        </form>
                                        <form method="POST" action="{{ route('manager.invoices.destroy', $inv->id) }}" data-confirm="Xóa hóa đơn chưa thu này?">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-center">
            {{ $invoices->links() }}
        </div>
    </div>
</div>
@endsection
