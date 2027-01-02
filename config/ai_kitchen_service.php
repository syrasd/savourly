<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/ai.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

/**
 * AI Kitchen Shared Ecosystem Service
 * - Centralized Access Matrix (Guest / Free / Premium / Admin)
 * - Deterministic serving calculations
 * - Shared AI Cooking Mode (Text + Voice)
 * - All 9 AI Features with grounded data & food-safety guardrails
 */

function ai_feature_access_matrix(): array
{
    return [
        'cooking_mode' => 'public',        // Guest, Free, Premium, Admin
        'voice_assistant' => 'public',     // Shared with Cooking Mode
        'substitute' => 'public',          // Ingredient Substitution Expert
        'rescue' => 'public',              // Cooking Rescue
        'customizer' => 'authenticated',   // Free, Premium, Admin
        'taste_profile' => 'authenticated',// Private per authenticated user
        'creator' => 'authenticated',      // AI Recipe Creator from Description
        'meal_planner' => 'authenticated', // 7-day Meal Planner (configurable to 'premium')
        'occasion_menu' => 'authenticated',// Occasion Menu Generator (configurable to 'premium')
        'food_recognition' => 'authenticated', // Food Image Recognition
        'admin_reports' => 'admin',        // Strictly Admin-Only
    ];
}

function can_access_ai_feature(string $feature): bool
{
    $matrix = ai_feature_access_matrix();
    $req = $matrix[$feature] ?? 'authenticated';
    return match ($req) {
        'public' => true,
        'authenticated' => is_logged_in(),
        'premium' => is_premium(),
        'admin' => is_admin(),
        default => false,
    };
}

function ai_food_safety_footer(string $text, bool $useUrdu): string
{
    $l = mb_strtolower($text, 'UTF-8');
    $tips = [];
    if (preg_match('/\b(chicken|poultry|murgh)\b|چکن|مرغی/iu', $l)) {
        $tips[] = $useUrdu
            ? '⚠️ حفاظتی ہدایت: کچے چکن کو نہ دھوئیں، میرینیٹ شدہ گوشت فریج میں رکھیں اور چکن کو کم از کم 74°C (165°F) اندرونی درجہ حرارت تک پکائیں۔'
            : '⚠️ Food Safety: Do not wash raw chicken, refrigerate marinated meat, and cook chicken to a safe internal temperature of 74°C (165°F).';
    }
    if (preg_match('/\b(oil|fry|deep fry|grease fire|pressure cooker|steam)\b|تیل|پریشر ککر|بھاپ/iu', $l)) {
        $tips[] = $useUrdu
            ? '⚠️ کچن سیفٹی: گرم تیل یا پریشر ککر کی بھاپ سے احتیاط کریں؛ تیل میں آگ لگنے کی صورت میں کبھی پانی نہ ڈالیں۔'
            : '⚠️ Kitchen Safety: Handle hot oil and steam carefully; never pour water on an oil or grease fire.';
    }
    return empty($tips) ? '' : "\n\n" . implode("\n", $tips);
}

/**
 * Helper to call external AI with strict grounding or return null for deterministic fallback.
 */
function ai_kitchen_llm_call(string $taskPrompt, string $contextData, string $lang): ?string
{
    $apiKey = env_val('AI_API_KEY', '');
    if ($apiKey === '') {
        return null;
    }
    $fullPrompt = "Task:\n{$taskPrompt}\n\nVerified Grounded Context:\n{$contextData}\n\nLanguage: "
        . ($lang === 'ur' ? 'Respectful Urdu using "aap" (never "tum" or "tu")' : 'Clear, warm English')
        . "\nRules: Never invent database records, prices, or allergens. Clearly label any AI-generated recipe as AI-Generated.";
    return ask_external_ai($fullPrompt, $contextData, $lang);
}

/* =========================================================================
 * FEATURE 4: Personalized Taste Profile (Private per authenticated user)
 * ========================================================================= */
function get_user_taste_profile(int $userId): array
{
    $defaults = [
        'spice_level' => 'medium',
        'dietary_prefs' => '',
        'favourite_cuisines' => 'Pakistani',
        'favourite_ingredients' => '',
        'disliked_ingredients' => '',
        'allergies' => '',
        'preferred_cook_time' => 45,
        'preferred_difficulty' => 'medium',
    ];
    $pdo = db();
    if (!$pdo) {
        return $defaults;
    }
    try {
        $st = $pdo->prepare('SELECT * FROM user_taste_profiles WHERE user_id = :uid LIMIT 1');
        $st->execute([':uid' => $userId]);
        $row = $st->fetch();
        return $row ? array_merge($defaults, $row) : $defaults;
    } catch (Throwable $e) {
        return $defaults;
    }
}

