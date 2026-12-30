<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

if (is_logged_in()) {
    header('Location: ' . url('user/dashboard.php'));
    exit;
}

$lang = current_lang();
$isRtl = is_rtl();
$errorMsg = '';
$nameVal = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errorMsg = 'Invalid security token. Please refresh and try again.';
    } else {
        $nameVal = trim((string)($_POST['full_name'] ?? ''));
        $emailVal = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (mb_strlen($nameVal) < 2) {
            $errorMsg = 'Please enter your full name.';
        } elseif (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
            $errorMsg = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $errorMsg = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $errorMsg = 'Passwords do not match.';
        } else {
            $pdo = db();
            if (!$pdo) {
                $errorMsg = 'Database connection is unavailable. Start MySQL in XAMPP and import database/schema.sql.';
            } else {
                $chk = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $chk->execute([':email' => $emailVal]);
                if ($chk->fetchColumn()) {
                    $errorMsg = 'An account with this email already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $pdo->prepare(
                        "INSERT INTO users (full_name, email, password_hash, role, plan, status, preferred_lang, last_login_at)
                         VALUES (:name, :email, :hash, 'user', 'free', 'active', :lang, NOW())"
                    );
                    $ins->execute([
                        ':name' => mb_substr($nameVal, 0, 120),
                        ':email' => $emailVal,
                        ':hash' => $hash,
                        ':lang' => $lang,
                    ]);
                    $newId = (int)$pdo->lastInsertId();
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
                    $stmt->execute([':id' => $newId]);
                    $newUser = $stmt->fetch();
                    if ($newUser) {
                        login_user($newUser);
                        header('Location: ' . url('user/dashboard.php'));
                        exit;
                    }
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
  <title>Sign Up — <?= e(APP_NAME) ?></title>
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
      <span class="eyebrow"><?= e(t('join_free')) ?></span>
      <h1 class="section-title" style="font-size:2rem;margin-bottom:8px;"><?= e(t('create_account_title')) ?></h1>
      <p style="font-size:0.9rem;color:var(--text-muted);margin-bottom:24px;"><?= e(t('create_account_sub')) ?></p>

      <?php if ($errorMsg !== ''): ?>
        <div class="form-alert error"><?= e($errorMsg) ?></div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('auth/register.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="regName"><?= e(t('full_name')) ?></label>
          <input type="text" id="regName" name="full_name" class="input-control" value="<?= e($nameVal) ?>" placeholder="<?= e(t('contact_name_ph')) ?>" required>
        </div>
        <div class="form-group">
          <label for="regEmail"><?= e(t('contact_email')) ?></label>
          <input type="email" id="regEmail" name="email" class="input-control" value="<?= e($emailVal) ?>" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
          <label for="regPass"><?= e(t('password_label')) ?></label>
          <input type="password" id="regPass" name="password" class="input-control" minlength="8" placeholder="••••••••" required>
        </div>
        <div class="form-group">
          <label for="regConfirm"><?= e(t('confirm_password')) ?></label>
          <input type="password" id="regConfirm" name="confirm_password" class="input-control" minlength="8" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?= e(t('create_account_btn')) ?></button>
      </form>

      <p style="text-align:center;font-size:0.88rem;margin-top:22px;">
        <?= e(t('already_registered')) ?> <a href="<?= e(url('auth/login.php')) ?>" style="color:var(--brand-primary);font-weight:700;"><?= e(t('sign_in_link')) ?></a>
      </p>
    </div>
  </main>

  <?php require dirname(__DIR__) . '/includes/footer.php'; ?>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
