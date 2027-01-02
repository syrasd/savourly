<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';
require_once dirname(__DIR__) . '/config/ai_kitchen_service.php';

start_secure_session();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!check_chatbot_rate_limit(35, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests. Please wait a moment and try again.']);
    exit;
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$payload = [];
if (str_contains($contentType, 'application/json')) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '{}', true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
} else {
    $payload = $_POST;
}

$csrf = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!verify_csrf($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
    exit;
}

if (get_setting('ai_assistant_enabled', '1') !== '1' && !is_admin()) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'AI Kitchen tools are temporarily unavailable.']);
    exit;
}

$action = trim((string)($payload['action'] ?? ''));
$lang = in_array(($payload['lang'] ?? ''), ['en', 'ur'], true) ? (string)$payload['lang'] : current_lang();
$user = current_user();
$userId = $user ? (int)$user['id'] : null;

$actionToFeature = [
    'customizer'       => 'recipe_customizer',
    'meal_planner'     => 'weekly_meal_planner',
    'substitute'       => 'ingredient_substitution',
    'taste_get'        => 'taste_profile',
    'taste_save'       => 'taste_profile',
    'taste_reset'      => 'taste_profile',
    'food_recognition' => 'food_recognition',
    'cooking_rescue'   => 'cooking_rescue',
    'occasion_menu'    => 'occasion_menu',
    'recipe_creator'   => 'recipe_creator',
    'cooking_mode'     => 'cooking_mode',
];

if (isset($actionToFeature[$action])) {
    $featKey = $actionToFeature[$action];
    if (!can_access_ai_feature($featKey)) {
        $matrix = ai_feature_access_matrix();
        $requiredTier = $matrix[$featKey] ?? 'free';
        http_response_code(is_logged_in() ? 403 : 401);
        $msg = !is_logged_in()
            ? 'Please log in to use this AI Kitchen feature.'
            : ($requiredTier === 'premium'
                ? 'This AI Kitchen tool is part of Premium. Upgrade via WhatsApp Checkout to unlock it!'
                : 'You do not have permission to access this feature.');
        echo json_encode(['ok' => false, 'error' => $msg, 'requires' => $requiredTier]);
        exit;
    }
}

try {
    switch ($action) {
        case 'customizer':
            $slug = trim((string)($payload['recipe_slug'] ?? ''));
            $instruction = trim((string)($payload['instruction'] ?? ''));
            $servings = isset($payload['servings']) && (int)$payload['servings'] > 0 ? (int)$payload['servings'] : null;
            if ($slug === '' || $instruction === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Please select a recipe and enter your customization request.']);
                exit;
            }
            echo json_encode(ai_customize_recipe($slug, $instruction, $servings, $lang));
            break;

        case 'meal_planner':
            echo json_encode(ai_weekly_meal_plan($payload, $userId, $lang));
            break;

        case 'substitute':
            $missing = trim((string)($payload['missing_ingredient'] ?? ''));
            $dishSlug = trim((string)($payload['recipe_slug'] ?? ''));
            $allergy = trim((string)($payload['allergy'] ?? ''));
            if ($missing === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Please enter the missing ingredient.']);
                exit;
            }
            echo json_encode(ai_ingredient_substitute($missing, $dishSlug, $allergy, $lang));
            break;

        case 'taste_get':
            echo json_encode(['ok' => true, 'profile' => get_user_taste_profile((int)$userId)]);
            break;

        case 'taste_save':
            $saved = save_user_taste_profile((int)$userId, $payload);
            echo json_encode(['ok' => $saved, 'profile' => get_user_taste_profile((int)$userId)]);
            break;

        case 'taste_reset':
            $reset = reset_user_taste_profile((int)$userId);
            echo json_encode(['ok' => $reset, 'profile' => get_user_taste_profile((int)$userId)]);
            break;

        case 'food_recognition':
            if (empty($_FILES['food_image'])) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Please select a food image to analyze.']);
                exit;
            }
            echo json_encode(ai_recognize_food_image($_FILES['food_image'], $lang));
            break;

        case 'cooking_rescue':
            $problem = trim((string)($payload['problem'] ?? ''));
            $dishSlug = trim((string)($payload['recipe_slug'] ?? ''));
            if ($problem === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Please describe the cooking problem you want to rescue.']);
                exit;
            }
            echo json_encode(ai_cooking_rescue($problem, $dishSlug, $lang));
            break;

        case 'occasion_menu':
            echo json_encode(ai_occasion_menu($payload, $lang));
            break;

        case 'recipe_creator':
            $desc = trim((string)($payload['description'] ?? ''));
            $servings = max(1, min(20, (int)($payload['servings'] ?? 4)));
            if ($desc === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Please describe the dish you would like to create.']);
                exit;
            }
            echo json_encode(ai_create_recipe_from_description($desc, $servings, $lang));
            break;

        case 'cooking_mode':
            $slug = trim((string)($payload['recipe_slug'] ?? ''));
            $command = trim((string)($payload['command'] ?? 'start'));
            $servings = isset($payload['servings']) && (int)$payload['servings'] > 0 ? (int)$payload['servings'] : null;
            if ($slug === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Please select a recipe for AI Cooking Mode.']);
                exit;
            }
            echo json_encode(ai_cooking_session_handle($slug, $command, $servings, $lang));
            break;

        case 'save_ai_recipe':
            if (!is_logged_in() || !$userId) {
                http_response_code(401);
                echo json_encode(['ok' => false, 'error' => 'Please log in to save recipes to your collection.']);
                exit;
            }
            $title = mb_substr(trim((string)($payload['title'] ?? 'AI Kitchen Recipe')), 0, 200, 'UTF-8');
            $contentText = trim((string)($payload['content_text'] ?? ''));
            $sourceType = in_array(($payload['source_type'] ?? ''), ['customized', 'ai_generated'], true)
                ? (string)$payload['source_type']
                : 'ai_generated';
            $baseSlug = mb_substr(trim((string)($payload['base_recipe_slug'] ?? '')), 0, 180, 'UTF-8');
            $servings = max(1, min(50, (int)($payload['servings'] ?? 4)));
            if ($contentText === '') {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Recipe content cannot be empty.']);
                exit;
            }
            $pdo = db();
            $stmt = $pdo->prepare('INSERT INTO ai_saved_recipes (user_id, source_type, base_recipe_slug, title, servings, content_text) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $sourceType, $baseSlug, $title, $servings, $contentText]);
            echo json_encode(['ok' => true, 'saved_id' => (int)$pdo->lastInsertId(), 'message' => 'Saved to your AI Kitchen collection!']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Unknown AI Kitchen action.']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'An unexpected error occurred. Please try again.']);
}
