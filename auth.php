<?php
session_start();

$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=booking_db;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$mode = $_POST['mode'] ?? ($_GET['mode'] ?? 'login');
$errors = [];
$success = '';

$old = [
    'code' => '',
    'full_name' => '',
    'email' => '',
    'login_email' => '',
    'role' => 'student',
    'department_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
        $errors[] = 'Phiên gửi form không hợp lệ (CSRF). Vui lòng tải lại trang.';
    } elseif ($mode === 'login') {
        $loginEmail = trim($_POST['login_email'] ?? '');
        $password = $_POST['password'] ?? '';
        $old['login_email'] = $loginEmail;

        if ($loginEmail === '' || !filter_var($loginEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Vui lòng nhập email hợp lệ.';
        }
        if ($password === '') {
            $errors[] = 'Vui lòng nhập mật khẩu.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'SELECT id, code, full_name, email, password_hash, role, is_active
                 FROM users WHERE email = :email LIMIT 1'
            );
            $stmt->execute(['email' => $loginEmail]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'Email hoặc mật khẩu không chính xác.';
            } elseif ((int)$user['is_active'] !== 1) {
                $errors[] = 'Tài khoản đang bị khóa, vui lòng liên hệ quản trị viên.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'code' => $user['code'],
                    'full_name' => $user['full_name'],
                    'role' => $user['role'],
                ];
                $redirect = ($user['role'] === 'lecturer') ? 'lecturer_dashboard.php' : 'student_dashboard.php';
                header("Location: $redirect");
                exit;
            }
        }
    } elseif ($mode === 'register') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $fullName = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $role = $_POST['role'] ?? 'student';
        $departmentId = trim($_POST['department_id'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        $old = [
            'code' => $code,
            'full_name' => $fullName,
            'email' => $email,
            'login_email' => $old['login_email'],
            'role' => $role,
            'department_id' => $departmentId,
        ];

        if (!in_array($role, ['student', 'lecturer'], true)) {
            $role = 'student';
            $errors[] = 'Vai trò không hợp lệ.';
        }
        if ($code === '' || !preg_match('/^[A-Z0-9_-]{4,30}$/', $code)) {
            $errors[] = 'Mã SV/GV phải từ 4-30 ký tự chữ, số, gạch ngang hoặc gạch dưới.';
        }
        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Vui lòng nhập họ tên đầy đủ.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không đúng định dạng.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu tối thiểu 8 ký tự.';
        } elseif ($password !== $passwordConfirm) {
            $errors[] = 'Mật khẩu nhập lại không khớp.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email OR code = :code LIMIT 1');
            $check->execute(['email' => $email, 'code' => $code]);

            if ($check->fetch()) {
                $errors[] = 'Email hoặc mã SV/GV đã tồn tại trong hệ thống.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $deptVal = ($departmentId !== '' && ctype_digit($departmentId)) ? (int)$departmentId : null;

                $insert = $pdo->prepare(
                    'INSERT INTO users (code, full_name, email, password_hash, role, department_id)
                     VALUES (:code, :full_name, :email, :password_hash, :role, :department_id)'
                );
                $insert->execute([
                    'code' => $code,
                    'full_name' => $fullName,
                    'email' => $email,
                    'password_hash' => $hash,
                    'role' => $role,
                    'department_id' => $deptVal,
                ]);

                $success = 'Đăng ký thành công! Bạn có thể chuyển sang tab Đăng nhập.';
                $mode = 'login';
                $old['login_email'] = $email;
            }
        }
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập / Đăng ký - Đặt lịch giảng viên</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; margin: 0; padding: 32px 16px; }
        .card { max-width: 440px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        .tabs { display: flex; gap: 8px; margin-bottom: 20px; }
        .tabs button { flex: 1; padding: 10px; border: 1px solid #cbd5e1; background: #f8fafc; cursor: pointer; border-radius: 6px; font-weight: 600; }
        .tabs button.active { background: #1e40af; color: #fff; border-color: #1e40af; }
        .field { margin-bottom: 14px; }
        label { display: block; font-size: 14px; margin-bottom: 6px; font-weight: 600; }
        input, select { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; }
        .submit-btn { width: 100%; padding: 11px; background: #1e40af; color: #fff; border: none; border-radius: 6px; font-size: 15px; cursor: pointer; }
        .alert-err { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 10px 12px; border-radius: 6px; margin-bottom: 14px; }
        .alert-ok { background: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 10px 12px; border-radius: 6px; margin-bottom: 14px; }
        .hidden { display: none; }
    </style>
</head>
<body>
<div class="card">
    <div class="tabs">
        <button type="button" id="tab-login" class="<?= $mode === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">Đăng nhập</button>
        <button type="button" id="tab-register" class="<?= $mode === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">Đăng ký</button>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert-ok"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert-err">
            <ul style="margin: 0; padding-left: 18px;">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="auth.php" id="form-login" class="<?= $mode === 'login' ? '' : 'hidden' ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="mode" value="login">
        <div class="field">
            <label for="login_email">Email</label>
            <input type="email" id="login_email" name="login_email" value="<?= e($old['login_email']) ?>" required>
        </div>
        <div class="field">
            <label for="password">Mật khẩu</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="submit-btn">Đăng nhập</button>
    </form>

    <form method="POST" action="auth.php" id="form-register" class="<?= $mode === 'register' ? '' : 'hidden' ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="mode" value="register">
        <div class="field">
            <label for="role">Vai trò</label>
            <select id="role" name="role">
                <option value="student" <?= $old['role'] === 'student' ? 'selected' : '' ?>>Sinh viên</option>
                <option value="lecturer" <?= $old['role'] === 'lecturer' ? 'selected' : '' ?>>Giảng viên</option>
            </select>
        </div>
        <div class="field">
            <label for="code">Mã SV / Mã GV</label>
            <input type="text" id="code" name="code" value="<?= e($old['code']) ?>" required>
        </div>
        <div class="field">
            <label for="full_name">Họ và tên</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="field">
            <label for="department_id">Mã khoa / bộ môn (tùy chọn)</label>
            <input type="text" id="department_id" name="department_id" value="<?= e($old['department_id']) ?>">
        </div>
        <div class="field">
            <label for="reg_password">Mật khẩu (tối thiểu 8 ký tự)</label>
            <input type="password" id="reg_password" name="password" required>
        </div>
        <div class="field">
            <label for="password_confirm">Nhập lại mật khẩu</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
        <button type="submit" class="submit-btn">Tạo tài khoản</button>
    </form>
</div>

<script>
function switchTab(mode) {
    const isLogin = mode === 'login';
    document.getElementById('form-login').classList.toggle('hidden', !isLogin);
    document.getElementById('form-register').classList.toggle('hidden', isLogin);
    document.getElementById('tab-login').classList.toggle('active', isLogin);
    document.getElementById('tab-register').classList.toggle('active', !isLogin);
}
</script>
</body>
</html>
