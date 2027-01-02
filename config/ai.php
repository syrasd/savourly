<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

/**
 * Savourly AI Engine — Question-Analyzing Culinary & Platform Assistant
 * --------------------------------------------------------------------
 * 1. Analyzes the exact user question (intent, constraints, dish name,
 *    ingredients, region, difficulty, founder name, or platform topic).
 * 2. If AI_API_KEY is set in `.env`, sends the analyzed context + system
 *    prompt to Gemini / OpenAI / Groq / OpenRouter.
 * 3. Otherwise runs our precision Question-Analyzer RAG engine so every
 *    question gets a direct, exact answer instead of a generic template.
 */

function savourly_system_prompt(): string
{
    $path = SAVOURLY_ROOT . '/ai/system_prompt.txt';
    return is_file($path) ? (string)file_get_contents($path) : 'You are the Savourly AI assistant for Pakistani recipes.';
}

function savourly_knowledge_base(): array
{
    static $kb = null;
    if ($kb !== null) {
        return $kb;
    }
    $path = SAVOURLY_ROOT . '/ai/knowledge_base.json';
    $kb = is_file($path) ? (json_decode((string)file_get_contents($path), true) ?: []) : [];
    return $kb;
}

/**
 * Analyze the user's question to extract constraints & exact intent.
 */
function analyze_user_question(string $msg): array
{
    $msgL = mb_strtolower(trim($msg), 'UTF-8');
    $isUrdu = (bool)preg_match('/[\x{0600}-\x{06FF}]/u', $msg);

    // Extract difficulty filter if mentioned
    $difficulty = '';
    if (preg_match('/\b(easy|simple|quick|asan|jhatpat)\b|آسان/iu', $msgL)) {
        $difficulty = 'easy';
    } elseif (preg_match('/\b(hard|difficult|complex)\b|مشکل/iu', $msgL)) {
        $difficulty = 'hard';
    } elseif (preg_match('/\b(medium)\b|درمیانہ/iu', $msgL)) {
        $difficulty = 'medium';
    }

    // Extract category filter if mentioned
    $categoryMap = [
        'dessert' => ['dessert', 'sweet', 'meetha', 'mithai', 'halwa', 'kheer', 'میٹھا'],
        'breakfast' => ['breakfast', 'nashta', 'ناشتہ'],
        'beverage' => ['drink', 'beverage', 'tea', 'chai', 'lassi', 'sharbat', 'مشروب', 'چائے', 'لسی'],
        'bread' => ['bread', 'roti', 'naan', 'paratha', 'روٹی', 'نان', 'پراٹھا'],
        'snack' => ['snack', 'snacks', 'chaat', 'samosa', 'pakora', 'burger', 'roll', 'اسنیکس'],
        'appetizer' => ['appetizer', 'starter', 'kebab', 'kabab', 'کباب'],
        'main-course' => ['main course', 'dinner', 'lunch', 'curry', 'salan', 'biryani', 'karahi', 'nihari'],
    ];
    $category = '';
    foreach ($categoryMap as $catKey => $words) {
        foreach ($words as $w) {
            if (str_contains($msgL, $w)) {
                $category = $catKey;
                break 2;
            }
        }
    }

    // Extract region filter if mentioned
    $regionMap = [
        'Sindh' => ['sindh', 'sindhi', 'karachi', 'hyderabad', 'سندھ', 'کراچی'],
        'Punjab' => ['punjab', 'punjabi', 'lahore', 'lahori', 'multan', 'پنجاب', 'لاہور'],
        'KP' => ['kp', 'kpk', 'peshawar', 'peshawari', 'pathan', 'خیبر', 'پشاور'],
        'Balochistan' => ['baloch', 'balochistan', 'quetta', 'sajji', 'بلوچستان'],
        'Kashmir' => ['kashmir', 'kashmiri', 'کشمیر'],
        'Gilgit' => ['gilgit', 'hunza', 'گلگت', 'ہنزہ'],
    ];
    $region = '';
    foreach ($regionMap as $regKey => $words) {
        foreach ($words as $w) {
            if (str_contains($msgL, $w)) {
                $region = $regKey;
                break 2;
            }
        }
    }

    // Detect if user is asking for ingredients/steps/time of a specific recipe
    $isRecipeHowTo = (bool)preg_match('/\b(how to make|how to cook|recipe for|ingredients|steps|method|prep time|cook time|kaise banate|banane ka tarika|ajza|tarkeeb)\b|کیسے بنائیں|اجزاء|ترکیب/iu', $msgL);

    // Detect quantitative / catalog analysis questions
    $isCountQuestion = (bool)preg_match('/\b(how many|total|count|list all|which regions|which categories|provinces)\b|کتنی|کون سے علاقے/iu', $msgL);

    return [
        'raw' => $msg,
        'lower' => $msgL,
        'isUrdu' => $isUrdu,
        'difficulty' => $difficulty,
        'category' => $category,
        'region' => $region,
        'isRecipeHowTo' => $isRecipeHowTo,
        'isCountQuestion' => $isCountQuestion,
    ];
}

