<?php
$groupName = "Nhóm 5 - Phát triển Web Đặt lịch Giảng viên";
$groupIntro = "Chúng tôi là nhóm 5 sinh viên ngành Công nghệ thông tin cùng hợp tác thực hiện đồ án môn Lập trình Web. Nhóm hướng tới việc xây dựng hệ thống web gọn gàng, dễ sử dụng, áp dụng quy trình làm việc nhóm qua Git/GitHub và triển khai trên môi trường PHP - MySQL/MariaDB.";
$topic = [
    "title" => "Website đặt lịch tư vấn, hẹn gặp giảng viên",
    "tech" => "PHP, MySQL / MariaDB (XAMPP), HTML/CSS, Git",
    "summary" => "Hỗ trợ sinh viên xem khung giờ trống, đăng ký lịch hẹn gặp/tư vấn học tập hoặc đồ án với giảng viên và theo dõi trạng thái duyệt lịch."
];
$members = [
    ["name" => "Đinh Thị Linh Chi (Nhóm trưởng)", "role" => "Điều phối chung, quản lý tiến độ & kiểm thử hệ thống"],
    ["name" => "Nguyễn Ngọc Hà", "role" => "Phát triển giao diện & chức năng đặt lịch (HTML/CSS/PHP)"],
    ["name" => "Phạm Đức Hiệp", "role" => "Quản lý repository GitHub, cấu trúc dự án & tích hợp mã nguồn"],
    ["name" => "Đào Kim Ngọc", "role" => "Thiết kế cơ sở dữ liệu & viết truy vấn MySQL/MariaDB"],
    ["name" => "Nguyễn Phương Thu", "role" => "Xây dựng chức năng quản lý khung giờ & duyệt lịch của giảng viên"]
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giới thiệu nhóm - <?= htmlspecialchars($groupName) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <h1><?= htmlspecialchars($groupName) ?></h1>

    <h2>Giới thiệu về nhóm</h2>
    <p><?= htmlspecialchars($groupIntro) ?></p>

    <h2>Thành viên và phân công</h2>
    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Họ và tên</th>
                <th>Vai trò / Công việc</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $index => $m): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($m["name"]) ?></td>
                    <td><?= htmlspecialchars($m["role"]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Đề tài dự kiến</h2>
    <p><strong>Tên đề tài:</strong> <?= htmlspecialchars($topic["title"]) ?></p>
    <p><strong>Công nghệ dự kiến:</strong> <?= htmlspecialchars($topic["tech"]) ?></p>
    <p><strong>Mô tả:</strong> <?= htmlspecialchars($topic["summary"]) ?></p>
</body>
</html>
