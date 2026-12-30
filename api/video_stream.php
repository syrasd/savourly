<?php
declare(strict_types=1);

/**
 * Savourly — Server-Side Premium Video Guard
 * Prevents Free users from reaching recipe videos by typing URLs directly.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login();

if (!is_premium_user($user)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'error' => 'Premium subscription required to access recipe videos.',
        'upgrade_url' => '/payment.html',
    ]);
    exit;
}

$slug = trim($_GET['recipe'] ?? '');
$stmt = $pdo->prepare('SELECT title, video_url FROM recipes WHERE slug = :slug LIMIT 1');
$stmt->execute([':slug' => $slug]);
$recipe = $stmt->fetch();

if (!$recipe || empty($recipe['video_url'])) {
    http_response_code(404);
    exit('Video not found.');
}

header('Location: ' . $recipe['video_url']);
exit;
