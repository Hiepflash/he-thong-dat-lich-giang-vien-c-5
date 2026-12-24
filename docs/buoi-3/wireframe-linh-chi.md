# Wireframe & Luồng giao diện — Hệ thống đặt lịch tư vấn giảng viên

- **Phụ trách:** Đinh Thị Linh Chi (`dinhthilinhchi02012007@gmail.com`)
- **Nhánh:** `buoi3/linh-chi`
- **Phạm vi:** Giao diện đăng nhập, trang đặt lịch của sinh viên, dashboard giảng viên, trạng thái phản hồi UI

## 1. Sơ đồ luồng màn hình (User Flow)

1. **Đăng nhập (`auth.php`)** → Kiểm tra vai trò (`student` / `lecturer` / `admin`).
2. **Nếu là `student`:** Vào danh sách giảng viên & khung giờ trống → Chọn giảng viên & slot → Mở form đặt lịch (`booking.php`) → Gửi (`appointment_action.php`) → Quay lại trang kèm thông báo thành công (PRG).
3. **Nếu là `lecturer`:** Vào dashboard giảng viên → Xem lịch hẹn chờ duyệt / đã xác nhận / đã hủy → Thao tác duyệt hoặc từ chối kèm lý do ngắn.
4. **Nếu sai quyền hoặc hết phiên:** Chặn truy cập (`403` hoặc chuyển hướng về `auth.php`).

## 2. Wireframe chi tiết từng màn hình

### Màn hình A — Đăng nhập (`auth.php`)
- **Header:** Logo hệ thống + tên học phần/nhóm.
- **Khối trung tâm:** Ô nhập định danh (email/MSSV), ô mật khẩu, nút **Đăng nhập**, vùng báo lỗi chung (không lộ tài khoản có tồn tại hay không).
- **Trạng thái đặc biệt:** Đang gửi (khóa nút tránh double submit), sai thông tin, hết phiên.

### Màn hình B — Đặt lịch tư vấn (`booking.php`)
- **Thanh điều hướng:** Link quay lại dashboard, thông tin sinh viên đang đăng nhập, nút Đăng xuất.
- **Cột trái (Chọn lịch):** Dropdown/thẻ giảng viên, danh sách khung giờ trống (hiển thị rõ ngày, giờ bắt đầu–kết thúc, trạng thái còn trống/đã kín).
- **Cột phải (Form đặt lịch):**
  - `student_mssv` (bắt buộc, chuẩn hóa chữ in hoa)
  - `topic` (bắt buộc, giới hạn độ dài)
  - `note` (tùy chọn, giới hạn ký tự)
  - Hidden `csrf_token` + nút **Xác nhận đặt lịch**
- **Phản hồi lỗi & XSS:** Hiển thị lỗi ngay dưới từng trường, giữ nguyên giá trị hợp lệ cũ; mọi nội dung hiển thị lại đều escape HTML.

### Màn hình C — Dashboard giảng viên (`lecturer_dashboard.php`)
- **Thanh lọc:** Lọc theo ngày, trạng thái (`Chờ duyệt`, `Đã duyệt`, `Đã hủy`).
- **Bảng lịch hẹn:** Sinh viên, MSSV, khung giờ, chủ đề, ghi chú (đã escape), nút **Duyệt** / **Từ chối**.
- **Trạng thái rỗng:** Hiển thị thông báo *"Hiện chưa có lịch tư vấn nào trong bộ lọc này"* kèm nút đặt lại bộ lọc.

## 3. Checklist giao diện & khả năng tiếp cận

- [ ] Nút hành động chính có nhãn rõ ràng, không dùng biểu tượng mơ hồ.
- [ ] Thông báo lỗi phân biệt được lỗi thiếu trường, sai định dạng, trùng slot và lỗi hệ thống.
- [ ] Bố cục responsive trên màn hình desktop và mobile (không vỡ bảng ngang nghiêm trọng).
- [ ] Kiểm tra hiển thị tiếng Việt có dấu và font chữ đồng nhất trên `assets/css/`.

## 4. Quy ước màu sắc & CSS chung (`assets/css/`)

| Thành phần UI | Mã màu / Quy tắc | Áp dụng chính |
| :--- | :--- | :--- |
| Hành động chính / Xác nhận | `#16a34a` (xanh lá) hoặc `#2563eb` (xanh dương) | Nút **Đặt lịch**, **Duyệt**, **Lưu** |
| Từ chối / Hủy / Cảnh báo nguy hiểm | `#dc2626` (đỏ) | Nút **Từ chối**, **Hủy lịch**, viền/chữ lỗi form |
| Nhãn trạng thái chờ | `#d97706` (hổ phách) | Badge **Chờ duyệt**, khung giờ sắp hết |
| Nền & viền trung tính | `#f8fafc` / `#cbd5e1` | Card, bảng lịch, ô nhập liệu mặc định |

## 5. Trạng thái rỗng, khung giờ trống & lỗi hệ thống

- **Chưa có giảng viên mở lịch trống (`booking.php`):** Hiển thị hộp thông báo *"Hiện chưa có khung giờ trống từ giảng viên"* kèm gợi ý chọn ngày khác hoặc quay lại dashboard (không để khung chọn trống trơn).
- **Khung giờ vừa bị người khác đặt:** Khóa/ẩn slot đó trên danh sách, báo *"Khung giờ này vừa được đặt, vui lòng chọn slot khác"* và giữ nguyên `topic` / `note` sinh viên đã nhập.
- **Lỗi kết nối / máy chủ (`500` hoặc lỗi CSDL):** Không đổ stack trace/SQL ra màn hình; hiển thị thông báo thân thiện *"Hệ thống đang bận, vui lòng thử lại sau"* và nút **Tải lại trang**.
- **Hết phiên hoặc sai vai trò (`401`/`403`):** Hiển thị lý do ngắn gọn + nút **Đăng nhập lại** dẫn về `auth.php`.
