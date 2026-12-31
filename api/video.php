<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/security.php';
require_once dirname(__DIR__) . '/includes/recipe_api.php';

/**
 * Server-Side Premium Video Gate & HTTP Range MP4 Streamer
 * Free users and visitors CANNOT bypass this endpoint by typing its address.
 */

if (!is_logged_in()) {
    http_response_code(401);
    header('Location: ' . url('auth/login.php?error=video_login_required'));
    exit;
}

refresh_current_user();

if (!is_premium()) {
    http_response_code(403);
    header('Location: ' . url('payment.php?reason=video_locked&recipe=' . urlencode((string)($_GET['slug'] ?? ''))));
    exit;
}

$slug = trim((string)($_GET['slug'] ?? ''));
$recipe = find_recipe_by_slug($slug);

if (!$recipe) {
    http_response_code(404);
    exit('Recipe video not found.');
}

// 1. Stream local protected MP4 file with HTTP Range (206 Partial Content) support
$localFile = recipe_local_video_path($recipe['slug']);
if ($localFile !== null) {
    $size = filesize($localFile);
    if ($size === false || $size <= 0) {
        http_response_code(404);
        exit('Video file unreadable.');
    }

    // Release session lock so video streaming never blocks other tab requests
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $start = 0;
    $end = $size - 1;
    $statusCode = 200;

    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d+)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
        $start = (int)$m[1];
        if ($m[2] !== '') {
            $end = min($end, (int)$m[2]);
        }
        if ($start > $end || $start >= $size) {
            header("Content-Range: bytes */{$size}");
            http_response_code(416);
            exit;
        }
        $statusCode = 206;
    }

    $length = ($end - $start) + 1;
    http_response_code($statusCode);
    header('Content-Type: video/mp4');
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . $length);
    header('Cache-Control: private, max-age=3600');
    header('Content-Disposition: inline; filename="' . basename($localFile) . '"');
    if ($statusCode === 206) {
        header("Content-Range: bytes {$start}-{$end}/{$size}");
    }

    $fp = fopen($localFile, 'rb');
    if ($fp === false) {
        http_response_code(500);
        exit;
    }
    fseek($fp, $start);
    $remaining = $length;
    while ($remaining > 0 && !feof($fp)) {
        $chunk = fread($fp, min(65536, $remaining));
        if ($chunk === false) {
            break;
        }
        echo $chunk;
        $remaining -= strlen($chunk);
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }
    fclose($fp);
    exit;
}

// 2. External video URL if assigned in Admin -> Recipes, or VIDEO_BASE_URL CDN
$videoUrl = $recipe['videoUrl'] ?? '';
if ($videoUrl === '' && recipe_has_video($recipe)) {
    $videoUrl = recipe_cdn_video_url($recipe['slug']);
}
if ($videoUrl !== '' && filter_var($videoUrl, FILTER_VALIDATE_URL)) {
    header('Location: ' . $videoUrl);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'authorized' => true,
    'slug' => $recipe['slug'],
    'title' => $recipe['title'],
    'message' => 'Premium access verified on the server. Video for this recipe will be added soon.',
]);
