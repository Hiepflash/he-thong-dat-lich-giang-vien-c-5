# Wireframe & Thống nhất Form — Hệ thống đặt lịch tư vấn giảng viên (Buổi 3)

## 1. Đăng nhập / Đăng ký (/auth.php)
+--------------------------------------------------+
| [Logo] Hệ thống đặt lịch giảng viên              |
| Tab: [Đăng nhập] [Đăng ký]                       |
| Email / Mã SV-GV: [___________________________]  |
| Mật khẩu:         [___________________________]  |
| (Nếu Đăng ký) Họ tên, Vai trò (SV/GV)            |
| [ Đăng nhập ]  (Thông báo lỗi inline + CSRF)    |
+--------------------------------------------------+

## 2. Đặt lịch tư vấn (/bookings/create.php) — Đã tích hợp validation
+-----------------------------------+----------------------+
| Họ tên*        | Mã SV*           | Lịch trong phiên     |
| Email*         | SĐT*             | - SV / GV / Ngày /  |
| Giảng viên* [dropdown]            |   Khung giờ          |
| Chủ đề*     [dropdown]            | - Chống trùng lịch   |
| Ngày hẹn*      | Khung giờ*       |   trong phiên        |
| Nội dung* (10-500 ký tự)          |                      |
| Ảnh đại diện* (3 lớp kiểm tra)    |                      |
| [ Xác nhận đặt lịch ]             |                      |
+-----------------------------------+----------------------+

## 3. Quản lý khung giờ giảng viên (/slots/manage.php)
+--------------------------------------------------+
| Lọc theo ngày: [____]  [+ Thêm khung giờ]        |
| Bảng: Ngày | Khung giờ | Phòng | Trạng thái | Xóa|
+--------------------------------------------------+
