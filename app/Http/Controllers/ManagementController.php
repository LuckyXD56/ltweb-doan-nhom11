<?php

namespace App\Http\Controllers;

use App\Models\AnhPhong;
use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\KhuTro;
use App\Models\KhuVuc;
use App\Models\LichXemPhong;
use App\Models\PhongTro;
use App\Models\SuCo;
use App\Models\TienIch;
use App\Models\User;
use App\Support\VietnameseHelper;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManagementController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $fromDate = $request->query('from_date', now()->subMonths(5)->startOfMonth()->toDateString());
        $toDate = $request->query('to_date', now()->endOfMonth()->toDateString());

        $motels = KhuTro::with(['area', 'manager'])
            ->accessibleBy($user)
            ->withCount([
                'rooms as total_rooms',
                'rooms as vacant_rooms' => fn ($q) => $q->where('status', 'trong'),
                'rooms as rented_rooms' => fn ($q) => $q->where('status', 'da_thue'),
            ])
            ->orderByDesc('id')
            ->get();

        $motelIds = $motels->pluck('id')->all();

        $invQuery = HoaDon::whereIn('khu_tro_id', empty($motelIds) ? [-1] : $motelIds);
        $paidRevenue = (int) (clone $invQuery)->where('status', 'da_thu')->sum('total_amount');
        $unpaidRevenue = (int) (clone $invQuery)->where('status', 'chua_thu')->sum('total_amount');

        $pendingAppointments = LichXemPhong::whereHas('room', fn ($q) => $q->whereIn('khu_tro_id', empty($motelIds) ? [-1] : $motelIds))
            ->where('status', 'cho_duyet')->count();

        $openIncidents = SuCo::whereIn('khu_tro_id', empty($motelIds) ? [-1] : $motelIds)
            ->whereIn('status', ['cho_xu_ly', 'dang_xu_ly'])->count();

        // Thống kê doanh thu GROUP BY tháng/năm lọc theo khoảng ngày (Mục 3 dòng 9)
        $fromYm = (int) date('Y', strtotime($fromDate)) * 100 + (int) date('n', strtotime($fromDate));
        $toYm = (int) date('Y', strtotime($toDate)) * 100 + (int) date('n', strtotime($toDate));

        $monthlyRows = HoaDon::selectRaw("nam, thang, SUM(CASE WHEN status = 'da_thu' THEN total_amount ELSE 0 END) as paid_sum, SUM(CASE WHEN status = 'chua_thu' THEN total_amount ELSE 0 END) as unpaid_sum")
            ->whereIn('khu_tro_id', empty($motelIds) ? [-1] : $motelIds)
            ->whereRaw('(nam * 100 + thang) BETWEEN ? AND ?', [$fromYm, $toYm])
            ->groupBy('nam', 'thang')
            ->orderBy('nam')
            ->orderBy('thang')
            ->get();

        $chartData = [
            'labels' => $monthlyRows->map(fn ($r) => "T{$r->thang}/{$r->nam}")->values(),
            'paid' => $monthlyRows->map(fn ($r) => (int) $r->paid_sum)->values(),
            'unpaid' => $monthlyRows->map(fn ($r) => (int) $r->unpaid_sum)->values(),
        ];

        $managers = $user->role === 'chu_tro'
            ? User::where('landlord_id', $user->id)->where('role', 'quan_ly')->withCount('managedMotels')->orderByDesc('id')->get()
            : collect();

        $areas = KhuVuc::orderBy('name')->get();

        return view('management.dashboard', compact(
            'user',
            'motels',
            'managers',
            'areas',
            'paidRevenue',
            'unpaidRevenue',
            'pendingAppointments',
            'openIncidents',
            'chartData',
            'fromDate',
            'toDate'
        ));
    }

    public function storeManager(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'chu_tro') {
            abort(403);
        }

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9]{9,15}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'role' => 'quan_ly',
            'fullname' => trim($validated['fullname']),
            'phone' => trim($validated['phone']),
            'password' => $validated['password'],
            'landlord_id' => $user->id,
            'is_approved' => true,
            'is_active' => true,
        ]);

        return back()->with('success', 'Đã tạo tài khoản Quản lý khu trọ thành công!');
    }

    public function toggleManager(int $id)
    {
        $user = Auth::user();
        $mgr = User::where('id', $id)->where('role', 'quan_ly')->where('landlord_id', $user->id)->firstOrFail();
        $mgr->update(['is_active' => !$mgr->is_active]);

        return back()->with('success', $mgr->is_active ? 'Đã mở khóa quản lý.' : 'Đã khóa tài khoản quản lý.');
    }

    public function storeMotel(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'khu_vuc_id' => ['required', 'integer', 'exists:khu_vuc,id'],
            'quan_ly_id' => ['nullable', 'integer', 'exists:users,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $landlordId = $user->role === 'quan_ly' ? ($user->landlord_id ?: $user->id) : $user->id;
        $managerId = $user->role === 'quan_ly' ? $user->id : ($validated['quan_ly_id'] ?: null);

        if ($user->role === 'chu_tro' && $managerId) {
            $validMgr = User::where('id', $managerId)
                ->where('role', 'quan_ly')
                ->where('landlord_id', $user->id)
                ->where('is_active', true)
                ->exists();
            if (!$validMgr) {
                return back()->with('error', 'Tài khoản quản lý được chọn không hợp lệ.');
            }
        }

        $area = KhuVuc::findOrFail($validated['khu_vuc_id']);
        $lat = (float) ($validated['latitude'] ?? config('services.school.lat', 16.0609));
        $lng = (float) ($validated['longitude'] ?? config('services.school.lng', 108.1583));
        $dist = VietnameseHelper::haversineKm(
            (float) config('services.school.lat', 16.0609),
            (float) config('services.school.lng', 108.1583),
            $lat,
            $lng
        );

        KhuTro::create([
            'chu_tro_id' => $landlordId,
            'quan_ly_id' => $managerId,
            'khu_vuc_id' => $area->id,
            'name' => trim($validated['name']),
            'address' => trim($validated['address']),
            'search_text' => VietnameseHelper::normalizeSearch($validated['name'] . ' ' . $validated['address'] . ' ' . $area->name),
            'latitude' => $lat,
            'longitude' => $lng,
            'distance_to_school_km' => $dist,
            'description' => trim((string) ($validated['description'] ?? '')),
            'is_approved' => true,
        ]);

        return back()->with('success', 'Đã thêm khu trọ mới!');
    }

    public function assignManager(Request $request, int $motelId)
    {
        $user = Auth::user();
        $motel = KhuTro::accessibleBy($user)->findOrFail($motelId);
        if ($user->role !== 'chu_tro' && $user->role !== 'admin') {
            abort(403);
        }

        $managerId = $request->input('quan_ly_id') ? (int) $request->input('quan_ly_id') : null;
        if ($managerId) {
            $validMgr = User::where('id', $managerId)
                ->where('role', 'quan_ly')
                ->where('landlord_id', $motel->chu_tro_id)
                ->where('is_active', true)
                ->exists();
            if (!$validMgr) {
                return back()->with('error', 'Quản lý không thuộc quyền hoặc đang bị khóa.');
            }
        }

        $motel->update(['quan_ly_id' => $managerId]);

        return back()->with('success', "Đã cập nhật quản lý cho {$motel->name}!");
    }

    public function rooms(int $motelId)
    {
        $user = Auth::user();
        $motel = KhuTro::with('area')->findOrFail($motelId);
        if (!$motel->isAccessibleBy($user)) {
            abort(403, 'Bạn không có quyền quản lý khu trọ này.');
        }

        $rooms = PhongTro::with(['utilities', 'activeContract.student', 'primaryImage'])
            ->where('khu_tro_id', $motel->id)
            ->orderBy('room_name')
            ->get();

        $utilities = TienIch::orderBy('name')->get();

        return view('management.rooms', compact('motel', 'rooms', 'utilities'));
    }

    public function storeRoom(Request $request, int $motelId)
    {
        $motel = KhuTro::findOrFail($motelId);
        if (!$motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        $validated = $request->validate([
            'room_name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:100000'],
            'area' => ['required', 'numeric', 'min:5'],
            'max_occupants' => ['required', 'integer', 'min:1', 'max:10'],
            'electric_price' => ['required', 'integer', 'min:0'],
            'water_price' => ['required', 'integer', 'min:0'],
            'water_calc_type' => ['required', 'in:theo_khoi,theo_nguoi'],
            'service_fee' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'utilities' => ['nullable', 'array'],
            'utilities.*' => ['integer', 'exists:tien_ich,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        try {
            DB::transaction(function () use ($request, $validated, $motel) {
                $room = PhongTro::create([
                    'khu_tro_id' => $motel->id,
                    'room_name' => trim($validated['room_name']),
                    'search_text' => VietnameseHelper::normalizeSearch($validated['room_name'] . ' ' . $motel->name . ' ' . $motel->address),
                    'price' => $validated['price'],
                    'area' => $validated['area'],
                    'max_occupants' => $validated['max_occupants'],
                    'electric_price' => $validated['electric_price'],
                    'water_price' => $validated['water_price'],
                    'water_calc_type' => $validated['water_calc_type'],
                    'service_fee' => $validated['service_fee'],
                    'description' => trim((string) ($validated['description'] ?? '')),
                    'status' => 'trong',
                    'is_approved' => Auth::user()->role === 'admin',
                ]);

                $room->utilities()->sync($validated['utilities'] ?? []);

                if ($request->hasFile('image')) {
                    $stored = $request->file('image')->store('rooms', 'public');
                    AnhPhong::create([
                        'phong_tro_id' => $room->id,
                        'image_url' => 'storage/' . $stored,
                        'is_primary' => true,
                    ]);
                }
            });
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), '1062') || str_contains(strtolower($e->getMessage()), 'unique')) {
                return back()->withInput()->with('error', 'Tên phòng này đã tồn tại trong khu trọ (lỗi trùng khóa 1062).');
            }
            throw $e;
        }

        $msg = Auth::user()->role === 'admin'
            ? 'Đã thêm phòng mới thành công!'
            : 'Đã thêm phòng mới! Tin phòng sẽ hiển thị công khai sau khi Quản trị viên duyệt.';

        return redirect()->route('manager.rooms', $motel->id)->with('success', $msg);
    }

    public function updateRoom(Request $request, int $roomId)
    {
        $room = PhongTro::with('motel')->findOrFail($roomId);
        if (!$room->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        $validated = $request->validate([
            'room_name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:100000'],
            'area' => ['required', 'numeric', 'min:5'],
            'max_occupants' => ['required', 'integer', 'min:1', 'max:10'],
            'electric_price' => ['required', 'integer', 'min:0'],
            'water_price' => ['required', 'integer', 'min:0'],
            'water_calc_type' => ['required', 'in:theo_khoi,theo_nguoi'],
            'service_fee' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:trong,da_thue,bao_tri'],
            'description' => ['nullable', 'string', 'max:2000'],
            'utilities' => ['nullable', 'array'],
            'utilities.*' => ['integer', 'exists:tien_ich,id'],
        ]);

        $hasActive = HopDong::where('phong_tro_id', $room->id)->where('status', 'active')->exists();
        if ($hasActive && $validated['status'] !== 'da_thue') {
            return back()->with('error', 'Phòng đang có hợp đồng thuê hiệu lực, không thể đổi sang Trống/Bảo trì.');
        }

        try {
            $room->update([
                'room_name' => trim($validated['room_name']),
                'search_text' => VietnameseHelper::normalizeSearch($validated['room_name'] . ' ' . $room->motel->name . ' ' . $room->motel->address),
                'price' => $validated['price'],
                'area' => $validated['area'],
                'max_occupants' => $validated['max_occupants'],
                'electric_price' => $validated['electric_price'],
                'water_price' => $validated['water_price'],
                'water_calc_type' => $validated['water_calc_type'],
                'service_fee' => $validated['service_fee'],
                'status' => $validated['status'],
                'description' => trim((string) ($validated['description'] ?? '')),
            ]);
            $room->utilities()->sync($validated['utilities'] ?? []);
        } catch (QueryException $e) {
            return back()->with('error', 'Không thể cập nhật phòng (có thể trùng tên phòng trong cùng khu trọ).');
        }

        return redirect()->route('manager.rooms', $room->khu_tro_id)->with('success', 'Đã cập nhật thông tin phòng!');
    }

    public function destroyRoom(int $roomId)
    {
        $room = PhongTro::with('motel')->findOrFail($roomId);
        if (!$room->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        if (HopDong::where('phong_tro_id', $room->id)->exists()) {
            return back()->with('error', 'Không thể xóa phòng đã từng phát sinh hợp đồng thuê (ràng buộc dữ liệu 1451).');
        }

        $motelId = $room->khu_tro_id;
        $room->delete();

        return redirect()->route('manager.rooms', $motelId)->with('success', 'Đã xóa phòng thành công.');
    }

    public function createContract(Request $request, int $roomId)
    {
        $room = PhongTro::with('motel')->findOrFail($roomId);
        if (!$room->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        $validated = $request->validate([
            'student_phone' => ['required', 'string', 'max:20'],
            'student_cccd' => ['nullable', 'string', 'max:30'],
            'start_date' => ['required', 'date'],
            'months' => ['required', 'integer', 'min:1', 'max:60'],
            'deposit' => ['required', 'integer', 'min:0'],
            'num_occupants' => ['required', 'integer', 'min:1', 'max:10'],
            'initial_electric_index' => ['required', 'integer', 'min:0'],
            'initial_water_index' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = User::where('phone', trim($validated['student_phone']))
            ->where('role', 'sinh_vien')
            ->where('is_active', true)
            ->first();

        if (!$student) {
            return back()->with('error', 'Không tìm thấy tài khoản Sinh viên hoạt động với số điện thoại này.');
        }

        try {
            DB::transaction(function () use ($roomId, $student, $validated) {
                $lockedRoom = PhongTro::where('id', $roomId)->lockForUpdate()->firstOrFail();
                if ($lockedRoom->status !== 'trong') {
                    throw new \RuntimeException('Phòng này đã có người thuê hoặc đang bảo trì!');
                }

                $endDate = date('Y-m-d', strtotime('+' . (int) $validated['months'] . ' months', strtotime($validated['start_date'])));

                HopDong::create([
                    'phong_tro_id' => $lockedRoom->id,
                    'sinh_vien_id' => $student->id,
                    'start_date' => $validated['start_date'],
                    'end_date' => $endDate,
                    'deposit' => $validated['deposit'],
                    'monthly_rent' => $lockedRoom->price,
                    'electric_price' => $lockedRoom->electric_price,
                    'water_price' => $lockedRoom->water_price,
                    'water_calc_type' => $lockedRoom->water_calc_type,
                    'service_fee' => $lockedRoom->service_fee,
                    'num_occupants' => $validated['num_occupants'],
                    'initial_electric_index' => $validated['initial_electric_index'],
                    'initial_water_index' => $validated['initial_water_index'],
                    'student_cccd' => trim((string) ($validated['student_cccd'] ?? '')),
                    'note' => trim((string) ($validated['note'] ?? '')),
                    'status' => 'active',
                    'active_flag' => 1,
                ]);

                $lockedRoom->update(['status' => 'da_thue']);
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Phòng đã có hợp đồng hiệu lực.');
        }

        return redirect()->route('manager.rooms', $room->khu_tro_id)->with('success', 'Đã lập hợp đồng thuê phòng thành công!');
    }

    public function showContract(int $id)
    {
        $user = Auth::user();
        $contract = HopDong::with(['room.motel.area', 'room.motel.manager', 'room.motel.landlord', 'student'])->findOrFail($id);

        $isOwnerStudent = $user->role === 'sinh_vien' && (int) $contract->sinh_vien_id === (int) $user->id;
        if (!$isOwnerStudent && !$contract->room->motel->isAccessibleBy($user)) {
            abort(403, 'Bạn không có quyền xem hợp đồng này.');
        }

        return view('management.contract-print', compact('contract'));
    }

    public function endContract(int $id)
    {
        $contract = HopDong::with('room.motel')->findOrFail($id);
        if (!$contract->room->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }
        if ($contract->status !== 'active') {
            return back()->with('error', 'Hợp đồng này đã kết thúc trước đó.');
        }

        DB::transaction(function () use ($contract) {
            $contract->update([
                'status' => 'ended',
                'active_flag' => null,
                'end_date' => now()->toDateString(),
            ]);
            $contract->room->update(['status' => 'trong']);
        });

        return back()->with('success', 'Đã thanh lý hợp đồng và trả phòng về trạng thái Trống!');
    }

    public function appointments()
    {
        $user = Auth::user();
        $motelIds = KhuTro::accessibleBy($user)->pluck('id')->all();

        $appointments = LichXemPhong::with(['room.motel', 'student'])
            ->whereHas('room', fn ($q) => $q->whereIn('khu_tro_id', empty($motelIds) ? [-1] : $motelIds))
            ->orderByRaw("CASE WHEN status = 'cho_duyet' THEN 0 ELSE 1 END")
            ->orderByDesc('appointment_date')
            ->get();

        return view('management.appointments', compact('appointments'));
    }

    public function updateAppointment(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:da_duyet,huy,hoan_thanh'],
        ]);

        $app = LichXemPhong::with('room.motel')->findOrFail($id);
        if (!$app->room->motel->isAccessibleBy(Auth::user())) {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => 'Bạn không có quyền xử lý lịch hẹn này.'], 403)
                : abort(403);
        }

        $allowed = match ($app->status) {
            'cho_duyet' => ['da_duyet', 'huy'],
            'da_duyet' => ['hoan_thanh', 'huy'],
            default => [],
        };

        if (!in_array($validated['status'], $allowed, true)) {
            $msg = 'Chuyển trạng thái lịch hẹn không hợp lệ.';
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        $app->update(['status' => $validated['status']]);
        $msg = 'Đã cập nhật trạng thái lịch hẹn!';

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function incidents()
    {
        $user = Auth::user();
        $motelIds = KhuTro::accessibleBy($user)->pluck('id')->all();

        $incidents = SuCo::with(['room', 'motel', 'student'])
            ->whereIn('khu_tro_id', empty($motelIds) ? [-1] : $motelIds)
            ->orderByRaw("CASE status WHEN 'cho_xu_ly' THEN 0 WHEN 'dang_xu_ly' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        return view('management.incidents', compact('incidents'));
    }

    public function updateIncident(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:dang_xu_ly,hoan_thanh'],
            'manager_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $incident = SuCo::with('motel')->findOrFail($id);
        if (!$incident->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        $allowed = match ($incident->status) {
            'cho_xu_ly' => ['dang_xu_ly', 'hoan_thanh'],
            'dang_xu_ly' => ['hoan_thanh'],
            default => [],
        };

        if (!in_array($validated['status'], $allowed, true)) {
            return back()->with('error', 'Không thể chuyển lùi trạng thái sự cố đã hoàn thành.');
        }

        $incident->update([
            'status' => $validated['status'],
            'manager_note' => trim((string) ($validated['manager_note'] ?? $incident->manager_note ?? '')),
        ]);

        return back()->with('success', 'Đã cập nhật tiến độ xử lý sự cố!');
    }
}