function ask_external_ai(string $message, string $recipeContext, string $lang): ?string
{
    $apiKey = env_val('AI_API_KEY', '');
    if ($apiKey === '') {
        return null;
    }

    $provider = strtolower(env_val('AI_PROVIDER', 'gemini'));
    $model = env_val('AI_MODEL', $provider === 'gemini' ? 'gemini-2.0-flash' : 'gpt-4o-mini');
    $systemPrompt = savourly_system_prompt()
        . "\n\n## Live Matching Recipes Context\n" . $recipeContext
        . "\n\nPreferred user language: " . ($lang === 'ur' ? 'Urdu' : 'English')
        . "\nInstruction: First analyze the user's exact question and answer ONLY what they asked, directly and clearly.";

    if ($provider === 'gemini') {
        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            urlencode($model),
            urlencode($apiKey)
        );
        $payload = [
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $message]]]],
            'generationConfig' => ['temperature' => 0.35, 'maxOutputTokens' => 600],
        ];
    } else {
        $endpoints = [
            'openai' => 'https://api.openai.com/v1/chat/completions',
            'groq' => 'https://api.groq.com/openai/v1/chat/completions',
            'openrouter' => 'https://openrouter.ai/api/v1/chat/completions',
        ];
        $endpoint = $endpoints[$provider] ?? $endpoints['openai'];
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $message],
            ],
            'temperature' => 0.35,
            'max_tokens' => 600,
        ];
    }

    if (!function_exists('curl_init')) {
        return null;
    }

    $headers = ['Content-Type: application/json'];
    if ($provider !== 'gemini') {
        $headers[] = 'Authorization: Bearer ' . $apiKey;
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $status < 200 || $status >= 300) {
        error_log("[Savourly AI] External provider {$provider} failed HTTP {$status}");
        return null;
    }

    $data = json_decode((string)$raw, true);
    if ($provider === 'gemini') {
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    } else {
        $text = $data['choices'][0]['message']['content'] ?? null;
    }

    return is_string($text) && trim($text) !== '' ? trim($text) : null;
}

/**
 * Find the single best recipe match when user asks about a specific named dish.
 */
