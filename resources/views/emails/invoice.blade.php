<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Thông báo hóa đơn tiền trọ</title></head>
<body>
    <h2>Thông báo tiền phòng tháng {{ $invoice->thang }}/{{ $invoice->nam }}</h2>
    <p>Xin chào <strong>{{ $invoice->student->fullname }}</strong>,</p>
    <p>Khu trọ <strong>{{ $invoice->motel->name }}</strong> — Phòng <strong>{{ $invoice->room->room_name }}</strong> xin gửi chi tiết hóa đơn kỳ T{{ $invoice->thang }}/{{ $invoice->nam }}:</p>
    <ul>
        @foreach($invoice->items as $item)
            <li>{{ $item->description }}: <strong>{{ \App\Support\VietnameseHelper::money($item->amount) }}</strong></li>
        @endforeach
    </ul>
    <p><strong>Tổng cộng: {{ \App\Support\VietnameseHelper::money($invoice->total_amount) }}</strong></p>
    <p>Vui lòng xem chi tiết và thanh toán tại cổng sinh viên: <a href="{{ route('invoices.show', $invoice->id) }}">Xem hóa đơn</a></p>
</body>
</html>
