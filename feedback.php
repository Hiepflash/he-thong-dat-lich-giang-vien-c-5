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
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($apptId <= 0 || $rating < 1 || $rating > 5) {
            $errors[] = 'Vui lòng chọn buổi hẹn và mức đánh giá từ 1 đến 5.';
        }

        if (empty($errors)) {
            $chk = $pdo->prepare(
                "SELECT id FROM appointments WHERE id = :id AND student_id = :sid AND status IN ('approved','completed')"
            );
            $chk->execute(['id' => $apptId, 'sid' => $user['id']]);
            if (!$chk->fetch()) {
                $errors[] = 'Chỉ có thể đánh giá buổi hẹn của bạn đã duyệt hoặc hoàn tất.';
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO appointment_feedbacks (appointment_id, student_id, rating, comment)
                     VALUES (:aid, :sid, :r, :c)
                     ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)'
                );
                $ins->execute([
                    'aid' => $apptId,
                    'sid' => $user['id'],
                    'r' => $rating,
                    'c' => $comment !== '' ? $comment : null,
                ]);
                $success = 'Đã lưu đánh giá.';
            }
        }
    }
}

$appts = $pdo->prepare(
    "SELECT p.id, p.topic, a.slot_date, u.full_name AS lecturer_name
     FROM appointments p
     JOIN lecturer_availabilities a ON a.id = p.availability_id
     JOIN users u ON u.id = p.lecturer_id
     WHERE p.student_id = :sid AND p.status IN ('approved','completed')
     ORDER BY a.slot_date DESC"
);
$appts->execute(['sid' => $user['id']]);
$rows = $appts->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Đánh giá buổi tư vấn</title></head>
<body>
<h2>Đánh giá buổi tư vấn — <?= e($user['full_name']) ?></h2>
<p><a href="booking.php">Đặt lịch</a> | <a href="appointment_action.php">Lịch của tôi</a></p>
<?php if ($success): ?><p style="color:green"><?= e($success) ?></p><?php endif; ?>
<?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
    <label>Buổi hẹn:
        <select name="appointment_id" required>
            <option value="">-- Chọn --</option>
            <?php foreach ($rows as $r): ?>
                <option value="<?= (int)$r['id'] ?>"><?= e($r['slot_date'] . ' - ' . $r['lecturer_name'] . ' (' . $r['topic'] . ')') ?></option>
            <?php endforeach; ?>
        </select>
    </label><br><br>
    <label>Điểm (1–5): <input type="number" name="rating" min="1" max="5" value="5" required></label><br><br>
    <label>Nhận xét: <textarea name="comment" rows="3"></textarea></label><br><br>
    <button type="submit">Gửi đánh giá</button>
</form>
</body></html>
