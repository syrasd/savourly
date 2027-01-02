<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/recipe_api.php';

$lang = current_lang();
$isRtl = is_rtl();
$allRecipes = load_all_recipes();
$totalRecipes = count($allRecipes);
$categories = get_recipe_categories();
$regions = get_recipe_regions();
$founders = savourly_founders();
$initialBatch = array_slice($allRecipes, 0, 8);

$isGuestPublic = !is_logged_in() && empty($_COOKIE['SAVOURLY_SESS']) && empty($_GET['lang']);
if ($isGuestPublic && !headers_sent()) {
    header('Cache-Control: public, s-maxage=300, stale-while-revalidate=3600');
}
$monthlyPrice = $isGuestPublic ? PREMIUM_PRICE_MONTHLY : (int)get_setting('premium_price_monthly', (string)PREMIUM_PRICE_MONTHLY);
$yearlyPrice = $isGuestPublic ? PREMIUM_PRICE_YEARLY : (int)get_setting('premium_price_yearly', (string)PREMIUM_PRICE_YEARLY);
$publicCsrf = $isGuestPublic ? public_stateless_csrf() : csrf_token();

$savedSlugs = [];
if (is_logged_in()) {
    $pdo = db();
    $u = current_user();
    if ($pdo && $u) {
        try {
            $stmt = $pdo->prepare('SELECT recipe_slug FROM favourites WHERE user_id = :uid');
            $stmt->execute([':uid' => (int)$u['id']]);
            $savedSlugs = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $savedSlugs = [];
        }
    } else {
        $savedSlugs = $_SESSION['local_favs'] ?? [];
    }
}
$savedSet = array_flip($savedSlugs);
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(APP_NAME) ?> — <?= e(t('hero_title')) ?></title>
  <meta name="description" content="AI Kitchen (powered by Savourly) brings together 346+ authentic Pakistani recipes with English & Urdu support, smart search, AI Cooking Mode, and culinary tools.">
  <link rel="preload" as="image" href="<?= e(url('assets/images/hero-karahi.jpg')) ?>" fetchpriority="high">
  <?php if ($isRtl): ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&display=optional" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;600;700&display=optional"></noscript>
  <?php else: ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=optional" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=optional"></noscript>
  <?php endif; ?>
  <style><?= is_file(__DIR__ . '/assets/css/main.min.css') ? file_get_contents(__DIR__ . '/assets/css/main.min.css') : '' ?></style>
