# Kiểm thử form & cập nhật README — Nguyễn Phương Thu

| ID | Nhóm dữ liệu | Input mẫu | Kỳ vọng |
| :--- | :--- | :--- | :--- |
| TC-01 | Dữ liệu đúng | `2026-12-25`, `09:30-11:00`, `P.204` | Hợp lệ, giữ giá trị đã nhập |
| TC-02 | Thiếu trường | Để trống `location` | Báo lỗi ngay tại trường phòng/link |
| TC-03 | Sai định dạng | `25/12/2026`, `start_time >= end_time` | Chặn submit, báo lỗi định dạng/khoảng |
| TC-04 | XSS | `<script>alert(1)</script>` | Hiển thị dạng văn bản an toàn, không chạy script |

- **Ghi chú:** Đúng phạm vi Buổi 3, chưa yêu cầu lưu dữ liệu vào CSDL[cite: 17].
- Đã rà soát và hoàn thiện phần việc Buổi 3.
