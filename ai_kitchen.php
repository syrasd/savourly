<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/recipe_api.php';
require_once __DIR__ . '/config/ai_kitchen_service.php';

start_secure_session();
$lang = current_lang();
$rtl = is_rtl();
$user = current_user();
$loggedIn = is_logged_in();
$isPrem = is_premium();
$csrf = csrf_token();

$allRecipes = load_all_recipes();
$selectedSlug = trim((string)($_GET['recipe'] ?? ($allRecipes[0]['slug'] ?? 'karachi-biryani')));
$activeTool = trim((string)($_GET['tool'] ?? 'cooking_mode'));
$validTools = [
    'cooking_mode', 'customizer', 'substitute', 'cooking_rescue',
    'recipe_creator', 'meal_planner', 'occasion_menu', 'food_recognition', 'taste_profile'
];
if (!in_array($activeTool, $validTools, true)) {
    $activeTool = 'cooking_mode';
}

$tasteProfile = $loggedIn && $user ? get_user_taste_profile((int)$user['id']) : null;

$toolMeta = [
    'cooking_mode'     => ['label' => 'AI Cooking Mode + Voice', 'perm' => 'cooking_mode', 'tier' => 'All Users'],
    'customizer'       => ['label' => 'Recipe Customizer', 'perm' => 'recipe_customizer', 'tier' => 'All Users'],
    'substitute'       => ['label' => 'Ingredient Substitutes', 'perm' => 'ingredient_substitution', 'tier' => 'All Users'],
    'cooking_rescue'   => ['label' => 'Cooking Rescue', 'perm' => 'cooking_rescue', 'tier' => 'All Users'],
    'recipe_creator'   => ['label' => 'Recipe Creator', 'perm' => 'recipe_creator', 'tier' => 'All Users'],
    'meal_planner'     => ['label' => 'Weekly Meal Planner', 'perm' => 'weekly_meal_planner', 'tier' => 'Premium'],
    'occasion_menu'    => ['label' => 'Occasion Menu', 'perm' => 'occasion_menu', 'tier' => 'Premium'],
    'food_recognition' => ['label' => 'Food Recognition', 'perm' => 'food_recognition', 'tier' => 'Premium'],
    'taste_profile'    => ['label' => 'Taste Profile', 'perm' => 'taste_profile', 'tier' => 'Members'],
];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI Kitchen Studio — <?= e(APP_NAME) ?></title>
  <meta name="description" content="Cook smarter with AI Kitchen: Step-by-step AI Cooking Mode with Voice Assistant, Recipe Customizer, Weekly Meal Planner, Food Recognition, Cooking Rescue, and more.">
  <link rel="stylesheet" href="<?= e(url('assets/css/main.min.css')) ?>?v=20270102">
  <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.min.css')) ?>?v=20270102">
</head>
<body class="has-sticky-nav">
<?php include __DIR__ . '/includes/navbar.php'; ?>

