# Test Cases — Kiểm thử đăng nhập & phiên xác thực (`auth.php`)

- **Phụ trách:** Nguyễn Phương Thu (`npthu07@gmail.com`)
- **Nhánh:** `buoi3/phuong-thu`
- **Phạm vi:** `auth.php`, chuyển hướng sau đăng nhập (`student` / `lecturer` / `admin`), kiểm soát phiên

## 1. Bảng test case đăng nhập

| Mã TC | Nhóm | Điều kiện tiên quyết | Dữ liệu / Thao tác | Kết quả mong đợi | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- |
| AUTH-01 | Bắt buộc | Đang ở `auth.php`, chưa đăng nhập | Bỏ trống email/MSSV hoặc mật khẩu rồi gửi | Chặn đăng nhập, báo lỗi đúng trường thiếu, giữ lại định danh đã nhập | Chờ chạy |
| AUTH-02 | Sai thông tin | Tài khoản tồn tại trong hệ thống | Nhập đúng tài khoản nhưng sai mật khẩu | Từ chối đăng nhập, báo thông báo chung (không lộ tài khoản có tồn tại hay không) | Chờ chạy |
| AUTH-03 | Định dạng | Đang ở `auth.php` | Nhập email sai định dạng hoặc khoảng trắng thừa đầu/cuối | Chuẩn hóa/kiểm tra trước khi xử lý, báo lỗi định dạng rõ ràng | Chờ chạy |
| AUTH-04 | XSS | Đang ở `auth.php` | Nhập `<script>alert(1)</script>` vào ô tài khoản rồi gửi | Không thực thi script, hiển thị lại dạng văn bản thuần qua `htmlspecialchars` | Chờ chạy |
| AUTH-05 | Phân luồng `student` | Tài khoản `student` hợp lệ | Đăng nhập thành công | Tạo phiên mới, chuyển hướng tới dashboard/trang đặt lịch của sinh viên | Chờ chạy |
| AUTH-06 | Phân luồng `lecturer` | Tài khoản `lecturer` hợp lệ | Đăng nhập thành công | Tạo phiên mới, chuyển hướng tới dashboard giảng viên, chặn truy cập trang sinh viên | Chờ chạy |
| AUTH-07 | CSRF | Đang ở `auth.php` có token phiên | Gửi POST đăng nhập thiếu hoặc sai `csrf_token` | Từ chối yêu cầu, không thiết lập phiên đăng nhập | Chờ chạy |
| AUTH-08 | Đăng xuất & quay lại | Đã đăng nhập thành công | Bấm Đăng xuất rồi bấm Back trên trình duyệt | Không truy cập lại được trang yêu cầu đăng nhập bằng phiên cũ | Chờ chạy |

## 2. Ghi chú đối chiếu

- Đối chiếu tên trường input, cơ chế `session_regenerate_id(true)` và đường dẫn chuyển hướng với `auth.php` trước khi cập nhật `Chờ chạy` thành `Pass/Fail`.
- Giữ tệp này tách biệt với `docs/buoi-3/test-cases-phuong-thu.md` để dễ chấm riêng từng luồng theo rubric.
