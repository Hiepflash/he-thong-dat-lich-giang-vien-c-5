<?php
session_start();

$studentName = $_SESSION['user_name'] ?? 'Sinh viên';
$role        = $_SESSION['user_role'] ?? 'student';
$flash       = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$slots        = $_SESSION['slots'] ?? [];
$appointments = $_SESSION['appointments'] ?? [];

function h(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Sinh viên · Đặt lịch tư vấn</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="user-chip">
        <div class="brand-badge">C5</div>
        <div>
          <strong><?= h($studentName) ?></strong>
          <span class="role-pill"><?= $role === 'lecturer' ? 'Giảng viên' : 'Sinh viên' ?></span>
        </div>
      </div>
      <nav class="nav-links">
        <a class="nav-link" href="availability.php">Xem khung giờ rảnh</a>
        <a class="nav-link" href="booking.php">Đặt lịch tư vấn</a>
        <a class="nav-link" href="auth.php?mode=login">Đổi tài khoản / Đăng nhập lại</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php if ($flash !== ''): ?>
      <div class="alert alert-ok"><?= h($flash) ?></div>
    <?php endif; ?>

    <section class="kpi-grid">
      <div class="kpi"><div class="kpi-label">Khung giờ khả dụng</div><div class="kpi-value"><?= count($slots) ?></div></div>
      <div class="kpi"><div class="kpi-label">Lịch hẹn của bạn</div><div class="kpi-value"><?= count($appointments) ?></div></div>
      <div class="kpi"><div class="kpi-label">Vai trò hiện tại</div><div class="kpi-value">SV</div></div>
      <div class="kpi"><div class="kpi-label">Trạng thái</div><div class="kpi-value">Sẵn sàng</div></div>
    </section>

    <section class="card">
      <div class="card-head">
        <h2>Khung giờ giảng viên đang mở</h2>
        <a class="btn btn-sm btn-ok" href="booking.php">Đặt lịch ngay</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Ngày</th><th>Khung giờ</th><th>Địa điểm</th></tr></thead>
          <tbody>
            <?php if (empty($slots)): ?>
              <tr><td colspan="3" style="color: var(--muted); text-align: center;">Chưa có khung giờ nào trong session.</td></tr>
            <?php else: ?>
              <?php foreach ($slots as $s): ?>
                <tr>
                  <td><?= h($s['date']) ?></td>
                  <td><?= h($s['start'] . ' - ' . $s['end']) ?></td>
                  <td><?= h($s['location']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
