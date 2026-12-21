<?php
require_once __DIR__ . '/db.php';
$user = require_login();

if ($user['role'] !== 'lecturer') {
    http_response_code(403);
    exit('Chỉ giảng viên mới được mở lịch rảnh.');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'CSRF không hợp lệ.';
    } else {
        $slotDate = trim($_POST['slot_date'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $location = trim($_POST['location'] ?? '');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $slotDate)) {
            $errors[] = 'Ngày không hợp lệ.';
        }
        if ($startTime === '' || $endTime === '' || $startTime >= $endTime) {
            $errors[] = 'Giờ kết thúc phải lớn hơn giờ bắt đầu.';
        }
        if (mb_strlen($location) < 2) {
            $errors[] = 'Vui lòng nhập phòng/link họp.';
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO lecturer_availabilities (lecturer_id, slot_date, start_time, end_time, location)
                     VALUES (:lid, :d, :s, :e, :loc)'
                );
                $stmt->execute([
                    'lid' => $user['id'],
                    'd' => $slotDate,
                    's' => $startTime,
                    'e' => $endTime,
                    'loc' => $location,
                ]);
                $success = 'Đã thêm khung giờ rảnh.';
            } catch (PDOException $ex) {
                $errors[] = 'Khung giờ này đã tồn tại.';
            }
        }
    }
}

$slots = $pdo->prepare(
    'SELECT id, slot_date, start_time, end_time, location, status
     FROM lecturer_availabilities WHERE lecturer_id = :lid ORDER BY slot_date, start_time'
);
$slots->execute(['lid' => $user['id']]);
$rows = $slots->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Mở lịch rảnh</title></head>
<body>
<h2>Mở lịch tư vấn — <?= e($user['full_name']) ?></h2>
<p><a href="appointment_action.php">Quản lý lịch hẹn</a> | <a href="auth.php">Đăng xuất/Đổi TK</a></p>
<?php if ($success): ?><p style="color:green"><?= e($success) ?></p><?php endif; ?>
<?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
    <label>Ngày: <input type="date" name="slot_date" required></label><br><br>
    <label>Bắt đầu: <input type="time" name="start_time" required></label>
    <label>Kết thúc: <input type="time" name="end_time" required></label><br><br>
    <label>Phòng / Link: <input type="text" name="location" required></label><br><br>
    <button type="submit">Lưu khung giờ</button>
</form>
<h3>Danh sách khung giờ</h3>
<table border="1" cellpadding="6">
<tr><th>Ngày</th><th>Giờ</th><th>Địa điểm</th><th>Trạng thái</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
    <td><?= e($r['slot_date']) ?></td>
    <td><?= e(substr($r['start_time'], 0, 5) . ' - ' . substr($r['end_time'], 0, 5)) ?></td>
    <td><?= e($r['location']) ?></td>
    <td><?= e($r['status']) ?></td>
</tr>
<?php endforeach; ?>
</table>
</body></html>
