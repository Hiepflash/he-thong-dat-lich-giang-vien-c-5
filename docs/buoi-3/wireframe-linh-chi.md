# Wireframe & Luồng giao diện Buổi 3 — Đinh Thị Linh Chi

- **Đăng nhập / Đăng ký (`auth.php`):** Nhập email/mã, mật khẩu (có nút ẩn/hiện), chọn vai trò (Sinh viên / Giảng viên), hiển thị lỗi từng trường và giữ dữ liệu hợp lệ.
- **Dashboard Sinh viên (`student_dashboard.php`):** Liên kết tới `availability.php`, `booking.php`, đổi tài khoản, xem tổng quan lịch hẹn.
- **Đặt lịch tư vấn (`booking.php`):** Chọn giảng viên, lọc ngày, lưới khung giờ theo ngày/giờ, form `#bookingForm` (ẩn `availability_id` + CSRF token).
- **Quản lý khung giờ & duyệt lịch (`availability.php`, `lecturer_dashboard.php`):** Form mở lịch rảnh (`slot_date`, `start_time`, `end_time`, `location`) và danh sách chờ duyệt.
- Đã rà soát và hoàn thiện phần việc Buổi 3.
