<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hợp Đồng Thuê Phòng - {{ $contract->room->room_name }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="print-body py-4 px-2">
    @php
        $backUrl = auth()->user()->role === 'sinh_vien'
            ? route('student.dashboard')
            : route('manager.rooms', $contract->room->khu_tro_id);
        $rep = $contract->room->motel->manager ?? $contract->room->motel->landlord;
    @endphp
    <div class="container mb-3 d-flex justify-content-between no-print">
        <a href="{{ $backUrl }}" class="btn btn-light btn-sm">← Quay lại</a>
        <button type="button" class="btn btn-success btn-sm js-print-btn">🖨️ In / Lưu PDF Hợp đồng</button>
    </div>

    <div class="print-sheet">
        <div class="text-center mb-4">
            <div class="fw-bold">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="fw-bold text-decoration-underline">Độc lập – Tự do – Hạnh phúc</div>
            <h1 class="h4 fw-bold mt-3 mb-1">HỢP ĐỒNG THUÊ PHÒNG TRỌ</h1>
            <div>Số hợp đồng: <strong>HĐ-{{ str_pad((string) $contract->id, 4, '0', STR_PAD_LEFT) }}</strong></div>
        </div>

        <p><em>Hôm nay, ngày {{ date('d') }} tháng {{ date('m') }} năm {{ date('Y') }}; tại địa chỉ: {{ $contract->room->motel->address }}, {{ $contract->room->motel->area->name }}.</em></p>

        <p><strong>1. Đại diện bên cho thuê phòng trọ (Bên A):</strong><br>
        Ông/Bà: <strong>{{ $rep->fullname }}</strong> · SĐT: {{ $rep->phone }}<br>
        Khu trọ: <strong>{{ $contract->room->motel->name }}</strong></p>

        <p><strong>2. Bên thuê phòng trọ (Bên B):</strong><br>
        Ông/Bà: <strong>{{ $contract->student->fullname }}</strong> · SĐT: {{ $contract->student->phone }}<br>
        Số CCCD/CMND: {{ $contract->student_cccd ?: '........................................' }}</p>

        <p>Hai bên thống nhất ký kết hợp đồng thuê phòng <strong>{{ $contract->room->room_name }}</strong> với các điều khoản:</p>
        <ul>
            <li>Giá thuê phòng: <strong>{{ \App\Support\VietnameseHelper::money($contract->monthly_rent) }} / tháng</strong> (Số người ở: {{ $contract->num_occupants }} người).</li>
            <li>Tiền điện: <strong>{{ \App\Support\VietnameseHelper::money($contract->electric_price) }} / kWh</strong> (Chỉ số ban đầu: {{ $contract->initial_electric_index }} kWh).</li>
            <li>Tiền nước: <strong>{{ \App\Support\VietnameseHelper::money($contract->water_price) }} / {{ $contract->water_calc_type === 'theo_nguoi' ? 'người/tháng' : 'm³' }}</strong>.</li>
            <li>Phí dịch vụ: <strong>{{ \App\Support\VietnameseHelper::money($contract->service_fee) }} / tháng</strong>.</li>
            <li>Tiền đặt cọc: <strong>{{ \App\Support\VietnameseHelper::money($contract->deposit) }}</strong>.</li>
            <li>Thời hạn: Từ <strong>{{ $contract->start_date->format('d/m/Y') }}</strong> đến <strong>{{ $contract->end_date?->format('d/m/Y') ?? '—' }}</strong>.</li>
        </ul>

        <div class="row text-center mt-5">
            <div class="col-6">
                <strong>ĐẠI DIỆN BÊN B (NGƯỜI THUÊ)</strong>
                <div class="sig-space fw-bold">{{ $contract->student->fullname }}</div>
            </div>
            <div class="col-6">
                <strong>ĐẠI DIỆN BÊN A (CHO THUÊ)</strong>
                <div class="sig-space fw-bold">{{ $rep->fullname }}</div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