</head>
<body class="<?= $isRtl ? 'rtl' : '' ?>">
<div class="site-frame">

  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main>
    <!-- 1. HERO SECTION (Reference 1 Layout) -->
    <section class="hero-section" id="home" style="min-height:auto;padding:clamp(32px,4.5vw,56px) 0;">
      <div class="container">
        <div class="hero-layout">
          <div class="hero-copy">
            <span class="eyebrow"><?= $isRtl ? 'پاکستانی پکوان • اے آئی کچن' : 'PAKISTANI CUISINE' ?></span>
            <h1 class="hero-title">
              <?= e(t('hero_title')) ?><span class="accent-dot">.</span>
            </h1>
            <p class="hero-desc"><?= e(t('hero_desc')) ?></p>

            <div class="hero-cta-row">
              <a href="#recipes" class="hero-cta-pill">
                <span><?= e(t('hero_cta_price')) ?></span>
                <span class="cta-divider" aria-hidden="true"></span>
                <span><?= e(t('hero_cta_label')) ?></span>
              </a>
              <button type="button" class="btn btn-dark" id="heroAskAiBtn">
                <span><?= e(t('hero_cta_secondary')) ?></span>
              </button>
              <a href="<?= e(url('ai_kitchen.php')) ?>" class="btn btn-outline">
                <span><?= $isRtl ? '9 اے آئی ٹولز کھولیں' : 'Open AI Kitchen Tools' ?></span>
              </a>
            </div>
          </div>

          <div class="hero-visual">
            <div style="text-align:center;">
              <div class="hero-badge-pill">
                <span>📖</span>
                <span><?= $totalRecipes ?>+ <?= $isRtl ? 'ترکیبیں' : 'Recipes' ?></span>
              </div>
              <img src="<?= e(url('assets/images/hero-karahi.jpg')) ?>" alt="Authentic Pakistani Karahi with Garlic Naan" width="800" height="600" fetchpriority="high" decoding="async" class="hero-photo" style="border-radius:var(--radius-lg);">
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. FOUR FEATURE HIGHLIGHTS STRIP (Reference 1) -->
    <section class="section-alt" id="about" style="padding:20px 0;">
      <div class="container">
        <div class="feature-strip">
          <div class="feature-strip-card">
            <div class="feature-strip-icon" aria-hidden="true">📚</div>
            <div>
              <h3><?= e(t('pillar_1_t')) ?></h3>
              <p><?= e(t('pillar_1_d')) ?></p>
            </div>
          </div>
          <div class="feature-strip-card">
            <div class="feature-strip-icon" aria-hidden="true">🌐</div>
            <div>
              <h3><?= e(t('pillar_2_t')) ?></h3>
              <p><?= e(t('pillar_2_d')) ?></p>
            </div>
          </div>
          <div class="feature-strip-card">
            <div class="feature-strip-icon" aria-hidden="true">🔍</div>
            <div>
              <h3><?= e(t('pillar_3_t')) ?></h3>
              <p><?= e(t('pillar_3_d')) ?></p>
            </div>
          </div>
          <div class="feature-strip-card">
            <div class="feature-strip-icon" aria-hidden="true">✨</div>
            <div>
              <h3><?= e(t('pillar_4_t')) ?></h3>
              <p><?= e(t('pillar_4_d')) ?></p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. FROM CRAVING TO DASTARKHWAN + MEET OUR FOUNDERS -->
    <section class="section" id="how-it-works" style="padding:clamp(44px,5vw,72px) 0;">
      <div class="container">
        <div class="section-header" style="margin-bottom:28px;">
          <span class="eyebrow"><?= e(t('how_eyebrow')) ?></span>
          <h2 class="section-title" style="font-size:clamp(1.75rem,2.8vw,2.4rem);"><?= e(t('how_title')) ?></h2>
        </div>

        <div class="steps-founders-row">
          <div class="steps-3-inline">
            <article class="step-card" style="padding:24px;">
              <div class="step-num" style="font-size:1.8rem;margin-bottom:10px;">01</div>
              <h3><?= e(t('step_1_t')) ?></h3>
              <p><?= e(t('step_1_d')) ?></p>
            </article>
            <article class="step-card" style="padding:24px;">
              <div class="step-num" style="font-size:1.8rem;margin-bottom:10px;">02</div>
              <h3><?= e(t('step_2_t')) ?></h3>
              <p><?= e(t('step_2_d')) ?></p>
            </article>
            <article class="step-card" style="padding:24px;">
              <div class="step-num" style="font-size:1.8rem;margin-bottom:10px;">03</div>
              <h3><?= e(t('step_3_t')) ?></h3>
              <p><?= e(t('step_3_d')) ?></p>
            </article>
          </div>

          <aside class="step-card" style="padding:24px;background:var(--brand-primary-tint);border-color:var(--brand-border);display:flex;flex-direction:column;justify-content:space-between;">
            <div>
              <h3 style="margin-bottom:8px;"><?= $isRtl ? 'بانیان سے ملیں' : 'Meet Our Founders' ?></h3>
              <p style="font-size:0.88rem;"><?= e(t('founders_subtitle')) ?></p>
            </div>
            <a href="#founders" class="recipe-view-link" style="margin-top:16px;display:inline-block;">
              <?= $isRtl ? 'پیغام پڑھیں ←' : 'Read Founders Message →' ?>
            </a>
          </aside>
        </div>
      </div>
    </section>

    <!-- 4. DISCOVER RECIPES EXPLORER -->
    <section class="section section-alt" id="recipes">
      <div class="container">
        <div class="section-header">
          <h2 class="section-title"><?= e(t('rec_title')) ?></h2>
          <p class="section-subtitle"><?= e(t('rec_subtitle')) ?></p>
        </div>

        <div class="explorer-controls">
          <div class="search-row">
            <input type="search" id="recipeSearchInput" class="input-control" placeholder="<?= e(t('search_placeholder')) ?>" aria-label="<?= e(t('nav_recipes')) ?>">
            <select id="recipeRegionSelect" class="input-control" aria-label="<?= e(t('all_regions')) ?>">
              <option value="all"><?= e(t('all_regions')) ?> (<?= count($regions) ?>)</option>
              <?php foreach ($regions as $regName => $regCount): ?>
                <option value="<?= e($regName) ?>"><?= e(translate_region($regName, $lang)) ?> (<?= (int)$regCount ?>)</option>
              <?php endforeach; ?>
            </select>
            <select id="recipeDifficultySelect" class="input-control" aria-label="<?= e(t('all_levels')) ?>">
              <option value="all"><?= e(t('all_levels')) ?></option>
              <option value="easy"><?= e(t('easy')) ?></option>
              <option value="medium"><?= e(t('medium')) ?></option>
              <option value="hard"><?= e(t('hard')) ?></option>
            </select>
            <button type="button" id="recipeResetBtn" class="btn btn-outline btn-sm"><?= e(t('reset')) ?></button>
          </div>

          <div class="chip-bar" aria-label="Recipe Categories">
            <button type="button" class="chip-btn active" data-category="all"><?= e(t('all_cat')) ?> (<?= $totalRecipes ?>)</button>
            <?php foreach ($categories as $catName => $catCount): ?>
              <button type="button" class="chip-btn" data-category="<?= e($catName) ?>">
                <?= e(translate_category($catName, $lang)) ?> (<?= (int)$catCount ?>)
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="explorer-meta">
          <strong id="recipeResultCount">
            <?= $isRtl ? "{$totalRecipes} میں سے " . count($initialBatch) . " ترکیبیں دکھائی جا رہی ہیں" : "Showing " . count($initialBatch) . " of {$totalRecipes} recipes" ?>
          </strong>
        </div>

        <div class="recipe-grid"
             id="recipeExplorerGrid"
             data-ssr="1"
             data-endpoint="<?= e(url('api/recipes.php')) ?>"
             data-fav-endpoint="<?= e(url('api/favourite.php')) ?>"
             data-csrf="<?= e($publicCsrf) ?>"
             data-lang="<?= e($lang) ?>"
             data-view-label="<?= e(t('view_recipe')) ?>"
             data-saved="<?= e(json_encode(array_values($savedSlugs))) ?>">
          <?php foreach ($initialBatch as $r):
            $isSaved = isset($savedSet[$r['slug']]);
            $rTitle = translate_dish_label($r['title'], $r['dishName'], $lang);
            $rDesc = ($lang === 'ur') ? build_urdu_recipe_summary($r) : $r['description'];
            $rCat = translate_category($r['category'], $lang);
            $rReg = translate_region($r['regionName'], $lang);
            $rDiff = translate_difficulty($r['difficulty'], $lang);
            $rUrl = url('recipe.php?slug=' . urlencode($r['slug']) . '&lang=' . $lang);
            $totalMin = (int)$r['prepTime'] + (int)$r['cookTime'];
          ?>
            <article class="recipe-card">
              <div class="recipe-thumb-wrap">
                <a href="<?= e($rUrl) ?>">
                  <img class="recipe-thumb" src="<?= e($r['image']) ?>" alt="<?= e($rTitle) ?>" width="400" height="300" loading="lazy" decoding="async">
                </a>
                <span class="recipe-cat-badge"><?= e($rCat) ?></span>
                <button type="button" class="recipe-fav-btn <?= $isSaved ? 'saved' : '' ?>" data-fav-slug="<?= e($r['slug']) ?>" aria-label="Save <?= e($rTitle) ?> to favourites">
                  <?= $isSaved ? '♥' : '♡' ?>
                </button>
              </div>
              <div class="recipe-body">
                <div class="recipe-region"><?= e($rReg) ?></div>
                <h3 class="recipe-title"><a href="<?= e($rUrl) ?>"><?= e($rTitle) ?></a></h3>
                <p class="recipe-excerpt"><?= e($rDesc) ?></p>
                <div class="recipe-footer">
                  <span>⏱ <?= $totalMin ?> <?= $isRtl ? 'منٹ' : 'min' ?> • <?= e($rDiff) ?></span>
                  <a href="<?= e($rUrl) ?>" class="recipe-view-link"><?= e(t('view_recipe')) ?></a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div class="load-more-wrap">
          <button type="button" id="loadMoreRecipesBtn" class="btn btn-outline"><?= e(t('load_more')) ?></button>
        </div>
      </div>
    </section>

    <!-- 5. MESSAGE FROM FOUNDERS -->
    <section class="section" id="founders">
      <div class="container">
        <div class="section-header center">
          <span class="eyebrow"><?= e(t('nav_founders')) ?></span>
          <h2 class="section-title"><?= e(t('founders_title')) ?></h2>
          <p class="section-subtitle"><?= e(t('founders_subtitle')) ?></p>
        </div>

        <div class="founders-grid">
          <?php foreach ($founders as $founder): ?>
            <article class="founder-card">
              <div class="founder-head">
                <div class="founder-avatar" aria-hidden="true"><?= e($founder['initials']) ?></div>
                <div>
                  <h3 class="founder-name"><?= e($founder['name']) ?></h3>
                  <div class="founder-role"><?= e($isRtl ? $founder['role_ur'] : $founder['role_en']) ?></div>
                </div>
              </div>
              <div class="founder-quote-mark" aria-hidden="true">“</div>
              <p class="founder-message"><?= e($isRtl ? $founder['message_ur'] : $founder['message_en']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 6. PRICING PLANS + CONTACT (Reference 1 Clean Layout) -->
    <section class="section section-alt" id="pricing">
      <div class="container">
        <div class="section-header center">
          <span class="eyebrow"><?= e(t('nav_pricing')) ?></span>
          <h2 class="section-title"><?= e(t('pricing_title')) ?></h2>
          <p class="section-subtitle"><?= e(t('pricing_subtitle')) ?></p>
        </div>

        <div class="pricing-grid">
          <article class="plan-card">
            <h3 class="plan-name"><?= e(t('free_name')) ?></h3>
            <p class="section-subtitle"><?= e(t('free_desc')) ?></p>
            <div class="plan-price">
              <span class="plan-amount">PKR 0</span>
              <span class="plan-period"><?= e(t('free_period')) ?></span>
            </div>
            <ul class="plan-features">
              <li><span class="plan-check">✓</span> <span><?= e(t('free_f1')) ?></span></li>
              <li><span class="plan-check">✓</span> <span><?= e(t('free_f2')) ?></span></li>
              <li><span class="plan-check">✓</span> <span><?= e(t('free_f3')) ?></span></li>
              <li><span class="plan-check">✓</span> <span><?= e(t('free_f4')) ?></span></li>
              <li><span class="plan-cross">✕</span> <span><?= e(t('free_f5')) ?></span></li>
            </ul>
            <a href="<?= e(is_logged_in() ? url('user/dashboard.php') : url('auth/register.php')) ?>" class="btn btn-outline btn-block">
              <?= e(is_logged_in() ? t('free_btn_user') : t('free_btn_guest')) ?>
            </a>
          </article>

          <article class="plan-card premium">
            <span class="plan-badge" style="background:#1c1410;"><?= e(t('prem_badge')) ?></span>
            <h3 class="plan-name"><?= e(t('prem_name')) ?></h3>
            <p class="section-subtitle"><?= e(t('prem_desc')) ?></p>
            <div class="plan-price">
              <span class="plan-amount">PKR <?= number_format($monthlyPrice) ?></span>
              <span class="plan-period"><?= $isRtl ? '/ ماہانہ (یا PKR ' . number_format($yearlyPrice) . '/سال)' : '/ month (or PKR ' . number_format($yearlyPrice) . '/yr)' ?></span>
            </div>
            <ul class="plan-features">
              <li><span class="plan-check" style="color:#1c1410;">✓</span> <span><?= e(t('prem_f1')) ?></span></li>
              <li><span class="plan-check" style="color:#1c1410;">✓</span> <span><strong><?= e(t('prem_f2')) ?></strong></span></li>
              <li><span class="plan-check" style="color:#1c1410;">✓</span> <span><?= e(t('prem_f3')) ?></span></li>
              <li><span class="plan-check" style="color:#1c1410;">✓</span> <span><?= e(t('prem_f4')) ?></span></li>
              <li><span class="plan-check" style="color:#1c1410;">✓</span> <span><?= e(t('prem_f5')) ?></span></li>
            </ul>
            <a href="<?= e(url('payment.php')) ?>" class="btn btn-dark btn-block">
              <?= e(t('prem_btn')) ?>
            </a>
          </article>
        </div>
      </div>
    </section>

    <!-- 7. CONTACT SECTION -->
    <section class="section" id="contact">
      <div class="container">
        <div class="contact-grid">
          <div>
            <span class="eyebrow"><?= e(t('nav_contact')) ?></span>
            <h2 class="section-title"><?= e(t('contact_title')) ?></h2>
            <p class="section-subtitle"><?= e(t('contact_subtitle')) ?></p>

            <div class="contact-info-list">
              <div class="contact-info-card">
                <strong><?= e(t('contact_c1_t')) ?></strong>
                <span><?= e(t('contact_c1_d')) ?></span>
              </div>
              <div class="contact-info-card">
                <strong><?= e(t('contact_c2_t')) ?></strong>
                <span><?= e(t('contact_c2_d')) ?></span>
              </div>
              <div class="contact-info-card">
                <strong><?= e(t('contact_c3_t')) ?></strong>
                <span><?= e(t('contact_c3_d')) ?></span>
              </div>
            </div>
          </div>

          <div class="contact-form-card">
            <div id="contactStatus" class="form-alert" style="display:none;"></div>
            <form id="contactForm" action="<?= e(url('api/contact.php')) ?>" method="POST">
              <?= csrf_field() ?>
              <div class="form-group">
                <label for="contactName"><?= e(t('contact_name')) ?></label>
                <input type="text" id="contactName" name="name" class="input-control" placeholder="<?= e(t('contact_name_ph')) ?>" required>
              </div>
              <div class="form-group">
                <label for="contactEmail"><?= e(t('contact_email')) ?></label>
                <input type="email" id="contactEmail" name="email" class="input-control" placeholder="you@example.com" required>
              </div>
              <div class="form-group">
                <label for="contactSubject"><?= e(t('contact_subject')) ?></label>
                <input type="text" id="contactSubject" name="subject" class="input-control" placeholder="<?= e(t('contact_subject_ph')) ?>">
              </div>
              <div class="form-group">
                <label for="contactMessage"><?= e(t('contact_msg')) ?></label>
                <textarea id="contactMessage" name="message" class="form-textarea" placeholder="<?= e(t('contact_msg_ph')) ?>" required></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-block"><?= e(t('contact_send')) ?></button>
            </form>
          </div>
        </div>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
</div>

<script src="<?= e(url('assets/js/app.min.js?v=20270102')) ?>" defer></script>
</body>
</html>
