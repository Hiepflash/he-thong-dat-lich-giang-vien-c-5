<?php
require_once __DIR__ . '/db.php';
$user = require_login();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Dashboard Giảng viên</title></head>
<body>
  <h2>Xin chào, <?= e($user['full_name']) ?> (Giảng viên)</h2>
  <ul>
    <li><a href="availability.php">Mở / xem khung giờ rảnh</a></li>
    <li><a href="appointment_action.php">Duyệt / từ chối / hoàn tất lịch hẹn</a></li>
    <li><a href="auth.php">Đổi tài khoản / Đăng nhập lại</a></li>
  </ul>
</body>
</html>
