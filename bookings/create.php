<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['group_booking_history']) || !is_array($_SESSION['group_booking_history'])) {
    $_SESSION['group_booking_history'] = [];
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalize_spaces(string $value): string
{
    $trimmed = trim($value);
    return preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;
}

$lecturers = [
    'GV01 - TS. Trần Minh Khoa (CNTT)',
    'GV02 - ThS. Lê Thu Hà (Hệ thống thông tin)',
    'GV03 - PGS. Phạm Quang Vinh (An toàn thông tin)',
];

$topics = [
    'Đặt lịch tư vấn học phần',
    'Hỗ trợ đồ án / khóa luận',
    'Phúc khảo / trao đổi điểm',
    'Hỗ trợ kỹ thuật hệ thống',
];

$slots = [
    '08:00 - 09:00',
    '09:30 - 10:30',
    '14:00 - 15:00',
    '15:30 - 16:30',
];

$today = date('Y-m-d');
$old = [
    'full_name'    => '',
    'student_code' => '',
    'email'        => '',
    'phone'        => '',
    'lecturer'     => $lecturers[0],
    'topic'        => $topics[0],
    'booking_date' => $today,
    'time_slot'    => $slots[0],
    'message'      => '',
];
$errors = [];
$submitted = null;
$uploadedAvatarRel = null;

$uploadDir = __DIR__ . '/../uploads/avatars';
$uploadWebBase = '../uploads/avatars';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_history') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['group_booking_history'] = [];
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'create_booking') === 'create_booking') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors['form'] = 'Phiên gửi biểu mẫu không hợp lệ (CSRF). Vui lòng tải lại trang.';
    }

    $old['full_name']    = normalize_spaces((string)($_POST['full_name'] ?? ''));
    $old['student_code'] = strtoupper(trim((string)($_POST['student_code'] ?? '')));
    $old['email']        = strtolower(trim((string)($_POST['email'] ?? '')));
    $old['phone']        = preg_replace('/\s+/', '', trim((string)($_POST['phone'] ?? ''))) ?? '';
    $rawLecturer         = trim((string)($_POST['lecturer'] ?? ''));
    $old['lecturer']     = in_array($rawLecturer, $lecturers, true) ? $rawLecturer : $lecturers[0];
    $rawTopic            = trim((string)($_POST['topic'] ?? ''));
    $old['topic']        = in_array($rawTopic, $topics, true) ? $rawTopic : $topics[0];
    $old['booking_date'] = trim((string)($_POST['booking_date'] ?? ''));
    $rawSlot             = trim((string)($_POST['time_slot'] ?? ''));
    $old['time_slot']    = in_array($rawSlot, $slots, true) ? $rawSlot : $slots[0];
    $old['message']      = trim((string)($_POST['message'] ?? ''));

    if ($old['full_name'] === '') {
        $errors['full_name'] = 'Vui lòng nhập họ tên.';
    } elseif (mb_strlen($old['full_name'], 'UTF-8') < 2 || mb_strlen($old['full_name'], 'UTF-8') > 100) {
        $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
    }

    if ($old['student_code'] === '') {
        $errors['student_code'] = 'Vui lòng nhập mã sinh viên.';
    } elseif (!preg_match('/^[A-Z0-9]{6,15}$/', $old['student_code'])) {
        $errors['student_code'] = 'Mã SV gồm 6–15 ký tự chữ/số không dấu.';
    }

    if ($old['email'] === '') {
        $errors['email'] = 'Vui lòng nhập email.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email chưa đúng định dạng.';
    }

    if ($old['phone'] === '') {
        $errors['phone'] = 'Vui lòng nhập số điện thoại.';
    } elseif (!preg_match('/^0[35789][0-9]{8}$/', $old['phone'])) {
        $errors['phone'] = 'Số điện thoại 10 số VN chưa hợp lệ.';
    }

    if (!in_array($rawLecturer, $lecturers, true)) {
        $errors['lecturer'] = 'Giảng viên không hợp lệ.';
    }
    if (!in_array($rawTopic, $topics, true)) {
        $errors['topic'] = 'Chủ đề không hợp lệ.';
    }
    if (!in_array($rawSlot, $slots, true)) {
        $errors['time_slot'] = 'Khung giờ không hợp lệ.';
    }

    if ($old['booking_date'] === '') {
        $errors['booking_date'] = 'Vui lòng chọn ngày hẹn.';
    } else {
        $dt = DateTime::createFromFormat('Y-m-d', $old['booking_date']);
        if (!$dt || $dt->format('Y-m-d') !== $old['booking_date']) {
            $errors['booking_date'] = 'Ngày hẹn không hợp lệ.';
        } elseif ($old['booking_date'] < $today) {
            $errors['booking_date'] = 'Ngày hẹn không được nhỏ hơn ' . $today . '.';
        }
    }

    $msgLen = mb_strlen($old['message'], 'UTF-8');
    if ($old['message'] === '') {
        $errors['message'] = 'Vui lòng nhập nội dung trao đổi.';
    } elseif ($msgLen < 10 || $msgLen > 500) {
        $errors['message'] = 'Nội dung phải từ 10 đến 500 ký tự.';
    }

    // Kiểm tra trùng lịch trong phiên (quy tắc nghiệp vụ nhóm)
    if (!isset($errors['booking_date']) && !isset($errors['time_slot']) && !isset($errors['lecturer'])) {
        foreach ($_SESSION['group_booking_history'] as $row) {
            if (
                $row['lecturer'] === $old['lecturer'] &&
                $row['booking_date'] === $old['booking_date'] &&
                $row['time_slot'] === $old['time_slot']
            ) {
                $errors['time_slot'] = 'Khung giờ này của giảng viên đã có lịch trong phiên.';
                break;
            }
        }
    }

    // Upload ảnh đại diện 3 lớp
    $file = $_FILES['avatar'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors['avatar'] = 'Vui lòng chọn ảnh đại diện.';
    } elseif (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errors['avatar'] = 'Tải tệp lên thất bại.';
    } else {
        $tmpPath = (string)($file['tmp_name'] ?? '');
        $size    = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            $errors['avatar'] = 'Ảnh tối đa 2 MB.';
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = is_file($tmpPath) ? $finfo->file($tmpPath) : false;
        $ext   = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        $map   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if (!isset($errors['avatar'])) {
            if (!is_string($mime) || !isset($map[$mime])) {
                $errors['avatar'] = 'Chỉ chấp nhận JPG, PNG hoặc WEBP.';
            } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ($ext === 'jpeg' ? 'jpg' : $ext) !== $map[$mime]) {
                $errors['avatar'] = 'Phần mở rộng không khớp định dạng ảnh thực tế.';
            }
        }

        if (!isset($errors['avatar'])) {
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $errors['avatar'] = 'Không tạo được thư mục uploads/avatars.';
            } else {
                $safeName = 'avatar_' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
                if (!move_uploaded_file($tmpPath, $uploadDir . '/' . $safeName)) {
                    $errors['avatar'] = 'Không lưu được ảnh đại diện.';
                } else {
                    $uploadedAvatarRel = $uploadWebBase . '/' . $safeName;
                }
            }
        }
    }

    if (!$errors) {
        $submitted = $old + ['avatar' => $uploadedAvatarRel, 'created_at' => date('d/m/Y H:i')];
        array_unshift($_SESSION['group_booking_history'], $submitted);
        $_SESSION['group_booking_history'] = array_slice($_SESSION['group_booking_history'], 0, 8);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đặt lịch tư vấn giảng viên — Nhóm C5</title>
  <style>
    :root { --bg:#eef2f6; --surface:#fff; --ink:#16202a; --muted:#5a6577; --line:#d4dce6; --accent:#0f766e; --danger:#b91c1c; --danger-bg:#fef2f2; --ok-bg:#ecfdf5; --ok-ink:#065f46; }
    * { box-sizing:border-box; }
    body { margin:0; font-family:system-ui,-apple-system,sans-serif; background:var(--bg); color:var(--ink); padding:24px 16px; }
    .layout { max-width:1160px; margin:0 auto; display:grid; grid-template-columns:1.35fr 0.85fr; gap:20px; align-items:start; }
    @media (max-width:900px) { .layout { grid-template-columns:1fr; } }
    .card { background:var(--surface); border:1px solid var(--line); border-radius:12px; padding:22px; margin-bottom:16px; }
    .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    .field { margin-bottom:14px; }
    label { display:block; font-weight:600; font-size:13px; margin-bottom:5px; }
    input, select, textarea { width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:8px; font:inherit; }
    textarea { min-height:105px; }
    .is-invalid { border-color:var(--danger); background:var(--danger-bg); }
    .error-text { color:var(--danger); font-size:12.5px; margin-top:4px; }
    .btn { width:100%; padding:12px; border:0; border-radius:8px; background:var(--accent); color:#fff; font-weight:600; cursor:pointer; }
    .notice-ok { background:var(--ok-bg); color:var(--ok-ink); border:1px solid #a7f3d0; border-radius:10px; padding:14px; margin-bottom:14px; }
    .notice-err { background:var(--danger-bg); color:var(--danger); border:1px solid #fecaca; border-radius:10px; padding:14px; margin-bottom:14px; }
    .history-item { border:1px solid var(--line); border-radius:8px; padding:10px; margin-bottom:10px; font-size:13px; }
    .pill { display:inline-block; background:#e6f4f1; color:var(--accent); font-size:11px; font-weight:600; padding:2px 8px; border-radius:999px; }
  </style>
</head>
<body>
  <main class="layout">
    <section class="card">
      <h1>Đặt lịch tư vấn giảng viên (Dự án nhóm C5)</h1>
      <?php if (isset($errors['form'])): ?>
        <div class="notice-err"><?= h($errors['form']) ?></div>
      <?php elseif ($errors): ?>
        <div class="notice-err">Có <?= count($errors) ?> trường chưa hợp lệ. Các giá trị hợp lệ đã được giữ lại.</div>
      <?php endif; ?>
      <?php if ($submitted !== null): ?>
        <div class="notice-ok">
          <strong>Đã ghi nhận lịch hẹn:</strong> <?= h($submitted['full_name']) ?> (<?= h($submitted['student_code']) ?>) — <?= h($submitted['lecturer']) ?> · <?= h($submitted['booking_date']) ?> <?= h($submitted['time_slot']) ?>
        </div>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="create_booking">
        <div class="grid-2">
          <div class="field">
            <label for="full_name">Họ tên</label>
            <input id="full_name" name="full_name" type="text" value="<?= h($old['full_name']) ?>" class="<?= isset($errors['full_name']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['full_name'])): ?><div class="error-text"><?= h($errors['full_name']) ?></div><?php endif; ?>
          </div>
          <div class="field">
            <label for="student_code">Mã SV</label>
            <input id="student_code" name="student_code" type="text" value="<?= h($old['student_code']) ?>" class="<?= isset($errors['student_code']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['student_code'])): ?><div class="error-text"><?= h($errors['student_code']) ?></div><?php endif; ?>
          </div>
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= h($old['email']) ?>" class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['email'])): ?><div class="error-text"><?= h($errors['email']) ?></div><?php endif; ?>
          </div>
          <div class="field">
            <label for="phone">Số điện thoại</label>
            <input id="phone" name="phone" type="text" value="<?= h($old['phone']) ?>" class="<?= isset($errors['phone']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['phone'])): ?><div class="error-text"><?= h($errors['phone']) ?></div><?php endif; ?>
          </div>
        </div>
        <div class="field">
          <label for="lecturer">Giảng viên</label>
          <select id="lecturer" name="lecturer" class="<?= isset($errors['lecturer']) ? 'is-invalid' : '' ?>">
            <?php foreach ($lecturers as $lec): ?>
              <option value="<?= h($lec) ?>" <?= $old['lecturer'] === $lec ? 'selected' : '' ?>><?= h($lec) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="topic">Chủ đề</label>
          <select id="topic" name="topic">
            <?php foreach ($topics as $opt): ?>
              <option value="<?= h($opt) ?>" <?= $old['topic'] === $opt ? 'selected' : '' ?>><?= h($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="booking_date">Ngày hẹn</label>
            <input id="booking_date" name="booking_date" type="date" min="<?= h($today) ?>" value="<?= h($old['booking_date']) ?>" class="<?= isset($errors['booking_date']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['booking_date'])): ?><div class="error-text"><?= h($errors['booking_date']) ?></div><?php endif; ?>
          </div>
          <div class="field">
            <label for="time_slot">Khung giờ</label>
            <select id="time_slot" name="time_slot" class="<?= isset($errors['time_slot']) ? 'is-invalid' : '' ?>">
              <?php foreach ($slots as $slot): ?>
                <option value="<?= h($slot) ?>" <?= $old['time_slot'] === $slot ? 'selected' : '' ?>><?= h($slot) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['time_slot'])): ?><div class="error-text"><?= h($errors['time_slot']) ?></div><?php endif; ?>
          </div>
        </div>
        <div class="field">
          <label for="message">Nội dung trao đổi (10–500 ký tự)</label>
          <textarea id="message" name="message" class="<?= isset($errors['message']) ? 'is-invalid' : '' ?>"><?= h($old['message']) ?></textarea>
          <?php if (isset($errors['message'])): ?><div class="error-text"><?= h($errors['message']) ?></div><?php endif; ?>
        </div>
        <div class="field">
          <label for="avatar">Ảnh đại diện (JPG, PNG, WEBP &le; 2 MB)</label>
          <input id="avatar" name="avatar" type="file" accept=".jpg,.jpeg,.png,.webp" class="<?= isset($errors['avatar']) ? 'is-invalid' : '' ?>">
          <?php if (isset($errors['avatar'])): ?><div class="error-text"><?= h($errors['avatar']) ?></div><?php endif; ?>
        </div>
        <button class="btn" type="submit">Xác nhận đặt lịch</button>
      </form>
    </section>

    <aside>
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h2 style="margin:0;font-size:16px;">Lịch trong phiên (<?= count($_SESSION['group_booking_history']) ?>)</h2>
          <?php if ($_SESSION['group_booking_history']): ?>
            <form method="post" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="clear_history">
              <button type="submit">Xóa</button>
            </form>
          <?php endif; ?>
        </div>
        <div style="margin-top:12px;">
          <?php foreach ($_SESSION['group_booking_history'] as $item): ?>
            <div class="history-item">
              <strong><?= h($item['full_name']) ?></strong> · <?= h($item['student_code']) ?><br>
              <span class="pill"><?= h($item['booking_date']) ?> · <?= h($item['time_slot']) ?></span><br>
              <?= h($item['lecturer']) ?><br>
              <?= h($item['message']) ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </aside>
  </main>
</body>
</html>