<main id="main-content" class="section-sm">
  <div class="container">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:20px">
      <div>
        <span class="eyebrow">AI Kitchen Intelligence</span>
        <h1 style="margin:6px 0 6px;font-size:clamp(1.6rem,3vw,2.2rem)">Smart Pakistani Cooking Studio</h1>
        <p class="muted" style="margin:0">9 connected AI tools plus hands-free AI Cooking Mode in English, Urdu, and Roman Urdu.</p>
      </div>
      <?php if (!$isPrem): ?>
        <a href="<?= e(url('payment.php')) ?>" class="btn btn-primary btn-sm">Unlock Pro AI + Videos</a>
      <?php else: ?>
        <span class="badge badge-premium">Premium AI Unlocked</span>
      <?php endif; ?>
    </div>

    <!-- Navigation Tabs -->
    <div class="ai-hub-tabs" role="tablist" aria-label="AI Kitchen Tools">
      <?php foreach ($toolMeta as $key => $meta):
          $allowed = can_access_ai_feature($meta['perm']);
      ?>
        <button type="button"
                role="tab"
                class="ai-hub-tab <?= $activeTool === $key ? 'is-active' : '' ?>"
                aria-selected="<?= $activeTool === $key ? 'true' : 'false' ?>"
                data-tool="<?= e($key) ?>">
          <span><?= e($meta['label']) ?></span>
          <?php if (!$allowed): ?>
            <span class="badge" style="font-size:0.68rem;padding:2px 7px;margin-left:4px;background:#fef3e7;color:#b45309"><?= e($meta['tier']) ?></span>
          <?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- 1. AI COOKING MODE + VOICE ASSISTANT -->
    <section class="ai-tool-pane <?= $activeTool === 'cooking_mode' ? 'is-active' : '' ?>" id="pane-cooking_mode">
      <h2 style="margin-top:0">AI Cooking Mode &amp; Voice Assistant</h2>
      <p class="muted">Select a verified Pakistani recipe to cook step-by-step via text or voice (<em>"Next"</em>, <em>"Back"</em>, <em>"Repeat"</em>, <em>"Explain"</em>, <em>"Stop"</em>, or ask a question).</p>

      <div class="form-grid" style="margin-bottom:14px">
        <div>
          <label for="cm-recipe">Select Recipe</label>
          <select id="cm-recipe" class="input">
            <?php foreach (array_slice($allRecipes, 0, 120) as $r): ?>
              <option value="<?= e($r['slug']) ?>" <?= $r['slug'] === $selectedSlug ? 'selected' : '' ?>>
                <?= e($r['title']) ?> (<?= e($r['regionName']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="cm-servings">Servings (optional)</label>
          <input id="cm-servings" class="input" type="number" min="1" max="20" placeholder="Original servings">
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px">
        <button type="button" class="btn btn-primary btn-sm" id="cm-start">Start Cooking Session</button>
        <button type="button" class="btn btn-secondary btn-sm" id="cm-next">Done / Next</button>
        <button type="button" class="btn btn-secondary btn-sm" id="cm-back">Back</button>
        <button type="button" class="btn btn-secondary btn-sm" id="cm-repeat">Repeat</button>
        <button type="button" class="btn btn-secondary btn-sm" id="cm-explain">Explain</button>
        <button type="button" class="btn btn-secondary btn-sm" id="cm-stop">Stop</button>

        <?php if (can_access_ai_feature('voice_assistant')): ?>
          <button type="button" class="btn btn-dark btn-sm" id="voice-toggle">Start Voice Mic</button>
          <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.85rem;margin:0;cursor:pointer">
            <input type="checkbox" id="voice-tts" checked> Speak responses
          </label>
        <?php else: ?>
          <a href="<?= e($loggedIn ? url('payment.php') : url('auth/login.php')) ?>" class="btn btn-dark btn-sm">Unlock Voice Mic (Premium)</a>
        <?php endif; ?>
      </div>

      <p id="voice-status" class="muted" style="font-size:0.86rem;min-height:1.2em;margin:0 0 10px"></p>

      <form id="cm-question-form" style="display:flex;gap:8px;flex-wrap:wrap">
        <input type="text" id="cm-command-input" class="input" style="flex:1;min-width:220px" placeholder="Ask a cooking question or type a command (e.g., How much salt? / Agla step / Samajh nahi aaya)...">
        <button type="submit" class="btn btn-primary btn-sm">Send</button>
      </form>

      <div id="cm-output" class="cooking-step-box" aria-live="polite">
        Choose a recipe above and click <strong>Start Cooking Session</strong> to begin!
      </div>
    </section>

    <!-- 2. AI RECIPE CUSTOMIZER -->
    <section class="ai-tool-pane <?= $activeTool === 'customizer' ? 'is-active' : '' ?>" id="pane-customizer">
      <h2 style="margin-top:0">AI Recipe Customizer</h2>
      <p class="muted">Adjust spice levels, scale servings with validated math, make vegetarian swaps, or adapt around missing ingredients.</p>
      <form class="ai-tool-form" data-action="customizer" data-target="out-customizer">
        <div class="form-grid">
          <div>
            <label for="cust-recipe">Base Recipe</label>
            <select id="cust-recipe" name="recipe_slug" class="input">
              <?php foreach (array_slice($allRecipes, 0, 120) as $r): ?>
                <option value="<?= e($r['slug']) ?>" <?= $r['slug'] === $selectedSlug ? 'selected' : '' ?>><?= e($r['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="cust-servings">Target Servings</label>
            <input id="cust-servings" name="servings" type="number" min="1" max="30" class="input" placeholder="e.g. 2 or 8">
          </div>
        </div>
        <div style="margin-top:12px">
          <label for="cust-instr">What would you like to customize?</label>
          <input id="cust-instr" name="instruction" type="text" class="input" required placeholder="e.g., Make it less spicy, no cream, or vegetarian version for 2 people">
        </div>
        <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
          <button type="submit" class="btn btn-primary btn-sm">Customize Recipe</button>
          <?php if ($loggedIn): ?>
            <button type="button" class="btn btn-secondary btn-sm ai-save-btn" data-source="customized" data-from="out-customizer" style="display:none">Save Customized Recipe</button>
          <?php endif; ?>
        </div>
      </form>
      <div id="out-customizer" class="ai-output-box" style="display:none" aria-live="polite"></div>
    </section>

    <!-- 3. AI INGREDIENT SUBSTITUTION EXPERT -->
    <section class="ai-tool-pane <?= $activeTool === 'substitute' ? 'is-active' : '' ?>" id="pane-substitute">
      <h2 style="margin-top:0">AI Ingredient Substitution Expert</h2>
      <p class="muted">Find Pakistani kitchen alternatives with exact ratios, taste/texture notes, and allergy safety.</p>
      <form class="ai-tool-form" data-action="substitute" data-target="out-substitute">
        <div class="form-grid">
          <div>
            <label for="sub-missing">Missing Ingredient</label>
            <input id="sub-missing" name="missing_ingredient" type="text" class="input" required placeholder="e.g., Fresh cream, yogurt, baking powder, kasuri methi, lemon">
          </div>
          <div>
            <label for="sub-recipe">Dish Context (optional)</label>
            <select id="sub-recipe" name="recipe_slug" class="input">
              <option value="">Any Pakistani Dish</option>
              <?php foreach (array_slice($allRecipes, 0, 80) as $r): ?>
                <option value="<?= e($r['slug']) ?>"><?= e($r['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div style="margin-top:12px">
          <label for="sub-allergy">Allergies / Avoid (optional)</label>
          <input id="sub-allergy" name="allergy" type="text" class="input" placeholder="e.g., dairy, nuts, gluten">
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:14px">Find Best Substitute</button>
      </form>
      <div id="out-substitute" class="ai-output-box" style="display:none" aria-live="polite"></div>
    </section>

    <!-- 4. AI COOKING RESCUE -->
    <section class="ai-tool-pane <?= $activeTool === 'cooking_rescue' ? 'is-active' : '' ?>" id="pane-cooking_rescue">
      <h2 style="margin-top:0">AI Cooking Rescue</h2>
      <p class="muted">Quick, realistic fixes for common kitchen mishaps without ruining your dish.</p>
      <form class="ai-tool-form" data-action="cooking_rescue" data-target="out-rescue">
        <div class="form-grid">
          <div>
            <label for="res-problem">What went wrong?</label>
            <input id="res-problem" name="problem" type="text" class="input" required placeholder="e.g., Curry is too salty, gravy is watery, rice got mushy, meat is still hard">
          </div>
          <div>
            <label for="res-recipe">Dish (optional)</label>
            <select id="res-recipe" name="recipe_slug" class="input">
              <option value="">General Pakistani Dish</option>
              <?php foreach (array_slice($allRecipes, 0, 80) as $r): ?>
                <option value="<?= e($r['slug']) ?>"><?= e($r['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:14px">Get Rescue Plan</button>
      </form>
      <div id="out-rescue" class="ai-output-box" style="display:none" aria-live="polite"></div>
    </section>

    <!-- 5. AI RECIPE CREATOR FROM DESCRIPTION -->
    <section class="ai-tool-pane <?= $activeTool === 'recipe_creator' ? 'is-active' : '' ?>" id="pane-recipe_creator">
      <h2 style="margin-top:0">AI Recipe Creator from Description</h2>
      <p class="muted">Describe a dish you tasted or imagine — AI Kitchen will craft a structured recipe (clearly labelled as AI-generated).</p>
      <form class="ai-tool-form" data-action="recipe_creator" data-target="out-creator">
        <div>
          <label for="cre-desc">Describe the Dish</label>
          <textarea id="cre-desc" name="description" class="input" rows="3" required placeholder="e.g., A creamy slightly spicy chicken pasta with Pakistani spices, or a rich milk and almond dessert..."></textarea>
        </div>
        <div style="margin-top:12px;max-width:220px">
          <label for="cre-servings">Servings</label>
          <input id="cre-servings" name="servings" type="number" min="1" max="20" value="4" class="input">
        </div>
        <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
          <button type="submit" class="btn btn-primary btn-sm">Generate Recipe</button>
          <?php if ($loggedIn): ?>
            <button type="button" class="btn btn-secondary btn-sm ai-save-btn" data-source="ai_generated" data-from="out-creator" style="display:none">Save Generated Recipe</button>
          <?php endif; ?>
        </div>
      </form>
      <div id="out-creator" class="ai-output-box" style="display:none" aria-live="polite"></div>
    </section>

    <!-- 6. AI WEEKLY MEAL PLANNER (PREMIUM) -->
    <section class="ai-tool-pane <?= $activeTool === 'meal_planner' ? 'is-active' : '' ?>" id="pane-meal_planner">
      <h2 style="margin-top:0">AI Weekly Meal Planner <span class="badge badge-premium">Premium</span></h2>
      <?php if (!can_access_ai_feature('weekly_meal_planner')): ?>
        <div class="alert alert-error">
          Weekly Meal Planner is available to <strong>Premium members</strong>.
          <a href="<?= e($loggedIn ? url('payment.php') : url('auth/login.php')) ?>" style="font-weight:700;text-decoration:underline;margin-left:6px">
            <?= $loggedIn ? 'Upgrade via WhatsApp Checkout' : 'Log in / Upgrade' ?>
          </a>
        </div>
      <?php else: ?>
        <p class="muted">Generate a practical 7-day Pakistani Breakfast, Lunch &amp; Dinner plan with smart ingredient reuse and a grocery list.</p>
        <form class="ai-tool-form" data-action="meal_planner" data-target="out-planner">
          <div class="form-grid">
            <div><label for="mp-fam">Family Members</label><input id="mp-fam" name="family_size" type="number" min="1" max="20" value="4" class="input"></div>
            <div><label for="mp-bud">Weekly Budget (PKR, optional)</label><input id="mp-bud" name="budget_pkr" type="text" class="input" placeholder="e.g., 12000"></div>
            <div><label for="mp-diet">Dietary / Preferences</label><input id="mp-diet" name="dietary" type="text" class="input" placeholder="e.g., high protein, less oil, no beef"></div>
            <div><label for="mp-time">Daily Cooking Time</label><input id="mp-time" name="cook_time" type="text" class="input" placeholder="e.g., 45 minutes"></div>
          </div>
          <div style="margin-top:12px">
            <label for="mp-pantry">Ingredients Already at Home (optional)</label>
            <input id="mp-pantry" name="pantry" type="text" class="input" placeholder="e.g., basmati rice, chana daal, onions, chicken">
          </div>
          <button type="submit" class="btn btn-primary btn-sm" style="margin-top:14px">Build 7-Day Meal Plan</button>
        </form>
        <div id="out-planner" class="ai-output-box" style="display:none" aria-live="polite"></div>
      <?php endif; ?>
    </section>

    <!-- 7. AI OCCASION-BASED MENU GENERATOR (PREMIUM) -->
    <section class="ai-tool-pane <?= $activeTool === 'occasion_menu' ? 'is-active' : '' ?>" id="pane-occasion_menu">
      <h2 style="margin-top:0">AI Occasion-Based Menu Generator <span class="badge badge-premium">Premium</span></h2>
      <?php if (!can_access_ai_feature('occasion_menu')): ?>
        <div class="alert alert-error">
          Occasion Menu Generator is available to <strong>Premium members</strong>.
          <a href="<?= e($loggedIn ? url('payment.php') : url('auth/login.php')) ?>" style="font-weight:700;text-decoration:underline;margin-left:6px">
            <?= $loggedIn ? 'Upgrade via WhatsApp Checkout' : 'Log in / Upgrade' ?>
          </a>
        </div>
      <?php else: ?>
        <p class="muted">Plan a complete Pakistani menu for Eid, Ramadan Iftar, Dawat, or Birthdays with quantities and make-ahead prep.</p>
        <form class="ai-tool-form" data-action="occasion_menu" data-target="out-occasion">
          <div class="form-grid">
            <div>
              <label for="occ-type">Occasion</label>
              <select id="occ-type" name="occasion" class="input">
                <option value="Family Dawat">Family Dawat</option>
                <option value="Eid Feast">Eid Feast</option>
                <option value="Ramadan Iftar">Ramadan Iftar</option>
                <option value="Birthday Party">Birthday Party</option>
                <option value="Casual Get-Together">Casual Get-Together</option>
              </select>
            </div>
            <div><label for="occ-guests">Number of Guests</label><input id="occ-guests" name="guests" type="number" min="2" max="150" value="12" class="input"></div>
            <div><label for="occ-budget">Budget (PKR, optional)</label><input id="occ-budget" name="budget_pkr" type="text" class="input" placeholder="e.g., 15000"></div>
            <div><label for="occ-pref">Preferences / Dietary</label><input id="occ-pref" name="preferences" type="text" class="input" placeholder="e.g., BBQ + Biryani, mild spice"></div>
          </div>
          <button type="submit" class="btn btn-primary btn-sm" style="margin-top:14px">Generate Occasion Menu</button>
        </form>
        <div id="out-occasion" class="ai-output-box" style="display:none" aria-live="polite"></div>
      <?php endif; ?>
    </section>

    <!-- 8. AI FOOD RECOGNITION (PREMIUM) -->
    <section class="ai-tool-pane <?= $activeTool === 'food_recognition' ? 'is-active' : '' ?>" id="pane-food_recognition">
      <h2 style="margin-top:0">AI Food Recognition <span class="badge badge-premium">Premium</span></h2>
      <?php if (!can_access_ai_feature('food_recognition')): ?>
        <div class="alert alert-error">
          AI Food Recognition is available to <strong>Premium members</strong>.
          <a href="<?= e($loggedIn ? url('payment.php') : url('auth/login.php')) ?>" style="font-weight:700;text-decoration:underline;margin-left:6px">
            <?= $loggedIn ? 'Upgrade via WhatsApp Checkout' : 'Log in / Upgrade' ?>
          </a>
        </div>
      <?php else: ?>
        <p class="muted">Upload a clear photo (JPG, PNG, WebP up to 4 MB) of a dish to identify likely matches in our 346+ Pakistani recipe catalog.</p>
        <form id="food-rec-form" enctype="multipart/form-data">
          <label for="food-image">Dish Photo</label>
          <input id="food-image" name="food_image" type="file" accept="image/jpeg,image/png,image/webp" class="input" required>
          <button type="submit" class="btn btn-primary btn-sm" style="margin-top:14px">Analyze Food Photo</button>
        </form>
        <div id="out-food" class="ai-output-box" style="display:none" aria-live="polite"></div>
      <?php endif; ?>
    </section>

    <!-- 9. AI PERSONALIZED TASTE PROFILE (MEMBERS) -->
    <section class="ai-tool-pane <?= $activeTool === 'taste_profile' ? 'is-active' : '' ?>" id="pane-taste_profile">
      <h2 style="margin-top:0">Your Personalized Taste Profile</h2>
      <?php if (!can_access_ai_feature('taste_profile') || !$tasteProfile): ?>
        <div class="alert alert-error">
          Please <a href="<?= e(url('auth/login.php')) ?>" style="font-weight:700;text-decoration:underline">log in</a> to view, edit, or reset your personal Taste Profile.
        </div>
      <?php else: ?>
        <p class="muted">Your Taste Profile personalizes your Meal Planner and Dashboard suggestions. You have full control to edit or reset it anytime.</p>
        <form id="taste-form">
          <div class="form-grid">
            <div>
              <label for="tp-spice">Preferred Spice Level</label>
              <select id="tp-spice" name="spice_level" class="input">
                <?php foreach (['mild' => 'Mild', 'medium' => 'Medium', 'spicy' => 'Spicy'] as $k => $v): ?>
                  <option value="<?= e($k) ?>" <?= ($tasteProfile['spice_level'] ?? 'medium') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="tp-diff">Preferred Difficulty</label>
              <select id="tp-diff" name="preferred_difficulty" class="input">
                <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $k => $v): ?>
                  <option value="<?= e($k) ?>" <?= ($tasteProfile['preferred_difficulty'] ?? 'medium') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="tp-time">Preferred Max Cook Time (min)</label>
              <input id="tp-time" name="preferred_cook_time" type="number" min="5" max="300" class="input" value="<?= (int)($tasteProfile['preferred_cook_time'] ?? 45) ?>">
            </div>
            <div>
              <label for="tp-cuisines">Favourite Cuisines / Regions</label>
              <input id="tp-cuisines" name="favourite_cuisines" type="text" class="input" value="<?= e((string)($tasteProfile['favourite_cuisines'] ?? 'Pakistani')) ?>">
            </div>
            <div>
              <label for="tp-fav">Favourite Ingredients</label>
              <input id="tp-fav" name="favourite_ingredients" type="text" class="input" value="<?= e((string)($tasteProfile['favourite_ingredients'] ?? '')) ?>" placeholder="e.g., chicken, basmati rice, ginger">
            </div>
            <div>
              <label for="tp-dis">Disliked Ingredients</label>
              <input id="tp-dis" name="disliked_ingredients" type="text" class="input" value="<?= e((string)($tasteProfile['disliked_ingredients'] ?? '')) ?>" placeholder="e.g., okra, bitter gourd">
            </div>
            <div>
              <label for="tp-diet">Dietary Preferences</label>
              <input id="tp-diet" name="dietary_prefs" type="text" class="input" value="<?= e((string)($tasteProfile['dietary_prefs'] ?? '')) ?>" placeholder="e.g., low oil, halal, high protein">
            </div>
            <div>
              <label for="tp-alg">Allergies (Safety Guardrail)</label>
              <input id="tp-alg" name="allergies" type="text" class="input" value="<?= e((string)($tasteProfile['allergies'] ?? '')) ?>" placeholder="e.g., peanuts, dairy, shellfish">
            </div>
          </div>
          <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
            <button type="submit" class="btn btn-primary btn-sm">Save Taste Profile</button>
            <button type="button" id="taste-reset-btn" class="btn btn-secondary btn-sm">Reset Profile</button>
          </div>
        </form>
        <div id="out-taste" class="ai-output-box" style="display:none" aria-live="polite"></div>
      <?php endif; ?>
    </section>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
  var API_URL = <?= json_encode(url('api/ai_kitchen.php')) ?>;
  var CSRF = <?= json_encode($csrf) ?>;
  var LANG = <?= json_encode($lang) ?>;

  function escHtml(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }
  function formatMd(txt) {
    return escHtml(txt)
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/\*(.+?)\*/g, '<em>$1</em>')
      .replace(/\n/g, '<br>');
  }

  // Tab switching
  var tabs = document.querySelectorAll('.ai-hub-tab');
  var panes = document.querySelectorAll('.ai-tool-pane');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('data-tool');
      tabs.forEach(function (t) { t.classList.remove('is-active'); t.setAttribute('aria-selected', 'false'); });
      panes.forEach(function (p) { p.classList.remove('is-active'); });
      tab.classList.add('is-active');
      tab.setAttribute('aria-selected', 'true');
      var pane = document.getElementById('pane-' + target);
      if (pane) pane.classList.add('is-active');
    });
  });

  // Generic JSON tool forms
  document.querySelectorAll('.ai-tool-form').forEach(function (form) {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      var action = form.getAttribute('data-action');
      var outId = form.getAttribute('data-target');
      var outEl = document.getElementById(outId);
      if (!outEl) return;
      outEl.style.display = 'block';
      outEl.innerHTML = '<em>Thinking...</em>';

      var body = { action: action, csrf_token: CSRF, lang: LANG };
      new FormData(form).forEach(function (v, k) { body[k] = v; });

      try {
        var res = await fetch(API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body)
        });
        var data = await res.json();
        if (!data.ok) {
          outEl.innerHTML = '<span style="color:#b91c1c">' + escHtml(data.error || 'Request failed') + '</span>';
          return;
        }
        outEl.innerHTML = formatMd(data.reply || '');
        outEl.setAttribute('data-raw', data.reply || '');
        outEl.setAttribute('data-title', data.title || 'AI Kitchen Recipe');
        var saveBtn = form.querySelector('.ai-save-btn');
        if (saveBtn) saveBtn.style.display = 'inline-flex';
      } catch (err) {
        outEl.innerHTML = '<span style="color:#b91c1c">Network error. Please try again.</span>';
      }
    });
  });

  // Save customized or generated recipe
  document.querySelectorAll('.ai-save-btn').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      var fromEl = document.getElementById(btn.getAttribute('data-from'));
      if (!fromEl) return;
      var raw = fromEl.getAttribute('data-raw') || fromEl.textContent || '';
      var title = fromEl.getAttribute('data-title') || 'AI Kitchen Recipe';
      btn.disabled = true;
      try {
        var res = await fetch(API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'save_ai_recipe',
            csrf_token: CSRF,
            source_type: btn.getAttribute('data-source'),
            title: title,
            content_text: raw
          })
        });
        var data = await res.json();
        alert(data.ok ? (data.message || 'Saved!') : (data.error || 'Could not save'));
      } catch (e) {
        alert('Could not save right now.');
      } finally {
        btn.disabled = false;
      }
    });
  });

  // Food Recognition upload
  var foodForm = document.getElementById('food-rec-form');
  if (foodForm) {
    foodForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      var outEl = document.getElementById('out-food');
      outEl.style.display = 'block';
      outEl.innerHTML = '<em>Analyzing your dish photo...</em>';
      var fd = new FormData(foodForm);
      fd.append('action', 'food_recognition');
      fd.append('csrf_token', CSRF);
      fd.append('lang', LANG);
      try {
        var res = await fetch(API_URL, { method: 'POST', body: fd });
        var data = await res.json();
        outEl.innerHTML = data.ok ? formatMd(data.reply || '') : ('<span style="color:#b91c1c">' + escHtml(data.error || 'Upload failed') + '</span>');
      } catch (err) {
        outEl.innerHTML = '<span style="color:#b91c1c">Upload failed. Please try again.</span>';
      }
    });
  }

  // Taste Profile save & reset
  var tasteForm = document.getElementById('taste-form');
  var tasteOut = document.getElementById('out-taste');
  if (tasteForm && tasteOut) {
    tasteForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      var body = { action: 'taste_save', csrf_token: CSRF };
      new FormData(tasteForm).forEach(function (v, k) { body[k] = v; });
      var res = await fetch(API_URL, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      var data = await res.json();
      tasteOut.style.display = 'block';
      tasteOut.innerHTML = data.ok ? '<strong>Taste Profile saved!</strong> Your meal planner and suggestions will use these preferences.' : escHtml(data.error || 'Error');
    });
    var resetBtn = document.getElementById('taste-reset-btn');
    if (resetBtn) {
      resetBtn.addEventListener('click', async function () {
        var res = await fetch(API_URL, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'taste_reset', csrf_token: CSRF }) });
        var data = await res.json();
        if (data.ok) location.reload();
      });
    }
  }

  // AI Cooking Mode + Voice Cooking Assistant
  var cmOutput = document.getElementById('cm-output');
  var cmRecipe = document.getElementById('cm-recipe');
  var cmServings = document.getElementById('cm-servings');
  var voiceStatus = document.getElementById('voice-status');
  var voiceTts = document.getElementById('voice-tts');

  function speakText(txt) {
    if (!voiceTts || !voiceTts.checked || !('speechSynthesis' in window)) return;
    window.speechSynthesis.cancel();
    var clean = String(txt).replace(/\*\*/g, '').replace(/\*/g, '').slice(0, 420);
    var u = new SpeechSynthesisUtterance(clean);
    u.lang = LANG === 'ur' ? 'ur-PK' : 'en-US';
    window.speechSynthesis.speak(u);
  }

  async function sendCookingCmd(cmd) {
    if (!cmOutput || !cmRecipe) return;
    cmOutput.innerHTML = '<em>Updating cooking step...</em>';
    try {
      var res = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'cooking_mode',
          csrf_token: CSRF,
          lang: LANG,
          recipe_slug: cmRecipe.value,
          servings: cmServings && cmServings.value ? parseInt(cmServings.value, 10) : null,
          command: cmd
        })
      });
      var data = await res.json();
      if (!data.ok) {
        cmOutput.innerHTML = '<span style="color:#b91c1c">' + escHtml(data.error || 'Error') + '</span>';
        return;
      }
      cmOutput.innerHTML = formatMd(data.reply || '');
      speakText(data.reply || '');
    } catch (e) {
      cmOutput.innerHTML = '<span style="color:#b91c1c">Network error. Text cooking mode is still available once connected.</span>';
    }
  }

  var btnMap = { 'cm-start': 'start', 'cm-next': 'next', 'cm-back': 'back', 'cm-repeat': 'repeat', 'cm-explain': 'explain', 'cm-stop': 'stop' };
  Object.keys(btnMap).forEach(function (id) {
    var b = document.getElementById(id);
    if (b) b.addEventListener('click', function () { sendCookingCmd(btnMap[id]); });
  });

  var qForm = document.getElementById('cm-question-form');
  var qInput = document.getElementById('cm-command-input');
  if (qForm && qInput) {
    qForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var val = qInput.value.trim();
      if (!val) return;
      qInput.value = '';
      sendCookingCmd(val);
    });
  }

  // Web Speech API Voice Recognition
  var voiceBtn = document.getElementById('voice-toggle');
  if (voiceBtn) {
    var Rec = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!Rec) {
      voiceBtn.disabled = true;
      voiceBtn.textContent = 'Voice Unavailable (Use Text)';
    } else {
      var rec = new Rec();
      rec.lang = LANG === 'ur' ? 'ur-PK' : 'en-US';
      rec.interimResults = false;
      rec.continuous = false;
      var listening = false;
      var lastCmdAt = 0;

      voiceBtn.addEventListener('click', function () {
        if (listening) {
          rec.stop();
          return;
        }
        try {
          rec.start();
          listening = true;
          voiceBtn.classList.add('voice-btn-active');
          voiceBtn.textContent = 'Stop Voice Mic';
          if (voiceStatus) voiceStatus.textContent = 'Listening... Speak your command (Next, Back, Repeat, Explain, Stop, or a question).';
        } catch (err) {
          if (voiceStatus) voiceStatus.textContent = 'Microphone could not start. Please use text controls.';
        }
      });

      rec.onresult = function (evt) {
        var now = Date.now();
        if (now - lastCmdAt < 1500) return;
        lastCmdAt = now;
        var res = evt.results[0][0];
        var transcript = (res.transcript || '').trim();
        var conf = typeof res.confidence === 'number' ? res.confidence : 1;
        if (voiceStatus) voiceStatus.textContent = 'Processing: "' + transcript + '"';
        if (conf > 0 && conf < 0.55) {
          if (voiceStatus) voiceStatus.textContent = 'Heard "' + transcript + '" with low confidence. Click Send below if correct, or speak again.';
          if (qInput) qInput.value = transcript;
          return;
        }
        sendCookingCmd(transcript);
      };

      rec.onerror = function (evt) {
        if (voiceStatus) {
          voiceStatus.textContent = evt.error === 'not-allowed'
            ? 'Microphone permission denied. Please continue with text controls below.'
            : 'Voice recognition error (' + evt.error + '). Please use text controls.';
        }
      };

      rec.onend = function () {
        listening = false;
        voiceBtn.classList.remove('voice-btn-active');
        voiceBtn.textContent = 'Start Voice Mic';
      };
    }
  }
})();
</script>
</body>
</html>
