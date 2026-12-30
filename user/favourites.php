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
$activePage = 'favourites';

$savedSlugs = [];
$pdo = db();
if ($pdo && $u) {
    try {
        $stmt = $pdo->prepare('SELECT recipe_slug FROM favourites WHERE user_id = :uid ORDER BY created_at DESC');
        $stmt->execute([':uid' => (int)$u['id']]);
        $savedSlugs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $savedSlugs = [];
    }
}

$favRecipes = [];
foreach ($savedSlugs as $slug) {
    $r = find_recipe_by_slug((string)$slug);
    if ($r) {
        $favRecipes[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Favourites — <?= e(APP_NAME) ?></title>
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
        <h1 class="dash-title">My Favourite Recipes (<?= count($favRecipes) ?>)</h1>
      </div>
      <a href="<?= e(url('user/recipes.php')) ?>" class="btn btn-outline btn-sm">Explore More</a>
    </header>

    <div class="dash-content">
      <?php if (empty($favRecipes)): ?>
        <div class="dash-panel" style="text-align:center;padding:48px 24px;">
          <h2 style="font-family:var(--font-serif);margin-bottom:10px;">No favourites saved yet</h2>
          <p style="margin-bottom:20px;">Tap the heart icon on any recipe card to keep your favourite Pakistani dishes here.</p>
          <a href="<?= e(url('user/recipes.php')) ?>" class="btn btn-primary">Browse Recipes</a>
        </div>
      <?php else: ?>
        <div class="recipe-grid">
          <?php foreach ($favRecipes as $r): ?>
            <article class="recipe-card">
              <div class="recipe-thumb-wrap">
                <a href="<?= e(url('recipe.php?slug=' . urlencode($r['slug']))) ?>">
                  <img class="recipe-thumb" src="<?= e($r['image']) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
                </a>
                <span class="recipe-cat-badge"><?= e(str_replace('-', ' ', $r['category'])) ?></span>
              </div>
              <div class="recipe-body">
                <div class="recipe-region"><?= e($r['regionName']) ?></div>
                <h3 class="recipe-title"><a href="<?= e(url('recipe.php?slug=' . urlencode($r['slug']))) ?>"><?= e($r['title']) ?></a></h3>
                <p class="recipe-excerpt"><?= e($r['description']) ?></p>
                <div class="recipe-footer">
                  <span>⏱ <?= (int)($r['prepTime'] + $r['cookTime']) ?> min</span>
                  <a href="<?= e(url('recipe.php?slug=' . urlencode($r['slug']))) ?>" class="recipe-view-link">View Recipe →</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
