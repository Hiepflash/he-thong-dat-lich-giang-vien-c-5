<?php
require_once __DIR__ . '/db.php';
$user = require_login();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Dashboard Sinh viên</title></head>
<body>
  <h2>Xin chào, <?= e($user['full_name']) ?> (Sinh viên)</h2>
  <ul>
    <li><a href="booking.php">Đặt lịch tư vấn giảng viên</a></li>
    <li><a href="appointment_action.php">Xem / hủy lịch hẹn của tôi</a></li>
    <li><a href="feedback.php">Đánh giá sau buổi tư vấn</a></li>
    <li><a href="auth.php">Đổi tài khoản / Đăng nhập lại</a></li>
  </ul>
</body>
</html>
