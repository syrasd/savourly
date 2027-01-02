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

// Related recipes from same category/region
$relatedRes = search_recipes('', $recipe['category'], '', '', 6);
$related = array_values(array_filter($relatedRes['items'], static fn($x) => $x['slug'] !== $recipe['slug']));
$related = array_slice($related, 0, 3);
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($displayTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Naskh+Arabic:wght@400;600;700&family=Playfair+Display:wght@600;700;800&display=optional" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="<?= e(url('assets/css/main.min.css?v=20270102')) ?>">
</head>
<body class="<?= $isRtl ? 'rtl' : '' ?>">
<div class="site-frame">
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="section" style="padding:clamp(32px,4vw,56px) 0;">
    <div class="container">
      <!-- Reference 2 Breadcrumb -->
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('index.php')) ?>"><?= e(t('nav_home')) ?></a>
        <span>/</span>
        <a href="<?= e(url('index.php#recipes')) ?>"><?= e(t('nav_recipes')) ?></a>
        <span>/</span>
        <span><?= e($displayRegion) ?></span>
      </nav>

      <div class="recipe-detail-grid">
        <!-- Left Column: Dish Title, Stats, AI Cooking Mode & Amber Video Card -->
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

          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
            <a href="<?= e(url('ai_kitchen.php?tool=cooking&slug=' . urlencode($recipe['slug']))) ?>" class="btn btn-primary btn-sm">
              <?= $isRtl ? 'اے آئی ککنگ موڈ شروع کریں' : 'Start AI Cooking Mode' ?>
            </a>
            <a href="<?= e(url('ai_kitchen.php?tool=customizer&slug=' . urlencode($recipe['slug']))) ?>" class="btn btn-outline btn-sm">
              <?= $isRtl ? 'ترکیب تبدیل کریں' : 'Customize Recipe' ?>
            </a>
          </div>

          <?php if ($hasPremiumAccess): ?>
            <div class="detail-card" style="border-top:4px solid var(--brand-primary);">
              <span class="eyebrow"><?= e(t('video_unlocked')) ?></span>
              <h2 style="font-size:1.2rem;margin-bottom:10px;"><?= e(t('video_heading')) ?></h2>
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
            <div class="amber-video-card">
              <span class="eyebrow" style="color:#1c1410;"><?= e(t('premium_feature')) ?></span>
              <h2 style="font-family:var(--font-serif);font-size:1.45rem;margin-bottom:8px;"><?= e(t('watch_chef_video')) ?></h2>
              <p style="font-size:0.92rem;margin-bottom:20px;"><?= e(t('video_locked_desc')) ?></p>
              <a href="<?= e(url('payment.php?recipe=' . urlencode($recipe['slug']))) ?>" class="btn btn-primary">
                <?= e(t('unlock_premium_btn')) ?>
              </a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Right Column: Large Dish Photo + Ingredients & Steps Side-by-Side + AI Kitchen Tip -->
        <div>
          <img src="<?= e($recipe['image']) ?>" alt="<?= e($displayTitle) ?>" width="800" height="600" class="detail-photo">

          <div class="form-grid-2" style="margin-top:24px;">
            <div class="detail-card" style="margin-top:0;">
              <h2 style="font-family:var(--font-serif);font-size:1.3rem;margin-bottom:14px;"><?= e(t('key_ingredients')) ?></h2>
              <ul style="list-style:none;display:flex;flex-direction:column;gap:8px;font-size:0.9rem;">
                <?php foreach ($ingredients as $ing): ?>
                  <li style="padding-bottom:6px;border-bottom:1px solid var(--border-light);">• <?= e($ing) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>

            <div class="detail-card" style="margin-top:0;">
              <h2 style="font-family:var(--font-serif);font-size:1.3rem;margin-bottom:14px;"><?= e(t('step_method')) ?></h2>
              <ol style="padding-inline-start:20px;display:flex;flex-direction:column;gap:10px;font-size:0.9rem;">
                <?php foreach ($steps as $step): ?>
                  <li><?= e($step) ?></li>
                <?php endforeach; ?>
              </ol>
              <?php if ($recipe['url'] !== ''): ?>
                <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--border-light);">
                  <a href="<?= e($recipe['url']) ?>" target="_blank" rel="noopener" class="recipe-view-link">
                    <?= e(t('view_source_link')) ?>
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="ai-tip-banner">
            <div>
              <strong>✨ <?= $isRtl ? 'اے آئی کچن مشورہ' : 'AI Kitchen Tip' ?></strong>
              <p style="font-size:0.86rem;color:var(--text-muted);margin-top:4px;">
                <?= $isRtl ? 'کیا کوئی جزو گھر پر موجود نہیں؟ متبادل جاننے کے لیے اے آئی سبسٹیٹیوشن استعمال کریں۔' : 'Missing an ingredient or need to adjust servings? Open AI Substitution Expert or Recipe Customizer.' ?>
              </p>
            </div>
            <a href="<?= e(url('ai_kitchen.php?tool=substitute&slug=' . urlencode($recipe['slug']))) ?>" class="btn btn-outline btn-sm">
              <?= $isRtl ? 'متبادل پوچھیں' : 'Find Substitutes' ?>
            </a>
          </div>
        </div>
      </div>

      <?php if (!empty($related)): ?>
        <section style="margin-top:52px;">
          <h2 style="font-family:var(--font-serif);font-size:1.6rem;"><?= $isRtl ? 'متعلقہ پاکستانی ترکیبیں' : 'Related Recipes' ?></h2>
          <div class="related-grid">
            <?php foreach ($related as $rel):
              $relTitle = translate_dish_label($rel['title'], $rel['dishName'], $lang);
              $relUrl = url('recipe.php?slug=' . urlencode($rel['slug']) . '&lang=' . $lang);
            ?>
              <article class="recipe-card" style="flex-direction:row;align-items:center;padding:12px;gap:14px;">
                <img src="<?= e($rel['image']) ?>" alt="<?= e($relTitle) ?>" width="96" height="72" style="width:96px;height:72px;object-fit:cover;border-radius:12px;flex-shrink:0;" loading="lazy">
                <div style="min-width:0;">
                  <h3 style="font-size:1rem;font-family:var(--font-serif);margin-bottom:4px;"><a href="<?= e($relUrl) ?>"><?= e($relTitle) ?></a></h3>
                  <a href="<?= e($relUrl) ?>" class="recipe-view-link" style="font-size:0.82rem;"><?= e(t('view_recipe')) ?></a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
</div>
<script src="<?= e(url('assets/js/app.min.js?v=20270102')) ?>" defer></script>
</body>
</html>