function find_best_named_recipe(string $msgL): ?array
{
    $all = load_all_recipes();
    $best = null;
    $bestScore = 0;

    foreach ($all as $r) {
        $titleL = mb_strtolower($r['title'], 'UTF-8');
        $dishL = mb_strtolower($r['dishName'], 'UTF-8');
        $score = 0;

        if ($titleL !== '' && str_contains($msgL, $titleL)) {
            $score += 30;
        }
        if ($dishL !== '' && mb_strlen($dishL) >= 4 && str_contains($msgL, $dishL)) {
            $score += 20;
        }
        $words = array_filter(explode(' ', $titleL), static fn($w) => mb_strlen($w) >= 4);
        foreach ($words as $w) {
            if (str_contains($msgL, $w)) {
                $score += 4;
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $r;
        }
    }

    return $bestScore >= 12 ? $best : null;
}

/**
 * Admin-only Read-Only Payment & Membership Report Handler.
 * Enforces server-side is_admin() strictly; never trusts claims in chat text.
 */
function admin_payment_membership_report(string $msgL, bool $useUrdu): ?string
{
    $isReportQuery = (bool)preg_match(
        '/\b(paid|pending\s+payments?|failed\s+payments?|rejected\s+payments?|active\s+premium|expired\s+premium|free\s+users?|membership\s+expir|payment\s+records?|all\s+payments?|show\s+payments?|how\s+many\s+users\s+have\s+paid)\b|پیمنٹ\s*ریکارڈ|پینڈنگ\s*پیمنٹ|پریمیم\s*ممبرز/iu',
        $msgL
    );
    if (!$isReportQuery) {
        return null;
    }

    if (!is_admin()) {
        return $useUrdu
            ? "معذرت، یہ معلومات صرف ایڈمن کے لیے ہیں۔ میں ترکیبوں اور کھانا پکانے میں آپ کی مدد کر سکتا ہوں۔"
            : "Sorry, yeh information sirf admin ke liye hai. Main recipes aur cooking mein aap ki madad kar sakta hoon.";
    }

    try {
        $pdo = db();
        $activePremium = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND plan = 'premium' AND (plan_expires_at IS NULL OR plan_expires_at > NOW())")->fetchColumn();
        $expiredPremium = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND plan = 'premium' AND plan_expires_at IS NOT NULL AND plan_expires_at <= NOW()")->fetchColumn();
        $freeUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND plan = 'free'")->fetchColumn();
        $paidUsers = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM payments WHERE status = 'approved'")->fetchColumn();
        $pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
        $rejectedCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'rejected'")->fetchColumn();

        $summary = "**Admin Read-Only Report (Verified DB Records)**\n"
            . "- **Active Premium Members:** {$activePremium} (Expired: {$expiredPremium})\n"
            . "- **Registered Free Users:** {$freeUsers}\n"
            . "- **Users with Approved Payments:** {$paidUsers}\n"
            . "- **Pending Payments:** {$pendingCount} | **Rejected/Failed:** {$rejectedCount}\n\n";

        if (str_contains($msgL, 'free')) {
            $rows = $pdo->query("SELECT name, email, plan, created_at FROM users WHERE role = 'user' AND plan = 'free' ORDER BY id DESC LIMIT 15")->fetchAll();
            if (!$rows) {
                return $summary . 'No registered Free users found.';
            }
            $tbl = "| Name | Email | Plan | Joined |\n|---|---|---|---|\n";
            foreach ($rows as $r) {
                $tbl .= "| {$r['name']} | {$r['email']} | {$r['plan']} | {$r['created_at']} |\n";
            }
            return $summary . $tbl;
        }

        if (str_contains($msgL, 'expir') || str_contains($msgL, 'active premium')) {
            $rows = $pdo->query("SELECT name, email, plan, plan_expires_at FROM users WHERE role = 'user' AND plan = 'premium' ORDER BY plan_expires_at ASC LIMIT 15")->fetchAll();
            if (!$rows) {
                return $summary . 'No Premium user records found.';
            }
            $tbl = "| Name | Email | Plan | Expiry |\n|---|---|---|---|\n";
            foreach ($rows as $r) {
                $exp = $r['plan_expires_at'] ?: 'Lifetime / Not set';
                $tbl .= "| {$r['name']} | {$r['email']} | {$r['plan']} | {$exp} |\n";
            }
            return $summary . $tbl;
        }

        $statusFilter = '';
        if (str_contains($msgL, 'pending')) {
            $statusFilter = "WHERE p.status = 'pending'";
        } elseif (str_contains($msgL, 'failed') || str_contains($msgL, 'rejected')) {
            $statusFilter = "WHERE p.status = 'rejected'";
        } elseif (str_contains($msgL, 'paid') || str_contains($msgL, 'approved')) {
            $statusFilter = "WHERE p.status = 'approved'";
        }

        $sql = "SELECT u.name, u.email, p.plan_type, p.amount_pkr, p.status, p.created_at, u.plan_expires_at
                FROM payments p
                JOIN users u ON u.id = p.user_id
                {$statusFilter}
                ORDER BY p.id DESC LIMIT 15";
        $rows = $pdo->query($sql)->fetchAll();
        if (!$rows) {
            return $summary . 'No matching payment records found.';
        }
        $tbl = "| Name | Email | Plan | Amount | Payment Status | Payment Date | Expiry |\n|---|---|---|---|---|---|---|\n";
        foreach ($rows as $r) {
            $exp = $r['plan_expires_at'] ?: 'N/A';
            $tbl .= "| {$r['name']} | {$r['email']} | {$r['plan_type']} | PKR {$r['amount_pkr']} | {$r['status']} | {$r['created_at']} | {$exp} |\n";
        }
        return $summary . $tbl;
    } catch (Throwable $e) {
        return 'Unable to fetch admin payment report right now.';
    }
}

function savourly_ai_respond(string $message, string $lang = 'en', ?int $userId = null): array
{
    $analysis = analyze_user_question($message);
    $msg = $analysis['raw'];
    $msgL = $analysis['lower'];
    $kb = savourly_knowledge_base();
    $useUrdu = ($lang === 'ur') || $analysis['isUrdu'];
    $outLang = $useUrdu ? 'ur' : 'en';

    // 0. Admin-only read-only payment & membership report check (strict server-side role check)
    $adminReport = admin_payment_membership_report($msgL, $useUrdu);
    if ($adminReport !== null) {
        return log_and_return_ai($userId, $msg, $adminReport, is_admin() ? 'admin_report' : 'admin_denied', 'local_rag', [], $outLang);
    }

    // 1. Greeting check
    $greetings = ['hi', 'hello', 'hey', 'salam', 'assalam', 'aoa', 'slm', 'السلام', 'سلام', 'ہیلو'];
    if (mb_strlen($msgL, 'UTF-8') <= 24) {
        foreach ($greetings as $g) {
            if (str_contains($msgL, $g)) {
                $reply = $useUrdu
                    ? "وعلیکم السلام! میں **اے آئی کچن (AI Kitchen)** کا اسسٹنٹ ہوں۔ آپ مجھ سے کسی بھی پاکستانی پکوان کے اجزاء، پکانے کا طریقہ، اے آئی ٹولز، پلانز یا واٹس ایپ پیمنٹ کے بارے میں پوچھ سکتے ہیں!"
                    : "Assalam-o-Alaikum! I'm **AI Kitchen** (powered by Savourly). Ask me anything — from exact ingredients & steps for a dish (e.g., *\"How to make Karachi Biryani?\"*) to filtered ideas (*\"easy dessert\"*), or try our **9 AI Kitchen Tools**!";
                return log_and_return_ai($userId, $msg, $reply, 'greeting', 'local_rag', [], $outLang);
            }
        }
    }

    // 2. Off-topic guardrail
    foreach ($kb['off_topic_keywords'] ?? [] as $bad) {
        if (str_contains($msgL, $bad)) {
            $reply = $useUrdu
                ? "معذرت، میں صرف **اے آئی کچن (AI Kitchen)** اور **پاکستانی کھانوں / ترکیبوں** کے متعلق سوالات کا جواب دے سکتا ہوں۔ براہِ کرم آپ کھانے یا پلانز کے بارے میں پوچھیں۔"
                : "I'm sorry — I am trained specifically for **AI Kitchen** and **Pakistani cuisine**. Please ask me about Pakistani dishes, ingredients, cooking steps, AI Kitchen tools, plans, or payments.";
            return log_and_return_ai($userId, $msg, $reply, 'off_topic', 'local_rag', [], $outLang);
        }
    }

    // 3. Specific Founder Question Analysis
    foreach (savourly_founders() as $f) {
        $fLower = mb_strtolower($f['name'], 'UTF-8');
        $first = explode(' ', $fLower)[0];
        $second = explode(' ', $fLower)[1] ?? '';
        if (str_contains($msgL, $fLower) || ($second !== '' && str_contains($msgL, $first) && str_contains($msgL, $second))) {
            $role = $useUrdu ? $f['role_ur'] : $f['role_en'];
            $fMsg = $useUrdu ? $f['message_ur'] : $f['message_en'];
            $reply = "**{$f['name']}** — *{$role}*\n\n\"{$fMsg}\"";
            return log_and_return_ai($userId, $msg, $reply, 'specific_founder', 'local_rag', [], $outLang);
        }
    }

    // 4. Quantitative / Catalog Analysis Questions ("how many recipes / regions / categories")
    if ($analysis['isCountQuestion'] && preg_match('/\b(recipes?|dishes|dish|regions?|provinces?|categor(?:y|ies)|total|available)\b|ترکیب|علاقے|پکوان/iu', $msgL)) {
        $all = load_all_recipes();
        $cats = get_recipe_categories();
        $regs = get_recipe_regions();
        $catList = implode(', ', array_map(static fn($k, $v) => translate_category($k, $outLang) . " ({$v})", array_keys($cats), $cats));
        $regList = implode(', ', array_map(static fn($k, $v) => translate_region($k, $outLang) . " ({$v})", array_keys($regs), $regs));

        $reply = $useUrdu
            ? "سیورلی پر اس وقت **" . count($all) . " مستند پاکستانی ترکیبیں** موجود ہیں:\n• **اقسام (" . count($cats) . "):** {$catList}\n• **علاقے (" . count($regs) . "):** {$regList}"
            : "Savourly currently features **" . count($all) . " authentic Pakistani recipes**:\n• **Categories (" . count($cats) . "):** {$catList}\n• **Regions (" . count($regs) . "):** {$regList}";
        return log_and_return_ai($userId, $msg, $reply, 'catalog_analytics', 'local_rag', [], $outLang);
    }

    // 5. Specific Named Recipe Question ("How to make Karachi Biryani", "Ingredients of Nihari")
    $namedRecipe = find_best_named_recipe($msgL);
    if ($namedRecipe && ($analysis['isRecipeHowTo'] || mb_strlen($msgL) <= 45)) {
        $ings = array_map(static fn($i) => translate_ingredient($i, $outLang), infer_recipe_ingredients($namedRecipe));
        $steps = build_recipe_steps($namedRecipe, $outLang);
        $rTitle = translate_dish_label($namedRecipe['title'], $namedRecipe['dishName'], $outLang);
        $rReg = translate_region($namedRecipe['regionName'], $outLang);
        $rDiff = translate_difficulty($namedRecipe['difficulty'], $outLang);
        $totalMin = (int)$namedRecipe['prepTime'] + (int)$namedRecipe['cookTime'];

        // Build exact focused response
        $reply = $useUrdu
            ? "**{$rTitle}** ({$rReg} • {$rDiff} • {$totalMin} منٹ • {$namedRecipe['servings']} افراد)\n\n**اہم اجزاء:** " . implode('، ', $ings) . "\n\n**پکانے کا طریقہ:**\n" . implode("\n", array_map(static fn($idx, $s) => ($idx + 1) . ". {$s}", array_keys($steps), $steps))
            : "**{$rTitle}** ({$rReg} • {$rDiff} • {$totalMin} min total • {$namedRecipe['servings']} servings)\n\n**Key Ingredients:** " . implode(', ', $ings) . "\n\n**Step-by-Step Method:**\n" . implode("\n", array_map(static fn($idx, $s) => ($idx + 1) . ". {$s}", array_keys($steps), $steps));

        return log_and_return_ai($userId, $msg, $reply, 'specific_recipe_howto', 'local_rag', [$namedRecipe], $outLang);
    }

    // 6. Filtered Search (combining extracted category + region + difficulty + query)
    $searchResult = search_recipes($msg, $analysis['category'], $analysis['region'], $analysis['difficulty'], 4);
    if (empty($searchResult['items']) && ($analysis['category'] !== '' || $analysis['region'] !== '' || $analysis['difficulty'] !== '')) {
        $searchResult = search_recipes('', $analysis['category'], $analysis['region'], $analysis['difficulty'], 4);
    }
    $matchedRecipes = $searchResult['items'];

    $recipeContextLines = [];
    foreach ($matchedRecipes as $r) {
        $recipeContextLines[] = sprintf(
            '- %s (%s, %s, %s, Prep %d min, Cook %d min): %s',
            $r['title'],
            $r['regionName'],
            $r['category'],
            $r['difficulty'],
            $r['prepTime'],
            $r['cookTime'],
            $r['description']
        );
    }
    $recipeContext = empty($recipeContextLines) ? 'Total 346+ recipes available.' : implode("\n", $recipeContextLines);

    // 7. External AI when API key is configured
    $external = ask_external_ai($msg, $recipeContext, $outLang);
    if ($external !== null) {
        $cards = array_slice($matchedRecipes, 0, 3);
        return log_and_return_ai($userId, $msg, $external, 'external_ai', 'external_ai', $cards, $outLang);
    }

    // 8. Check FAQ / platform knowledge base
    $bestFaq = null;
    $bestFaqScore = 0;
    foreach ($kb['faq'] ?? [] as $entry) {
        $score = 0;
        foreach ($entry['keywords'] ?? [] as $kw) {
            if (str_contains($msgL, mb_strtolower($kw, 'UTF-8'))) {
                $score += (mb_strlen($kw, 'UTF-8') >= 6 ? 3 : 2);
            }
        }
        if ($score > $bestFaqScore) {
            $bestFaqScore = $score;
            $bestFaq = $entry;
        }
    }

    if ($bestFaq !== null && $bestFaqScore >= 2) {
        $reply = $useUrdu ? ($bestFaq['answer_ur'] ?? $bestFaq['answer_en']) : $bestFaq['answer_en'];
        return log_and_return_ai($userId, $msg, $reply, (string)$bestFaq['intent'], 'local_rag', [], $outLang);
    }

    // 9. Exact filtered recipe matches
    if (!empty($matchedRecipes)) {
        $countText = $searchResult['total'];
        $topLines = [];
        foreach (array_slice($matchedRecipes, 0, 3) as $r) {
            $tTitle = translate_dish_label($r['title'], $r['dishName'], $outLang);
            $tReg = translate_region($r['regionName'], $outLang);
            $tDiff = translate_difficulty($r['difficulty'], $outLang);
            $totalMin = (int)$r['prepTime'] + (int)$r['cookTime'];
            $topLines[] = $useUrdu
                ? "• **{$tTitle}** — *{$tReg}*، {$tDiff} ({$totalMin} منٹ)"
                : "• **{$tTitle}** — *{$tReg}*, {$tDiff} ({$totalMin} min total)";
        }
        $reply = $useUrdu
            ? "آپ کے سوال کے مطابق **{$countText} پاکستانی ترکیبیں** ملی ہیں:\n" . implode("\n", $topLines) . "\n\nمکمل اجزاء اور طریقہ دیکھنے کے لیے نیچے کارڈ پر کلک کریں۔"
            : "Based on your question, I found **{$countText} matching Pakistani recipe" . ($countText === 1 ? '' : 's') . "**:\n" . implode("\n", $topLines) . "\n\nClick any recipe card below to view full ingredients and steps.";
        return log_and_return_ai($userId, $msg, $reply, 'recipe_search', 'local_rag', array_slice($matchedRecipes, 0, 3), $outLang);
    }

    // 10. Helpful fallback
    $reply = $useUrdu
        ? "میں **اے آئی کچن** اور پاکستانی کھانوں کے بارے میں آپ کے ہر سوال کا جواب دے سکتا ہوں! مثال کے طور پر پوچھیں:\n• *\"کراچی بریانی کے اجزاء اور طریقہ بتائیں\"*\n• *\"آسان میٹھے کی ترکیب دکھائیں\"*\n• *\"پریمیم پلان اور واٹس ایپ پیمنٹ کیسے کام کرتی ہے؟\"*\n• *\"اے آئی کچن کے 9 ٹولز کون سے ہیں؟\"*"
        : "I can answer anything about **AI Kitchen** or **Pakistani cooking**! Try asking:\n• *\"How to make Karachi Biryani?\"*\n• *\"Show me an easy dessert recipe\"*\n• *\"What are the 9 AI Kitchen tools?\"*\n• *\"What are the payment options for Premium?\"*";
    return log_and_return_ai($userId, $msg, $reply, 'fallback', 'local_rag', [], $outLang);
}

function log_and_return_ai(?int $userId, string $userMessage, string $botReply, string $intent, string $engine, array $recipes, string $lang): array
{
    $pdo = db();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO chatbot_logs (user_id, session_key, language, user_message, bot_reply, intent, source_engine)
                 VALUES (:uid, :skey, :lang, :umsg, :brep, :intent, :engine)'
            );
            $stmt->execute([
                ':uid' => $userId,
                ':skey' => substr(hash('sha256', session_id() ?: 'anon'), 0, 32),
                ':lang' => $lang,
                ':umsg' => mb_substr($userMessage, 0, 1000, 'UTF-8'),
                ':brep' => mb_substr($botReply, 0, 2000, 'UTF-8'),
                ':intent' => $intent,
                ':engine' => $engine,
            ]);
        } catch (Throwable $e) {
            error_log('[Savourly AI Log] ' . $e->getMessage());
        }
    }

    return [
        'ok' => true,
        'reply' => $botReply,
        'intent' => $intent,
        'engine' => $engine,
        'recipes' => array_map(static fn($r) => [
            'slug' => $r['slug'],
            'title' => translate_dish_label($r['title'], $r['dishName'], $lang),
            'regionName' => translate_region($r['regionName'], $lang),
            'category' => translate_category($r['category'], $lang),
            'difficulty' => translate_difficulty($r['difficulty'], $lang),
            'image' => $r['image'],
            'totalTime' => $r['prepTime'] + $r['cookTime'],
            'url' => url('recipe.php?slug=' . urlencode($r['slug']) . '&lang=' . $lang),
        ], $recipes),
    ];
}
