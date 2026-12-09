<?php

namespace App\Http\Controllers;

use App\Models\DanhGiaKhuTro;
use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\LichXemPhong;
use App\Models\PhongTro;
use App\Models\SuCo;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function dashboard()
    {
        $studentId = Auth::id();

        $invoices = HoaDon::with(['room', 'motel', 'items'])
            ->where('sinh_vien_id', $studentId)
            ->orderByDesc('nam')
            ->orderByDesc('thang')
            ->orderByDesc('id')
            ->get();

        $contracts = HopDong::with(['room.motel.area', 'room.motel.manager', 'room.motel.landlord'])
            ->where('sinh_vien_id', $studentId)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $appointments = LichXemPhong::with(['room.motel'])
            ->where('sinh_vien_id', $studentId)
            ->orderByDesc('appointment_date')
            ->orderByDesc('id')
            ->get();

        $incidents = SuCo::with(['room', 'motel'])
            ->where('sinh_vien_id', $studentId)
            ->orderByDesc('id')
            ->get();

        $reviewedContractIds = DanhGiaKhuTro::where('sinh_vien_id', $studentId)->pluck('hop_dong_id')->all();
        $reviewableContracts = $contracts->filter(fn ($c) => !in_array($c->id, $reviewedContractIds, true));

        $activeContracts = $contracts->where('status', 'active');
        $unpaidInvoices = $invoices->where('status', 'chua_thu');
        $vnpayConfigured = filled(config('services.vnpay.tmn_code')) && filled(config('services.vnpay.hash_secret'));

        return view('student.dashboard', compact(
            'invoices',
            'contracts',
            'activeContracts',
            'appointments',
            'incidents',
            'reviewableContracts',
            'unpaidInvoices',
            'vnpayConfigured'
        ));
    }

    public function bookAppointment(Request $request)
    {
        $validated = $request->validate([
            'phong_tro_id' => ['required', 'integer', 'exists:phong_tro,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'appointment_date.after_or_equal' => 'Ngày hẹn không được ở trong quá khứ.',
            'appointment_time.date_format' => 'Giờ hẹn không đúng định dạng HH:MM.',
        ]);

        $room = PhongTro::with('motel')->findOrFail($validated['phong_tro_id']);
        if ($room->status !== 'trong' || !$room->is_approved || !$room->motel->is_approved) {
            $msg = 'Phòng này hiện không còn trống để đặt lịch xem.';
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        $exists = LichXemPhong::where('phong_tro_id', $room->id)
            ->where('sinh_vien_id', Auth::id())
            ->whereIn('status', ['cho_duyet', 'da_duyet'])
            ->exists();

        if ($exists) {
            $msg = 'Bạn đã có một lịch hẹn đang hiệu lực cho phòng này.';
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        $appointment = LichXemPhong::create([
            'phong_tro_id' => $room->id,
            'sinh_vien_id' => Auth::id(),
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'note' => trim((string) ($validated['note'] ?? '')),
            'status' => 'cho_duyet',
        ]);

        $msg = 'Đặt lịch xem phòng thành công! Vui lòng chờ chủ trọ/quản lý xác nhận.';
        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => $msg, 'data' => $appointment], 201);
        }

        return redirect()->route('student.dashboard')->with('success', $msg);
    }

    public function cancelAppointment(Request $request, int $id)
    {
        $app = LichXemPhong::where('id', $id)->where('sinh_vien_id', Auth::id())->firstOrFail();
        if ($app->status !== 'cho_duyet') {
            $msg = 'Chỉ có thể hủy lịch hẹn đang ở trạng thái Chờ duyệt.';
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        $app->update(['status' => 'huy']);
        $msg = 'Đã hủy lịch hẹn xem phòng.';
        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function storeIncident(Request $request)
    {
        $validated = $request->validate([
            'phong_tro_id' => ['required', 'integer', 'exists:phong_tro,id'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['required', 'in:binh_thuong,khan_cap'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'image.mimes' => 'Ảnh sự cố chỉ hỗ trợ định dạng JPG, PNG hoặc WEBP.',
            'image.max' => 'Ảnh sự cố không được vượt quá 5MB.',
        ]);

        $contract = HopDong::with('room')
            ->where('phong_tro_id', $validated['phong_tro_id'])
            ->where('sinh_vien_id', Auth::id())
            ->where('status', 'active')
            ->first();

        if (!$contract) {
            return back()->with('error', 'Bạn chỉ có thể gửi báo sự cố cho phòng mình đang thuê hợp lệ.');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $stored = $request->file('image')->store('incidents', 'public');
            $imagePath = 'storage/' . $stored;
        }

        SuCo::create([
            'phong_tro_id' => $contract->phong_tro_id,
            'khu_tro_id' => $contract->room->khu_tro_id,
            'sinh_vien_id' => Auth::id(),
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'image_path' => $imagePath,
            'priority' => $validated['priority'],
            'status' => 'cho_xu_ly',
        ]);

        return redirect()->route('student.dashboard')->with('success', 'Đã gửi phản ánh sự cố tới quản lý khu trọ!');
    }

    public function storeReview(Request $request)
    {
        $validated = $request->validate([
            'hop_dong_id' => ['required', 'integer', 'exists:hop_dong,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $contract = HopDong::with('room')
            ->where('id', $validated['hop_dong_id'])
            ->where('sinh_vien_id', Auth::id())
            ->firstOrFail();

        try {
            DanhGiaKhuTro::create([
                'khu_tro_id' => $contract->room->khu_tro_id,
                'hop_dong_id' => $contract->id,
                'sinh_vien_id' => Auth::id(),
                'rating' => $validated['rating'],
                'comment' => trim((string) ($validated['comment'] ?? '')),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', 'Bạn đã đánh giá khu trọ cho hợp đồng này rồi.');
        }

        return redirect()->route('student.dashboard')->with('success', 'Cảm ơn bạn đã gửi đánh giá khu trọ!');
    }
}
