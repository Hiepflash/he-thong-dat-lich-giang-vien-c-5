# Danh sách Routes & Phân quyền — Hệ thống đặt lịch tư vấn giảng viên

- **Phụ trách:** Phạm Đức Hiệp (`duchiep100209@gmail.com`)
- **Nhánh:** `buoi3/duc-hiep`
- **Phạm vi:** Định tuyến trang công khai, xác thực, luồng đặt lịch sinh viên, dashboard giảng viên, và quy tắc chuyển hướng

## 1. Bảng định tuyến chi tiết (Planned Routes)

| Đường dẫn (File / Route) | Method | Quyền truy cập | Mục đích & Chức năng chính | Chuyển hướng / Phản hồi |
| :--- | :--- | :--- | :--- | :--- |
| `about.php` | `GET` | Công khai (`public`) | Giới thiệu hệ thống và 5 thành viên nhóm | Render trang giới thiệu |
| `auth.php` | `GET` | Công khai (chưa đăng nhập) | Hiển thị form đăng nhập | Đã đăng nhập → chuyển về dashboard theo vai trò |
| `auth.php` | `POST` | Công khai | Xác thực tài khoản (`student` / `lecturer`), tạo session | Hợp lệ → `session_regenerate_id(true)` rồi redirect theo vai trò; lỗi → hiện lỗi trên form |
| `logout.php` | `POST` / `GET` | Đã đăng nhập | Hủy phiên đăng nhập (`session_destroy`) | Redirect về `auth.php` |
| `student_dashboard.php` | `GET` | `student` | Xem lịch hẹn đã đặt của sinh viên và link tạo lịch mới | Chưa đăng nhập → `auth.php`; sai vai trò → `403` |
| `booking.php` | `GET` | `student` | Chọn giảng viên, xem khung giờ trống, nhập thông tin đặt lịch | Chưa đăng nhập → `auth.php`; sai vai trò → `403` |
| `appointment_action.php` | `POST` | `student` / `lecturer` | Xử lý tạo lịch (`student`), duyệt hoặc hủy/từ chối (`lecturer`) | PRG: lưu xong redirect kèm flash message; sai CSRF → `419`; sai quyền → `403` |
| `lecturer_dashboard.php` | `GET` | `lecturer` | Xem danh sách lịch hẹn theo bộ lọc trạng thái/ngày | Chưa đăng nhập → `auth.php`; sai vai trò → `403` |
| `availability.php` | `GET` / `POST` | `lecturer` | Tạo/mở/đóng khung giờ rảnh của giảng viên | PRG: redirect về `availability.php` kèm thông báo |
| `feedback.php` | `GET` / `POST` | `student` / `lecturer` | Gửi ghi chú phản hồi sau buổi tư vấn | Lưu xong redirect về dashboard tương ứng |

## 2. Quy tắc bảo vệ Route & Chống truy cập trái phép

- **Kiểm tra phiên (`session`):** Mọi route yêu cầu quyền đều kiểm tra `$_SESSION['user_id']` và `$_SESSION['user_role']` ở đầu file trước khi xuất HTML hoặc thực thi truy vấn SQL.
- **Chống gửi trùng khi F5 (PRG — Post/Redirect/Get):** Các route `POST` (`appointment_action.php`, `availability.php`, `feedback.php`) xử lý xong đều `header('Location: ...'); exit;` kèm thông báo qua flash session.
- **Bảo vệ CSRF:** Mọi hành động thay đổi dữ liệu (`POST`) kiểm tra `csrf_token` bằng `hash_equals()`.
- **Mã phản hồi chuẩn:**
  - `302 Found`: Chuyển hướng khi chưa đăng nhập hoặc sau khi xử lý `POST`.
  - `403 Forbidden`: Đã đăng nhập nhưng truy cập nhầm trang của vai trò khác.
  - `405 Method Not Allowed`: Gọi `GET` trực tiếp vào endpoint chỉ nhận `POST` (như `appointment_action.php`).
  - `419`: Thiếu hoặc sai `csrf_token`.

## 3. Luồng điều hướng chính

- **Sinh viên:** `auth.php` → `student_dashboard.php` → `booking.php` → `appointment_action.php` (`POST`) → `booking.php?booked=1` / `student_dashboard.php`.
- **Giảng viên:** `auth.php` → `lecturer_dashboard.php` ⇄ `availability.php` → `appointment_action.php` (`POST`) → `lecturer_dashboard.php`.

## 4. Ma trận RBAC chi tiết theo tài nguyên

| Tài nguyên | `student` | `lecturer` | `admin` | Điều kiện sở hữu / ràng buộc |
| :--- | :--- | :--- | :--- | :--- |
| Khung giờ rảnh (`slots`) | Đọc slot trống | Tạo, sửa, đóng slot của mình | Đọc / quản trị | Chỉ giảng viên sở hữu mới được đổi lịch hoặc khóa slot |
| Lịch hẹn (`appointments`) | Tạo & hủy lịch của mình | Duyệt / từ chối lịch thuộc mình | Xem / điều phối | Kiểm tra `user_id` hoặc `lecturer_id` trước khi thao tác |
| Phản hồi (`feedback`) | Gửi / đọc phản hồi buổi học | Đọc / phản hồi lại | Xem tổng hợp | Chỉ thành viên tham gia buổi tư vấn mới được truy cập |

## 5. Tham số truy vấn & ràng buộc đầu vào tiêu biểu

- `lecturer_dashboard.php`: `status` (`pending`, `approved`, `cancelled`), `date` (`YYYY-MM-DD`), `page` (số nguyên dương); thiếu/sai thì fallback về bộ lọc mặc định.
- `booking.php`: `lecturer_id` (số nguyên dương); không hợp lệ thì báo chọn lại giảng viên.
- `appointment_action.php`: `action` (`create`, `approve`, `reject`, `cancel`), `csrf_token`; thiếu/sai trả `419` hoặc `403`.

## 6. Xử lý lỗi `404` & trang dự phòng

- Đường dẫn không tồn tại hoặc bản ghi không thuộc quyền: trả HTTP `404` / `403` bằng trang thông báo thân thiện, không lộ stack trace, SQL hay thông tin PDO/MySQL.
- Sau khi xử lý lỗi điều hướng, kèm nút quay lại dashboard đúng vai trò hoặc về `auth.php` nếu phiên đã hết hạn.
