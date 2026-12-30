<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? url('admin/index.php') : url('user/dashboard.php')));
    exit;
}

$lang = current_lang();
$isRtl = is_rtl();
$errorMsg = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Invalid security token. Please refresh and try again.';
    } else {
        $emailVal = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!filter_var($emailVal, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errorMsg = 'Please enter a valid email and password.';
        } elseif (is_login_rate_limited($emailVal)) {
            $errorMsg = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
        } else {
            $pdo = db();
            if (!$pdo) {
                $errorMsg = 'Database connection is unavailable. Start MySQL in XAMPP and import database/schema.sql.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(TRIM(email)) = :email LIMIT 1');
                $stmt->execute([':email' => $emailVal]);
                $userRow = $stmt->fetch();

                if ($userRow && password_verify($password, (string)$userRow['password_hash'])) {
                    if (strtolower(trim((string)($userRow['status'] ?? 'active'))) === 'suspended') {
                        $errorMsg = 'Your account has been suspended. Please contact support.';
                    } else {
                        clear_login_attempts($emailVal);
                        $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
                        $upd->execute([':id' => (int)$userRow['id']]);
                        login_user($userRow);

                        $target = (strtolower(trim((string)$userRow['role'])) === 'admin') ? url('admin/index.php') : url('user/dashboard.php');
                        header('Location: ' . $target);
                        exit;
                    }
                } else {
                    record_failed_login($emailVal);
                    $errorMsg = 'Invalid email or password.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css?v=20261224')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=20261224')) ?>">
</head>
<body class="<?= $isRtl ? 'rtl' : '' ?>">
<div class="site-frame">
  <?php require dirname(__DIR__) . '/includes/navbar.php'; ?>

  <main class="auth-page">
    <div class="auth-card">
      <span class="eyebrow"><?= e(t('welcome_back')) ?></span>
      <h1 class="section-title" style="font-size:2rem;margin-bottom:8px;"><?= e(t('sign_in_title')) ?></h1>
      <p style="font-size:0.9rem;color:var(--text-muted);margin-bottom:24px;"><?= e(t('sign_in_sub')) ?></p>

      <?php if ($errorMsg !== ''): ?>
        <div class="form-alert error"><?= e($errorMsg) ?></div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('auth/login.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="loginEmail"><?= e(t('contact_email')) ?></label>
          <input type="email" id="loginEmail" name="email" class="input-control" value="<?= e($emailVal) ?>" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
          <label for="loginPass"><?= e(t('password_label')) ?></label>
          <input type="password" id="loginPass" name="password" class="input-control" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?= e(t('login_btn')) ?></button>
      </form>

      <p style="text-align:center;font-size:0.88rem;margin-top:22px;">
        <?= e(t('no_account')) ?> <a href="<?= e(url('auth/register.php')) ?>" style="color:var(--brand-primary);font-weight:700;"><?= e(t('create_free_link')) ?></a>
      </p>
    </div>
  </main>

  <?php require dirname(__DIR__) . '/includes/footer.php'; ?>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
