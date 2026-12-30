<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/ai.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/i18n.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = is_string($rawBody) ? json_decode($rawBody, true) : null;
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!verify_csrf($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Invalid security token. Please refresh the page.']);
    exit;
}

if (!check_chatbot_rate_limit(30, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'message' => 'Too many messages right now. Please wait a minute and try again.']);
    exit;
}

$message = trim((string)($payload['message'] ?? ''));
if ($message === '' || mb_strlen($message, 'UTF-8') > 600) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please enter a question (up to 600 characters).']);
    exit;
}

$lang = in_array(($payload['lang'] ?? ''), ['en', 'ur'], true) ? $payload['lang'] : current_lang();
$user = current_user();
$uid = $user ? (int)$user['id'] : null;

$response = savourly_ai_respond($message, $lang, $uid);
echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