function save_user_taste_profile(int $userId, array $input): bool
{
    $pdo = db();
    if (!$pdo) {
        return false;
    }
    $spice = in_array(($input['spice_level'] ?? 'medium'), ['mild', 'medium', 'spicy'], true) ? $input['spice_level'] : 'medium';
    $diff = in_array(($input['preferred_difficulty'] ?? 'medium'), ['easy', 'medium', 'hard'], true) ? $input['preferred_difficulty'] : 'medium';
    $time = max(10, min(480, (int)($input['preferred_cook_time'] ?? 45)));

    $stmt = $pdo->prepare(
        'INSERT INTO user_taste_profiles
         (user_id, spice_level, dietary_prefs, favourite_cuisines, favourite_ingredients, disliked_ingredients, allergies, preferred_cook_time, preferred_difficulty)
         VALUES (:uid, :spice, :diet, :cuis, :fav, :dis, :allg, :ptime, :diff)
         ON DUPLICATE KEY UPDATE
           spice_level = VALUES(spice_level),
           dietary_prefs = VALUES(dietary_prefs),
           favourite_cuisines = VALUES(favourite_cuisines),
           favourite_ingredients = VALUES(favourite_ingredients),
           disliked_ingredients = VALUES(disliked_ingredients),
           allergies = VALUES(allergies),
           preferred_cook_time = VALUES(preferred_cook_time),
           preferred_difficulty = VALUES(preferred_difficulty)'
    );
    return $stmt->execute([
        ':uid' => $userId,
        ':spice' => $spice,
        ':diet' => mb_substr(trim((string)($input['dietary_prefs'] ?? '')), 0, 250),
        ':cuis' => mb_substr(trim((string)($input['favourite_cuisines'] ?? 'Pakistani')), 0, 250),
        ':fav' => mb_substr(trim((string)($input['favourite_ingredients'] ?? '')), 0, 290),
        ':dis' => mb_substr(trim((string)($input['disliked_ingredients'] ?? '')), 0, 290),
        ':allg' => mb_substr(trim((string)($input['allergies'] ?? '')), 0, 250),
        ':ptime' => $time,
        ':diff' => $diff,
    ]);
}

function reset_user_taste_profile(int $userId): bool
{
    $pdo = db();
    if (!$pdo) {
        return false;
    }
    return $pdo->prepare('DELETE FROM user_taste_profiles WHERE user_id = :uid')->execute([':uid' => $userId]);
}

/* =========================================================================
 * FEATURE 1: AI Recipe Customizer (Deterministic Scaling + Substitutions)
 * ========================================================================= */
function ai_customize_recipe(string $slug, string $instruction, ?int $targetServings, string $lang): array
{
    $recipe = find_recipe_by_slug($slug);
    if (!$recipe) {
        return ['ok' => false, 'message' => 'Please select a valid recipe from our catalog.'];
    }
    $useUrdu = ($lang === 'ur');
    $origServings = max(1, (int)$recipe['servings']);
    $newServings = ($targetServings !== null && $targetServings > 0) ? min(50, $targetServings) : $origServings;
    $ratio = round($newServings / $origServings, 2);

    $origIngs = infer_recipe_ingredients($recipe);
    $steps = build_recipe_steps($recipe, $lang);
    $instL = mb_strtolower($instruction, 'UTF-8');

    $changes = [];
    $adjustedIngs = [];
    foreach ($origIngs as $ing) {
        $label = translate_ingredient($ing, $lang);
        if (str_contains($instL, 'vegetarian') || str_contains($instL, 'veg')) {
            if (in_array($ing, ['Chicken', 'Beef', 'Mutton / Lamb', 'Minced Meat (Qeema)', 'Fish / Prawns'], true)) {
                $replacement = $useUrdu ? 'پنییر / مشروم / چنے (گوشت کا متبادل)' : 'Paneer / Mushrooms / Chickpeas (replaces ' . $ing . ')';
                $adjustedIngs[] = $replacement;
                $changes[] = $useUrdu ? "{$label} کی جگہ سبزی/پنییر شامل کیا گیا۔" : "Replaced {$ing} with plant-based protein (paneer/mushrooms/chickpeas).";
                continue;
            }
        }
        if (str_contains($instL, 'no cream') || str_contains($instL, 'without cream') || str_contains($instL, 'cream')) {
            if (str_contains($ing, 'Milk & Cream')) {
                $adjustedIngs[] = $useUrdu ? 'دہی + بھنے کاجو پیسٹ (کریم کا متبادل)' : 'Whisked yogurt or cashew paste (replaces fresh cream)';
                $changes[] = $useUrdu ? 'کریم کی جگہ دہی/کاجو پیسٹ استعمال کریں اور ہلکی آنچ پر پکائیں۔' : 'Replaced cream with whisked yogurt/cashew paste; stir on low heat to prevent curdling.';
                continue;
            }
        }
        $adjustedIngs[] = $label . ($ratio !== 1.0 ? " (×{$ratio})" : '');
    }

    if (str_contains($instL, 'less spicy') || str_contains($instL, 'mild') || str_contains($instL, 'kam mirch')) {
        $changes[] = $useUrdu ? 'لال مرچ اور ہری مرچ کی مقدار آدھی کر دی گئی ہے اور آخر میں تھوڑا دہی شامل کریں۔' : 'Reduced red & green chilies by 50%; balance heat with 2 tbsp yogurt.';
    }
    if (str_contains($instL, 'healthier') || str_contains($instL, 'less oil') || str_contains($instL, 'healthy')) {
        $changes[] = $useUrdu ? 'گھی/تیل کی مقدار 40% کم کر کے نان اسٹک پین میں بھونیں۔' : 'Reduced oil/ghee by 40% (use non-stick pan and add 1–2 tbsp water while bhunoing spices).';
    }
    if ($newServings !== $origServings) {
        $changes[] = $useUrdu
            ? "افراد کی تعداد {$origServings} سے {$newServings} کر دی گئی ہے (مصالحے اور نمک ذائقے کے مطابق آہستہ شامل کریں، پکنے کا وقت تقریباً یکساں رہے گا)۔"
            : "Scaled servings from {$origServings} to {$newServings} (scale base ingredients ×{$ratio}, but add salt/spices gradually—cooking time scales non-linearly).";
    }

    $ctx = "Original Recipe: {$recipe['title']} ({$origServings} servings, Prep {$recipe['prepTime']}m, Cook {$recipe['cookTime']}m)\n"
        . "Original Ingredients: " . implode(', ', $origIngs) . "\n"
        . "Target Servings: {$newServings}\nRequested Change: {$instruction}";
    $llm = ai_kitchen_llm_call("Customize this Pakistani recipe accurately while preserving its identity.", $ctx, $lang);

    if ($llm !== null) {
        $reply = $llm . ai_food_safety_footer($recipe['title'] . ' ' . $instruction, $useUrdu);
    } else {
        $changeText = empty($changes) ? ($useUrdu ? 'ذائقے کے مطابق ترتیب دی گئی ہے۔' : 'Adjusted to your instructions.') : implode("\n• ", $changes);
        $reply = $useUrdu
            ? "**کسٹمائزڈ ترکیب (اصل: {$recipe['title']})**\nافراد: {$origServings} ← **{$newServings}**\n\n**اہم تبدیلیاں:**\n• {$changeText}\n\n**اجزاء:**\n• " . implode("\n• ", $adjustedIngs) . "\n\n**طریقہ کار:**\n" . implode("\n", array_map(static fn($i, $s) => ($i + 1) . ". {$s}", array_keys($steps), $steps))
            : "**Customized Recipe (Base: {$recipe['title']})**\nServings: {$origServings} → **{$newServings}**\n\n**Key Changes Made:**\n• {$changeText}\n\n**Adjusted Ingredients:**\n• " . implode("\n• ", $adjustedIngs) . "\n\n**Cooking Steps:**\n" . implode("\n", array_map(static fn($i, $s) => ($i + 1) . ". {$s}", array_keys($steps), $steps));
        $reply .= ai_food_safety_footer($recipe['title'] . ' ' . $instruction, $useUrdu);
    }

    return ['ok' => true, 'title' => 'Customized: ' . $recipe['title'], 'servings' => $newServings, 'reply' => $reply];
}

