<?php

namespace Database\Seeders;

use App\Models\AnhPhong;
use App\Models\ChiSoDienNuoc;
use App\Models\ChiTietHoaDon;
use App\Models\DanhGiaKhuTro;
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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pass = Hash::make('123456');

        // 1. Tài khoản thử cho mọi vai trò
        $admin = User::create([
            'role' => 'admin',
            'fullname' => 'Quản trị hệ thống',
            'phone' => '0900000001',
            'email' => 'admin@trosinhvien.vn',
            'password' => $pass,
            'is_approved' => true,
            'is_active' => true,
        ]);

        $landlord1 = User::create([
            'role' => 'chu_tro',
            'fullname' => 'Nguyễn Văn Hùng (Chủ trọ)',
            'phone' => '0901111111',
            'email' => 'chutro1@trosinhvien.vn',
            'password' => $pass,
            'is_approved' => true,
            'is_active' => true,
        ]);

        $landlord2 = User::create([
            'role' => 'chu_tro',
            'fullname' => 'Trần Minh Khang (Chủ trọ 2)',
            'phone' => '0901222222',
            'email' => 'chutro2@trosinhvien.vn',
            'password' => $pass,
            'is_approved' => true,
            'is_active' => true,
        ]);

        User::create([
            'role' => 'chu_tro',
            'fullname' => 'Lê Thị Hoa (Chủ trọ chờ duyệt)',
            'phone' => '0901333333',
            'email' => 'chutro3@trosinhvien.vn',
            'password' => $pass,
            'is_approved' => false,
            'is_active' => true,
        ]);

        $mgrA = User::create([
            'role' => 'quan_ly',
            'fullname' => 'Trần Thị Mai (QL Khu A)',
            'phone' => '0902222222',
            'email' => 'quanly1@trosinhvien.vn',
            'password' => $pass,
            'landlord_id' => $landlord1->id,
            'is_approved' => true,
            'is_active' => true,
        ]);

        $mgrB = User::create([
            'role' => 'quan_ly',
            'fullname' => 'Lê Minh Tuấn (QL Khu B)',
            'phone' => '0903333333',
            'email' => 'quanly2@trosinhvien.vn',
            'password' => $pass,
            'landlord_id' => $landlord1->id,
            'is_approved' => true,
            'is_active' => true,
        ]);

        $students = [];
        $studentSeeds = [
            ['Phimmasone Khamphouvanh', '0904444444', 'phimmasone@sv.udn.vn'],
            ['Trương Nguyễn Ngọc Phú', '0905555555', 'phu@sv.udn.vn'],
            ['Nguyễn Quý Minh Hoàng', '0906666666', 'hoang@sv.udn.vn'],
            ['Lê Nguyễn Gia Nhân', '0907777777', 'nhan@sv.udn.vn'],
            ['Silaphet Thit', '0908888888', 'silaphet@sv.udn.vn'],
        ];
        foreach ($studentSeeds as [$name, $phone, $email]) {
            $students[] = User::create([
                'role' => 'sinh_vien',
                'fullname' => $name,
                'phone' => $phone,
                'email' => $email,
                'password' => $pass,
                'is_approved' => true,
                'is_active' => true,
            ]);
        }

        // 2. Khu vực (6 quận Đà Nẵng)
        $areas = [];
        foreach (['Liên Chiểu', 'Hải Châu', 'Thanh Khê', 'Sơn Trà', 'Ngũ Hành Sơn', 'Cẩm Lệ'] as $areaName) {
            $areas[$areaName] = KhuVuc::create([
                'name' => $areaName,
                'slug' => Str::slug($areaName),
            ]);
        }

        // 3. Tiện ích (n-n)
        $utilities = [];
        $utilData = [
            ['Điều hòa', '❄️'],
            ['Nóng lạnh', '🚿'],
            ['Bãi đỗ xe', '🛵'],
            ['Wifi tốc độ cao', '📶'],
            ['Máy giặt chung', '🧺'],
            ['Gác lửng', '🪜'],
            ['Ban công', '🌤️'],
            ['Khóa vân tay', '🔐'],
        ];
        foreach ($utilData as [$uName, $uIcon]) {
            $utilities[] = TienIch::create([
                'name' => $uName,
                'slug' => Str::slug($uName),
                'icon' => $uIcon,
            ]);
        }

        // 4. 7 Khu trọ phủ đủ cả 6 quận Đà Nẵng (dữ liệu mô phỏng sát thị trường Nhà Tốt Đà Nẵng)
        $schoolLat = 16.060900;
        $schoolLng = 108.158300;
        $motelDefs = [
            [$landlord1->id, $mgrA->id, 'Liên Chiểu', 'Khu Trọ Bình Minh - ĐHSP', '459 Tôn Đức Thắng, Hòa Khánh Nam', 16.0625, 108.1578, 'Cách cổng ĐH Sư Phạm 200m, phòng gác lửng kiên cố, camera an ninh 24/7, giờ giấc tự do không chung chủ.'],
            [$landlord1->id, $mgrA->id, 'Liên Chiểu', 'Trọ Gác Lửng Phạm Như Xương', '72 Phạm Như Xương, Hòa Khánh Nam', 16.0672, 108.1510, 'Gần ĐH Sư phạm và chợ Hòa Khánh, kiệt rộng 5m để xe thoải mái, wifi cáp quang từng tầng.'],
            [$landlord1->id, $mgrB->id, 'Hải Châu', 'Phòng Trọ & Studio Nguyễn Văn Linh', '128 Nguyễn Văn Linh, Nam Dương', 16.0601, 108.2156, 'Trung tâm quận Hải Châu, gần ĐH Duy Tân, full nội thất (điều hòa, nóng lạnh, giường tủ), thang máy & khóa vân tay.'],
            [$landlord1->id, $mgrB->id, 'Thanh Khê', 'Nhà Trọ Sinh Viên Điện Biên Phủ', '214 Điện Biên Phủ, Chính Gián', 16.0668, 108.1885, 'Gần trục Điện Biên Phủ – công viên 29/3 và trạm xe buýt, phòng sạch sẽ thoáng mát, an ninh 24/24.'],
            [$landlord2->id, null, 'Sơn Trà', 'Studio Biển Xanh - Sơn Trà', '45 Ngô Quyền, An Hải Bắc', 16.0792, 108.2340, 'Khu vực Sơn Trà gần cầu Sông Hàn và biển Mỹ Khê, ban công thoáng mát, nội thất đầy đủ, giờ giấc tự do.'],
            [$landlord2->id, null, 'Ngũ Hành Sơn', 'Khu Trọ Làng Đại Học - Hòa Quý', '88 Nam Kỳ Khởi Nghĩa, Hòa Quý', 15.9845, 108.2485, 'Gần cụm ĐH Kinh tế, CNTT Việt–Hàn và FPT Đà Nẵng, phòng rộng gác cao, sân phơi thoáng, giá sinh viên.'],
            [$landlord2->id, null, 'Cẩm Lệ', 'Nhà Trọ Mới Xây Hòa An - Cẩm Lệ', '186 Trường Chinh, Hòa An', 16.0408, 108.1765, 'Cách ngã ba Huế 400m và ĐH Sư phạm ~2,9 km, phòng mới bàn giao có gác lửng, bếp nấu rộng, bãi xe có mái che.'],
        ];

        $motels = [];
        foreach ($motelDefs as [$llId, $mId, $areaName, $mName, $mAddr, $lat, $lng, $desc]) {
            $dist = VietnameseHelper::haversineKm($schoolLat, $schoolLng, $lat, $lng);
            $motels[] = KhuTro::create([
                'chu_tro_id' => $llId,
                'quan_ly_id' => $mId,
                'khu_vuc_id' => $areas[$areaName]->id,
                'name' => $mName,
                'address' => $mAddr,
                'search_text' => VietnameseHelper::normalizeSearch($mName . ' ' . $mAddr . ' ' . $areaName),
                'latitude' => $lat,
                'longitude' => $lng,
                'distance_to_school_km' => $dist,
                'description' => $desc,
                'is_approved' => true,
            ]);
        }

        // 5. Tạo 32 phòng trọ đã duyệt + 1 phòng chờ duyệt = 33 phòng (giá & diện tích sát thực tế Đà Nẵng)
        $rooms = [];
        $descriptions = [
            'Phòng mới sơn sửa, có gác lửng cao ráo, kệ bếp lát đá và WC khép kín, giờ giấc tự do.',
            'Full nội thất gồm giường nệm, tủ gỗ, bàn học, điều hòa và bình nóng lạnh — chỉ việc xách vali vào ở.',
            'Phòng có ban công và cửa sổ lớn đón gió tự nhiên, lối đi riêng không chung chủ, thích hợp ở 2–3 sinh viên.',
            'Thiết kế thông minh tách khu bếp và phòng ngủ trên gác lửng, wifi tốc độ cao, bãi giữ xe rộng rãi.',
            'Phòng tầng trệt tiện dắt xe máy, gần chợ, siêu thị mini và trạm xe buýt đến các trường đại học.',
            'Căn hộ mini tiện nghi đầy đủ: máy lạnh inverter, tủ lạnh mini, kệ bếp riêng, khóa vân tay an toàn.',
            'Phòng thoáng sáng, phơi đồ thoải mái trên sân thượng có mái che, khu dân cư yên tĩnh phù hợp học tập.',
        ];

        $roomCounts = [5, 5, 4, 5, 4, 5, 4]; // Tổng 32 phòng đã duyệt phủ đều 6 quận + 1 phòng chờ duyệt = 33
        $idx = 0;
        foreach ($motels as $mIdx => $motel) {
            $roomCount = $roomCounts[$mIdx];
            for ($r = 1; $r <= $roomCount; $r++) {
                $floor = intdiv($r - 1, 2) + 1;
                $num = (($r - 1) % 2) + 1;
                $roomName = sprintf('P%d0%d', $floor, $num);
                $basePrice = match ($mIdx) {
                    0 => 1850000, // Liên Chiểu (Tôn Đức Thắng): 2.0tr - 2.6tr
                    1 => 1700000, // Liên Chiểu (Phạm Như Xương): 1.85tr - 2.45tr
                    2 => 3000000, // Hải Châu (Nguyễn Văn Linh): 3.15tr - 3.6tr (trung tâm full nội thất)
                    3 => 2250000, // Thanh Khê (Điện Biên Phủ): 2.4tr - 3.0tr
                    4 => 2650000, // Sơn Trà (Ngô Quyền): 2.8tr - 3.25tr
                    5 => 1650000, // Ngũ Hành Sơn (Làng ĐH): 1.8tr - 2.4tr
                    default => 1950000, // Cẩm Lệ (Hòa An): 2.1tr - 2.55tr
                };
                $price = $basePrice + ($r * 150000);
                $area = 18 + (($r + $mIdx) % 6) * 2.5;
                $waterType = ($r % 3 === 0) ? 'theo_nguoi' : 'theo_khoi';
                $waterPrice = $waterType === 'theo_nguoi' ? 60000 : 15000;
                $status = 'trong';

                $room = PhongTro::create([
                    'khu_tro_id' => $motel->id,
                    'room_name' => $roomName,
                    'search_text' => VietnameseHelper::normalizeSearch($roomName . ' ' . $motel->name . ' ' . $motel->address),
                    'price' => $price,
                    'area' => $area,
                    'max_occupants' => ($area >= 24) ? 3 : 2,
                    'electric_price' => ($mIdx === 2) ? 3800 : 3500,
                    'water_price' => $waterPrice,
                    'water_calc_type' => $waterType,
                    'service_fee' => ($mIdx === 2) ? 150000 : 100000,
                    'description' => $descriptions[$idx % count($descriptions)],
                    'status' => $status,
                    'is_approved' => true,
                ]);

                // Gán 3-5 tiện ích N-N
                $utilIds = collect($utilities)->pluck('id')->shuffle()->take(3 + ($idx % 3))->all();
                $room->utilities()->sync($utilIds);

                // Gán ảnh phòng thực tế (23 ảnh phòng trọ khác nhau + 2 ảnh phụ cho trang chi tiết)
                $imgIdx = ($idx % 23) + 1;
                AnhPhong::create([
                    'phong_tro_id' => $room->id,
                    'image_url' => "images/rooms/room-{$imgIdx}.jpg",
                    'is_primary' => true,
                ]);
                AnhPhong::create([
                    'phong_tro_id' => $room->id,
                    'image_url' => 'images/rooms/room-' . ((($idx + 7) % 23) + 1) . '.jpg',
                    'is_primary' => false,
                ]);
                AnhPhong::create([
                    'phong_tro_id' => $room->id,
                    'image_url' => 'images/rooms/room-' . ((($idx + 14) % 23) + 1) . '.jpg',
                    'is_primary' => false,
                ]);

                $rooms[] = $room;
                $idx++;
            }
        }

        // Thêm 1 phòng chờ admin duyệt để demo chức năng kiểm duyệt tin đăng
        $pendingRoom = PhongTro::create([
            'khu_tro_id' => $motels[4]->id,
            'room_name' => 'P509 (Mới đăng)',
            'search_text' => VietnameseHelper::normalizeSearch('P509 Moi dang ' . $motels[4]->name),
            'price' => 2600000,
            'area' => 24.0,
            'max_occupants' => 2,
            'electric_price' => 3500,
            'water_price' => 15000,
            'water_calc_type' => 'theo_khoi',
            'service_fee' => 100000,
            'description' => 'Phòng mới hoàn thiện chờ quản trị viên duyệt hiển thị công khai.',
            'status' => 'trong',
            'is_approved' => false,
        ]);
        $pendingRoom->utilities()->sync([$utilities[0]->id, $utilities[1]->id, $utilities[3]->id]);
        AnhPhong::create([
            'phong_tro_id' => $pendingRoom->id,
            'image_url' => 'images/rooms/room-15.jpg',
            'is_primary' => true,
        ]);

        // 6. Hợp đồng thuê phòng (4 hợp đồng đang active + 1 đã kết thúc)
        $contractTargets = [
            [$rooms[0], $students[0], '2026-08-01', 2, 1200, 40, '048204001234'],
            [$rooms[6], $students[1], '2026-09-01', 2, 850, 22, '048204005678'],
            [$rooms[12], $students[2], '2026-09-01', 1, 500, 15, '048204009012'],
            [$rooms[17], $students[3], '2026-10-01', 2, 300, 10, '048204003456'],
        ];

        $activeContracts = [];
        foreach ($contractTargets as [$room, $sv, $start, $occ, $eInit, $wInit, $cccd]) {
            $room->update(['status' => 'da_thue']);
            $activeContracts[] = HopDong::create([
                'phong_tro_id' => $room->id,
                'sinh_vien_id' => $sv->id,
                'start_date' => $start,
                'end_date' => date('Y-m-d', strtotime('+12 months', strtotime($start))),
                'deposit' => $room->price,
                'monthly_rent' => $room->price,
                'electric_price' => $room->electric_price,
                'water_price' => $room->water_price,
                'water_calc_type' => $room->water_calc_type,
                'service_fee' => $room->service_fee,
                'num_occupants' => $occ,
                'initial_electric_index' => $eInit,
                'initial_water_index' => $wInit,
                'student_cccd' => $cccd,
                'note' => 'Thanh toán từ ngày 01 đến ngày 05 hằng tháng.',
                'status' => 'active',
                'active_flag' => 1,
            ]);
        }

        // Hợp đồng đã kết thúc để SV có thể đánh giá khu trọ
        $endedContract = HopDong::create([
            'phong_tro_id' => $rooms[1]->id,
            'sinh_vien_id' => $students[4]->id,
            'start_date' => '2025-09-01',
            'end_date' => '2026-08-31',
            'deposit' => $rooms[1]->price,
            'monthly_rent' => $rooms[1]->price,
            'electric_price' => $rooms[1]->electric_price,
            'water_price' => $rooms[1]->water_price,
            'water_calc_type' => $rooms[1]->water_calc_type,
            'service_fee' => $rooms[1]->service_fee,
            'num_occupants' => 1,
            'initial_electric_index' => 100,
            'initial_water_index' => 5,
            'student_cccd' => '048204007777',
            'note' => 'Đã thanh lý và hoàn cọc đầy đủ.',
            'status' => 'ended',
            'active_flag' => null,
        ]);

        // 7. Chỉ số điện nước + Hóa đơn + Chi tiết hóa đơn (4 tháng gần đây để biểu đồ Chart.js đẹp)
        $billingMonths = [
            [9, 2026, true],
            [10, 2026, true],
            [11, 2026, true],
            [12, 2026, false],
        ];
        foreach ($activeContracts as $cIdx => $con) {
            $ePrev = $con->initial_electric_index;
            $wPrev = $con->initial_water_index;
            foreach ($billingMonths as $mOffset => [$m, $y, $isPaid]) {
                if ($cIdx === 3 && $m === 9) {
                    continue;
                }
                $eUse = 75 + (($cIdx + $mOffset) * 15);
                $eNew = $ePrev + $eUse;
                $wUse = ($con->water_calc_type === 'theo_nguoi') ? $con->num_occupants : (6 + $mOffset);
                $wNew = ($con->water_calc_type === 'theo_nguoi') ? 0 : ($wPrev + $wUse);

                ChiSoDienNuoc::create([
                    'phong_tro_id' => $con->phong_tro_id,
                    'hop_dong_id' => $con->id,
                    'thang' => $m,
                    'nam' => $y,
                    'electric_old' => $ePrev,
                    'electric_new' => $eNew,
                    'water_old' => ($con->water_calc_type === 'theo_nguoi') ? 0 : $wPrev,
                    'water_new' => $wNew,
                    'recorded_by' => $con->room->motel->quan_ly_id ?? $con->room->motel->chu_tro_id,
                ]);

                $elecAmount = $eUse * $con->electric_price;
                $waterAmount = $wUse * $con->water_price;
                $total = $con->monthly_rent + $elecAmount + $waterAmount + $con->service_fee;

                // Để hợp đồng đầu chưa thu tháng 12, hợp đồng khác luân phiên
                $paid = $isPaid && !($m === 11 && $cIdx === 2);

                $invoice = HoaDon::create([
                    'hop_dong_id' => $con->id,
                    'phong_tro_id' => $con->phong_tro_id,
                    'khu_tro_id' => $con->room->khu_tro_id,
                    'sinh_vien_id' => $con->sinh_vien_id,
                    'thang' => $m,
                    'nam' => $y,
                    'total_amount' => $total,
                    'status' => $paid ? 'da_thu' : 'chua_thu',
                    'paid_at' => $paid ? sprintf('%04d-%02d-05 10:00:00', $m === 12 ? $y : $y, $m === 12 ? 12 : min(12, $m + 1)) : null,
                    'payment_method' => $paid ? 'tien_mat' : null,
                    'note' => "Tiền phòng và điện nước tháng {$m}/{$y}",
                    'created_by' => $con->room->motel->quan_ly_id ?? $con->room->motel->chu_tro_id,
                ]);

                ChiTietHoaDon::create([
                    'hoa_don_id' => $invoice->id,
                    'item_type' => 'tien_phong',
                    'description' => "Tiền thuê phòng {$con->room->room_name} (T{$m}/{$y})",
                    'quantity' => 1,
                    'unit_price' => $con->monthly_rent,
                    'amount' => $con->monthly_rent,
                ]);
                ChiTietHoaDon::create([
                    'hoa_don_id' => $invoice->id,
                    'item_type' => 'tien_dien',
                    'description' => "Tiền điện ({$ePrev} → {$eNew} kWh)",
                    'quantity' => $eUse,
                    'unit_price' => $con->electric_price,
                    'amount' => $elecAmount,
                ]);
                ChiTietHoaDon::create([
                    'hoa_don_id' => $invoice->id,
                    'item_type' => 'tien_nuoc',
                    'description' => $con->water_calc_type === 'theo_nguoi'
                        ? "Tiền nước ({$wUse} người)"
                        : "Tiền nước ({$wPrev} → {$wNew} m³)",
                    'quantity' => $wUse,
                    'unit_price' => $con->water_price,
                    'amount' => $waterAmount,
                ]);
                ChiTietHoaDon::create([
                    'hoa_don_id' => $invoice->id,
                    'item_type' => 'phi_dich_vu',
                    'description' => 'Phí dịch vụ (rác, wifi, vệ sinh)',
                    'quantity' => 1,
                    'unit_price' => $con->service_fee,
                    'amount' => $con->service_fee,
                ]);

                $ePrev = $eNew;
                if ($con->water_calc_type === 'theo_khoi') {
                    $wPrev = $wNew;
                }
            }
        }

        // 8. Lịch xem phòng
        LichXemPhong::create([
            'phong_tro_id' => $rooms[1]->id,
            'sinh_vien_id' => $students[4]->id,
            'appointment_date' => '2026-12-12',
            'appointment_time' => '09:30',
            'note' => 'Em muốn xem phòng P102 vào buổi sáng cuối tuần.',
            'status' => 'cho_duyet',
        ]);
        LichXemPhong::create([
            'phong_tro_id' => $rooms[13]->id,
            'sinh_vien_id' => $students[0]->id,
            'appointment_date' => '2026-12-14',
            'appointment_time' => '15:00',
            'note' => 'Xem phòng giúp bạn cùng lớp.',
            'status' => 'da_duyet',
        ]);

        // 9. Sự cố / Yêu cầu sửa chữa
        SuCo::create([
            'phong_tro_id' => $rooms[0]->id,
            'khu_tro_id' => $rooms[0]->khu_tro_id,
            'sinh_vien_id' => $students[0]->id,
            'title' => 'Vòi sen nhà tắm bị rỉ nước',
            'description' => 'Van khóa nước vòi sen bị lỏng nên nhỏ giọt liên tục từ tối qua.',
            'priority' => 'khan_cap',
            'status' => 'cho_xu_ly',
        ]);
        SuCo::create([
            'phong_tro_id' => $rooms[12]->id,
            'khu_tro_id' => $rooms[12]->khu_tro_id,
            'sinh_vien_id' => $students[2]->id,
            'title' => 'Thay bóng đèn hành lang tầng 1',
            'description' => 'Đèn hành lang trước cửa phòng chớp nháy buổi tối.',
            'priority' => 'binh_thuong',
            'status' => 'dang_xu_ly',
            'manager_note' => 'Đã đặt thợ điện qua kiểm tra chiều nay.',
        ]);

        // 10. Đánh giá khu trọ (Mở rộng)
        DanhGiaKhuTro::create([
            'khu_tro_id' => $motels[0]->id,
            'hop_dong_id' => $endedContract->id,
            'sinh_vien_id' => $students[4]->id,
            'rating' => 5,
            'comment' => 'Khu trọ rất gần ĐHSP, quản lý nhiệt tình, hóa đơn điện nước minh bạch hằng tháng.',
        ]);
    }
}
