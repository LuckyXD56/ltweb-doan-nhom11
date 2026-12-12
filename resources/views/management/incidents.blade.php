@extends('layouts.app')

@section('title', 'Quản lý Sự cố & Sửa chữa')

@section('content')
<div class="page-header-warm d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Sự cố &amp; Yêu cầu sửa chữa</h1>
        <p class="text-secondary small mb-0">Cập nhật tiến độ xử lý phản ánh của sinh viên theo khu trọ bạn phụ trách.</p>
    </div>
    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="btn btn-outline-secondary btn-sm">← Quay lại</a>
</div>

<div class="panel-warm p-4">
    @if($incidents->isEmpty())
        <p class="text-secondary mb-0">Chưa có phản ánh sự cố nào.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Phòng / Sinh viên</th>
                        <th>Sự cố &amp; Ảnh</th>
                        <th>Mức độ</th>
                        <th>Trạng thái</th>
                        <th>Cập nhật xử lý</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incidents as $inc)
                        <tr>
                            <td>
                                <strong>{{ $inc->room->room_name }}</strong> · {{ $inc->motel->name }}<br>
                                <small class="text-secondary">{{ $inc->student->fullname }} ({{ $inc->student->phone }})</small>
                            </td>
                            <td>
                                <strong>{{ $inc->title }}</strong>
                                <p class="small text-secondary mb-1">{{ $inc->description }}</p>
                                @if($inc->image_path)
                                    <a href="{{ asset($inc->image_path) }}" target="_blank">
                                        <img src="{{ asset($inc->image_path) }}" class="incident-thumb" alt="Ảnh sự cố">
                                    </a>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill px-2 py-1 {{ $inc->priority === 'khan_cap' ? 'badge-terra' : 'badge-sand' }}">
                                    {{ $inc->priority === 'khan_cap' ? 'Khẩn cấp' : 'Bình thường' }}
                                </span>
                            </td>
                            <td>
                                @if($inc->status === 'hoan_thanh')<span class="badge badge-sage rounded-pill px-2 py-1">Hoàn thành</span>
                                @elseif($inc->status === 'dang_xu_ly')<span class="badge badge-sand rounded-pill px-2 py-1">Đang xử lý</span>
                                @else<span class="badge badge-terra rounded-pill px-2 py-1">Chờ xử lý</span>
                                @endif
                            </td>
                            <td>
                                @if($inc->status === 'hoan_thanh')
                                    <span class="small text-secondary">{{ $inc->manager_note ?: 'Đã hoàn tất' }}</span>
                                @else
                                    <form method="POST" action="{{ route('manager.incidents.update', $inc->id) }}" class="d-flex flex-column gap-1">
                                        @csrf
                                        <input type="text" name="manager_note" class="form-control form-control-sm" value="{{ $inc->manager_note }}" placeholder="Ghi chú xử lý...">
                                        <div class="d-flex gap-1">
                                            <select name="status" class="form-select form-select-sm">
                                                @if($inc->status === 'cho_xu_ly')
                                                    <option value="dang_xu_ly">Đang xử lý</option>
                                                @endif
                                                <option value="hoan_thanh">Hoàn thành</option>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm">Lưu</button>
                                        </div>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
