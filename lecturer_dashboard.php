<?php
session_start();

$lecturerName = $_SESSION['user_name'] ?? 'Nguyễn Thị Vân Anh';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if (!isset($_SESSION['slots'])) {
    $_SESSION['slots'] = [
        ['id' => 1, 'date' => '2026-12-26', 'start' => '08:30', 'end' => '10:30', 'location' => 'Phòng B204'],
        ['id' => 2, 'date' => '2026-12-28', 'start' => '14:00', 'end' => '16:00', 'location' => 'Google Meet'],
    ];
}
if (!isset($_SESSION['appointments'])) {
    $_SESSION['appointments'] = [
        ['id' => 101, 'student' => 'Trần Minh Khoa', 'topic' => 'Góp ý đề cương đồ án', 'time' => '2026-12-26 09:00', 'status' => 'pending'],
        ['id' => 102, 'student' => 'Lê Thu Trang', 'topic' => 'Review giao diện PHP', 'time' => '2026-12-28 14:30', 'status' => 'approved'],
    ];
}

$errors = [];
$slotInput = [
    'date'     => trim($_POST['slot_date'] ?? ''),
    'start'    => trim($_POST['start_time'] ?? ''),
    'end'      => trim($_POST['end_time'] ?? ''),
    'location' => trim($_POST['location'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_slot') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $slotInput['date'])) {
            $errors['slot_date'] = 'Vui lòng chọn ngày hợp lệ.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $slotInput['start']) || !preg_match('/^\d{2}:\d{2}$/', $slotInput['end']) || $slotInput['start'] >= $slotInput['end']) {
            $errors['time'] = 'Giờ bắt đầu phải nhỏ hơn giờ kết thúc.';
        }
        if ($slotInput['location'] === '' || mb_strlen($slotInput['location']) > 80) {
            $errors['location'] = 'Nhập phòng hoặc link họp (1–80 ký tự).';
        }
        if (empty($errors)) {
            $nextId = (empty($_SESSION['slots']) ? 0 : max(array_column($_SESSION['slots'], 'id'))) + 1;
            $_SESSION['slots'][] = [
                'id'       => $nextId,
                'date'     => $slotInput['date'],
                'start'    => $slotInput['start'],
                'end'      => $slotInput['end'],
                'location' => $slotInput['location'],
            ];
            $_SESSION['flash'] = 'Đã thêm khung giờ rảnh mới.';
            header('Location: lecturer_dashboard.php');
            exit;
        }
    } elseif ($action === 'delete_slot') {
        $id = (int)($_POST['slot_id'] ?? 0);
        $_SESSION['slots'] = array_values(array_filter($_SESSION['slots'], fn($s) => (int)$s['id'] !== $id));
        $_SESSION['flash'] = 'Đã xóa khung giờ.';
        header('Location: lecturer_dashboard.php');
        exit;
    } elseif ($action === 'set_status') {
        $id = (int)($_POST['appt_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $allowed = ['pending', 'approved', 'rejected', 'done'];
        if (in_array($status, $allowed, true)) {
            foreach ($_SESSION['appointments'] as &$appt) {
                if ((int)$appt['id'] === $id) {
                    $appt['status'] = $status;
                    break;
                }
            }
            unset($appt);
            $_SESSION['flash'] = 'Đã cập nhật trạng thái lịch hẹn.';
        }
        header('Location: lecturer_dashboard.php');
        exit;
    }
}

$filter = $_GET['status'] ?? 'all';
$appointments = $_SESSION['appointments'];
if (in_array($filter, ['pending', 'approved', 'rejected', 'done'], true)) {
    $appointments = array_values(array_filter($appointments, fn($a) => $a['status'] === $filter));
}

$countPending  = count(array_filter($_SESSION['appointments'], fn($a) => $a['status'] === 'pending'));
$countApproved = count(array_filter($_SESSION['appointments'], fn($a) => $a['status'] === 'approved'));
$countDone     = count(array_filter($_SESSION['appointments'], fn($a) => $a['status'] === 'done'));

function h(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function statusMeta(string $status): array {
    return match ($status) {
        'approved' => ['Đã duyệt', 'badge-approved'],
        'rejected' => ['Từ chối', 'badge-rejected'],
        'done'     => ['Hoàn tất', 'badge-done'],
        default    => ['Chờ duyệt', 'badge-pending'],
    };
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Giảng viên · Đặt lịch tư vấn</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="user-chip">
        <div class="brand-badge">C5</div>
        <div>
          <strong><?= h($lecturerName) ?></strong>
          <span class="role-pill">Giảng viên</span>
        </div>
      </div>
      <nav class="nav-links">
        <a class="nav-link" href="availability.php">Khung giờ rảnh</a>
        <a class="nav-link" href="booking.php">Trang đặt lịch SV</a>
        <a class="nav-link" href="auth.php?mode=login">Đổi tài khoản / Đăng nhập lại</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php if ($flash !== ''): ?>
      <div class="alert alert-ok"><?= h($flash) ?></div>
    <?php endif; ?>

    <section class="kpi-grid">
      <div class="kpi"><div class="kpi-label">Khung giờ đang mở</div><div class="kpi-value"><?= count($_SESSION['slots']) ?></div></div>
      <div class="kpi"><div class="kpi-label">Lịch chờ duyệt</div><div class="kpi-value"><?= $countPending ?></div></div>
      <div class="kpi"><div class="kpi-label">Đã duyệt</div><div class="kpi-value"><?= $countApproved ?></div></div>
      <div class="kpi"><div class="kpi-label">Hoàn tất</div><div class="kpi-value"><?= $countDone ?></div></div>
    </section>

    <section class="layout-2">
      <div class="card">
        <div class="card-head"><h2>Mở khung giờ rảnh</h2></div>
        <form method="post" novalidate>
          <input type="hidden" name="action" value="add_slot">
          <div class="field">
            <label for="slot_date">Ngày tư vấn</label>
            <input id="slot_date" name="slot_date" type="date" value="<?= h($slotInput['date']) ?>" class="<?= isset($errors['slot_date']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['slot_date'])): ?><div class="err"><?= h($errors['slot_date']) ?></div><?php endif; ?>
          </div>
          <div class="field">
            <label for="start_time">Giờ bắt đầu</label>
            <input id="start_time" name="start_time" type="time" value="<?= h($slotInput['start']) ?>" class="<?= isset($errors['time']) ? 'invalid' : '' ?>">
          </div>
          <div class="field">
            <label for="end_time">Giờ kết thúc</label>
            <input id="end_time" name="end_time" type="time" value="<?= h($slotInput['end']) ?>" class="<?= isset($errors['time']) ? 'invalid' : '' ?>">
            <?php if (isset($errors['time'])): ?><div class="err"><?= h($errors['time']) ?></div><?php endif; ?>
          </div>
          <div class="field">
            <label for="location">Phòng / Link họp</label>
            <input id="location" name="location" type="text" value="<?= h($slotInput['location']) ?>" class="<?= isset($errors['location']) ? 'invalid' : '' ?>" placeholder="VD: Phòng B204 hoặc Meet">
            <?php if (isset($errors['location'])): ?><div class="err"><?= h($errors['location']) ?></div><?php endif; ?>
          </div>
          <button class="btn btn-primary" type="submit">Lưu khung giờ</button>
        </form>
      </div>

      <div style="display: grid; gap: 20px;">
        <div class="card">
          <div class="card-head">
            <h2>Quản lý lịch hẹn sinh viên</h2>
            <form method="get" style="display: flex; gap: 8px; align-items: center;">
              <select name="status" onchange="this.form.submit()" style="width: auto; padding: 6px 10px;">
                <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                <option value="approved" <?= $filter === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
                <option value="done" <?= $filter === 'done' ? 'selected' : '' ?>>Hoàn tất</option>
                <option value="rejected" <?= $filter === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
              </select>
            </form>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Sinh viên</th><th>Nội dung</th><th>Thời gian</th><th>Trạng thái</th><th>Thao tác</th></tr>
              </thead>
              <tbody>
                <?php if (empty($appointments)): ?>
                  <tr><td colspan="5" style="color: var(--muted); text-align: center;">Không có lịch hẹn phù hợp.</td></tr>
                <?php else: ?>
                  <?php foreach ($appointments as $a): [$label, $cls] = statusMeta($a['status']); ?>
                    <tr>
                      <td><strong><?= h($a['student']) ?></strong></td>
                      <td><?= h($a['topic']) ?></td>
                      <td><?= h($a['time']) ?></td>
                      <td><span class="badge <?= h($cls) ?>"><?= h($label) ?></span></td>
                      <td>
                        <form method="post" class="actions">
                          <input type="hidden" name="action" value="set_status">
                          <input type="hidden" name="appt_id" value="<?= (int)$a['id'] ?>">
                          <button class="btn btn-sm btn-ok" name="status" value="approved" type="submit">Duyệt</button>
                          <button class="btn btn-sm btn-danger" name="status" value="rejected" type="submit">Từ chối</button>
                          <button class="btn btn-sm btn-warn" name="status" value="done" type="submit">Hoàn tất</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-head"><h2>Danh sách khung giờ đã mở</h2></div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Ngày</th><th>Khung giờ</th><th>Địa điểm</th><th>Thao tác</th></tr>
              </thead>
              <tbody>
                <?php foreach ($_SESSION['slots'] as $s): ?>
                  <tr>
                    <td><?= h($s['date']) ?></td>
                    <td><?= h($s['start'] . ' - ' . $s['end']) ?></td>
                    <td><?= h($s['location']) ?></td>
                    <td>
                      <form method="post">
                        <input type="hidden" name="action" value="delete_slot">
                        <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">Xóa</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
