<?php
$groupName = "Nhóm phát triển Hệ thống Đặt lịch Giảng viên";
$topic = [
    "title" => "Website đặt lịch tư vấn, hẹn gặp giảng viên",
    "tech" => "PHP, MySQL / MariaDB (XAMPP), HTML/CSS, Git",
    "summary" => "Hỗ trợ sinh viên xem khung giờ trống, đăng ký lịch tư vấn học tập/đồ án với giảng viên và theo dõi trạng thái duyệt lịch."
];
$members = [
    ["name" => "Thành viên 1", "role" => "Giao diện & trang web (HTML/CSS/PHP)"],
    ["name" => "Thành viên 2", "role" => "Cơ sở dữ liệu & cấu trúc lưu trữ"],
    ["name" => "Thành viên 3", "role" => "Nghiệp vụ đặt lịch, duyệt lịch & tích hợp"]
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

    <h2>Thành viên và phân công</h2>
    <table>
        <thead>
            <tr>
                <th>Thành viên</th>
                <th>Vai trò / Công việc</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $m): ?>
                <tr>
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
