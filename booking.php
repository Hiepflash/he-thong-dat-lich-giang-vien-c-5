<?php
require_once __DIR__ . '/db.php';
$user = require_login();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'CSRF không hợp lệ.';
    } else {
        $availId = (int)($_POST['availability_id'] ?? 0);
        $topic = trim($_POST['topic'] ?? '');
        $note = trim($_POST['note'] ?? '');

        if ($availId <= 0 || mb_strlen($topic) < 3) {
            $errors[] = 'Vui lòng chọn khung giờ và nhập chủ đề (>= 3 ký tự).';
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                $q = $pdo->prepare(
                    'SELECT id, lecturer_id, status FROM lecturer_availabilities
                     WHERE id = :id FOR UPDATE'
                );
                $q->execute(['id' => $availId]);
                $slot = $q->fetch();

                if (!$slot || $slot['status'] !== 'open') {
                    throw new RuntimeException('Khung giờ đã được đặt hoặc không tồn tại.');
                }

                $ins = $pdo->prepare(
                    'INSERT INTO appointments (student_id, lecturer_id, availability_id, topic, note)
                     VALUES (:sid, :lid, :aid, :topic, :note)'
                );
                $ins->execute([
                    'sid' => $user['id'],
                    'lid' => $slot['lecturer_id'],
                    'aid' => $availId,
                    'topic' => $topic,
                    'note' => $note !== '' ? $note : null,
                ]);

                $upd = $pdo->prepare("UPDATE lecturer_availabilities SET status = 'booked' WHERE id = :id");
                $upd->execute(['id' => $availId]);

                $pdo->commit();
                $success = 'Đặt lịch thành công, đang chờ giảng viên duyệt.';
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors[] = $ex->getMessage();
            }
        }
    }
}

$openSlots = $pdo->query(
    "SELECT a.id, a.slot_date, a.start_time, a.end_time, a.location, u.full_name AS lecturer_name
     FROM lecturer_availabilities a
     JOIN users u ON u.id = a.lecturer_id
     WHERE a.status = 'open'
     ORDER BY a.slot_date, a.start_time"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Đặt lịch giảng viên</title></head>
<body>
<h2>Đặt lịch tư vấn — <?= e($user['full_name']) ?></h2>
<p><a href="appointment_action.php">Lịch của tôi</a> | <a href="feedback.php">Đánh giá buổi hẹn</a></p>
<?php if ($success): ?><p style="color:green"><?= e($success) ?></p><?php endif; ?>
<?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
    <label>Khung giờ trống:
        <select name="availability_id" required>
            <option value="">-- Chọn --</option>
            <?php foreach ($openSlots as $s): ?>
                <option value="<?= (int)$s['id'] ?>">
                    <?= e($s['lecturer_name'] . ' | ' . $s['slot_date'] . ' ' . substr($s['start_time'],0,5) . '-' . substr($s['end_time'],0,5) . ' (' . $s['location'] . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>
    <label>Chủ đề: <input type="text" name="topic" required></label><br><br>
    <label>Ghi chú: <textarea name="note" rows="3"></textarea></label><br><br>
    <button type="submit">Gửi yêu cầu đặt lịch</button>
</form>
</body></html>