/* =========================================================================
 * FEATURE 2: AI Weekly Meal Planner
 * ========================================================================= */
function ai_weekly_meal_plan(array $input, ?int $userId, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    $family = max(1, min(20, (int)($input['family_size'] ?? 4)));
    $budget = trim((string)($input['budget'] ?? 'Moderate'));
    $diet = trim((string)($input['diet'] ?? 'Balanced Pakistani'));
    $available = trim((string)($input['available_ingredients'] ?? ''));
    $taste = $userId ? get_user_taste_profile($userId) : [];

    $breakfasts = search_recipes('', 'breakfast', '', '', 7)['items'];
    $mains = search_recipes('', 'main-course', '', '', 14)['items'];
    $days = $useUrdu
        ? ['پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ', 'اتوار']
        : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    $planLines = [];
    $groceryPool = [];
    foreach ($days as $idx => $day) {
        $bf = $breakfasts[$idx % max(1, count($breakfasts))]['title'] ?? 'Halwa Puri & Chai';
        $ln = $mains[$idx % max(1, count($mains))]['title'] ?? 'Daal Chawal';
        $dn = $mains[($idx + 4) % max(1, count($mains))]['title'] ?? 'Chicken Karahi';
        $planLines[] = "**{$day}:**\n  • " . ($useUrdu ? 'ناشتہ:' : 'Breakfast:') . " {$bf}\n  • " . ($useUrdu ? 'دوپہر:' : 'Lunch:') . " {$ln}\n  • " . ($useUrdu ? 'رات:' : 'Dinner:') . " {$dn}";
        foreach (infer_recipe_ingredients($mains[$idx % max(1, count($mains))] ?? ['title' => $ln, 'dishName' => $ln, 'description' => '', 'category' => 'main-course']) as $g) {
            $groceryPool[$g] = true;
        }
    }

    $ctx = "Family: {$family}, Budget: {$budget}, Diet: {$diet}, Available: {$available}, Taste Profile: " . json_encode($taste)
        . "\nSuggested Plan:\n" . implode("\n", $planLines);
    $llm = ai_kitchen_llm_call("Generate a practical 7-day Pakistani meal plan with grocery list and ingredient reuse tips. Never invent market prices.", $ctx, $lang);

    $reply = $llm ?? (
        ($useUrdu
            ? "**7 دن کا پاکستانی میل پلان ({$family} افراد • بجٹ: {$budget})**\n\n"
            : "**7-Day Pakistani Meal Plan ({$family} family members • Budget: {$budget})**\n\n")
        . implode("\n\n", $planLines)
        . ($useUrdu ? "\n\n**ہفتہ وار گروسری لسٹ (اجزاء کا مشترکہ استعمال):**\n• " : "\n\n**Weekly Grocery List (with smart ingredient reuse):**\n• ")
        . implode("\n• ", array_map(static fn($i) => translate_ingredient($i, $lang), array_keys($groceryPool)))
        . ($useUrdu
            ? "\n\n💡 *نوٹ: مارکیٹ کی قیمتیں علاقے کے حساب سے مختلف ہوتی ہیں؛ آپ اپنی مقامی قیمتیں بتا کر بجٹ مزید درست کر سکتے ہیں۔*"
            : "\n\n💡 *Note: Exact market prices vary by city and season; no fabricated prices are shown.*")
    );

    return ['ok' => true, 'reply' => $reply];
}

/* =========================================================================
 * FEATURE 3: AI Ingredient Substitution Expert
 * ========================================================================= */
