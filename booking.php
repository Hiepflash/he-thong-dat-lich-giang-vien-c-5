<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$user = require_login();
$role = strtolower(trim((string)($_SESSION['user_role'] ?? $_SESSION['role'] ?? ($user['role'] ?? ''))));
if ($role !== 'student') {
    http_response_code(403);
    exit('Chỉ tài khoản sinh viên mới có thể đặt lịch.');
}

$studentId = (int)$user['id'];
$errors = [];
$success = '';

// Lấy danh sách giảng viên
$lecturersStmt = $pdo->query(
    "SELECT id, full_name, email
     FROM users
     WHERE role = 'lecturer'
     ORDER BY full_name ASC"
);
$lecturers = $lecturersStmt->fetchAll(PDO::FETCH_ASSOC);

$selectedLecturerId = isset($_GET['lecturer_id']) && ctype_digit((string)$_GET['lecturer_id'])
    ? (int)$_GET['lecturer_id']
    : (int)($lecturers[0]['id'] ?? 0);

$selectedDate = $_GET['date'] ?? '';
if ($selectedDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = '';
}

// Xử lý submit đặt lịch
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Phiên làm việc không hợp lệ (CSRF). Vui lòng tải lại trang.';
    }

    $availabilityId = isset($_POST['availability_id']) && ctype_digit((string)$_POST['availability_id'])
        ? (int)$_POST['availability_id']
        : 0;
    $topic = trim((string)($_POST['topic'] ?? ''));
    $note  = trim((string)($_POST['note'] ?? ''));

    if ($availabilityId <= 0) {
        $errors[] = 'Vui lòng chọn một khung giờ trống trên bảng lịch.';
    }
    if ($topic === '' || mb_strlen($topic) > 200) {
        $errors[] = 'Vui lòng nhập chủ đề tư vấn (tối đa 200 ký tự).';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Khóa bản ghi khung giờ để tránh 2 sinh viên đặt cùng lúc
            $slotStmt = $pdo->prepare(
                "SELECT id, lecturer_id, slot_date, start_time, end_time, status
                 FROM lecturer_availabilities
                 WHERE id = :id
                 FOR UPDATE"
            );
            $slotStmt->execute([':id' => $availabilityId]);
            $slot = $slotStmt->fetch(PDO::FETCH_ASSOC);

            if (!$slot) {
                throw new RuntimeException('Khung giờ không tồn tại.');
            }
            if (($slot['status'] ?? '') !== 'open') {
                throw new RuntimeException('Khung giờ này đã được đặt hoặc không còn mở.');
            }

            // Kiểm tra đã có lịch hẹn pending/confirmed cho khung giờ này chưa
            $dupStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM appointments
                 WHERE availability_id = :aid
                   AND status IN ('pending', 'confirmed')"
            );
            $dupStmt->execute([':aid' => $availabilityId]);
            if ((int)$dupStmt->fetchColumn() > 0) {
                throw new RuntimeException('Khung giờ này vừa có người đặt.');
            }

            $insStmt = $pdo->prepare(
                "INSERT INTO appointments
                    (student_id, lecturer_id, availability_id, topic, note, status, created_at)
                 VALUES
                    (:student_id, :lecturer_id, :availability_id, :topic, :note, 'pending', NOW())"
            );
            $insStmt->execute([
                ':student_id'      => $studentId,
                ':lecturer_id'     => (int)$slot['lecturer_id'],
                ':availability_id' => $availabilityId,
                ':topic'           => $topic,
                ':note'            => $note !== '' ? $note : null,
            ]);

            $updSlot = $pdo->prepare(
                "UPDATE lecturer_availabilities
                 SET status = 'booked'
                 WHERE id = :id"
            );
            $updSlot->execute([':id' => $availabilityId]);

            $pdo->commit();

            $selectedLecturerId = (int)$slot['lecturer_id'];
            $selectedDate = (string)$slot['slot_date'];
            $success = sprintf(
                'Đặt lịch thành công (%s %s - %s). Trạng thái hiện tại: Chờ giảng viên duyệt.',
                $slot['slot_date'],
                substr((string)$slot['start_time'], 0, 5),
                substr((string)$slot['end_time'], 0, 5)
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}

// Lấy danh sách khung giờ của giảng viên đang chọn
$slots = [];
if ($selectedLecturerId > 0) {
    $sql = "SELECT
                a.id,
                a.slot_date,
                a.start_time,
                a.end_time,
                a.status,
                ap.status AS appointment_status,
                ap.student_id AS booked_by_student_id
            FROM lecturer_availabilities a
            LEFT JOIN appointments ap
                ON ap.availability_id = a.id
               AND ap.status IN ('pending', 'confirmed')
            WHERE a.lecturer_id = :lecturer_id";
    $params = [':lecturer_id' => $selectedLecturerId];

    if ($selectedDate !== '') {
        $sql .= " AND a.slot_date = :slot_date";
        $params[':slot_date'] = $selectedDate;
    } else {
        $sql .= " AND a.slot_date >= CURDATE()";
    }

    $sql .= " ORDER BY a.slot_date ASC, a.start_time ASC";

    $slotQuery = $pdo->prepare($sql);
    $slotQuery->execute($params);
    $slots = $slotQuery->fetchAll(PDO::FETCH_ASSOC);
}

