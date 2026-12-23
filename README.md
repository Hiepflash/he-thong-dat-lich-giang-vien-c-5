# Hệ thống đặt lịch tư vấn giảng viên (Nhóm C5)

## 1. Rà soát & thống nhất các form chính
1. **Form Đăng nhập / Đăng ký (`/auth.php`)**: xác thực tài khoản sinh viên/giảng viên, kiểm tra định dạng email và độ dài mật khẩu.
2. **Form Đặt lịch tư vấn (`/bookings/create.php`)**: đã tích hợp validation phía server, giữ giá trị cũ khi lỗi, chống XSS (`htmlspecialchars`), CSRF token, kiểm tra trùng lịch trong phiên và upload ảnh 3 lớp (chưa yêu cầu lưu CSDL).
3. **Form Quản lý khung giờ (`/slots/manage.php`)**: giảng viên tạo, mở/khóa khung giờ tiếp sinh viên.

## 2. Quy tắc validation & nghiệp vụ
- **Họ tên**: bắt buộc, chuẩn hóa khoảng trắng, 2–100 ký tự.
- **Mã SV / GV**: bắt buộc, 6–15 ký tự chữ/số không dấu.
- **Email**: bắt buộc, `FILTER_VALIDATE_EMAIL`, chuyển chữ thường.
- **Số điện thoại**: 10 chữ số đầu số VN (`^0[35789][0-9]{8}$`).
- **Ngày hẹn & khung giờ**: ngày hẹn `>= ngày hiện tại`; không cho phép đặt trùng giảng viên + ngày + khung giờ trong cùng phiên.
- **Nội dung**: bắt buộc, 10–500 ký tự.
- **Ảnh đại diện**: `<= 2 MB`, MIME thực tế (`finfo`) thuộc `image/jpeg|image/png|image/webp`, phần mở rộng khớp MIME.

## 3. Danh sách route dự kiến
| Route | Method | Vai trò | Chức năng |
| --- | --- | --- | --- |
| `/auth.php` | GET, POST | Public | Đăng nhập / Đăng ký |
| `/logout.php` | POST | Auth | Đăng xuất |
| `/student_dashboard.php` | GET | Student | Xem lịch đã đặt & giảng viên |
| `/bookings/create.php` | GET, POST | Student | Đặt lịch tư vấn (đã tích hợp validation) |
| `/bookings/cancel.php` | POST | Student | Hủy lịch hẹn |
| `/lecturer_dashboard.php` | GET | Lecturer | Danh sách sinh viên đặt lịch |
| `/slots/manage.php` | GET, POST | Lecturer | Quản lý khung giờ rảnh |

## 4. Wireframe
Xem tại `docs/wireframes/wireframe-buoi3.md`.

## 5. Phân công thành viên
- **Đinh Thị Linh Chi (Nhóm trưởng)**: rà soát luồng, tổng hợp README, kiểm thử tích hợp.
- **Nguyễn Ngọc Hà**: tích hợp form `bookings/create.php`, validation server, XSS/CSRF, upload 3 lớp, wireframe.
- **Phạm Đức Hiệp**: quản lý repo nhóm, cấu hình môi trường & CSDL dự kiến.
- **Đào Kim Ngọc**: hoàn thiện wireframe màn hình chính & giao diện dashboard.
- **Nguyễn Phương Thu**: luồng giảng viên (`lecturer_dashboard`, `slots/manage`) & kiểm thử hồi quy.