function ai_ingredient_substitute(string $missing, string $dishSlug, string $allergy, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    $recipe = $dishSlug !== '' ? find_recipe_by_slug($dishSlug) : null;
    $dishName = $recipe ? $recipe['title'] : 'Pakistani dish';
    $m = mb_strtolower(trim($missing), 'UTF-8');

    $dbSubs = [
        'cream' => ['alt' => 'Whisked thick yogurt + 1 tsp butter, or soaked cashew paste', 'ratio' => '1 : 1', 'taste' => 'Slightly tangier with yogurt; rich & nutty with cashew', 'texture' => 'Silky', 'prep' => 'Lower heat before adding yogurt so it does not split.'],
        'yogurt' => ['alt' => 'Buttermilk (lassi) or lemon juice + milk (1 cup milk + 1 tbsp lemon)', 'ratio' => '1 : 1 (reduce water slightly)', 'taste' => 'Similar mild tang', 'texture' => 'Slightly thinner gravy', 'prep' => 'Let milk + lemon sit 5 min before stirring in.'],
        'baking powder' => ['alt' => '1/4 tsp baking soda + 1/2 tsp lemon juice or yogurt per 1 tsp baking powder', 'ratio' => '1/4 soda + 1/2 acid per 1 tsp', 'taste' => 'Neutral', 'texture' => 'Light & airy', 'prep' => 'Cook or bake immediately after mixing.'],
        'vinegar' => ['alt' => 'Fresh lemon juice or tamarind (imli) pulp', 'ratio' => '1 : 1 for lemon', 'taste' => 'Fresher citrus aroma', 'texture' => 'Identical', 'prep' => 'Add near the end of cooking for bright flavor.'],
        'kasuri methi' => ['alt' => 'Fresh chopped coriander + a pinch of crushed celery/fennel leaves', 'ratio' => '2 tbsp fresh coriander per 1 tsp methi', 'taste' => 'Fresher herbal note, less earthy', 'texture' => 'Identical', 'prep' => 'Garnish at the end.'],
        'butter' => ['alt' => 'Desi ghee or neutral cooking oil', 'ratio' => '1 : 1 (or 3/4 oil)', 'taste' => 'Richer with ghee; lighter with oil', 'texture' => 'Similar', 'prep' => 'Do not overheat butter/ghee on high flame.'],
    ];

    $matched = null;
    foreach ($dbSubs as $k => $info) {
        if (str_contains($m, $k)) {
            $matched = $info;
            break;
        }
    }

    $ctx = "Missing: {$missing}\nDish: {$dishName}\nAllergy noted: {$allergy}";
    $llm = ai_kitchen_llm_call("Provide an exact Pakistani ingredient substitution with ratio, taste/texture impact, and allergy safety.", $ctx, $lang);
    if ($llm !== null) {
        return ['ok' => true, 'reply' => $llm];
    }

    if ($matched !== null) {
        $allergyNote = $allergy !== ''
            ? ($useUrdu ? "\n⚠️ **الرجی احتیاط ({$allergy}):** کراس کنٹیمینیشن سے بچنے کے لیے پیکٹ لیبل ضرور چیک کریں۔" : "\n⚠️ **Allergy Check ({$allergy}):** Verify labels for cross-contamination and avoid any unsafe alternative.")
            : '';
        $reply = $useUrdu
            ? "**{$missing} کا متبادل ({$dishName} کے لیے):**\n• **بہترین متبادل:** {$matched['alt']}\n• **مقدار کا تناسب:** {$matched['ratio']}\n• **ذائقے میں فرق:** {$matched['taste']}\n• **بناوٹ:** {$matched['texture']}\n• **تیاری کا مشورہ:** {$matched['prep']}{$allergyNote}"
            : "**Substitute for {$missing} (in {$dishName}):**\n• **Recommended Alternative:** {$matched['alt']}\n• **Ratio:** {$matched['ratio']}\n• **Taste Difference:** {$matched['taste']}\n• **Texture Difference:** {$matched['texture']}\n• **Prep Adjustment:** {$matched['prep']}{$allergyNote}";
    } else {
        $reply = $useUrdu
            ? "**{$missing}** کا براہِ راست متبادل پکوان کی قسم پر منحصر ہے۔ اگر یہ خوشبو والا مصالحہ ہے تو مقدار کم کر کے بنیادی گرم مصالحہ استعمال کیا جا سکتا ہے، لیکن اگر یہ مرکزی جزو (جیسے بیکنگ یا خمیر) ہے تو درست متبادل کے لیے ترکیب کا نام بتائیں۔"
            : "A direct swap for **{$missing}** depends on its role in **{$dishName}**. Aromatic garnishes can often be omitted or swapped for fresh coriander, while structural ingredients (like yeast or main proteins) may not have a 1:1 substitute. Share any allergies and your dish name for a safer match.";
    }

    return ['ok' => true, 'reply' => $reply];
}

/* =========================================================================
 * FEATURE 6: AI Food Recognition (Validated Image Upload + DB Match)
 * ========================================================================= */
