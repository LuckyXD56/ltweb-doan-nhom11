@extends('layouts.app')

@section('title', 'Quản lý Lịch hẹn xem phòng')

@section('content')
<div class="page-header-warm d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Lịch hẹn xem phòng</h1>
        <p class="text-secondary small mb-0">Chỉ hiển thị lịch hẹn thuộc khu trọ trong phạm vi quyền của bạn.</p>
    </div>
    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="btn btn-outline-secondary btn-sm">← Quay lại</a>
</div>

<div class="panel-warm p-4">
    @if($appointments->isEmpty())
        <p class="text-secondary mb-0">Chưa có lịch hẹn nào.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Sinh viên</th>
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
                            <td><strong>{{ $a->student->fullname }}</strong><br><small class="text-secondary">{{ $a->student->phone }}</small></td>
                            <td><strong>{{ $a->room->room_name }}</strong> — {{ $a->room->motel->name }}</td>
                            <td>{{ $a->appointment_date->format('d/m/Y') }} {{ $a->appointment_time }}</td>
                            <td>{{ $a->note ?: '—' }}</td>
                            <td>
                                @if($a->status === 'cho_duyet')<span class="badge badge-sand rounded-pill px-2 py-1">Chờ duyệt</span>
                                @elseif($a->status === 'da_duyet')<span class="badge badge-sage rounded-pill px-2 py-1">Đã duyệt</span>
                                @elseif($a->status === 'hoan_thanh')<span class="badge badge-sage rounded-pill px-2 py-1">Hoàn thành</span>
                                @else<span class="badge badge-terra rounded-pill px-2 py-1">Đã hủy</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    @if($a->status === 'cho_duyet')
                                        <form method="POST" action="{{ route('manager.appointments.update', $a->id) }}" class="js-ajax-appointment-form" data-confirm="Duyệt lịch hẹn này?">
                                            @csrf
                                            <input type="hidden" name="status" value="da_duyet">
                                            <button type="submit" class="btn btn-success btn-sm">Duyệt</button>
                                        </form>
                                        <form method="POST" action="{{ route('manager.appointments.update', $a->id) }}" class="js-ajax-appointment-form" data-confirm="Hủy lịch hẹn này?">
                                            @csrf
                                            <input type="hidden" name="status" value="huy">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hủy</button>
                                        </form>
                                    @elseif($a->status === 'da_duyet')
                                        <form method="POST" action="{{ route('manager.appointments.update', $a->id) }}" class="js-ajax-appointment-form" data-confirm="Đánh dấu đã xem phòng?">
                                            @csrf
                                            <input type="hidden" name="status" value="hoan_thanh">
                                            <button type="submit" class="btn btn-primary btn-sm">Đã xem</button>
                                        </form>
                                    @else
                                        <span class="text-secondary small">Đã xử lý</span>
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
@endsection
