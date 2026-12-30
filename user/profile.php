<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

require_login();
refresh_current_user();

$u = current_user();
$lang = current_lang();
$isRtl = is_rtl();
$activePage = 'profile';
$statusMsg = '';
$statusType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $statusMsg = 'Invalid security token. Please refresh and try again.';
        $statusType = 'error';
    } else {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $bio = trim((string)($_POST['bio'] ?? ''));
        $prefLang = in_array(($_POST['preferred_lang'] ?? 'en'), ['en', 'ur'], true) ? $_POST['preferred_lang'] : 'en';

        if (mb_strlen($name) < 2) {
            $statusMsg = 'Full name must be at least 2 characters.';
            $statusType = 'error';
        } else {
            $pdo = db();
            if ($pdo) {
                $stmt = $pdo->prepare('UPDATE users SET full_name = :name, phone = :phone, bio = :bio, preferred_lang = :lang WHERE id = :id');
                $stmt->execute([
                    ':name' => mb_substr($name, 0, 120),
                    ':phone' => mb_substr($phone, 0, 30),
                    ':bio' => mb_substr($bio, 0, 300),
                    ':lang' => $prefLang,
                    ':id' => (int)$u['id'],
                ]);
                $_SESSION['lang'] = $prefLang;
                refresh_current_user();
                $u = current_user();
                $statusMsg = 'Profile updated successfully.';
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
  <title>Profile — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css?v=20261224')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=20261224')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css?v=20261224')) ?>">
</head>
<body class="dash-body <?= $isRtl ? 'rtl' : '' ?>">
<div class="dash-shell">
  <?php require dirname(__DIR__) . '/includes/user_sidebar.php'; ?>

  <div class="dash-main">
    <header class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" class="dash-menu-toggle" id="dashMenuToggle" aria-label="Menu">☰</button>
        <h1 class="dash-title">My Profile</h1>
      </div>
      <span class="badge <?= is_premium() ? 'badge-premium' : 'badge-free' ?>">
        <?= is_premium() ? 'Premium Member' : 'Free Member' ?>
      </span>
    </header>

    <div class="dash-content">
      <div class="dash-grid-2">
        <div class="dash-panel">
          <div class="dash-panel-head">
            <h2>Account Details</h2>
          </div>

          <?php if ($statusMsg !== ''): ?>
            <div class="form-alert <?= e($statusType) ?>"><?= e($statusMsg) ?></div>
          <?php endif; ?>

          <form method="POST" action="<?= e(url('user/profile.php')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
              <label for="profName">Full Name</label>
              <input type="text" id="profName" name="full_name" class="input-control" value="<?= e($u['full_name']) ?>" required>
            </div>
            <div class="form-group">
              <label for="profEmail">Email Address</label>
              <input type="email" id="profEmail" class="input-control" value="<?= e($u['email']) ?>" disabled>
            </div>
            <div class="form-group">
              <label for="profPhone">Phone / WhatsApp</label>
              <input type="text" id="profPhone" name="phone" class="input-control" value="<?= e($u['phone'] ?? '') ?>" placeholder="03XX-XXXXXXX">
            </div>
            <div class="form-group">
              <label for="profLang">Preferred Language</label>
              <select id="profLang" name="preferred_lang" class="input-control">
                <option value="en" <?= ($u['preferred_lang'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                <option value="ur" <?= ($u['preferred_lang'] ?? 'en') === 'ur' ? 'selected' : '' ?>>Urdu (اردو)</option>
              </select>
            </div>
            <div class="form-group">
              <label for="profBio">Kitchen Bio</label>
              <textarea id="profBio" name="bio" class="form-textarea" placeholder="Tell us what Pakistani dishes you love cooking..."><?= e($u['bio'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
          </form>
        </div>

        <div class="dash-panel">
          <div class="dash-panel-head">
            <h2>Subscription &amp; Plan</h2>
          </div>
          <p style="margin-bottom:16px;">
            Current Plan: <strong style="color:var(--brand-primary);"><?= strtoupper(e($u['plan'] ?? 'free')) ?></strong>
          </p>
          <p style="font-size:0.92rem;margin-bottom:24px;">
            <?= is_premium()
              ? 'You have full access to all 346+ Pakistani recipes and server-verified step-by-step cooking videos.'
              : 'You currently have Free access to all 346+ recipes, smart search, and Savourly AI. Upgrade to Premium to unlock step-by-step cooking videos.' ?>
          </p>
          <?php if (!is_premium()): ?>
            <a href="<?= e(url('payment.php')) ?>" class="btn btn-primary">Go Premium — Choose Payment Option →</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