function ai_recognize_food_image(array $file, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Please select a valid food image (JPG, PNG, or WEBP up to 4 MB).'];
    }
    if (($file['size'] ?? 0) > 4 * 1024 * 1024) {
        return ['ok' => false, 'message' => 'Image is too large. Maximum allowed size is 4 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string)$file['tmp_name']);
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'message' => 'Unsupported file format. Only JPG, PNG, and WEBP images are allowed.'];
    }

    // Check filename hints + optional Gemini Vision if AI_API_KEY is configured
    $origName = mb_strtolower(pathinfo((string)$file['name'], PATHINFO_FILENAME), 'UTF-8');
    $cleanHint = trim((string)preg_replace('/[^a-z0-9\s]+/i', ' ', $origName));

    $apiKey = env_val('AI_API_KEY', '');
    $provider = strtolower(env_val('AI_PROVIDER', 'gemini'));
    $visionDish = '';

    if ($apiKey !== '' && $provider === 'gemini' && function_exists('curl_init')) {
        $b64 = base64_encode((string)file_get_contents((string)$file['tmp_name']));
        $model = env_val('AI_MODEL', 'gemini-2.0-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
        $payload = [
            'contents' => [[
                'parts' => [
                    ['text' => 'Identify this food dish concisely: likely dish name, confidence (low/medium/high), visible likely ingredients (never claim certainty for hidden spices), and Pakistani/regional association.'],
                    ['inline_data' => ['mime_type' => $mime, 'data' => $b64]],
                ],
            ]],
        ];
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_TIMEOUT => 20]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $dec = is_string($raw) ? json_decode($raw, true) : null;
        $visionDish = (string)($dec['candidates'][0]['content']['parts'][0]['text'] ?? '');
    }

    // Search our verified 346-recipe database using vision output or filename keywords
    $searchTerms = trim($visionDish !== '' ? $visionDish : $cleanHint);
    $matches = $searchTerms !== '' ? search_recipes($searchTerms, '', '', '', 3)['items'] : [];
    if (empty($matches)) {
        $matches = array_slice(load_all_recipes(), 0, 2);
        $confidence = $useUrdu ? 'کم (تصویر سے حتمی تصدیق ممکن نہیں)' : 'Low — image looks ambiguous without vision API confirmation';
    } else {
        $confidence = $visionDish !== '' ? ($useUrdu ? 'درمیانہ تا زیادہ (ویژن تجزیہ)' : 'Medium-High (Vision + Database Match)') : ($useUrdu ? 'درمیانہ (نام اور کیٹلاگ میچ)' : 'Medium (Matched against verified catalog)');
    }

    $matchList = array_map(static fn($r) => "• **{$r['title']}** ({$r['regionName']}) — " . url('recipe.php?slug=' . urlencode($r['slug'])), $matches);
    $reply = $visionDish !== ''
        ? "**AI Vision Analysis ({$confidence}):**\n{$visionDish}\n\n**Matching Verified Recipes:**\n" . implode("\n", $matchList)
        : ($useUrdu
            ? "**تصویری تجزیہ ({$confidence})**\nتصویر سے تمام پوشیدہ مصالحوں کی حتمی شناخت ممکن نہیں، تاہم ہمارے ڈیٹابیس میں ملتی جلتی ترکیبیں:\n" . implode("\n", $matchList) . "\n\nاگر یہ کوئی اور ڈش ہے تو اس کا نام لکھ کر بتائیں تاکہ ہم درست ترکیب دکھا سکیں۔"
            : "**Image Analysis ({$confidence})**\nA photo alone cannot confirm every hidden spice or quantity. Closest verified recipes in our database:\n" . implode("\n", $matchList) . "\n\nIf you meant a different dish, type its name or description so we can help!");

    return ['ok' => true, 'reply' => $reply, 'recipes' => $matches];
}

/* =========================================================================
 * FEATURE 7: AI Cooking Rescue
 * ========================================================================= */
