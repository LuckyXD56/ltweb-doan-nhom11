<?php

namespace App\Http\Controllers;

use App\Models\HoaDon;
use App\Models\LichXemPhong;
use App\Models\PhongTro;
use App\Support\VietnameseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiController extends Controller
{
    public function rooms(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $khuVucId = (int) $request->query('khu_vuc_id', 0);

        $query = PhongTro::with(['motel.area', 'utilities'])
            ->where('status', 'trong')
            ->where('is_approved', true)
            ->whereHas('motel', fn ($mq) => $mq->where('is_approved', true));

        if ($q !== '') {
            $like = '%' . VietnameseHelper::normalizeSearch($q) . '%';
            $query->where('search_text', 'like', $like);
        }
        if ($khuVucId > 0) {
            $query->whereHas('motel', fn ($mq) => $mq->where('khu_vuc_id', $khuVucId));
        }

        $rooms = $query->orderByDesc('id')->paginate(10);

        return response()->json([
            'status' => 'success',
            'data' => $rooms->items(),
            'meta' => [
                'current_page' => $rooms->currentPage(),
                'last_page' => $rooms->lastPage(),
                'total' => $rooms->total(),
            ],
        ]);
    }

    public function roomShow(int $id)
    {
        $room = PhongTro::with(['motel.area', 'utilities', 'images'])
            ->where('is_approved', true)
            ->find($id);

        if (!$room || !$room->motel->is_approved) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy phòng trọ.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $room]);
    }

    public function storeAppointment(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }
        if (Auth::user()->role !== 'sinh_vien') {
            return response()->json(['status' => 'error', 'message' => 'Chỉ tài khoản Sinh viên mới đặt lịch xem phòng.'], 403);
        }

        $validated = $request->validate([
            'phong_tro_id' => ['required', 'integer', 'exists:phong_tro,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $room = PhongTro::with('motel')->findOrFail($validated['phong_tro_id']);
        if ($room->status !== 'trong' || !$room->is_approved) {
            return response()->json(['status' => 'error', 'message' => 'Phòng hiện không trống.'], 409);
        }

        $dup = LichXemPhong::where('phong_tro_id', $room->id)
            ->where('sinh_vien_id', Auth::id())
            ->whereIn('status', ['cho_duyet', 'da_duyet'])
            ->exists();
        if ($dup) {
            return response()->json(['status' => 'error', 'message' => 'Bạn đã đặt lịch hẹn cho phòng này rồi.'], 409);
        }

        $app = LichXemPhong::create([
            'phong_tro_id' => $room->id,
            'sinh_vien_id' => Auth::id(),
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'note' => trim((string) ($validated['note'] ?? '')),
            'status' => 'cho_duyet',
        ]);

        return response()->json(['status' => 'success', 'message' => 'Đặt lịch thành công!', 'data' => $app], 201);
    }

    public function collectInvoice(int $id)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }
        $user = Auth::user();
        if (!in_array($user->role, ['quan_ly', 'chu_tro', 'admin'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        $invoice = HoaDon::with('motel')->find($id);
        if (!$invoice) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy hóa đơn.'], 404);
        }
        if (!$invoice->motel->isAccessibleBy($user)) {
            return response()->json(['status' => 'error', 'message' => 'Bạn không có quyền trên khu trọ này.'], 403);
        }

        $updated = HoaDon::where('id', $invoice->id)
            ->where('status', 'chua_thu')
            ->update([
                'status' => 'da_thu',
                'paid_at' => now(),
                'payment_method' => 'tien_mat',
            ]);

        if ($updated === 0) {
            return response()->json(['status' => 'error', 'message' => 'Hóa đơn đã được thu trước đó.'], 409);
        }

        return response()->json(['status' => 'success', 'message' => 'Đã xác nhận thu tiền hóa đơn.', 'data' => $invoice->fresh()]);
    }
}
