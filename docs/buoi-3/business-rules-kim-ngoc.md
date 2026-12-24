# Quy tắc nghiệp vụ & Ràng buộc dữ liệu — Hệ thống đặt lịch tư vấn giảng viên

- **Phụ trách:** Đào Kim Ngọc (`shinranmaireal@gmail.com`)
- **Nhánh:** `buoi3/kim-ngoc`
- **Phạm vi:** Quy tắc đặt/hủy/duyệt lịch, vòng đời trạng thái, ràng buộc trường dữ liệu, chống trùng slot và quy tắc phản hồi

## 1. Quy tắc nghiệp vụ cốt lõi (Business Rules)

| Mã BR | Nhóm quy tắc | Nội dung quy tắc | Hành vi khi vi phạm |
| :--- | :--- | :--- | :--- |
| BR-01 | Phân quyền đặt lịch | Chỉ tài khoản có vai trò `student` đã đăng nhập mới được tạo lịch hẹn mới | Chặn truy cập (`403 Forbidden`) hoặc chuyển hướng về `auth.php` |
| BR-02 | Khung giờ hợp lệ | Sinh viên chỉ được chọn khung giờ (`slot`) đang ở trạng thái **còn trống** và có thời gian bắt đầu trong tương lai | Báo lỗi khung giờ không còn hiệu lực, không tạo bản ghi |
| BR-03 | Chống đặt trùng slot | Mỗi khung giờ (`lecturer_id` + `slot_id`) chỉ được gán cho tối đa **1 lịch hẹn** đang ở trạng thái `pending` hoặc `approved` | Từ chối yêu cầu, yêu cầu sinh viên chọn slot khác và giữ lại `topic`/`note` đã nhập |
| BR-04 | Giới hạn đặt lịch đồng thời | Một sinh viên không được đặt 2 lịch trùng nhau về mặt thời gian với cùng giảng viên hoặc vượt quá giới hạn lịch chờ duyệt (nếu nhóm bật giới hạn) | Thông báo rõ lý do vượt giới hạn hoặc trùng khung giờ cá nhân |
| BR-05 | Quyền duyệt / từ chối | Chỉ **giảng viên sở hữu khung giờ** (`lecturer_id` khớp phiên đăng nhập) mới được chuyển trạng thái lịch sang `approved` hoặc `rejected` | Chặn thao tác (`403 Forbidden`), không đổi trạng thái bản ghi |
| BR-06 | Quyền hủy lịch | Sinh viên chỉ được hủy lịch do chính mình tạo khi lịch còn ở trạng thái `pending` (hoặc trước giờ hẹn theo quy ước nhóm); khi hủy thành công, giải phóng lại slot trống | Từ chối hủy nếu sai chủ sở hữu hoặc lịch đã kết thúc |
| BR-07 | Phản hồi sau buổi hẹn | Chỉ sinh viên và giảng viên tham gia lịch đã `approved`/hoàn tất mới được gửi hoặc xem `feedback` của buổi đó | Chặn truy cập chéo sang lịch của người khác |

## 2. Vòng đời trạng thái lịch hẹn (State Lifecycle)

1. **`pending` (Chờ duyệt):** Trạng thái mặc định ngay khi sinh viên đặt lịch thành công. Slot tạm thời bị giữ để tránh người khác đặt trùng.
2. **`approved` (Đã duyệt):** Giảng viên xác nhận buổi tư vấn. Lịch hiển thị chính thức trên dashboard cả hai phía.
3. **`rejected` (Từ chối):** Giảng viên không thể nhận lịch (nên kèm lý do ngắn). Slot được giải phóng lại thành còn trống.
4. **`cancelled` (Đã hủy):** Sinh viên hoặc giảng viên hủy lịch trước buổi hẹn. Slot được giải phóng lại (nếu vẫn còn trong tương lai).
5. **Chuyển trạng thái không hợp lệ:** Không cho phép quay ngược từ `rejected` / `cancelled` sang `approved` mà không tạo yêu cầu mới.

## 3. Ràng buộc dữ liệu đầu vào (Validation Rules)