function ai_cooking_rescue(string $problem, string $dishSlug, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    $p = mb_strtolower(trim($problem), 'UTF-8');
    $recipe = $dishSlug !== '' ? find_recipe_by_slug($dishSlug) : null;
    $dishName = $recipe ? $recipe['title'] : 'your dish';

    $rescues = [
        'salty' => ['cause' => 'Excess salt or reduced gravy concentrating salt.', 'fix' => 'Add 2–3 peeled raw potato quarters for 10 min (then remove), or stir in unsalted yogurt, cream, or a splash of warm water.', 'avoid' => 'Do not add lemon before tasting after dilution.'],
        'watery' => ['cause' => 'Lid was left on or tomatoes/yogurt released extra water.', 'fix' => 'Simmer uncovered on medium-high heat while gently stirring, or thicken with 1 tbsp browned onion/tomato paste.', 'avoid' => 'Avoid boiling aggressively if meat is already tender, or it will break.'],
        'burn' => ['cause' => 'High heat or insufficient moisture/stirring at the bottom.', 'fix' => 'Immediately transfer ONLY the unburned top portion to a clean pot—do NOT scrape the bottom. Add fresh sautéed onion/tomato.', 'avoid' => 'Never stir the burnt bottom layer into the dish.'],
        'mushy' => ['cause' => 'Over-soaked rice or too much water/stirring.', 'fix' => 'Uncover the pot immediately, spread rice gently on a wide tray for 5 minutes to let steam escape.', 'avoid' => 'Do not stir hot mushy rice with a spoon.'],
        'spicy' => ['cause' => 'Extra chili powder or hot green chilies.', 'fix' => 'Stir in 2–3 tbsp whisked yogurt, fresh cream, or a squeeze of lemon + 1 tsp ghee/sugar.', 'avoid' => 'Avoid adding plain water alone as it dilutes flavor.'],
        'hard' => ['cause' => 'Insufficient simmering time or acid (tomatoes/lemon) added too early.', 'fix' => 'Add 1/2 cup hot water, cover tightly on low flame (or pressure cook 8–10 min).', 'avoid' => 'Do not cook on high flame without liquid.'],
        'separat' => ['cause' => 'Yogurt or cream added on high heat.', 'fix' => 'Lower heat, whisk 1 tsp cornflour in 2 tbsp cold water or blend smoothly off heat.', 'avoid' => 'Never boil yogurt-based sauces rapidly.'],
        'bland' => ['cause' => 'Under-seasoned or spices were not bhunoed properly.', 'fix' => 'Finish with 1/2 tsp roasted cumin + garam masala, salt to taste, ginger juliennes, and fresh coriander.', 'avoid' => 'Do not dump raw chili powder without sautéing.'],
    ];

    $hit = null;
    foreach ($rescues as $k => $info) {
        if (str_contains($p, $k) || ($k === 'salty' && str_contains($p, 'namak')) || ($k === 'spicy' && str_contains($p, 'mirch'))) {
            $hit = $info;
            break;
        }
    }

    $llm = ai_kitchen_llm_call("Solve this cooking mistake practically for {$dishName}: {$problem}", "Dish: {$dishName}", $lang);
    if ($llm !== null) {
        return ['ok' => true, 'reply' => $llm . ai_food_safety_footer($problem, $useUrdu)];
    }

    if ($hit !== null) {
        $reply = $useUrdu
            ? "**ککنگ ریسکیو ({$dishName}):**\n• **ممکنہ وجہ:** {$hit['cause']}\n• **فوری حل:** {$hit['fix']}\n• **کس چیز سے بچیں:** {$hit['avoid']}"
            : "**Cooking Rescue ({$dishName}):**\n• **Likely Cause:** {$hit['cause']}\n• **Practical Fix:** {$hit['fix']}\n• **What to Avoid:** {$hit['avoid']}";
    } else {
        $reply = $useUrdu
            ? "**{$dishName}** کو بچانے کے لیے براہِ کرم بتائیں کہ اس وقت کھانا کس مرحلے پر ہے (مثلاً بھنائی، دم، یا شوربہ) اور اصل مسئلہ کیا ہے (نمک زیادہ، مرچ تیز، جل جانا، یا کچا رہ جانا)؟"
            : "To give you the safest fix for **{$dishName}**, please tell me the current cooking stage (marinating, bhunoing, simmering, or dum) and exact issue (too salty, watery, burned, spicy, hard meat, or bland).";
    }

    return ['ok' => true, 'reply' => $reply . ai_food_safety_footer($problem, $useUrdu)];
}

/* =========================================================================
 * FEATURE 8: AI Occasion-Based Menu Generator
 * ========================================================================= */
function ai_occasion_menu(array $input, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    $occasion = trim((string)($input['occasion'] ?? 'Family Dawat'));
    $guests = max(2, min(300, (int)($input['guests'] ?? 10)));
    $budget = trim((string)($input['budget'] ?? 'Balanced'));

    $starters = search_recipes('', 'appetizer', '', '', 2)['items'];
    $mains = search_recipes('', 'main-course', '', '', 3)['items'];
    $desserts = search_recipes('', 'dessert', '', '', 2)['items'];
    $drinks = search_recipes('', 'beverage', '', '', 2)['items'];

    $ctx = "Occasion: {$occasion}, Guests: {$guests}, Budget: {$budget}";
    $llm = ai_kitchen_llm_call("Create a practical Pakistani occasion menu with starters, mains, sides, dessert, drink, prep-ahead schedule, and grocery list.", $ctx, $lang);
    if ($llm !== null) {
        return ['ok' => true, 'reply' => $llm];
    }

    $st1 = $starters[0]['title'] ?? 'Peshawari Chapli Kebab';
    $mn1 = $mains[0]['title'] ?? 'Authentic Karachi Biryani';
    $mn2 = $mains[1]['title'] ?? 'Lahori Chicken Karahi';
    $ds1 = $desserts[0]['title'] ?? 'Doodh Chawal Kheer';
    $dr1 = $drinks[0]['title'] ?? 'Punjabi Lassi';

    $reply = $useUrdu
        ? "**{$occasion} مینو ({$guests} مہمان • بجٹ: {$budget})**\n\n• **اسٹارٹر:** {$st1}\n• **مین کورس:** {$mn1} اور {$mn2} (نان و رائتہ کے ساتھ)\n• **میٹھا:** {$ds1}\n• **مشروب:** {$dr1}\n\n**پہلے سے تیاری (Prep-Ahead):**\n• 1 دن پہلے: میٹھا ({$ds1}) بنا کر ٹھنڈا کریں اور کباب کا قیمہ میرینیٹ کریں۔\n• تقریب والے دن: بریانی دم پر لگائیں اور آخر میں کڑاہی تازہ بنائیں۔"
        : "**{$occasion} Menu ({$guests} Guests • Budget: {$budget})**\n\n• **Starter:** {$st1}\n• **Main Courses:** {$mn1} + {$mn2}\n• **Sides:** Fresh Naan, Mint Raita & Kachumber Salad\n• **Dessert:** {$ds1}\n• **Drink:** {$dr1}\n\n**Prep-Ahead Schedule:**\n• **Day Before:** Cook and chill {$ds1}; marinate meats and prep kebab mixture.\n• **Event Day:** Layer {$mn1} for dum; prepare {$mn2} fresh 30 minutes before serving.\n• **Quantities Note:** Plan ~180–220g meat and ~100g uncooked basmati rice per guest.";

    return ['ok' => true, 'reply' => $reply];
}

