<?php

namespace App\Http\Controllers;

use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\KhuTro;
use App\Models\KhuVuc;
use App\Models\PhongTro;
use App\Models\TienIch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $fromDate = $request->query('from_date', now()->subMonths(5)->startOfMonth()->toDateString());
        $toDate = $request->query('to_date', now()->endOfMonth()->toDateString());

        $stats = [
            'users' => User::count(),
            'motels' => KhuTro::count(),
            'rooms' => PhongTro::count(),
            'active_contracts' => HopDong::where('status', 'active')->count(),
            'paid_revenue' => (int) HoaDon::where('status', 'da_thu')->sum('total_amount'),
        ];

        $fromYm = (int) date('Y', strtotime($fromDate)) * 100 + (int) date('n', strtotime($fromDate));
        $toYm = (int) date('Y', strtotime($toDate)) * 100 + (int) date('n', strtotime($toDate));
        $monthlyRows = HoaDon::selectRaw("nam, thang, SUM(CASE WHEN status = 'da_thu' THEN total_amount ELSE 0 END) as paid_sum, SUM(CASE WHEN status = 'chua_thu' THEN total_amount ELSE 0 END) as unpaid_sum")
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

        $users = User::orderBy('id')->get();
        $pendingLandlords = User::where('role', 'chu_tro')->where('is_approved', false)->get();
        $pendingRooms = PhongTro::with(['motel.landlord', 'motel.area'])->where('is_approved', false)->get();
        $motels = KhuTro::with(['landlord', 'manager', 'area'])->withCount('rooms')->orderByDesc('id')->get();
        $areas = KhuVuc::withCount('motels')->orderBy('name')->get();
        $utilities = TienIch::withCount('rooms')->orderBy('name')->get();

        return view('admin.dashboard', compact(
            'stats',
            'chartData',
            'fromDate',
            'toDate',
            'users',
            'pendingLandlords',
            'pendingRooms',
            'motels',
            'areas',
            'utilities'
        ));
    }

    public function approveLandlord(int $id)
    {
        $user = User::where('id', $id)->where('role', 'chu_tro')->firstOrFail();
        $user->update(['is_approved' => true]);

        return back()->with('success', "Đã phê duyệt tài khoản Chủ trọ {$user->fullname}!");
    }

    public function approveRoom(int $id)
    {
        $room = PhongTro::findOrFail($id);
        $room->update(['is_approved' => true]);

        return back()->with('success', "Đã duyệt hiển thị công khai phòng {$room->room_name}!");
    }

    public function toggleUser(int $id)
    {
        if ($id === Auth::id()) {
            return back()->with('error', 'Không thể khóa tài khoản đang đăng nhập.');
        }

        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', $user->is_active ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản.');
    }

    public function storeArea(Request $request)
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:80']]);

        try {
            KhuVuc::create([
                'name' => trim($validated['name']),
                'slug' => Str::slug($validated['name']),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', 'Khu vực này đã tồn tại (lỗi trùng khóa 1062).');
        }

        return back()->with('success', 'Đã thêm khu vực mới!');
    }

    public function destroyArea(int $id)
    {
        $area = KhuVuc::findOrFail($id);
        try {
            $area->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Không thể xóa khu vực đang có khu trọ tham chiếu (lỗi ràng buộc 1451).');
        }

        return back()->with('success', 'Đã xóa khu vực.');
    }

    public function storeUtility(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['required', 'string', 'max:20'],
        ]);

        try {
            TienIch::create([
                'name' => trim($validated['name']),
                'slug' => Str::slug($validated['name']),
                'icon' => trim($validated['icon']),
            ]);
        } catch (QueryException $e) {
            return back()->with('error', 'Tiện ích này đã tồn tại (lỗi trùng khóa 1062).');
        }

        return back()->with('success', 'Đã thêm tiện ích mới!');
    }

    public function destroyUtility(int $id)
    {
        $util = TienIch::findOrFail($id);
        $util->delete();

        return back()->with('success', 'Đã xóa tiện ích.');
    }
}
