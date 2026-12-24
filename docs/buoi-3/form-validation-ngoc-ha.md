# Form validation & chống XSS — Nguyễn Ngọc Hà

- **Phạm vi:** `auth.php` và `booking.php` (kế thừa từ bài thực hành cá nhân Buổi 2).
- **Kiểm tra phía server:** Bắt buộc nhập, kiểm tra định dạng (`YYYY-MM-DD`, `HH:MM`), độ dài/khoảng giá trị, kiểm tra quyền `student`.
- **Trải nghiệm khi lỗi:** Báo lỗi ngay tại trường tương ứng, giữ lại các giá trị hợp lệ người dùng đã nhập.
- **Chuẩn hóa & chống XSS:** `trim()` đầu vào trước khi xử lý; mọi dữ liệu hiển thị lại đều qua `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Rà soát lại luồng kiểm tra form và escape output trên nhánh buoi3/ngoc-ha.