/* =========================================================================
 * FEATURE 9: AI Recipe Creator from Description
 * ========================================================================= */
function ai_create_recipe_from_description(string $description, int $servings, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    $servings = max(1, min(30, $servings));
    $ctx = "User description: {$description}\nServings: {$servings}";
    $llm = ai_kitchen_llm_call("Generate a plausible recipe from this description. Clearly label it as AI-Generated (not a verified database recipe).", $ctx, $lang);

    if ($llm !== null) {
        return ['ok' => true, 'title' => 'AI-Generated Dish', 'reply' => $llm . ai_food_safety_footer($description, $useUrdu)];
    }

    $matches = search_recipes($description, '', '', '', 2)['items'];
    $inspired = !empty($matches) ? " (Inspired by similar catalog dish: {$matches[0]['title']})" : '';
    $reply = $useUrdu
        ? "**اے آئی سے تیار کردہ ترکیب (AI-Generated)**{$inspired}\n**تفصیل:** {$description} • **افراد:** {$servings} • **تخمینی وقت:** 35–45 منٹ\n\n**تجویز کردہ اجزاء:**\n• بنیادی پروٹین / سبزی (500 گرام)\n• پیاز 2 درمیانی، ٹماٹر 2 عدد، ادرک لہسن پیسٹ 1 کھانے کا چمچ\n• دہی یا کریم (آدھا کپ)، نمک، کالی/لال مرچ، گرم مصالحہ حسبِ ذائقہ\n• گھی/تیل 3 کھانے کے چمچ، تازہ دھنیا\n\n**طریقہ کار:**\n1. تیل میں پیاز سنہری کر کے ادرک لہسن اور بنیادی اجزاء بھونیں۔\n2. ٹماٹر اور مصالحے ڈال کر 8–10 منٹ درمیانی آنچ پر پکائیں۔\n3. ہلکی آنچ پر دہی/کریم شامل کر کے 10 منٹ دم دیں اور تازہ دھنیا ڈال کر پیش کریں۔"
        : "**AI-Generated Recipe**{$inspired}\n**Based on your description:** {$description}\n**Servings:** {$servings} • **Estimated Time:** 35–45 min\n\n**Suggested Ingredients:**\n• Primary protein or vegetables (~500g)\n• 2 medium onions, 2 tomatoes, 1 tbsp ginger-garlic paste\n• 1/2 cup yogurt or cream, 3 tbsp oil/ghee\n• Salt, red/black pepper, cumin, and garam masala to taste\n• Fresh coriander & green chilies for garnish\n\n**Steps:**\n1. Heat oil/ghee over medium flame and sauté onions until golden.\n2. Add ginger-garlic paste and primary ingredients; sear for 5 minutes.\n3. Add tomatoes and spices, bhuno until oil separates, then simmer gently 12–15 minutes.\n4. Lower flame, stir in yogurt/cream smoothly, garnish, and serve hot.";

    return ['ok' => true, 'title' => 'AI-Generated: ' . mb_substr($description, 0, 60), 'reply' => $reply . ai_food_safety_footer($description, $useUrdu)];
}

/* =========================================================================
 * PART E & FEATURE 5: Shared AI Cooking Mode + Voice Cooking Session
 * ========================================================================= */
