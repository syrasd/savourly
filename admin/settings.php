<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

require_admin();

$activeAdmin = 'settings';
$pdo = db();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && verify_csrf()) {
    $keys = [
        'site_name' => trim((string)($_POST['site_name'] ?? 'Savourly')),
        'premium_price_monthly' => (string)max(1, (int)($_POST['premium_price_monthly'] ?? 499)),
        'premium_price_yearly' => (string)max(1, (int)($_POST['premium_price_yearly'] ?? 4499)),
        'recipes_api_url' => trim((string)($_POST['recipes_api_url'] ?? RECIPES_API_URL)),
        'featured_recipe_slug' => trim((string)($_POST['featured_recipe_slug'] ?? 'karachi-biryani')),
    ];

    $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($keys as $k => $v) {
        $stmt->execute([':k' => $k, ':v' => $v]);
    }
    $flash = 'Site settings saved successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Site Settings — <?= e(APP_NAME) ?> Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
</head>
<body class="dash-body">
<div class="dash-shell">
  <?php require dirname(__DIR__) . '/includes/admin_sidebar.php'; ?>

  <div class="dash-main">
    <header class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" class="dash-menu-toggle" id="dashMenuToggle" aria-label="Menu">☰</button>
        <h1 class="dash-title">Site Settings</h1>
      </div>
    </header>

    <div class="dash-content">
      <?php if ($flash !== ''): ?>
        <div class="form-alert success"><?= e($flash) ?></div>
      <?php endif; ?>

      <section class="dash-panel" style="max-width:720px;">
        <div class="dash-panel-head">
          <h2>Platform &amp; Pricing Controls</h2>
        </div>

        <form method="POST">
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="setSiteName">Site Name</label>
            <input type="text" id="setSiteName" name="site_name" class="input-control" value="<?= e(get_setting('site_name', APP_NAME)) ?>" required>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group">
              <label for="setMonthly">Premium Monthly Price (PKR)</label>
              <input type="number" id="setMonthly" name="premium_price_monthly" class="input-control" value="<?= e(get_setting('premium_price_monthly', (string)PREMIUM_PRICE_MONTHLY)) ?>" required>
            </div>
            <div class="form-group">
              <label for="setYearly">Premium Yearly Price (PKR)</label>
              <input type="number" id="setYearly" name="premium_price_yearly" class="input-control" value="<?= e(get_setting('premium_price_yearly', (string)PREMIUM_PRICE_YEARLY)) ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label for="setApiUrl">Pakistani Recipes API URL</label>
            <input type="url" id="setApiUrl" name="recipes_api_url" class="input-control" value="<?= e(get_setting('recipes_api_url', RECIPES_API_URL)) ?>" required>
          </div>
          <div class="form-group">
            <label for="setFeatured">Dashboard Top Pick Recipe Slug</label>
            <input type="text" id="setFeatured" name="featured_recipe_slug" class="input-control" value="<?= e(get_setting('featured_recipe_slug', 'karachi-biryani')) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
      </section>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
