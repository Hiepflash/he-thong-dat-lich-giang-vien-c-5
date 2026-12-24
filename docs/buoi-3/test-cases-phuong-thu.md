cd /Applications/XAMPP/xamppfiles/htdocs/he-thong-dat-lich-giang-vien-c-5
cat <<'EOF' > docs/buoi-3/test-cases-phuong-thu.md
# Test Cases — Kiểm thử form đặt lịch tư vấn giảng viên (Nguyễn Phương Thu)

| Mã TC | Nhóm kiểm thử | Điều kiện tiên quyết | Dữ liệu / Thao tác đầu vào | Kết quả mong đợi |
| :--- | :--- | :--- | :--- | :--- |
| TC-01 | Bỏ trống trường bắt buộc | Đã đăng nhập vai trò `student`, mở `booking.php` | Để trống `lecturer_id`, `slot_id`, `student_mssv` hoặc `topic` rồi bấm **Đặt lịch** | Chặn gửi, báo lỗi tại đúng trường thiếu, giữ lại các giá trị hợp lệ đã nhập |
| TC-02 | Sai định dạng ngày/giờ | Đã đăng nhập vai trò `student`, mở `booking.php` | Nhập ngày không đúng `YYYY-MM-DD` (vd: `24/12/2026`) hoặc giờ sai `HH:MM` (vd: `25:99`) | Từ chối xử lý, hiển thị thông báo định dạng ngày/giờ không hợp lệ |
| TC-03 | Nhập ký tự XSS `<script>` | Đã đăng nhập vai trò `student`, mở `booking.php` | Nhập `<script>alert(1)</script>` vào `topic` hoặc `note` rồi gửi/xem lại | Không thực thi script; hiển thị dưới dạng văn bản thuần nhờ `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` |
| TC-04 | Sai vai trò `student` | Chưa đăng nhập hoặc đăng nhập bằng `lecturer` / `admin` | Gọi trực tiếp `appointment_action.php` (POST) hoặc mở form đặt lịch | Trả về `403 Forbidden` (hoặc chuyển hướng về trang đăng nhập/dashboard đúng quyền), không tạo lịch |
| TC-05 | Đặt lịch hợp lệ | Đã đăng nhập vai trò `student`, khung giờ còn trống | Chọn giảng viên, slot hợp lệ, MSSV đúng định dạng, chủ đề & ghi chú hợp lệ rồi gửi | Lưu bản ghi mới (qua Prepared Statement), báo đặt lịch thành công, hiển thị lại đúng trên danh sách |
EOF# Kiểm thử form & cập nhật README — Nguyễn Phương Thu

| ID | Nhóm dữ liệu | Input mẫu | Kỳ vọng |
| :--- | :--- | :--- | :--- |
| TC-01 | Dữ liệu đúng | `2026-12-25`, `09:30-11:00`, `P.204` | Hợp lệ, giữ giá trị đã nhập |
| TC-02 | Thiếu trường | Để trống `location` | Báo lỗi ngay tại trường phòng/link |
| TC-03 | Sai định dạng | `25/12/2026`, `start_time >= end_time` | Chặn submit, báo lỗi định dạng/khoảng |
| TC-04 | XSS | `<script>alert(1)</script>` | Hiển thị dạng văn bản an toàn, không chạy script |

- **Ghi chú:** Đúng phạm vi Buổi 3, chưa yêu cầu lưu dữ liệu vào CSDL[cite: 17].
- Đã rà soát và hoàn thiện phần việc Buổi 3.
