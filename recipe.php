<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/recipe_api.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$recipe = find_recipe_by_slug($slug);

if (!$recipe) {
    http_response_code(404);
    header('Location: ' . url('index.php#recipes'));
    exit;
}

$lang = current_lang();
$isRtl = is_rtl();
$rawIngredients = infer_recipe_ingredients($recipe);
$ingredients = array_map(static fn($ing) => translate_ingredient($ing, $lang), $rawIngredients);
$steps = build_recipe_steps($recipe, $lang);
$hasPremiumAccess = is_premium();
$hasVideo = recipe_has_video($recipe);
$totalTime = $recipe['prepTime'] + $recipe['cookTime'];

$displayTitle = translate_dish_label($recipe['title'], $recipe['dishName'], $lang);
$displayDesc = ($lang === 'ur') ? build_urdu_recipe_summary($recipe) : $recipe['description'];
$displayRegion = translate_region($recipe['regionName'], $lang);
$displayCat = translate_category($recipe['category'], $lang);
$displayDiff = translate_difficulty($recipe['difficulty'], $lang);
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($displayTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/variables.css?v=20261224')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=20261224')) ?>">
</head>
<body class="<?= $isRtl ? 'rtl' : '' ?>">
<div class="site-frame">
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="section">
    <div class="container">
      <div style="margin-bottom:24px;">
        <a href="<?= e(url('index.php#recipes')) ?>" class="btn btn-outline btn-sm"><?= e(t('back_to_recipes')) ?></a>
      </div>

      <div class="recipe-detail-grid">
        <div>
          <img src="<?= e($recipe['image']) ?>" alt="<?= e($displayTitle) ?>" class="detail-photo">

          <?php if ($hasPremiumAccess): ?>
            <div class="detail-card" style="border-top:4px solid var(--brand-primary);">
              <span class="eyebrow"><?= e(t('video_unlocked')) ?></span>
              <h3 style="margin-bottom:10px;"><?= e(t('video_heading')) ?></h3>
              <?php if ($hasVideo):
                $localVid = recipe_local_video_path($recipe['slug']);
                $extUrl = (string)($recipe['videoUrl'] ?? '');
                $ytId = '';
                if ($localVid === null && $extUrl !== '' && preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/i', $extUrl, $ytMatch)) {
                    $ytId = $ytMatch[1];
                }
              ?>
                <p style="font-size:0.9rem;margin-bottom:14px;"><?= e(t('video_verified_desc')) ?></p>
                <?php if ($ytId !== ''): ?>
                  <iframe src="https://www.youtube.com/embed/<?= e($ytId) ?>" title="<?= e($displayTitle) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="width:100%;aspect-ratio:16/9;border:0;border-radius:14px;background:#000;"></iframe>
                <?php else: ?>
                  <video controls playsinline preload="metadata" style="width:100%;border-radius:14px;background:#000;aspect-ratio:16/9;">
                    <source src="<?= e(url('api/video.php?slug=' . urlencode($recipe['slug']))) ?>" type="video/mp4">
                    Your browser does not support HTML5 video playback.
                  </video>
                <?php endif; ?>
              <?php else: ?>
                <p style="font-size:0.9rem;margin-bottom:0;color:var(--text-muted);">
                  <?= $isRtl ? 'اس ترکیب کی ویڈیو جلد شامل کی جائے گی۔ فی الحال کراچی بریانی، پشاوری چپلی کباب، لاہوری چکن کڑاہی، پنجابی حلیم، حیدرآبادی بریانی، پشاوری نمکین گوشت، کراچی بن کباب اور لاہوری چکن ملائی تکہ کی ویڈیوز دستیاب ہیں۔' : 'Video walkthrough for this dish is coming soon. Videos are currently available for Authentic Karachi Biryani, Peshawari Chapli Kebab, Lahori Chicken Karahi, Punjabi Haleem, Hyderabadi Biryani, Peshawari Namkeen Gosht, Bun Kebab Karachi Style, and Lahori Chicken Malai Tikka.' ?>
                </p>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="video-lock-box">
              <span class="eyebrow"><?= e(t('premium_feature')) ?></span>
              <h3 style="font-family:var(--font-serif);font-size:1.4rem;margin-bottom:8px;"><?= e(t('watch_chef_video')) ?>: <?= e($displayTitle) ?></h3>
              <p style="font-size:0.92rem;margin-bottom:20px;"><?= e(t('video_locked_desc')) ?></p>
              <a href="<?= e(url('payment.php?recipe=' . urlencode($recipe['slug']))) ?>" class="btn btn-primary">
                <?= e(t('unlock_premium_btn')) ?>
              </a>
            </div>
          <?php endif; ?>
        </div>

        <div>
          <span class="eyebrow"><?= e($displayRegion) ?> • <?= e($displayCat) ?></span>
          <h1 class="section-title" style="margin-bottom:14px;"><?= e($displayTitle) ?></h1>
          <p class="section-subtitle" style="margin-bottom:24px;"><?= e($displayDesc) ?></p>

          <div class="hero-stats" style="margin-bottom:24px;">
            <div>
              <span class="hero-stat-label"><?= e(t('prep_time')) ?></span>
              <span class="hero-stat-value"><?= (int)$recipe['prepTime'] ?> <?= e(t('min_unit')) ?></span>
            </div>
            <div>
              <span class="hero-stat-label"><?= e(t('cook_time')) ?></span>
              <span class="hero-stat-value"><?= (int)$recipe['cookTime'] ?> <?= e(t('min_unit')) ?></span>
            </div>
            <div>
              <span class="hero-stat-label"><?= e(t('total_servings')) ?></span>
              <span class="hero-stat-value"><?= $totalTime ?> <?= e(t('min_unit')) ?> • <?= (int)$recipe['servings'] ?> <?= e(t('ppl_unit')) ?></span>
            </div>
            <div>
              <span class="hero-stat-label"><?= e(t('difficulty')) ?></span>
              <span class="hero-stat-value"><?= e($displayDiff) ?></span>
            </div>
          </div>

          <div class="detail-card">
            <h2 style="font-family:var(--font-serif);font-size:1.35rem;margin-bottom:14px;"><?= e(t('key_ingredients')) ?></h2>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <?php foreach ($ingredients as $ing): ?>
                <span style="background:var(--bg-canvas);border:1px solid var(--border-medium);padding:6px 14px;border-radius:999px;font-size:0.86rem;font-weight:600;">
                  <?= e($ing) ?>
                </span>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="detail-card">
            <h2 style="font-family:var(--font-serif);font-size:1.35rem;margin-bottom:14px;"><?= e(t('step_method')) ?></h2>
            <ol style="padding-inline-start:22px;display:flex;flex-direction:column;gap:12px;font-size:0.96rem;">
              <?php foreach ($steps as $step): ?>
                <li><?= e($step) ?></li>
              <?php endforeach; ?>
            </ol>
            <?php if ($recipe['url'] !== ''): ?>
              <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border-light);">
                <a href="<?= e($recipe['url']) ?>" target="_blank" rel="noopener" class="recipe-view-link">
                  <?= e(t('view_source_link')) ?>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
</div>
<script src="<?= e(url('assets/js/app.js?v=20261224')) ?>"></script>
</body>
</html>
