<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn T{{ $invoice->thang }}/{{ $invoice->nam }} - {{ $invoice->room->room_name }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="print-body py-4 px-2">
    @php
        $backUrl = auth()->user()->role === 'sinh_vien'
            ? route('student.dashboard')
            : route('manager.invoices', ['motel_id' => $invoice->khu_tro_id, 'month' => $invoice->thang, 'year' => $invoice->nam]);
        $rep = $invoice->motel->manager ?? $invoice->motel->landlord;
    @endphp
    <div class="container mb-3 d-flex justify-content-between no-print">
        <a href="{{ $backUrl }}" class="btn btn-light btn-sm">← Quay lại</a>
        <button type="button" class="btn btn-success btn-sm js-print-btn">🖨️ In / Lưu PDF Hóa đơn</button>
    </div>

    <div class="print-sheet">
        <div class="text-center mb-4">
            <div class="fw-bold fs-5">{{ $invoice->motel->name }}</div>
            <div>Địa chỉ: {{ $invoice->motel->address }}, {{ $invoice->motel->area->name }}</div>
            <h1 class="h4 fw-bold mt-3 mb-1">PHIẾU BÁO TIỀN PHÒNG &amp; ĐIỆN NƯỚC</h1>
            <div>Kỳ thanh toán: <strong>Tháng {{ $invoice->thang }} / {{ $invoice->nam }}</strong> · Mã: #INV-{{ str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT) }}</div>
        </div>

        <p>
            <strong>Phòng thuê:</strong> {{ $invoice->room->room_name }}<br>
            <strong>Sinh viên:</strong> {{ $invoice->student->fullname }} ({{ $invoice->student->phone }})<br>
            <strong>Trạng thái:</strong> {{ $invoice->status === 'da_thu' ? 'ĐÃ THU TIỀN (' . ($invoice->paid_at?->format('d/m/Y') ?? '') . ')' : 'CHƯA THU TIỀN' }}
        </p>

        <table class="table table-bordered border-dark align-middle mt-3">
            <thead class="table-light">
                <tr>
                    <th>STT</th>
                    <th>Khoản mục</th>
                    <th class="text-end">Số lượng</th>
                    <th class="text-end">Đơn giá</th>
                    <th class="text-end">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $item->description }}</td>
                        <td class="text-end">{{ $item->quantity }}</td>
                        <td class="text-end">{{ \App\Support\VietnameseHelper::money($item->unit_price) }}</td>
                        <td class="text-end fw-semibold">{{ \App\Support\VietnameseHelper::money($item->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center border border-dark bg-light p-3 fw-bold fs-5">
            <span>TỔNG CỘNG PHẢI THANH TOÁN</span>
            <span>{{ \App\Support\VietnameseHelper::money($invoice->total_amount) }}</span>
        </div>

        @if($invoice->note)
            <p class="mt-3"><strong>Ghi chú:</strong> {{ $invoice->note }}</p>
        @endif

        <div class="row text-center mt-5">
            <div class="col-6">
                <strong>NGƯỜI THUÊ PHÒNG</strong>
                <div class="sig-space fw-bold">{{ $invoice->student->fullname }}</div>
            </div>
            <div class="col-6">
                <strong>NGƯỜI LẬP PHIẾU</strong>
                <div class="sig-space fw-bold">{{ $rep->fullname }}</div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
