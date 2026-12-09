<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceNotificationMail;
use App\Models\ChiSoDienNuoc;
use App\Models\ChiTietHoaDon;
use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\KhuTro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $motels = KhuTro::accessibleBy($user)->orderBy('name')->get();
        $motelId = (int) $request->query('motel_id', 0);
        $month = (int) $request->query('month', (int) now()->format('n'));
        $year = (int) $request->query('year', (int) now()->format('Y'));

        if ($month < 1 || $month > 12) {
            $month = (int) now()->format('n');
        }
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->format('Y');
        }

        if ($motelId > 0) {
            $targetMotel = KhuTro::findOrFail($motelId);
            if (!$targetMotel->isAccessibleBy($user)) {
                abort(403, 'Bạn không có quyền xem hóa đơn của khu trọ này.');
            }
            $scopedMotelIds = [$motelId];
        } else {
            $scopedMotelIds = $motels->pluck('id')->all();
        }

        $activeContracts = HopDong::with(['room.motel', 'student'])
            ->where('status', 'active')
            ->whereHas('room', fn ($q) => $q->whereIn('khu_tro_id', empty($scopedMotelIds) ? [-1] : $scopedMotelIds))
            ->get()
            ->map(function (HopDong $contract) use ($month, $year) {
                $currentInvoice = HoaDon::with('items')
                    ->where('phong_tro_id', $contract->phong_tro_id)
                    ->where('thang', $month)
                    ->where('nam', $year)
                    ->first();

                $currentMeter = ChiSoDienNuoc::where('phong_tro_id', $contract->phong_tro_id)
                    ->where('thang', $month)
                    ->where('nam', $year)
                    ->first();

                $prevMeter = ChiSoDienNuoc::where('phong_tro_id', $contract->phong_tro_id)
                    ->whereRaw('(nam * 12 + thang) < ?', [$year * 12 + $month])
                    ->orderByDesc('nam')
                    ->orderByDesc('thang')
                    ->first();

                $contract->current_invoice = $currentInvoice;
                $contract->prefill_electric_old = $currentMeter ? $currentMeter->electric_old : ($prevMeter ? $prevMeter->electric_new : $contract->initial_electric_index);
                $contract->prefill_electric_new = $currentMeter ? $currentMeter->electric_new : $contract->prefill_electric_old;
                $contract->prefill_water_old = $currentMeter ? $currentMeter->water_old : ($prevMeter ? $prevMeter->water_new : $contract->initial_water_index);
                $contract->prefill_water_new = $currentMeter ? $currentMeter->water_new : $contract->prefill_water_old;

                return $contract;
            });

        $invoices = HoaDon::with(['room', 'motel', 'student', 'items'])
            ->whereIn('khu_tro_id', empty($scopedMotelIds) ? [-1] : $scopedMotelIds)
            ->orderByDesc('nam')
            ->orderByDesc('thang')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('management.invoices', compact('motels', 'motelId', 'month', 'year', 'activeContracts', 'invoices'));
    }

    public function generateBatch(Request $request)
    {
        $validated = $request->validate([
            'thang' => ['required', 'integer', 'between:1,12'],
            'nam' => ['required', 'integer', 'between:2020,2100'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.hop_dong_id' => ['required', 'integer', 'exists:hop_dong,id'],
            'rows.*.electric_old' => ['required', 'integer', 'min:0'],
            'rows.*.electric_new' => ['required', 'integer', 'min:0'],
            'rows.*.water_old' => ['nullable', 'integer', 'min:0'],
            'rows.*.water_new' => ['nullable', 'integer', 'min:0'],
            'rows.*.other_fee' => ['nullable', 'integer', 'min:0'],
            'rows.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = Auth::user();
        $month = (int) $validated['thang'];
        $year = (int) $validated['nam'];
        $savedCount = 0;

        try {
            DB::transaction(function () use ($validated, $user, $month, $year, &$savedCount) {
                foreach ($validated['rows'] as $row) {
                    $contract = HopDong::with('room.motel')->findOrFail((int) $row['hop_dong_id']);
                    if (!$contract->room->motel->isAccessibleBy($user)) {
                        throw new \RuntimeException('Bạn không có quyền lập hóa đơn cho khu trọ khác.');
                    }
                    if ($contract->status !== 'active') {
                        continue;
                    }

                    $eOld = (int) $row['electric_old'];
                    $eNew = (int) $row['electric_new'];
                    $wOld = (int) ($row['water_old'] ?? 0);
                    $wNew = (int) ($row['water_new'] ?? 0);
                    $otherFee = (int) ($row['other_fee'] ?? 0);
                    $note = trim((string) ($row['note'] ?? "Hóa đơn tháng {$month}/{$year}"));

                    if ($eNew < $eOld) {
                        throw new \RuntimeException("Phòng {$contract->room->room_name}: Chỉ số điện mới không được nhỏ hơn chỉ số cũ.");
                    }
                    if ($contract->water_calc_type === 'theo_khoi' && $wNew < $wOld) {
                        throw new \RuntimeException("Phòng {$contract->room->room_name}: Chỉ số nước mới không được nhỏ hơn chỉ số cũ.");
                    }

                    $existing = HoaDon::where('phong_tro_id', $contract->phong_tro_id)
                        ->where('thang', $month)
                        ->where('nam', $year)
                        ->lockForUpdate()
                        ->first();

                    if ($existing && $existing->status === 'da_thu') {
                        continue; // Hóa đơn đã thu tiền thì khóa, không ghi đè
                    }

                    ChiSoDienNuoc::updateOrCreate(
                        [
                            'phong_tro_id' => $contract->phong_tro_id,
                            'thang' => $month,
                            'nam' => $year,
                        ],
                        [
                            'hop_dong_id' => $contract->id,
                            'electric_old' => $eOld,
                            'electric_new' => $eNew,
                            'water_old' => $contract->water_calc_type === 'theo_nguoi' ? 0 : $wOld,
                            'water_new' => $contract->water_calc_type === 'theo_nguoi' ? 0 : $wNew,
                            'recorded_by' => $user->id,
                        ]
                    );

                    $eUsage = $eNew - $eOld;
                    $eAmount = $eUsage * $contract->electric_price;

                    if ($contract->water_calc_type === 'theo_nguoi') {
                        $wUsage = max(1, (int) $contract->num_occupants);
                        $wAmount = $wUsage * $contract->water_price;
                        $wDesc = "Tiền nước ({$wUsage} người)";
                    } else {
                        $wUsage = $wNew - $wOld;
                        $wAmount = $wUsage * $contract->water_price;
                        $wDesc = "Tiền nước ({$wOld} → {$wNew} m³)";
                    }

                    $total = $contract->monthly_rent + $eAmount + $wAmount + $contract->service_fee + $otherFee;

                    if ($existing) {
                        $affected = HoaDon::where('id', $existing->id)
                            ->where('status', 'chua_thu')
                            ->update([
                                'total_amount' => $total,
                                'note' => $note,
                            ]);
                        if ($affected === 0) {
                            continue;
                        }
                        $existing->items()->delete();
                        $invoice = $existing;
                    } else {
                        $invoice = HoaDon::create([
                            'hop_dong_id' => $contract->id,
                            'phong_tro_id' => $contract->phong_tro_id,
                            'khu_tro_id' => $contract->room->khu_tro_id,
                            'sinh_vien_id' => $contract->sinh_vien_id,
                            'thang' => $month,
                            'nam' => $year,
                            'total_amount' => $total,
                            'status' => 'chua_thu',
                            'note' => $note,
                            'created_by' => $user->id,
                        ]);
                    }

                    $items = [
                        ['item_type' => 'tien_phong', 'description' => "Tiền thuê phòng {$contract->room->room_name} (T{$month}/{$year})", 'quantity' => 1, 'unit_price' => $contract->monthly_rent, 'amount' => $contract->monthly_rent],
                        ['item_type' => 'tien_dien', 'description' => "Tiền điện ({$eOld} → {$eNew} kWh)", 'quantity' => $eUsage, 'unit_price' => $contract->electric_price, 'amount' => $eAmount],
                        ['item_type' => 'tien_nuoc', 'description' => $wDesc, 'quantity' => $wUsage, 'unit_price' => $contract->water_price, 'amount' => $wAmount],
                        ['item_type' => 'phi_dich_vu', 'description' => 'Phí dịch vụ (rác, wifi, vệ sinh)', 'quantity' => 1, 'unit_price' => $contract->service_fee, 'amount' => $contract->service_fee],
                    ];
                    if ($otherFee > 0) {
                        $items[] = ['item_type' => 'phi_khac', 'description' => 'Chi phí phát sinh khác', 'quantity' => 1, 'unit_price' => $otherFee, 'amount' => $otherFee];
                    }
                    $invoice->items()->createMany($items);
                    $savedCount++;
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Đã lập/cập nhật {$savedCount} hóa đơn kỳ T{$month}/{$year} trong cùng giao dịch!");
    }

    public function markCollected(Request $request, int $id)
    {
        $invoice = HoaDon::with('motel')->findOrFail($id);
        if (!$invoice->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        $affected = HoaDon::where('id', $invoice->id)
            ->where('status', 'chua_thu')
            ->update([
                'status' => 'da_thu',
                'paid_at' => now(),
                'payment_method' => 'tien_mat',
            ]);

        if ($affected === 0) {
            return back()->with('error', 'Hóa đơn này đã được thu tiền trước đó và đã khóa.');
        }

        return back()->with('success', "Đã xác nhận thu tiền hóa đơn #{$invoice->id}!");
    }

    public function destroy(int $id)
    {
        $invoice = HoaDon::with('motel')->findOrFail($id);
        if (!$invoice->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        $deleted = HoaDon::where('id', $invoice->id)->where('status', 'chua_thu')->delete();
        if ($deleted === 0) {
            return back()->with('error', 'Không thể xóa hóa đơn đã thu tiền!');
        }

        return back()->with('success', 'Đã xóa hóa đơn chưa thu.');
    }

    public function show(int $id)
    {
        $user = Auth::user();
        $invoice = HoaDon::with(['room', 'motel.area', 'motel.manager', 'motel.landlord', 'student', 'items'])->findOrFail($id);

        $isOwnerStudent = $user->role === 'sinh_vien' && (int) $invoice->sinh_vien_id === (int) $user->id;
        if (!$isOwnerStudent && !$invoice->motel->isAccessibleBy($user)) {
            abort(403, 'Bạn không có quyền xem hóa đơn này.');
        }

        $meter = ChiSoDienNuoc::where('phong_tro_id', $invoice->phong_tro_id)
            ->where('thang', $invoice->thang)
            ->where('nam', $invoice->nam)
            ->first();

        return view('management.invoice-print', compact('invoice', 'meter'));
    }

    public function sendEmail(int $id)
    {
        $invoice = HoaDon::with(['room', 'motel', 'student', 'items'])->findOrFail($id);
        if (!$invoice->motel->isAccessibleBy(Auth::user())) {
            abort(403);
        }

        if (!$invoice->student || !$invoice->student->email) {
            return back()->with('error', 'Sinh viên này chưa cập nhật địa chỉ email.');
        }

        Mail::to($invoice->student->email)->send(new InvoiceNotificationMail($invoice));

        return back()->with('success', "Đã gửi hóa đơn kỳ T{$invoice->thang}/{$invoice->nam} tới {$invoice->student->email}!");
    }
}
