<?php
session_start();

$mode = ($_GET['mode'] ?? $_POST['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$errors = [];
$old = [
    'full_name' => '',
    'email'     => '',
    'role'      => 'student',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['role']      = in_array($_POST['role'] ?? '', ['student', 'lecturer'], true) ? $_POST['role'] : 'student';
    $password         = $_POST['password'] ?? '';

    if ($mode === 'register') {
        if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }
    }

    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email không đúng định dạng (VD: ten@domain.edu.vn).';
    }

    if ($password === '' || strlen($password) < 8) {
        $errors['password'] = 'Mật khẩu tối thiểu 8 ký tự.';
    }

        if (empty($errors)) {
        $detectedRole = $mode === 'register'
            ? $old['role']
            : (str_contains(strtolower($old['email']), 'gv') || str_contains(strtolower($old['email']), 'lecturer')
                ? 'lecturer'
                : 'student');

        $_SESSION['user_name']  = $old['full_name'] !== ''
            ? $old['full_name']
            : ($detectedRole === 'lecturer' ? 'Nguyễn Thị Vân Anh' : 'Sinh viên');
        $_SESSION['user_email'] = $old['email'];
        $_SESSION['user_role']  = $detectedRole;
        $_SESSION['flash']      = $mode === 'register' ? 'Đăng ký tài khoản thành công.' : 'Đăng nhập thành công.';
        header('Location: ' . ($detectedRole === 'lecturer' ? 'lecturer_dashboard.php' : 'student_dashboard.php'));
        exit;
    }
}

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $mode === 'register' ? 'Đăng ký' : 'Đăng nhập' ?> · Đặt lịch tư vấn giảng viên</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
  <main class="auth-card">
    <div class="auth-brand">
      <div class="brand-badge">C5</div>
      <div>
        <h1>Đặt lịch tư vấn giảng viên</h1>
        <p>Hệ thống quản lý khung giờ &amp; lịch hẹn</p>
      </div>
    </div>

    <div class="tabs" role="tablist">
      <a class="tab <?= $mode === 'login' ? 'active' : '' ?>" href="auth.php?mode=login">Đăng nhập</a>
      <a class="tab <?= $mode === 'register' ? 'active' : '' ?>" href="auth.php?mode=register">Đăng ký</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-err" style="margin-bottom: 14px;">
        Vui lòng kiểm tra lại <?= count($errors) ?> trường chưa hợp lệ bên dưới.
      </div>
    <?php endif; ?>

    <form method="post" action="auth.php?mode=<?= e($mode) ?>" novalidate>
      <input type="hidden" name="mode" value="<?= e($mode) ?>">

      <?php if ($mode === 'register'): ?>
        <div class="field">
          <label for="full_name">Họ và tên</label>
          <input id="full_name" name="full_name" type="text" value="<?= e($old['full_name']) ?>" class="<?= isset($errors['full_name']) ? 'invalid' : '' ?>" placeholder="VD: Nguyễn Ngọc Hà">
          <?php if (isset($errors['full_name'])): ?><div class="err"><?= e($errors['full_name']) ?></div><?php endif; ?>
        </div>

        <div class="field">
          <label for="role">Vai trò</label>
          <select id="role" name="role" class="<?= isset($errors['role']) ? 'invalid' : '' ?>">
            <option value="student" <?= $old['role'] === 'student' ? 'selected' : '' ?>>Sinh viên</option>
            <option value="lecturer" <?= $old['role'] === 'lecturer' ? 'selected' : '' ?>>Giảng viên</option>
          </select>
        </div>
      <?php endif; ?>

      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= e($old['email']) ?>" class="<?= isset($errors['email']) ? 'invalid' : '' ?>" placeholder="ten@domain.edu.vn">
        <?php if (isset($errors['email'])): ?><div class="err"><?= e($errors['email']) ?></div><?php endif; ?>
      </div>

      <div class="field">
        <label for="password">Mật khẩu</label>
        <div class="input-wrap">
          <input id="password" name="password" type="password" class="<?= isset($errors['password']) ? 'invalid' : '' ?>" placeholder="Ít nhất 8 ký tự">
          <button type="button" class="toggle-pw" id="togglePw">Hiện</button>
        </div>
        <div class="hint">Không chia sẻ mật khẩu trên máy dùng chung.</div>
        <?php if (isset($errors['password'])): ?><div class="err"><?= e($errors['password']) ?></div><?php endif; ?>
      </div>

      <button class="btn btn-primary" type="submit">
        <?= $mode === 'register' ? 'Tạo tài khoản' : 'Đăng nhập hệ thống' ?>
      </button>
    </form>
  </main>

  <script>
    const pw = document.getElementById('password');
    const btn = document.getElementById('togglePw');
    btn?.addEventListener('click', () => {
      const hidden = pw.type === 'password';
      pw.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Ẩn' : 'Hiện';
    });
  </script>
</body>
</html>