| Trường dữ liệu | Bắt buộc | Định dạng & Giới hạn | Ghi chú chuẩn hóa |
| :--- | :--- | :--- | :--- |
| `lecturer_id` | Có | Số nguyên dương, phải tồn tại trong danh sách giảng viên | Kiểm tra bằng `FILTER_VALIDATE_INT` |
| `slot_id` | Có | Số nguyên dương, thuộc đúng `lecturer_id` đã chọn | Kiểm tra trạng thái còn trống ở phía server |
| `student_mssv` | Có | Chỉ gồm chữ in hoa, số, dấu gạch ngang (`^[A-Z0-9-]{6,20}$`) | `trim()` + `strtoupper()` trước khi kiểm tra |
| `date` / `time` | Có (khi mở slot) | Ngày `YYYY-MM-DD`, giờ `HH:MM`, giờ kết thúc > giờ bắt đầu | Không cho tạo slot trong quá khứ |
| `topic` | Có | Độ dài từ **5 đến 120 ký tự**, không chứa ký tự điều khiển | `trim()`; luôn `htmlspecialchars` khi in ra |
| `note` | Không | Tối đa **500 ký tự**, không chứa ký tự điều khiển nguy hiểm | `trim()`; lưu nguyên bản qua Prepared Statement |

## 4. Xử lý cạnh tranh & toàn vẹn dữ liệu

- **Transaction khi đặt lịch:** Khi lưu lịch thật vào `booking_db`, nên kiểm tra trạng thái slot và cập nhật bản ghi trong cùng một transaction (hoặc đặt ràng buộc `UNIQUE` phù hợp) để tránh 2 sinh viên bấm đặt cùng lúc.
- **Bảo toàn dữ liệu form khi lỗi:** Khi vi phạm bất kỳ quy tắc `BR` hoặc validation nào, quay lại form với thông báo lỗi cụ thể dưới từng trường và giữ nguyên dữ liệu hợp lệ đã nhập.
- **An toàn hiển thị:** Mọi chuỗi do người dùng nhập (`topic`, `note`, lý do từ chối, `feedback`) khi xuất ra HTML đều đi qua `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.

## 5. Ma trận chuyển trạng thái (Allowed vs. Blocked Transitions)

| Trạng thái hiện tại | `pending` | `approved` | `rejected` | `cancelled` | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `pending` | — | Cho phép (giảng viên chủ slot) | Cho phép (giảng viên chủ slot) | Cho phép (chủ lịch / admin) | Có thể đính kèm ghi chú lý do |
| `approved` | Chặn | — | Chặn | Chỉ hủy theo quy định trước giờ hẹn | Nếu đổi lịch, tạo yêu cầu/slot mới |
| `rejected` | Chặn | Chặn | — | — | Muốn đặt lại phải tạo lịch mới |
| `cancelled` | Chặn | Chặn | — | — | Giải phóng slot nếu còn trong tương lai |

## 6. Điều kiện biên, múi giờ & ngoại lệ thời gian

- **Múi giờ chuẩn:** Thống nhất `Asia/Ho_Chi_Minh` (`+07:00`) cho cả kiểm tra phía server, hiển thị slot và so sánh mốc thời gian.
- **Khung giờ quá khứ:** Mọi slot có `start_at <= now()` không được phép đặt mới hoặc mở lại.
- **Ràng buộc thời lượng:** Giờ kết thúc phải lớn hơn giờ bắt đầu; kiểm tra chồng lấn khoảng thời gian (`start_a < end_b AND end_a > start_b`) nếu hệ thống hỗ trợ slot linh hoạt.
- **Hạn chót hủy/đổi:** Nếu áp dụng mốc cắt trước giờ tư vấn (ví dụ trước 12–24 giờ), yêu cầu trễ hạn báo lỗi rõ ràng thay vì tự động đổi trạng thái.

## 7. Chống race condition, kiểm toán (`audit`) & đối chiếu CSDL

- **Khóa đồng thời:** Kết hợp kiểm tra trạng thái trong giao dịch (`transaction`) và ràng buộc `UNIQUE` ở lớp CSDL (ví dụ cặp slot đang giữ) để ngăn 2 sinh viên đặt trùng cùng mili-giây.
- **Nhật ký thao tác (`audit`):** Ghi lại `actor_id`, `role`, `action` (`create`, `approve`, `reject`, `cancel`), `target_id`, thời điểm và lý do ngắn gọn để đối soát khi có tranh chấp.
- **Tách biệt lưu trữ & hiển thị:** Lưu dữ liệu chuẩn hóa qua Prepared Statement; không ghi đè/xóa mất lịch sử bằng `DELETE` cứng nếu cần báo cáo đối chiếu (ưu tiên đổi trạng thái hoặc lưu log).
