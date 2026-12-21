<?php
require_once __DIR__ . '/db.php';
$user = require_login();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'CSRF không hợp lệ.';
    } else {
        $apptId = (int)($_POST['appointment_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $decisionNote = trim($_POST['decision_note'] ?? '');

        $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = :id');
        $stmt->execute(['id' => $apptId]);
        $appt = $stmt->fetch();

        if (!$appt) {
            $errors[] = 'Không tìm thấy lịch hẹn.';
        } elseif ($user['role'] === 'lecturer' && (int)$appt['lecturer_id'] === (int)$user['id'] && in_array($action, ['approved', 'rejected', 'completed'], true)) {
            $upd = $pdo->prepare('UPDATE appointments SET status = :st, decision_note = :note WHERE id = :id');
            $upd->execute(['st' => $action, 'note' => $decisionNote !== '' ? $decisionNote : null, 'id' => $apptId]);
            if ($action === 'rejected') {
                $pdo->prepare("UPDATE lecturer_availabilities SET status = 'open' WHERE id = :aid")
                    ->execute(['aid' => $appt['availability_id']]);
            }
            $success = 'Đã cập nhật trạng thái lịch hẹn.';
        } elseif ((int)$appt['student_id'] === (int)$user['id'] && $action === 'cancelled') {
            $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :id")->execute(['id' => $apptId]);
            $pdo->prepare("UPDATE lecturer_availabilities SET status = 'open' WHERE id = :aid")
                ->execute(['aid' => $appt['availability_id']]);
            $success = 'Đã hủy lịch hẹn.';
        } else {
            $errors[] = 'Bạn không có quyền thực hiện thao tác này.';
        }
    }
}

$sql = ($user['role'] === 'lecturer')
    ? 'SELECT p.*, s.full_name AS student_name, a.slot_date, a.start_time
       FROM appointments p JOIN users s ON s.id = p.student_id JOIN lecturer_availabilities a ON a.id = p.availability_id
       WHERE p.lecturer_id = :uid ORDER BY p.created_at DESC'
    : 'SELECT p.*, l.full_name AS lecturer_name, a.slot_date, a.start_time
       FROM appointments p JOIN users l ON l.id = p.lecturer_id JOIN lecturer_availabilities a ON a.id = p.availability_id
       WHERE p.student_id = :uid ORDER BY p.created_at DESC';
$list = $pdo->prepare($sql);
$list->execute(['uid' => $user['id']]);
$items = $list->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Xử lý lịch hẹn</title></head>
<body>
<h2>Danh sách lịch hẹn — <?= e($user['full_name']) ?></h2>
<p><a href="availability.php">Mở lịch rảnh</a> | <a href="booking.php">Đặt lịch</a> | <a href="feedback.php">Đánh giá</a></p>
<?php if ($success): ?><p style="color:green"><?= e($success) ?></p><?php endif; ?>
<?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>
<table border="1" cellpadding="6">
<tr><th>Ngày/Giờ</th><th>Người liên quan</th><th>Chủ đề</th><th>Trạng thái</th><th>Thao tác</th></tr>
<?php foreach ($items as $it): ?>
<tr>
    <td><?= e($it['slot_date'] . ' ' . substr($it['start_time'],0,5)) ?></td>
    <td><?= e($user['role'] === 'lecturer' ? $it['student_name'] : $it['lecturer_name']) ?></td>
    <td><?= e($it['topic']) ?></td>
    <td><?= e($it['status']) ?></td>
    <td>
        <form method="POST" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="appointment_id" value="<?= (int)$it['id'] ?>">
            <?php if ($user['role'] === 'lecturer'): ?>
                <input type="text" name="decision_note" placeholder="Ghi chú duyệt">
                <button name="action" value="approved">Duyệt</button>
                <button name="action" value="rejected">Từ chối</button>
                <button name="action" value="completed">Hoàn tất</button>
            <?php else: ?>
                <button name="action" value="cancelled">Hủy lịch</button>
            <?php endif; ?>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>
</body></html>
