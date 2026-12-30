<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

require_login();
refresh_current_user();

$u = current_user();
$lang = current_lang();
$isRtl = is_rtl();
$activePage = 'dashboard';

$allRecipes = load_all_recipes();
$topPick = find_recipe_by_slug(get_setting('featured_recipe_slug', 'karachi-biryani')) ?? ($allRecipes[0] ?? null);

$favCount = 0;
$pdo = db();
if ($pdo && $u) {
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM favourites WHERE user_id = :uid');
        $st->execute([':uid' => (int)$u['id']]);
        $favCount = (int)$st->fetchColumn();
    } catch (Throwable $e) {
        $favCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — <?= e(APP_NAME) ?></title>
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
        <h1 class="dash-title">Assalam-o-Alaikum, <?= e($u['full_name']) ?>!</h1>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <?php if (!is_premium()): ?>
          <a href="<?= e(url('payment.php')) ?>" class="btn btn-primary btn-sm">Upgrade to Premium</a>
        <?php else: ?>
          <span class="badge badge-premium">Premium Active</span>
        <?php endif; ?>
      </div>
    </header>

    <div class="dash-content">
      <p style="font-size:1.02rem;margin-bottom:24px;">
        Welcome to your personal <?= e(APP_NAME) ?> kitchen. Discover authentic Pakistani dishes, save your favourites, or ask Savourly AI for dinner ideas.
      </p>

      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-label">Available Recipes</div>
          <div class="kpi-value"><?= count($allRecipes) ?>+</div>
          <div class="kpi-meta">Synced from pakistani.recipes API</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Saved Favourites</div>
          <div class="kpi-value"><?= $favCount ?></div>
          <div class="kpi-meta"><a href="<?= e(url('user/favourites.php')) ?>">View saved dishes →</a></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Membership Plan</div>
          <div class="kpi-value"><?= e(ucfirst($u['plan'] ?? 'free')) ?></div>
          <div class="kpi-meta"><?= is_premium() ? 'Cooking videos unlocked' : 'Free recipes & AI access' ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Preferred Language</div>
          <div class="kpi-value"><?= ($u['preferred_lang'] ?? 'en') === 'ur' ? 'اردو' : 'English' ?></div>
          <div class="kpi-meta"><a href="<?= e(url('user/profile.php')) ?>">Update in Profile →</a></div>
        </div>
      </div>

      <?php if ($topPick): ?>
        <section class="top-pick-banner">
          <img src="<?= e($topPick['image']) ?>" alt="<?= e($topPick['title']) ?>">
          <div>
            <span class="eyebrow">Today's Top Pick Recipe</span>
            <h2 style="font-family:var(--font-serif);font-size:1.9rem;margin-bottom:10px;"><?= e($topPick['title']) ?></h2>
            <p style="margin-bottom:16px;"><?= e($topPick['description']) ?></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
              <a href="<?= e(url('recipe.php?slug=' . urlencode($topPick['slug']))) ?>" class="btn btn-primary btn-sm">Open Recipe &amp; Steps</a>
              <a href="<?= e(url('user/recipes.php')) ?>" class="btn btn-outline btn-sm">Browse All <?= count($allRecipes) ?>+ Recipes</a>
            </div>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
