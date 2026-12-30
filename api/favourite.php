<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Please log in to save favourites.', 'loginUrl' => url('auth/login.php')]);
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
    echo json_encode(['ok' => false, 'message' => 'Invalid security token.']);
    exit;
}

$slug = trim((string)($payload['slug'] ?? ''));
if ($slug === '' || !preg_match('/^[a-z0-9\-_]+$/i', $slug)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid recipe identifier.']);
    exit;
}

$user = current_user();
$uid = (int)$user['id'];
$pdo = db();

if (!$pdo) {
    // Graceful session fallback when database is not yet imported
    $favs = $_SESSION['local_favs'] ?? [];
    if (in_array($slug, $favs, true)) {
        $favs = array_values(array_filter($favs, static fn($s) => $s !== $slug));
        $saved = false;
    } else {
        $favs[] = $slug;
        $saved = true;
    }
    $_SESSION['local_favs'] = $favs;
    echo json_encode(['ok' => true, 'saved' => $saved, 'mode' => 'session']);
    exit;
}

$check = $pdo->prepare('SELECT id FROM favourites WHERE user_id = :uid AND recipe_slug = :slug LIMIT 1');
$check->execute([':uid' => $uid, ':slug' => $slug]);
$existingId = $check->fetchColumn();

if ($existingId) {
    $del = $pdo->prepare('DELETE FROM favourites WHERE id = :id');
    $del->execute([':id' => (int)$existingId]);
    $saved = false;
} else {
    $ins = $pdo->prepare('INSERT INTO favourites (user_id, recipe_slug) VALUES (:uid, :slug)');
    $ins->execute([':uid' => $uid, ':slug' => $slug]);
    $saved = true;
}

echo json_encode(['ok' => true, 'saved' => $saved]);
