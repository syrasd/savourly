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
$activePage = 'recipes';

$categories = get_recipe_categories();
$regions = get_recipe_regions();
$savedSlugs = [];
$pdo = db();
if ($pdo && $u) {
    try {
        $stmt = $pdo->prepare('SELECT recipe_slug FROM favourites WHERE user_id = :uid');
        $stmt->execute([':uid' => (int)$u['id']]);
        $savedSlugs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $savedSlugs = [];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recipes — <?= e(APP_NAME) ?></title>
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
        <h1 class="dash-title"><?= e(t('menu_recipes')) ?></h1>
      </div>
      <?php if (!is_premium()): ?>
        <a href="<?= e(url('payment.php')) ?>" class="btn btn-primary btn-sm"><?= e(t('unlock_premium_btn')) ?></a>
      <?php endif; ?>
    </header>

    <div class="dash-content">
      <div class="explorer-controls">
        <div class="search-row">
          <input type="search" id="recipeSearchInput" class="input-control" placeholder="<?= e(t('search_placeholder')) ?>">
          <select id="recipeRegionSelect" class="input-control">
            <option value="all"><?= e(t('all_regions')) ?></option>
            <?php foreach ($regions as $regName => $regCount): ?>
              <option value="<?= e($regName) ?>"><?= e(translate_region($regName, $lang)) ?> (<?= (int)$regCount ?>)</option>
            <?php endforeach; ?>
          </select>
          <select id="recipeDifficultySelect" class="input-control">
            <option value="all"><?= e(t('all_levels')) ?></option>
            <option value="easy"><?= e(t('easy')) ?></option>
            <option value="medium"><?= e(t('medium')) ?></option>
            <option value="hard"><?= e(t('hard')) ?></option>
          </select>
          <button type="button" id="recipeResetBtn" class="btn btn-outline btn-sm"><?= e(t('reset')) ?></button>
        </div>

        <div class="chip-bar">
          <button type="button" class="chip-btn active" data-category="all"><?= e(t('all_cat')) ?></button>
          <?php foreach ($categories as $catName => $catCount): ?>
            <button type="button" class="chip-btn" data-category="<?= e($catName) ?>"><?= e(translate_category($catName, $lang)) ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="explorer-meta">
        <strong id="recipeResultCount"><?= e(t('loading_recipes')) ?></strong>
      </div>

      <div class="recipe-grid"
           id="recipeExplorerGrid"
           data-endpoint="<?= e(url('api/recipes.php')) ?>"
           data-fav-endpoint="<?= e(url('api/favourite.php')) ?>"
           data-csrf="<?= e(csrf_token()) ?>"
           data-lang="<?= e($lang) ?>"
           data-view-label="<?= e(t('view_recipe')) ?>"
           data-saved="<?= e(json_encode(array_values($savedSlugs))) ?>">
      </div>

      <div class="load-more-wrap">
        <button type="button" id="loadMoreRecipesBtn" class="btn btn-outline"><?= e(t('load_more')) ?></button>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
