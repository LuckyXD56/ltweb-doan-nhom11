# SLIDE THUYẾT TRÌNH ĐỒ ÁN LTW19 — NHÓM W11

1. **Slide 1 — Trang bìa:** Đề tài `LTW19` — Website Tìm phòng trọ và Quản lý nhà trọ · Nhóm W11 (5 thành viên) · Học phần Thiết kế & Lập trình Web 2026.
2. **Slide 2 — Bài toán & Mục tiêu:** Hai phân hệ trên cùng dữ liệu (Tìm phòng cho Sinh viên & Quản lý khu trọ cho Chủ trọ/Quản lý), giải quyết hóa đơn điện nước hằng tháng và phân quyền theo từng khu trọ.
3. **Slide 3 — Công nghệ & Kiến trúc MVC:** Laravel `13.45.0` (PHP `8.4`), MySQL/MariaDB, Bootstrap 5, Chart.js, Leaflet + OpenStreetMap, VNPay Sandbox.
4. **Slide 4 — Phân công thành viên (Nhóm W11):** Bảng 5 thành viên mỗi người phụ trách trọn vẹn từ CSDL → Controller → Giao diện + Git commit riêng.
5. **Slide 5 — Thiết kế CSDL (15 bảng, chuẩn 3NF):** ERD gồm `khu_vuc`, `khu_tro`, `phong_tro`, `tien_ich` (`phong_tien_ich` n–n), `hop_dong`, `chi_so_dien_nuoc`, `hoa_don` + `chi_tiet_hoa_don`, `su_co`, `danh_gia_khu_tro`, `giao_dich_thanh_toan`, `dang_nhap_sai`.
6. **Slide 6 — Phân hệ 1: Tìm phòng & Bản đồ Leaflet:** Tìm kiếm tiếng Việt có/không dấu, lọc giá/diện tích/khoảng cách Haversine/tiện ích N–N, phân trang giữ bộ lọc, bản đồ OpenStreetMap.
7. **Slide 7 — Phân hệ 2: Quản lý khu trọ & Phân quyền theo phạm vi:** Chủ trọ tạo/khóa quản lý, gán `quan_ly_id` theo từng khu trọ; mọi truy vấn kiểm tra `KhuTro::accessibleBy()` và `isAccessibleBy()`.
8. **Slide 8 — Điểm khó 1: Giao dịch Hợp đồng (`DB::transaction` + `lockForUpdate`):** Khóa dòng `phong_tro` và ràng buộc `UNIQUE(phong_tro_id, active_flag)` chống thuê trùng phòng.
9. **Slide 9 — Điểm khó 2: Lập hóa đơn điện nước cả khu trong 1 giao dịch:** Tự lấy chỉ số cũ kỳ trước, kiểm tra chỉ số mới ≥ cũ, tách `chi_tiet_hoa_don`, khóa hóa đơn đã thu (`WHERE status = 'chua_thu'`).
10. **Slide 10 — Tích hợp mở rộng (VNPay Sandbox, Email, Sự cố kèm ảnh, Đánh giá):** Ký HMAC-SHA512, IPN chống xử lý lặp, gửi hóa đơn qua Mail, sinh viên báo sự cố kèm ảnh & đánh giá khu trọ.
11. **Slide 11 — Thống kê Chart.js & Quản trị Admin:** Biểu đồ doanh thu `GROUP BY` lọc theo khoảng ngày; Admin duyệt Chủ trọ mới, duyệt tin phòng đăng mới, CRUD danh mục.
12. **Slide 12 — Bảo mật & REST API:** `@csrf`, `{{ }}`, CSP nghiêm ngặt không inline JS/CSS, khóa Brute-force 429 sau 5 lần sai, tài khoản MySQL quyền tối thiểu, REST API JSON + `api.http`.
13. **Slide 13 — Kịch bản Demo trực tiếp:**
    - Bước 1 (`Khách`): Vào `/` lọc `"ton duc thang"`, xem bản đồ Leaflet, mở `/phong/2`.
    - Bước 2 (`Sinh viên 0904444444`): Đặt lịch xem phòng, xem `/sinh-vien`, in hợp đồng, gửi báo sự cố kèm ảnh.
    - Bước 3 (`Quản lý Khu A 0902222222`): Thử truy cập khu trọ của Khu B (bị chặn 403), lập hóa đơn hàng loạt kỳ mới cho Khu A, xác nhận thu tiền.
    - Bước 4 (`Chủ trọ 0901111111`): Xem biểu đồ Chart.js lọc khoảng ngày, phân quyền quản lý cho khu trọ.
    - Bước 5 (`Admin 0900000001`): Duyệt Chủ trọ chờ duyệt `0901333333` & duyệt tin phòng `P509`.
14. **Slide 14 — Kết luận & Hướng phát triển:** Tổng kết 8/8 bài kiểm thử PHPUnit (46 assertions) và triển khai HTTPS công khai.
