# 🏠 Trọ Sinh Viên — Đồ án LTW19: Tìm phòng trọ và Quản lý nhà trọ (Nhóm W11)

- **Mã đề tài:** LTW19 (`★★☆`) — Tìm phòng trọ và quản lý nhà trọ
- **URL triển khai thực tế (HTTPS):** <https://tro-sinh-vien-nhom11.onrender.com>
- **Video demo / quảng bá (YouTube):** <https://youtu.be/lAQXyiJeAEI>
- **Kho mã nguồn GitHub:** <https://github.com/LuckyXD56/ltweb-doan-nhom11>
- **Framework & Công nghệ:** **Laravel 13.45.0** (PHP 8.4, MVC, Eloquent ORM, Blade), **MySQL / MariaDB** (hỗ trợ SQLite chạy thử nhanh & Render Docker), **Bootstrap 5.3**, **Chart.js 4.4**, **Leaflet 1.9 + Esri World Street Map**, **VNPay Sandbox API (HMAC-SHA512 + IPN)**.

## 👥 Bảng phân công chức năng chính (Nhóm W11)

| TT | Họ và tên | Mã SV | GitHub | Chức năng phụ trách (từ CSDL → Giao diện) |
|:---|:---|:---|:---|:---|
| 1 | **Phimmasone Khamphouvanh** | `3120224192` | `LuckyXD56` | Kiến trúc Laravel MVC, Xác thực & Bảo mật (CSRF, Role/Motel Middleware, giới hạn đăng nhập sai), Lập hóa đơn điện nước hàng loạt (`DB::transaction`), VNPay Sandbox & IPN |
| 2 | **Nguyễn Quý Minh Hoàng** | `3120224060` | `minhhoang147` | Trang chủ tìm phòng (tìm có/không dấu, lọc nhiều tiêu chí, phân trang), Trang chi tiết phòng, Đặt lịch & Quản lý lịch hẹn xem phòng |
| 3 | **Lê Nguyễn Gia Nhân** | `3120224105` | `Gianhanle999` | Giao diện Bootstrap 5 responsive (Warm Minimal), Bản đồ Leaflet + Esri World Street Map + khoảng cách Haversine, Thống kê Chart.js lọc theo khoảng ngày |
| 4 | **Silaphet Thit** | `3120224188` | `tta239489-sys` | Quản trị hệ thống (duyệt Chủ trọ, duyệt tin phòng, CRUD Khu vực & Tiện ích, khóa tài khoản), REST API (`/api/rooms`, `/api/appointments`, `/api/invoices`) & `api.http` |
| 5 | **Trương Nguyễn Ngọc Phú** | `3120224111` | `phutruong317-cloud` | Thiết kế CSDL 3NF (16 bảng chuẩn 3NF, Migrations & 33 phòng Seeder), Phân hệ Chủ trọ/Quản lý (CRUD phòng + N-N tiện ích, Hợp đồng + in A4, Báo sự cố kèm ảnh) |

## 🚀 Cài đặt và chạy dự án

### 1. Cài đặt phụ thuộc & khởi tạo CSDL
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```
**Nếu chạy với MySQL / MariaDB (Production / XAMPP):**
1. Nạp tài khoản quyền tối thiểu và CSDL:
   ```bash
   mysql -u root -p < database/tai-khoan.sql
   ```
2. Cấu hình `DB_CONNECTION=mysql`, `DB_DATABASE=ltw19_tro`, `DB_USERNAME=nhom11_app`, `DB_PASSWORD=...` trong `.env`.
3. Tạo bảng và nạp dữ liệu mẫu (33 phòng trọ, 7 khu trọ tại 6 quận/huyện Đà Nẵng, hóa đơn, hợp đồng, sự cố):
   ```bash
   php artisan migrate:fresh --seed
   ```

**Nếu chạy nhanh cục bộ bằng SQLite:** Đặt `DB_CONNECTION=sqlite` trong `.env`, tạo tệp rỗng `database/database.sqlite` và chạy `php artisan migrate:fresh --seed`.

### 2. Khởi động máy chủ phát triển
```bash
php artisan serve
```

## 🔐 Tài khoản thử nghiệm (Mật khẩu dùng chung: `123456`)
- **Admin:** `0900000001`
- **Chủ trọ 1 (đã duyệt):** `0901111111` · **Chủ trọ 2:** `0901222222` · **Chủ trọ 3 (chờ Admin duyệt):** `0901333333`
- **Quản lý Khu A:** `0902222222` · **Quản lý Khu B:** `0903333333`
- **Sinh viên:** `0904444444` (đang thuê P101), `0905555555`, `0906666666`, `0907777777`, `0908888888`

## 🔗 Bảng chức năng – URL
| Chức năng | URL | Quyền truy cập |
|:---|:---|:---|
| Tìm phòng trọ + Bản đồ Leaflet | `/` | Công khai |
| Chi tiết phòng + Đặt lịch xem | `/phong/{id}` | Công khai / Sinh viên |
| Đăng nhập / Đăng ký / Đổi mật khẩu | `/dang-nhap`, `/dang-ky`, `/doi-mat-khau` | Công khai / Đã đăng nhập |
| Không gian Sinh viên (Hóa đơn, HĐ, Sự cố, Đánh giá) | `/sinh-vien` | `sinh_vien` |
| Bảng điều khiển Chủ trọ & Thống kê Chart.js | `/chu-tro` | `chu_tro` |
| Bảng điều khiển Quản lý khu trọ | `/quan-ly` | `quan_ly`, `chu_tro`, `admin` |
| Quản lý Phòng & Hợp đồng khu trọ | `/quan-ly/khu-tro/{id}/phong` | Theo khu trọ |
| Hóa đơn điện nước hằng tháng | `/quan-ly/hoa-don` | Theo khu trọ |
| Quản lý Lịch hẹn & Sự cố | `/quan-ly/lich-hen`, `/quan-ly/su-co` | Theo khu trọ |
| In Hợp đồng / Hóa đơn A4 | `/hop-dong/{id}`, `/hoa-don/{id}` | Sinh viên sở hữu / Quản lý khu |
| Thanh toán VNPay Sandbox & IPN | `/thanh-toan/vnpay/tao`, `/thanh-toan/vnpay/return`, `/thanh-toan/vnpay/ipn` | Sinh viên / Cổng VNPay |
| Quản trị viên (Duyệt chủ trọ, phòng, Danh mục) | `/quan-tri` | `admin` |
| REST API JSON | `/api/rooms`, `/api/rooms/{id}`, `/api/appointments`, `/api/invoices/{id}/collect` | Công khai / Xác thực |

## 🧪 Kiểm thử & Thanh toán Sandbox
- Chạy bộ kiểm thử tự động PHPUnit (`9 tests, 47 assertions`):
  ```bash
  php artisan test
  ```
- Kịch bản kiểm thử thủ công REST API xem tại [api.http](api.http).
- Để bật thanh toán VNPay Sandbox trên môi trường riêng, cấu hình `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_URL` và `VNPAY_RETURN_URL` trong `.env`.
