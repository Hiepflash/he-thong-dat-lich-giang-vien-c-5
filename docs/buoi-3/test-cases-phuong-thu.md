# Test Cases — Kiểm thử luồng & form đặt lịch tư vấn giảng viên

- **Phụ trách:** Nguyễn Phương Thu (`npthu07@gmail.com`)
- **Nhánh:** `buoi3/phuong-thu`
- **Môi trường kiểm thử:** XAMPP (`localhost`), PHP + MySQL (`booking_db`)

## 1. Bảng test case chi tiết

| Mã TC | Nhóm | Điều kiện tiên quyết | Dữ liệu / Thao tác | Kết quả mong đợi | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- |
| TC-01 | Bắt buộc | Đã đăng nhập `student`, mở `booking.php` | Bỏ trống `lecturer_id`, `slot_id`, `student_mssv` hoặc `topic` rồi gửi | Chặn submit, báo lỗi đúng trường thiếu, giữ giá trị hợp lệ cũ | Chờ chạy |
| TC-02 | Định dạng | Đã đăng nhập `student`, mở `booking.php` | Nhập ngày `24/12/2026` hoặc giờ `25:99` | Từ chối xử lý, báo sai định dạng ngày/giờ | Chờ chạy |
| TC-03 | Độ dài / biên | Đã đăng nhập `student`, mở `booking.php` | `topic` 3 ký tự (dưới ngưỡng) hoặc > 120 ký tự; `note` > 500 ký tự | Báo lỗi độ dài rõ ràng, không lưu bản ghi | Chờ chạy |
| TC-04 | XSS (form) | Đã đăng nhập `student`, mở `booking.php` | Nhập `<script>alert(1)</script>` vào `topic` hoặc `note` | Không chạy JS, hiển thị chữ thuần qua `htmlspecialchars` | Chờ chạy |
| TC-05 | XSS (hiển thị) | Có lịch đã lưu chứa `" onmouseover="alert(1)` | Mở dashboard / danh sách lịch đã đặt | Không kích hoạt sự kiện, escape đúng ngữ cảnh HTML | Chờ chạy |
| TC-06 | CSRF | Đã đăng nhập `student`, có token phiên | Gửi POST tới `appointment_action.php` thiếu hoặc sai `csrf_token` | Trả về `419` / từ chối phiên, không tạo lịch | Chờ chạy |
| TC-07 | Phân quyền | Chưa đăng nhập hoặc đăng nhập `lecturer` / `admin` | Gọi trực tiếp `appointment_action.php` (POST) | Trả về `403` hoặc chuyển hướng đúng luồng quyền | Chờ chạy |
| TC-08 | Trùng slot | Đã đăng nhập `student`, slot đã được đặt trước | Chọn đúng `lecturer_id` + `slot_id` đã kín chỗ rồi gửi | Chặn đặt trùng, báo khung giờ không còn trống | Chờ chạy |
| TC-09 | Hợp lệ | Đã đăng nhập `student`, slot còn trống | Chọn giảng viên, slot, MSSV, chủ đề, ghi chú hợp lệ rồi gửi | Lưu bằng Prepared Statement, báo thành công, hiện đúng lịch | Chờ chạy |
| TC-10 | Reload / PRG | Vừa đặt lịch thành công ở `TC-09` | Bấm Refresh / F5 trên trình duyệt | Không gửi lại POST trùng lặp bản ghi | Chờ chạy |

## 2. Ghi chú khi đối chiếu mã nguồn thật

- Đối chiếu tên cột thật (`lecturer_id`, `slot_id`, `student_mssv`, `topic`, `note`) và mã lỗi HTTP (`403`, `419`) với `booking.php` và `appointment_action.php` trước khi đổi `Chờ chạy` thành `Pass/Fail`.
- Nếu nhóm chưa bật `csrf_token` ở `appointment_action.php`, giữ `TC-06` ở trạng thái `Chờ chạy` và ghi chú rõ phạm vi kiểm thử ở phần báo cáo buổi học.