function ai_cooking_session_handle(string $slug, string $command, ?int $servings, string $lang): array
{
    $useUrdu = ($lang === 'ur');
    $pdo = db();
    $sessKey = substr(hash('sha256', (session_id() ?: client_ip()) . '_cook'), 0, 64);
    $uid = current_user()['id'] ?? null;

    $recipe = $slug !== '' ? find_recipe_by_slug($slug) : null;
    $cmdL = mb_strtolower(trim($command), 'UTF-8');

    // Load active session if slug omitted
    $existing = null;
    if ($pdo) {
        $st = $pdo->prepare('SELECT * FROM ai_cooking_sessions WHERE session_key = :k LIMIT 1');
        $st->execute([':k' => $sessKey]);
        $existing = $st->fetch();
        if (!$recipe && $existing) {
            $recipe = find_recipe_by_slug((string)$existing['recipe_slug']);
        }
    } elseif (!$recipe && !empty($_SESSION['cook_state']['slug'])) {
        $recipe = find_recipe_by_slug((string)$_SESSION['cook_state']['slug']);
        $existing = $_SESSION['cook_state'];
    }

    if (!$recipe) {
        return ['ok' => false, 'message' => 'Please select a recipe first to start AI Cooking Mode.'];
    }

    $steps = build_recipe_steps($recipe, $lang);
    $totalSteps = count($steps);
    $origServings = max(1, (int)$recipe['servings']);
    $curServings = $servings ?: (int)($existing['servings'] ?? $origServings);
    $curStep = (int)($existing['current_step'] ?? 0);
    $status = (string)($existing['status'] ?? 'awaiting_confirm');

    // Start new session when explicitly starting or switching recipe
    if ($cmdL === 'start' || !$existing || ($slug !== '' && $existing['recipe_slug'] !== $recipe['slug'])) {
        $curStep = 0;
        $status = 'awaiting_confirm';
        $ings = array_map(static fn($i) => translate_ingredient($i, $lang), infer_recipe_ingredients($recipe));
        $reply = $useUrdu
            ? "السلام علیکم! آپ **{$recipe['title']}** ({$curServings} افراد) بنانے جا رہے ہیں۔\n\n**اجزاء:** " . implode('، ', $ings) . "\n\nکیا آپ شروع کرنے کے لیے تیار ہیں؟ (شروع کرنے کے لیے **Ready / Yes / شروع کریں** کہیں یا لکھیں۔)"
            : "Welcome to AI Cooking Mode! We are preparing **{$recipe['title']}** ({$curServings} servings).\n\n**Ingredients:** " . implode(', ', $ings) . "\n\nAre you ready to begin? Say or click **Yes / Ready** to start Step 1.";
        $spoken = $useUrdu ? "کیا آپ {$recipe['title']} بنانا شروع کرنے کے لیے تیار ہیں؟" : "Welcome! Are you ready to begin Step 1 of {$recipe['title']}?";
    } elseif (preg_match('/\b(stop|quit|end|band)\b|بند|روکیں/iu', $cmdL)) {
        $status = 'paused';
        $reply = $useUrdu ? 'کوکنگ سیشن روک دیا گیا ہے۔ جب آپ دوبارہ شروع کرنا چاہیں، بس بتا دیں!' : 'Cooking session stopped. Come back anytime when you are ready to continue!';
        $spoken = $reply;
    } elseif (preg_match('/\b(previous|back|pichla)\b|پچھلا/iu', $cmdL)) {
        $curStep = max(1, $curStep - 1);
        $status = 'active';
        $reply = "**Step {$curStep} of {$totalSteps}**\n" . $steps[$curStep - 1];
        $spoken = "Step {$curStep} of {$totalSteps}. " . $steps[$curStep - 1];
    } elseif (preg_match('/\b(repeat|again|dobara)\b|دوبارہ/iu', $cmdL)) {
        $curStep = max(1, $curStep);
        $status = 'active';
        $reply = "**Step {$curStep} of {$totalSteps}**\n" . $steps[$curStep - 1];
        $spoken = "Repeating Step {$curStep}. " . $steps[$curStep - 1];
    } elseif (preg_match('/\b(explain|simple|samajh)\b|سمجھ/iu', $cmdL)) {
        $curStep = max(1, $curStep);
        $status = 'active';
        $reply = "**Step {$curStep} of {$totalSteps} (Simple Guide):**\n" . $steps[$curStep - 1]
            . ($useUrdu ? "\n\n💡 *آسان وضاحت: درمیانی آنچ رکھیں اور تب تک پکائیں جب تک خوشبو آنے لگے اور رنگ سنہری ہو جائے۔*" : "\n\n💡 *Simple Tip: Keep flame steady at medium, stir gently so spices do not stick, and look for aroma and color change before moving on.*");
        $spoken = $steps[$curStep - 1];
    } elseif (preg_match('/\b(yes|ready|begin|done|next|ho gaya|agla|start)\b|جی|تیار|اگلا|ہو گیا|شروع/iu', $cmdL)) {
        if ($curStep >= $totalSteps) {
            $status = 'completed';
            $reply = $useUrdu
                ? "مبارک ہو! آپ نے **{$recipe['title']}** مکمل کر لی ہے۔\n• گرم نان، رائتہ اور تازہ سلاد کے ساتھ پیش کریں!"
                : "Congratulations! Your **{$recipe['title']}** cooking session is complete.\n• Serving ideas: Serve hot with fresh raita, kachumber salad, and warm naan or rice!";
            $spoken = $useUrdu ? "مبارک ہو، ترکیب مکمل ہو گئی ہے!" : "Congratulations! Your {$recipe['title']} is ready to serve.";
        } else {
            $curStep++;
            $status = 'active';
            $reply = "**Step {$curStep} of {$totalSteps}**\n" . $steps[$curStep - 1] . ai_food_safety_footer($steps[$curStep - 1], $useUrdu);
            $spoken = "Step {$curStep} of {$totalSteps}. " . $steps[$curStep - 1];
        }
    } else {
        // User asked a mid-step cooking question — answer briefly and retain current step!
        $ans = savourly_ai_respond($command, $lang, $uid ? (int)$uid : null);
        $stepNote = $curStep > 0 ? "\n\n*(Current Step {$curStep} of {$totalSteps}: {$steps[$curStep - 1]})*" : '';
        $reply = $ans['reply'] . $stepNote;
        $spoken = mb_substr(strip_tags($ans['reply']), 0, 180);
    }

    if ($pdo) {
        try {
            $up = $pdo->prepare(
                'INSERT INTO ai_cooking_sessions (user_id, session_key, recipe_slug, current_step, total_steps, servings, status)
                 VALUES (:uid, :k, :slug, :cs, :ts, :sv, :st)
                 ON DUPLICATE KEY UPDATE recipe_slug = VALUES(recipe_slug), current_step = VALUES(current_step), total_steps = VALUES(total_steps), servings = VALUES(servings), status = VALUES(status)'
            );
            $up->execute([':uid' => $uid, ':k' => $sessKey, ':slug' => $recipe['slug'], ':cs' => $curStep, ':ts' => $totalSteps, ':sv' => $curServings, ':st' => $status]);
        } catch (Throwable $e) {
            error_log('[AI Cooking Session] ' . $e->getMessage());
        }
    }
    $_SESSION['cook_state'] = ['slug' => $recipe['slug'], 'current_step' => $curStep, 'total_steps' => $totalSteps, 'servings' => $curServings, 'status' => $status];

    return [
        'ok' => true,
        'recipe' => $recipe['title'],
        'current_step' => $curStep,
        'total_steps' => $totalSteps,
        'status' => $status,
        'reply' => $reply,
        'spoken' => $spoken,
    ];
}
