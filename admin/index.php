<?php
require_once __DIR__ . '/lib.php';

// ---- Private access link: /admin/?key=XXXX ----
// Without the correct key the login page pretends not to exist (404).
$adminKey = setting('admin_key', '');
if ($adminKey === '') {
    $adminKey = bin2hex(random_bytes(8));
    save_setting('admin_key', $adminKey);
}
if (empty($_SESSION['admin_gate']) && !is_logged_in()) {
    if (isset($_GET['key']) && hash_equals($adminKey, (string)$_GET['key'])) {
        $_SESSION['admin_gate'] = true;
    } else {
        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');
        die('<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL was not found on this server.</p></body></html>');
    }
}

if (is_logged_in()) {
    header('Location: cars.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Brute-force protection: per-IP, stored in DB (can't be reset by clearing cookies)
    $wait = login_wait_seconds();
    if ($wait > 0) {
        $error = 'محاولات خاطئة كثيرة. حاول مرة أخرى بعد ' . $wait . ' ثانية.';
    }
    if ($error === '') {
        $u = trim($_POST['username'] ?? '');
        $p = (string)($_POST['password'] ?? '');
        if (try_login($u, $p)) {
            login_clear_fails();
            header('Location: cars.php');
            exit;
        }
        login_record_fail();
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
    }
}
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>لوحة التحكم — تسجيل الدخول</title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=3">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo">Z<span>OO</span>M</div>
    <div class="login-sub">لوحة التحكم</div>
    <?php if ($error): ?><div class="login-err"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <div class="field">
        <label>اسم المستخدم</label>
        <input type="text" name="username" required autofocus>
      </div>
      <div class="field">
        <label>كلمة المرور</label>
        <input type="password" name="password" required>
      </div>
      <button class="btn btn-gold" type="submit">تسجيل الدخول</button>
    </form>
  </div>
</div>
</body>
</html>