// Gom khung giờ theo ngày để dựng bảng lịch
$slotsByDate = [];
$allTimes = [];
foreach ($slots as $s) {
    $dateKey = (string)$s['slot_date'];
    $timeKey = substr((string)$s['start_time'], 0, 5) . ' - ' . substr((string)$s['end_time'], 0, 5);
    $slotsByDate[$dateKey][$timeKey] = $s;
    $allTimes[$timeKey] = true;
}
ksort($allTimes);
$timeLabels = array_keys($allTimes);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đặt lịch tư vấn giảng viên</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 1000px; margin: 24px auto; padding: 0 16px; }
    .bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
    .msg-ok { background: #e8f7ee; border: 1px solid #2e7d32; padding: 10px 12px; margin-bottom: 14px; }
    .msg-err { background: #fdecea; border: 1px solid #c62828; padding: 10px 12px; margin-bottom: 14px; }
    .filter-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: end; margin-bottom: 18px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
    th { background: #f4f6f8; }
    .slot-btn { display: inline-block; width: 100%; padding: 6px; border: 1px solid #1976d2; background: #eef6ff; cursor: pointer; }
    .slot-btn.active { background: #1976d2; color: #fff; font-weight: bold; }
    .badge-booked { display: inline-block; padding: 4px 8px; background: #eee; color: #555; border-radius: 4px; font-size: 12px; }
    .badge-mine { background: #fff3cd; color: #7a5200; }
    .form-box { border: 1px solid #ddd; padding: 16px; background: #fafafa; }
    .form-row { margin-bottom: 12px; }
    label { display: block; font-weight: bold; margin-bottom: 4px; }
    input[type="text"], textarea, select { width: 100%; max-width: 520px; padding: 8px; box-sizing: border-box; }
    .submit-btn { padding: 10px 18px; background: #1976d2; color: #fff; border: none; cursor: pointer; }
  </style>
</head>
<body>
  <div class="bar">
    <h2>Đặt lịch tư vấn giảng viên</h2>
    <div>
      <a href="student_dashboard.php">Dashboard</a> |
      <a href="appointment_action.php">Lịch hẹn của tôi</a>
    </div>
  </div>

  <?php if ($success !== ''): ?>
    <div class="msg-ok"><?= e($success) ?></div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="msg-err">
      <?php foreach ($errors as $err): ?>
        <div><?= e($err) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="get" class="filter-form">
    <div>
      <label for="lecturer_id">Giảng viên</label>
      <select name="lecturer_id" id="lecturer_id" onchange="this.form.submit()">
        <?php foreach ($lecturers as $lec): ?>
          <option value="<?= (int)$lec['id'] ?>" <?= (int)$lec['id'] === $selectedLecturerId ? 'selected' : '' ?>>
            <?= e($lec['full_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="date">Ngày (tùy chọn)</label>
      <input type="date" name="date" id="date" value="<?= e($selectedDate) ?>">
    </div>
    <div>
      <button type="submit">Xem lịch</button>
      <?php if ($selectedDate !== ''): ?>
        <a href="booking.php?lecturer_id=<?= $selectedLecturerId ?>">Bỏ lọc ngày</a>
      <?php endif; ?>
    </div>
  </form>

  <form method="post" id="bookingForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="availability_id" id="availability_id" value="">

    <?php if (!$slotsByDate): ?>
      <p>Chưa có khung giờ nào được mở cho bộ lọc hiện tại.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Khung giờ</th>
            <?php foreach (array_keys($slotsByDate) as $dateCol): ?>
              <th><?= e($dateCol) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($timeLabels as $timeLabel): ?>
            <tr>
              <td><strong><?= e($timeLabel) ?></strong></td>
              <?php foreach (array_keys($slotsByDate) as $dateCol): ?>
                <?php $slot = $slotsByDate[$dateCol][$timeLabel] ?? null; ?>
                <td>
                  <?php if (!$slot): ?>
                    <span class="badge-booked">—</span>
                  <?php elseif ($slot['status'] === 'open' && empty($slot['appointment_status'])): ?>
                    <button type="button"
                            class="slot-btn"
                            data-slot-id="<?= (int)$slot['id'] ?>"
                            data-label="<?= e($dateCol . ' (' . $timeLabel . ')') ?>"
                            onclick="selectSlot(this)">
                      Chọn slot
                    </button>
                  <?php else: ?>
                    <?php $isMine = ((int)($slot['booked_by_student_id'] ?? 0) === $studentId); ?>
                    <span class="badge-booked <?= $isMine ? 'badge-mine' : '' ?>">
                      <?= $isMine ? 'Bạn đã đặt' : 'Đã kín' ?>
                    </span>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div class="form-box">
      <div class="form-row">
        <label>Khung giờ đã chọn</label>
        <div id="selectedSlotText">Chưa chọn khung giờ nào.</div>
      </div>

      <div class="form-row">
        <label for="topic">Chủ đề tư vấn</label>
        <input type="text" name="topic" id="topic" maxlength="200" required
               value="<?= e((string)($_POST['topic'] ?? '')) ?>"
               placeholder="Ví dụ: Góp ý kiến trúc CSDL / Chuẩn bị báo cáo nhóm">
      </div>

      <div class="form-row">
        <label for="note">Ghi chú thêm (tùy chọn)</label>
        <textarea name="note" id="note" rows="3"
                  placeholder="Câu hỏi cụ thể hoặc link tài liệu..."><?= e((string)($_POST['note'] ?? '')) ?></textarea>
      </div>

      <button type="submit" class="submit-btn">Xác nhận đặt lịch</button>
    </div>
  </form>

  <script>
    function selectSlot(btn) {
      document.querySelectorAll('.slot-btn.active').forEach(el => el.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById('availability_id').value = btn.dataset.slotId;
      document.getElementById('selectedSlotText').textContent = btn.dataset.label;
    }
  </script>
</body>
</html>