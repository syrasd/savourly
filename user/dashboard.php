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

$favSlugs = [];
$pdo = db();
if ($pdo && $u) {
    try {
        $st = $pdo->prepare('SELECT recipe_slug FROM favourites WHERE user_id = :uid ORDER BY created_at DESC');
        $st->execute([':uid' => (int)$u['id']]);
        $favSlugs = $st->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $favSlugs = [];
    }
}

$favRecipes = [];
foreach (array_slice($favSlugs, 0, 3) as $fs) {
    $found = find_recipe_by_slug((string)$fs);
    if ($found) {
        $favRecipes[] = $found;
    }
}
if (empty($favRecipes)) {
    $favRecipes = array_slice($allRecipes, 0, 3);
}
$recentPick = $allRecipes[3] ?? $topPick;
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Kitchen — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Playfair+Display:wght@600;700;800&display=optional" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="<?= e(url('assets/css/main.min.css?v=20270102')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.min.css?v=20270102')) ?>">
</head>
<body class="dash-body <?= $isRtl ? 'rtl' : '' ?>">
<div class="dash-shell">
  <?php require dirname(__DIR__) . '/includes/user_sidebar.php'; ?>

  <div class="dash-main">
    <header class="dash-topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" class="dash-menu-toggle" id="dashMenuToggle" aria-label="Menu">☰</button>
        <h1 class="dash-title"><?= $isRtl ? 'خوش آمدید، ' : 'Good morning, ' ?><?= e($u['full_name']) ?></h1>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <div class="lang-toggle" role="group" aria-label="Language switch">
          <a href="?lang=en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
          <a href="?lang=ur" class="<?= $lang === 'ur' ? 'active' : '' ?>">اردو</a>
        </div>
        <a href="<?= e(url('ai_kitchen.php')) ?>" class="btn btn-primary btn-sm">✨ AI Kitchen Tools</a>
      </div>
    </header>

    <div class="dash-content">
      <div class="dash-workspace-grid">
        <div>
          <div class="dash-top-cards">
            <div class="journey-card">
              <div style="font-weight:700;font-size:1.05rem;margin-bottom:6px;">
                <?= $isRtl ? 'آپ کا کوکنگ سفر' : 'Your cooking journey' ?>
              </div>
              <div style="display:flex;gap:18px;font-size:0.9rem;flex-wrap:wrap;">
                <span>📖 <strong><?= count($favSlugs) ?></strong> <?= $isRtl ? 'محفوظ ترکیبیں' : 'saved recipes' ?></span>
                <span>🔥 <strong><?= count($allRecipes) ?>+</strong> <?= $isRtl ? 'دستیاب پکوان' : 'Pakistani dishes' ?></span>
              </div>
              <div class="journey-bar">
                <div class="journey-bar-fill" style="width:<?= min(100, max(18, count($favSlugs) * 15)) ?>%;"></div>
              </div>
            </div>

            <div class="rail-card">
              <div style="font-weight:700;font-size:0.96rem;margin-bottom:10px;">
                <?= $isRtl ? 'پروفائل ترجیحات' : 'Profile Preferences' ?>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <span class="badge badge-free"><?= ($u['preferred_lang'] ?? 'en') === 'ur' ? 'اردو' : 'English' ?></span>
                <span class="badge <?= is_premium() ? 'badge-premium' : 'badge-free' ?>"><?= e(ucfirst($u['plan'] ?? 'free')) ?></span>
                <a href="<?= e(url('ai_kitchen.php?tool=taste')) ?>" class="badge badge-info">Taste Profile →</a>
              </div>
            </div>
          </div>

          <div class="dash-panel">
            <div class="dash-panel-head">
              <h2><?= empty($favSlugs) ? ($isRtl ? 'منتخب پاکستانی پکوان' : 'Featured Pakistani Dishes') : ($isRtl ? 'محفوظ پسندیدہ ترکیبیں' : 'Saved Favourites') ?></h2>
              <a href="<?= e(url('user/favourites.php')) ?>" class="recipe-view-link"><?= $isRtl ? 'سب دیکھیں ←' : 'View all →' ?></a>
            </div>
            <div class="recipe-grid" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;">
              <?php foreach ($favRecipes as $fr):
                $frTitle = translate_dish_label($fr['title'], $fr['dishName'], $lang);
                $frUrl = url('recipe.php?slug=' . urlencode($fr['slug']) . '&lang=' . $lang);
              ?>
                <article class="recipe-card">
                  <div class="recipe-thumb-wrap">
                    <a href="<?= e($frUrl) ?>">
                      <img src="<?= e($fr['image']) ?>" alt="<?= e($frTitle) ?>" width="400" height="300" class="recipe-thumb" loading="lazy">
                    </a>
                  </div>
                  <div class="recipe-body">
                    <h3 class="recipe-title" style="font-size:1rem;"><a href="<?= e($frUrl) ?>"><?= e($frTitle) ?></a></h3>
                    <div class="recipe-footer">
                      <span>⏱ <?= (int)($fr['prepTime'] + $fr['cookTime']) ?> min</span>
                      <a href="<?= e($frUrl) ?>" class="recipe-view-link">→</a>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Reference 3 Right Rail -->
        <aside class="dash-right-rail">
          <?php if ($recentPick): ?>
            <div class="rail-card">
              <strong style="font-size:0.94rem;">📈 <?= $isRtl ? 'آج کا خاص پکوان' : "Today's Top Pick" ?></strong>
              <a href="<?= e(url('recipe.php?slug=' . urlencode($recentPick['slug']))) ?>" class="rail-mini-dish">
                <img src="<?= e($recentPick['image']) ?>" alt="<?= e($recentPick['title']) ?>" width="52" height="52">
                <div>
                  <div style="font-weight:700;font-size:0.86rem;"><?= e(translate_dish_label($recentPick['title'], $recentPick['dishName'], $lang)) ?></div>
                  <div style="font-size:0.76rem;color:var(--text-muted);">⏱ <?= (int)($recentPick['prepTime'] + $recentPick['cookTime']) ?> min</div>
                </div>
              </a>
            </div>
          <?php endif; ?>

          <div class="rail-card">
            <strong style="font-size:0.94rem;">✨ <?= $isRtl ? 'اے آئی کچن تجویز' : 'AI Kitchen Suggestion' ?></strong>
            <p style="font-size:0.84rem;color:var(--text-muted);margin:8px 0 14px;">
              <?= $isRtl ? 'اپنے ہفتے کا مینو بنائیں، کسی ترکیب کو کسٹمائز کریں یا وائس ککنگ موڈ استعمال کریں۔' : 'Plan your 7-day Pakistani menu, customize any recipe, or start hands-free Voice Cooking Mode.' ?>
            </p>
            <a href="<?= e(url('ai_kitchen.php')) ?>" class="btn btn-outline btn-sm btn-block">Open AI Kitchen Hub</a>
          </div>

          <div class="rail-card" style="background:var(--brand-primary-tint);border-color:var(--brand-border);">
            <strong style="font-size:0.94rem;">👑 <?= is_premium() ? ($isRtl ? 'پریمیم ویڈیوز فعال ہیں' : 'Premium Videos Active') : ($isRtl ? 'کوکنگ ویڈیوز حاصل کریں' : 'Unlock guided recipe videos') ?></strong>
            <p style="font-size:0.82rem;color:var(--text-muted);margin:8px 0 14px;">
              <?= is_premium() ? 'Watch step-by-step chef videos on supported recipes.' : 'Step-by-step cooking videos for Pakistani dishes via WhatsApp upgrade.' ?>
            </p>
            <?php if (!is_premium()): ?>
              <a href="<?= e(url('payment.php')) ?>" class="btn btn-primary btn-sm btn-block">Explore Premium</a>
            <?php endif; ?>
          </div>
        </aside>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.min.js?v=20270102')) ?>" defer></script>
</body>
</html>
