# Hệ thống đặt lịch tư vấn, hẹn gặp giảng viên

## Giới thiệu đề tài
Website hỗ trợ sinh viên xem khung giờ trống, đặt lịch hẹn gặp và tư vấn học tập/đồ án với giảng viên, đồng thời theo dõi trạng thái xác nhận lịch.
- Công nghệ dự kiến: PHP, MySQL / MariaDB (XAMPP), HTML, CSS, Git.

## Cấu trúc thư mục cơ bản
- `public/`: Điểm vào và các trang web (`index.php`, `about.php`).
- `assets/css/`: File định dạng giao diện (`style.css`).
- `src/`: Mã nguồn xử lý nghiệp vụ đặt lịch và truy vấn dữ liệu.
- `config/`: Cấu hình kết nối cơ sở dữ liệu.

## Hướng dẫn chạy project trên máy local (macOS + XAMPP)
1. Mở **XAMPP** và khởi động **Apache** cùng **MySQL / MariaDB**.
2. Clone repository về thư mục `htdocs`:
3. Cấu hình database trong `config/` và import file `.sql` (nếu có) qua `phpMyAdmin` tại `http://localhost/phpmyadmin/`.
4. Mở trình duyệt và truy cập `http://localhost/he-thong-dat-lich-giang-vien-c-5/public/about.php`.
