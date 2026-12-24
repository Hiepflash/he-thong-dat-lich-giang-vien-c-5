# Quy tắc validation & nghiệp vụ — Đào Kim Ngọc

- **Ngày mở lịch (`slot_date`):** Bắt buộc, định dạng `YYYY-MM-DD`, không nhỏ hơn ngày hiện tại.
- **Khung giờ (`start_time`, `end_time`):** Bắt buộc, `start_time < end_time`, không trùng khung giờ đã mở của cùng giảng viên.
- **Phòng / link họp (`location`):** Bắt buộc, tối thiểu 2 ký tự, escape khi hiển thị.
- **Đặt lịch (`availability_id`):** Chỉ tài khoản `student` mới được đặt; slot phải ở trạng thái `open`.
- Đã rà soát và hoàn thiện phần việc Buổi 3.
