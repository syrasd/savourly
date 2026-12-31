<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

/**
 * Savourly Pakistani Recipes API Integration & Smart Search Engine
 * Source: https://pakistani.recipes/api/recipes.json
 *
 * NOTE: The upstream endpoint returns leading whitespace and HTML-entity-encoded quotes
 * (&quot;, &#39;, &amp;). Our decoder handles both clean JSON and HTML-entity-encoded JSON.
 */

function recipes_cache_path(): string
{
    return SAVOURLY_ROOT . '/data/recipes_cache.json';
}

function decode_api_payload(string $raw): ?array
{
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return null;
    }

    // Attempt direct JSON decode first
    $decoded = json_decode($trimmed, true);
    if (is_array($decoded) && count($decoded) > 0) {
        return $decoded;
    }

    // Upstream pakistani.recipes quirk: HTML-entity-encoded JSON body
    $unescaped = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $decoded = json_decode($unescaped, true);
    if (is_array($decoded) && count($decoded) > 0) {
        return $decoded;
    }

    return null;
}

function normalize_recipe(array $r): array
{
    $slug = trim((string)($r['slug'] ?? ''));
    $title = html_entity_decode(trim((string)($r['title'] ?? 'Pakistani Dish')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $description = html_entity_decode(trim((string)($r['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $dishName = trim((string)($r['dishName'] ?? ($r['dish_name'] ?? '')));
    $regionName = trim((string)($r['regionName'] ?? ($r['region_name'] ?? 'Pakistan')));
    $regionSlug = trim((string)($r['regionSlug'] ?? ($r['region_slug'] ?? '')));
    $category = trim((string)($r['category'] ?? 'main-course'));
    $difficulty = strtolower(trim((string)($r['difficulty'] ?? 'medium')));
    if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
        $difficulty = 'medium';
    }

    return [
        'slug' => $slug !== '' ? $slug : strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title)),
        'title' => $title,
        'dishSlug' => trim((string)($r['dishSlug'] ?? ($r['dish_slug'] ?? ''))),
        'dishName' => $dishName,
        'regionSlug' => $regionSlug,
        'regionName' => $regionName,
        'category' => $category,
        'description' => $description,
        'prepTime' => (int)($r['prepTime'] ?? ($r['prep_time'] ?? 0)),
        'cookTime' => (int)($r['cookTime'] ?? ($r['cook_time'] ?? 0)),
        'servings' => max(1, (int)($r['servings'] ?? 4)),
        'difficulty' => $difficulty,
        'ingredientCount' => (int)($r['ingredientCount'] ?? ($r['ingredient_count'] ?? 10)),
        'image' => trim((string)($r['image'] ?? ($r['image_url'] ?? ''))),
        'url' => trim((string)($r['url'] ?? ($r['source_url'] ?? ''))),
        'videoUrl' => trim((string)($r['videoUrl'] ?? ($r['video_url'] ?? ''))),
        'isFeatured' => (int)($r['isFeatured'] ?? ($r['is_featured'] ?? 0)),
        'publishedAt' => trim((string)($r['publishedAt'] ?? ($r['published_at'] ?? ''))),
    ];
}

/**
 * Fetch fresh recipes directly from https://pakistani.recipes/api/recipes.json
 * and save clean normalized cache + optionally sync into MySQL.
 */
function sync_recipes_from_api(): array
{
    $apiUrl = get_setting('recipes_api_url', RECIPES_API_URL);
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'Savourly/1.0 (Pakistani Recipe Generator)',
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    }

    if ($raw === false || !is_string($raw) || trim($raw) === '') {
        $ctx = stream_context_create([
            'http' => ['timeout' => 15, 'header' => "User-Agent: Savourly/1.0\r\n"],
        ]);
        $raw = @file_get_contents($apiUrl, false, $ctx);
    }

    if (!is_string($raw) || trim($raw) === '') {
        return ['ok' => false, 'message' => 'Could not reach upstream API. Using cached recipes.', 'count' => count(load_all_recipes())];
    }

    $parsed = decode_api_payload($raw);
    if (!$parsed) {
        return ['ok' => false, 'message' => 'Upstream API returned an unreadable payload.', 'count' => count(load_all_recipes())];
    }

    $normalized = array_map('normalize_recipe', $parsed);
    file_put_contents(recipes_cache_path(), json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    $syncedDb = 0;
    $pdo = db();
    if ($pdo) {
        $syncedDb = sync_recipes_to_db($pdo, $normalized);
    }

    return [
        'ok' => true,
        'message' => sprintf('Synced %d recipes from pakistani.recipes API%s.', count($normalized), $pdo ? " ({$syncedDb} updated in MySQL)" : ' (local cache updated)'),
        'count' => count($normalized),
        'db_synced' => $syncedDb,
    ];
}

/**
 * Derive smart searchable ingredients from recipe metadata so SQL `recipe_ingredients`
 * table immediately supports searches like "rice", "chicken", "potato", "daal", etc.
 */
function infer_recipe_ingredients(array $recipe): array
{
    $haystack = strtolower($recipe['title'] . ' ' . $recipe['dishName'] . ' ' . $recipe['description'] . ' ' . $recipe['category']);
    $map = [
        'Basmati Rice' => ['rice', 'biryani', 'pulao', 'tahari', 'zarda', 'kabuli', 'khichdi', 'kheer'],
        'Chicken' => ['chicken', 'murgh', 'chargha', 'tikka', 'zinger', 'shawarma', 'reshmi'],
        'Beef' => ['beef', 'nihari', 'haleem', 'paya', 'hunter', 'bihari'],
        'Mutton / Lamb' => ['mutton', 'lamb', 'dum pukht', 'rosh', 'kunna', 'shinwari', 'sajji'],
        'Minced Meat (Qeema)' => ['qeema', 'keema', 'kebab', 'kabab', 'kofta', 'shami', 'chapli', 'seekh'],
        'Potatoes (Aloo)' => ['potato', 'aloo', 'samosa', 'pakora', 'chaat', 'fries'],
        'Tomatoes' => ['tomato', 'karahi', 'bhuna', 'handi', 'chapli', 'masala', 'shawarma'],
        'Onions' => ['onion', 'biryani', 'pulao', 'karahi', 'korma', 'curry', 'haleem', 'kebab'],
        'Ginger & Garlic' => ['ginger', 'garlic', 'lahsun', 'nihari', 'korma', 'karahi', 'biryani', 'pulao', 'chicken', 'beef', 'mutton'],
        'Yogurt (Dahi)' => ['yogurt', 'dahi', 'raita', 'biryani', 'korma', 'tikka', 'marinat', 'lassi'],
        'Lentils (Daal)' => ['daal', 'dal', 'lentil', 'chana', 'mash', 'masoor', 'moong', 'haleem'],
        'Chickpeas (Chana)' => ['chickpea', 'chana', 'chole', 'chanay', 'chaat'],
        'Green Chilies' => ['chili', 'chilli', 'spicy', 'fiery', 'mirch', 'karahi', 'biryani'],
        'Fresh Coriander & Mint' => ['coriander', 'mint', 'chutney', 'biryani', 'pulao', 'raita', 'kebab'],
        'Garam Masala & Whole Spices' => ['biryani', 'pulao', 'korma', 'nihari', 'karahi', 'masala', 'spice', 'paya', 'haleem'],
        'Ghee / Oil' => ['fried', 'paratha', 'halwa', 'karahi', 'nihari', 'korma', 'biryani', 'puri', 'tawa'],
        'Wheat Flour (Atta / Maida)' => ['roti', 'naan', 'paratha', 'puri', 'samosa', 'kulcha', 'bread', 'halwa', 'sheermal'],
        'Milk & Cream' => ['kheer', 'chai', 'malai', 'kulfi', 'ras malai', 'falooda', 'dessert', 'sweet', 'barfi', 'milk'],
        'Sugar / Jaggery (Gur)' => ['sweet', 'dessert', 'halwa', 'kheer', 'jalebi', 'gulab jamun', 'barfi', 'zarda', 'sharbat', 'lassi'],
        'Fish / Prawns' => ['fish', 'machli', 'prawn', 'shrimp'],
        'Egg' => ['egg', 'anda', 'omelette', 'shami burger', 'paratha roll'],
    ];

    $found = [];
    foreach ($map as $label => $keywords) {
        foreach ($keywords as $kw) {
            if (str_contains($haystack, $kw)) {
                $found[] = $label;
                break;
            }
        }
    }

    if (empty($found)) {
        $found = ['Pakistani Spice Blend', 'Onions', 'Ginger & Garlic', 'Fresh Coriander'];
    }
    return array_values(array_unique($found));
}

function sync_recipes_to_db(PDO $pdo, array $recipes): int
{
    $sql = 'INSERT INTO recipes
            (slug, title, dish_slug, dish_name, region_slug, region_name, category, description, prep_time, cook_time, servings, difficulty, ingredient_count, image_url, source_url, published_at)
            VALUES
            (:slug, :title, :dish_slug, :dish_name, :region_slug, :region_name, :category, :description, :prep_time, :cook_time, :servings, :difficulty, :ingredient_count, :image_url, :source_url, :published_at)
            ON DUPLICATE KEY UPDATE
              title = VALUES(title),
              dish_name = VALUES(dish_name),
              region_name = VALUES(region_name),
              category = VALUES(category),
              description = VALUES(description),
              prep_time = VALUES(prep_time),
              cook_time = VALUES(cook_time),
              servings = VALUES(servings),
              difficulty = VALUES(difficulty),
              ingredient_count = VALUES(ingredient_count),
              image_url = VALUES(image_url),
              source_url = VALUES(source_url)';

    $stmt = $pdo->prepare($sql);
    $getId = $pdo->prepare('SELECT id FROM recipes WHERE slug = :slug LIMIT 1');
    $delIng = $pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = :rid');
    $insIng = $pdo->prepare('INSERT INTO recipe_ingredients (recipe_id, ingredient_name, quantity) VALUES (:rid, :name, :qty)');

    $count = 0;
    foreach ($recipes as $r) {
        $pub = preg_match('/^\d{4}-\d{2}-\d{2}$/', $r['publishedAt']) ? $r['publishedAt'] : null;
        $stmt->execute([
            ':slug' => $r['slug'],
            ':title' => $r['title'],
            ':dish_slug' => $r['dishSlug'],
            ':dish_name' => $r['dishName'],
            ':region_slug' => $r['regionSlug'],
            ':region_name' => $r['regionName'],
            ':category' => $r['category'],
            ':description' => $r['description'],
            ':prep_time' => $r['prepTime'],
            ':cook_time' => $r['cookTime'],
            ':servings' => $r['servings'],
            ':difficulty' => $r['difficulty'],
            ':ingredient_count' => $r['ingredientCount'],
            ':image_url' => $r['image'],
            ':source_url' => $r['url'],
            ':published_at' => $pub,
        ]);

        $getId->execute([':slug' => $r['slug']]);
        $rid = (int)$getId->fetchColumn();
        if ($rid > 0) {
            $delIng->execute([':rid' => $rid]);
            foreach (infer_recipe_ingredients($r) as $ing) {
                $insIng->execute([':rid' => $rid, ':name' => $ing, ':qty' => 'As needed']);
            }
        }
        $count++;
    }

    // Ensure Karachi Biryani is featured initially
    $pdo->exec("UPDATE recipes SET is_featured = 1 WHERE slug = 'karachi-biryani'");
    return $count;
}

/**
 * Load all recipes from MySQL if populated, otherwise from local JSON cache
 * (which is a clean snapshot of https://pakistani.recipes/api/recipes.json).
 */
function load_all_recipes(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $pdo = db();
    if ($pdo) {
        try {
            $rows = $pdo->query('SELECT * FROM recipes ORDER BY is_featured DESC, published_at DESC, id ASC')->fetchAll();
            if (!empty($rows)) {
                $cache = array_map('normalize_recipe', $rows);
                return $cache;
            }
        } catch (Throwable $e) {
            error_log('[Savourly Recipes] DB read fallback: ' . $e->getMessage());
        }
    }

    $path = recipes_cache_path();
    if (is_file($path)) {
        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $cache = array_map('normalize_recipe', $decoded);
            return $cache;
        }
    }

    $cache = [];
    return $cache;
}

function find_recipe_by_slug(string $slug): ?array
{
    $slug = trim($slug);
    foreach (load_all_recipes() as $r) {
        if ($r['slug'] === $slug) {
            return $r;
        }
    }
    return null;
}

function recipe_local_video_path(string $slug): ?string
{
    $clean = preg_replace('/[^a-z0-9\-_]/i', '', $slug);
    if ($clean === '') {
        return null;
    }
    $path = SAVOURLY_ROOT . '/assets/videos/' . $clean . '.mp4';
    return is_file($path) && is_readable($path) ? $path : null;
}

function recipe_has_video(array $recipe): bool
{
    if (recipe_local_video_path((string)($recipe['slug'] ?? '')) !== null) {
        return true;
    }
    if (!empty($recipe['videoUrl']) && filter_var($recipe['videoUrl'], FILTER_VALIDATE_URL)) {
        return true;
    }
    $cdnBase = rtrim(env_val('VIDEO_BASE_URL', ''), '/');
    $cdnSlugs = [
        'karachi-biryani',
        'peshawari-chapli-kebab',
        'lahori-chicken-karahi',
        'punjabi-haleem',
        'hyderabadi-biryani',
        'peshawari-namkeen-gosht',
        'bun-kebab-karachi-style',
        'chicken-malai-tikka',
    ];
    return $cdnBase !== '' && in_array((string)($recipe['slug'] ?? ''), $cdnSlugs, true);
}

function recipe_cdn_video_url(string $slug): string
{
    $cdnBase = rtrim(env_val('VIDEO_BASE_URL', ''), '/');
    if ($cdnBase === '') {
        return '';
    }
    return $cdnBase . '/' . rawurlencode($slug) . '.mp4';
}

function get_recipe_categories(): array
{
    $cats = [];
    foreach (load_all_recipes() as $r) {
        $c = $r['category'];
        $cats[$c] = ($cats[$c] ?? 0) + 1;
    }
    arsort($cats);
    return $cats;
}

function get_recipe_regions(): array
{
    $regions = [];
    foreach (load_all_recipes() as $r) {
        $reg = $r['regionName'];
        $regions[$reg] = ($regions[$reg] ?? 0) + 1;
    }
    arsort($regions);
    return $regions;
}

/**
 * Expand natural English / Urdu / Roman Urdu / typo queries into clean keyword tokens.
 */
function expand_smart_query(string $query): array
{
    $clean = mb_strtolower(trim($query), 'UTF-8');
    if ($clean === '') {
        return [];
    }

    $tokens = preg_split('/[\s,.;:!?]+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $kbPath = SAVOURLY_ROOT . '/ai/knowledge_base.json';
    $synonyms = [];
    if (is_file($kbPath)) {
        $kb = json_decode((string)file_get_contents($kbPath), true);
        $synonyms = is_array($kb['ingredient_synonyms'] ?? null) ? $kb['ingredient_synonyms'] : [];
    }

    $expanded = $tokens;
    foreach ($tokens as $tok) {
        foreach ($synonyms as $canonical => $list) {
            foreach ($list as $word) {
                if ($tok === $word || (strlen($tok) >= 4 && levenshtein($tok, $word) <= 1)) {
                    $expanded[] = $canonical;
                    foreach ($list as $alt) {
                        $expanded[] = mb_strtolower($alt, 'UTF-8');
                    }
                    break;
                }
            }
        }
    }

    return array_values(array_unique(array_filter($expanded, static fn($w) => mb_strlen($w, 'UTF-8') >= 2)));
}

/**
 * Smart recipe search across title, dish name, region, category, description, and inferred ingredients.
 */
function search_recipes(string $query = '', string $category = '', string $region = '', string $difficulty = '', int $limit = 24): array
{
    $all = load_all_recipes();
    $tokens = expand_smart_query($query);
    $scored = [];

    foreach ($all as $r) {
        if ($category !== '' && $category !== 'all' && $r['category'] !== $category) {
            continue;
        }
        if ($region !== '' && $region !== 'all' && stripos($r['regionName'], $region) === false && $r['regionSlug'] !== $region) {
            continue;
        }
        if ($difficulty !== '' && $difficulty !== 'all' && $r['difficulty'] !== $difficulty) {
            continue;
        }

        if (empty($tokens)) {
            $scored[] = ['score' => $r['isFeatured'] ? 10 : 1, 'recipe' => $r];
            continue;
        }

        $titleL = mb_strtolower($r['title'], 'UTF-8');
        $dishL = mb_strtolower($r['dishName'], 'UTF-8');
        $descL = mb_strtolower($r['description'], 'UTF-8');
        $regL = mb_strtolower($r['regionName'], 'UTF-8');
        $catL = mb_strtolower($r['category'], 'UTF-8');
        $ingsL = mb_strtolower(implode(' ', infer_recipe_ingredients($r)), 'UTF-8');

        $score = 0;
        $rawQueryL = mb_strtolower(trim($query), 'UTF-8');
        if ($rawQueryL !== '' && str_contains($titleL, $rawQueryL)) {
            $score += 20;
        }

        foreach ($tokens as $tok) {
            if (str_contains($titleL, $tok)) {
                $score += 8;
            } elseif (str_contains($dishL, $tok)) {
                $score += 7;
            } elseif (str_contains($ingsL, $tok)) {
                $score += 5;
            } elseif (str_contains($regL, $tok) || str_contains($catL, $tok)) {
                $score += 4;
            } elseif (str_contains($descL, $tok)) {
                $score += 2;
            }
        }

        if ($score > 0) {
            $scored[] = ['score' => $score, 'recipe' => $r];
        }
    }

    usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
    $slice = $limit > 0 ? array_slice($scored, 0, $limit) : $scored;
    return [
        'total' => count($scored),
        'items' => array_map(static fn($x) => $x['recipe'], $slice),
    ];
}

/**
 * Step-by-step cooking instructions generator (uses authentic dish-aware steps
 * alongside the official pakistani.recipes link for full details).
 */
function build_recipe_steps(array $recipe, string $lang = 'en'): array
{
    $name = $recipe['dishName'] !== '' ? $recipe['dishName'] : $recipe['title'];
    $cat = $recipe['category'];

    if ($lang === 'ur') {
        $nameUr = translate_dish_label($recipe['title'] ?? '', $recipe['dishName'] ?? '', 'ur');
        $regUr = translate_region($recipe['regionName'] ?? 'Pakistan', 'ur');

        if ($cat === 'dessert') {
            return [
                "{$nameUr} کے لیے دودھ، چینی، خوشبو دار مصالحے اور میوہ جات ناپ کر تیار رکھیں۔",
                "برتن میں ہلکی آنچ پر دودھ یا بنیادی آمیزے کو گرم کریں اور مسلسل چمچ چلاتے رہیں تاکہ نیچے نہ لگے۔",
                "خوشبو کے لیے سبز الائچی، زعفران یا عرقِ گلاب شامل کریں۔",
                "تقریباً {$recipe['cookTime']} منٹ تک پکائیں جب تک گاڑھا اور ملائم نہ ہو جائے، پھر ذائقے کے مطابق مٹھاس متوازن کریں۔",
                "سروینگ ڈش میں نکال کر بادام پستے سے سجائیں اور {$regUr} کے روایتی انداز میں پیش کریں۔",
            ];
        }

        if ($cat === 'beverage') {
            return [
                "{$nameUr} کے تمام اجزاء، ٹھنڈا پانی یا دودھ اور گارنش تیار کر لیں۔",
                "چائے یا مصالحوں کو ہلکی آنچ پر پکائیں یا تازہ اجزاء کو اچھی طرح بلینڈ کر لیں۔",
                "ضرورت ہو تو چھان لیں تاکہ مشروب بالکل ہموار اور لذیذ بنے۔",
                "ذائقے کے مطابق میٹھا چیک کریں، برف یا گرما گرم حالت میں پیش کریں۔",
            ];
        }

        if ($cat === 'bread') {
            return [
                "آٹے یا میدے میں نمک ملا کر نیم گرم پانی، دودھ یا گھی کے ساتھ نرم آٹا گوندھ لیں۔",
                "گیلے کپڑے سے ڈھانپ کر {$recipe['prepTime']} منٹ کے لیے رکھ دیں تاکہ روٹی یا نان نرم بنے۔",
                "یکساں پیڑے بنا کر بیلیں اور چاہیں تو گھی یا تل لگائیں۔",
                "گرم توے یا تندور پر دونوں جانب سے سنہری ہونے تک پکائیں۔",
                "سالن، رائتے یا چائے کے ساتھ گرما گرم پیش کریں۔",
            ];
        }

        return [
            "{$nameUr} کے تمام {$recipe['ingredientCount']} اجزاء صاف کر کے کاٹ لیں اور مصالحے تیار رکھیں ({$recipe['prepTime']} منٹ تیاری)۔",
            "کڑاہی یا دیگچی میں تیل یا گھی گرم کریں اور پیاز و ثابت مصالحوں کو سنہری ہونے تک بھونیں۔",
            "ادرک لہسن کا پیسٹ اور گوشت یا سبزیاں شامل کر کے درمیانی آنچ پر اچھی طرح بھونیں۔",
            "ٹماٹر، دہی اور پاکستانی مصالحے ڈال کر اتنا بھونیں کہ مصالحہ تیل چھوڑ دے۔",
            "ڈھکن ڈھانپ کر تقریباً {$recipe['cookTime']} منٹ تک ہلکی آنچ پر پکائیں جب تک مکمل گل نہ جائے، آخر میں ہرا دھنیا، ہری مرچیں اور ادرک شامل کریں۔",
            "{$regUr} کے روایتی ذائقے کے ساتھ گرما گرم نان، روٹی یا رائتے کے ساتھ پیش کریں۔",
        ];
    }

    if ($cat === 'dessert') {
        return [
            "Measure and prep all ingredients for {$name}, including milk, sugar, aromatics, and garnish nuts.",
            "Warm the base slowly over medium-low heat, stirring continuously so nothing sticks to the bottom of the pot.",
            "Infuse with green cardamom, saffron, or traditional essence as appropriate until fragrant.",
            "Cook down to the ideal rich consistency (approx. {$recipe['cookTime']} min) and balance sweetness to taste.",
            "Transfer to a serving bowl, garnish generously, and chill or serve warm according to {$recipe['regionName']} tradition.",
        ];
    }

    if ($cat === 'beverage') {
        return [
            "Gather chilled water/milk, primary flavorings, sweeteners, and fresh garnishes for {$name}.",
            "Simmer tea/spices or blend fresh ingredients smoothly until fully incorporated.",
            "Strain carefully if needed for a silky restaurant-style texture.",
            "Adjust sweetness, chill with ice or serve steaming hot, and garnish right before serving.",
        ];
    }

    if ($cat === 'bread') {
        return [
            "Sift flour with salt and knead smoothly with warm water, milk, or ghee until soft and elastic.",
            "Cover with a damp cloth and rest the dough for {$recipe['prepTime']} minutes so layers turn tender.",
            "Divide into equal portions, roll out evenly, and brush with ghee or sprinkle toppings if desired.",
            "Cook on a preheated tawa or hot oven until blistered and golden brown on both sides.",
            "Serve immediately hot alongside curry, raita, or morning chai.",
        ];
    }

    return [
        "Gather and prep all {$recipe['ingredientCount']} ingredients for {$name} ({$recipe['prepTime']} min prep). Clean, chop, and measure spices ahead.",
        "Heat oil or ghee in a heavy-bottomed pot over medium heat. Sauté aromatics, onions, and whole spices until deeply golden and fragrant.",
        "Add ginger-garlic paste and primary protein/vegetables, searing well on medium-high heat until sealed and coated with spice.",
        "Stir in tomatoes, yogurt, and ground Pakistani masalas; bhuno (fry) patiently until the oil visibly separates from the masala.",
        "Cover and cook gently for approx. {$recipe['cookTime']} min until tender, then finish with fresh coriander, green chilies, lemon, or dum steaming.",
        "Serve hot in authentic {$recipe['regionName']} style with naan, roti, raita, or freshly sliced salad.",
    ];
}
