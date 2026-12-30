<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

if (($_GET['refresh'] ?? '') === '1') {
    if (!is_admin()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Admin authorization required to sync recipes.']);
        exit;
    }
    echo json_encode(sync_recipes_from_api());
    exit;
}

$lang = in_array(($_GET['lang'] ?? ''), ['en', 'ur'], true) ? $_GET['lang'] : current_lang();
$query = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? 'all'));
$region = trim((string)($_GET['region'] ?? 'all'));
$difficulty = trim((string)($_GET['difficulty'] ?? 'all'));
$limit = min(60, max(1, (int)($_GET['limit'] ?? 12)));
$offset = max(0, (int)($_GET['offset'] ?? 0));

$res = search_recipes($query, $category, $region, $difficulty, 0);
$total = $res['total'];
$pageItems = array_slice($res['items'], $offset, $limit);

echo json_encode([
    'ok' => true,
    'lang' => $lang,
    'source' => 'https://pakistani.recipes/api/recipes.json',
    'total' => $total,
    'offset' => $offset,
    'limit' => $limit,
    'recipes' => array_map(static function (array $r) use ($lang): array {
        $r['detailUrl'] = url('recipe.php?slug=' . urlencode($r['slug']) . '&lang=' . $lang);
        $r['ingredients'] = array_map(
            static fn($ing) => translate_ingredient($ing, $lang),
            infer_recipe_ingredients($r)
        );
        $r['displayTitle'] = translate_dish_label($r['title'], $r['dishName'], $lang);
        $r['displayDescription'] = ($lang === 'ur') ? build_urdu_recipe_summary($r) : $r['description'];
        $r['displayCategory'] = translate_category($r['category'], $lang);
        $r['displayRegion'] = translate_region($r['regionName'], $lang);
        $r['displayDifficulty'] = translate_difficulty($r['difficulty'], $lang);
        return $r;
    }, $pageItems),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
