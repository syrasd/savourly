<?php
declare(strict_types=1);

/**
 * Vercel PHP Front-Controller Router
 * Executes root/auth/user/admin PHP pages via Vercel's `api/*.php` serverless runtime
 * without touching local XAMPP behavior.
 */

$root = dirname(__DIR__);
chdir($root);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$cleanPath = '/' . ltrim($uriPath, '/');

// Block direct access to private folders & dotfiles
if (preg_match('#^/(config|includes|database|logs|ai|data|prompts)(/|$)#i', $cleanPath)
    || preg_match('#^/\.#', $cleanPath)
    || preg_match('#\.(sql|log|md|env|json)$#i', $cleanPath)) {
    http_response_code(403);
    exit('403 Forbidden');
}

if ($cleanPath === '/' || $cleanPath === '' || $cleanPath === '/api/router.php') {
    $target = '/index.php';
} elseif (is_dir($root . $cleanPath) && is_file($root . rtrim($cleanPath, '/') . '/index.php')) {
    $target = rtrim($cleanPath, '/') . '/index.php';
} else {
    $target = $cleanPath;
}

$fullPath = realpath($root . $target);
if ($fullPath === false || !str_starts_with($fullPath, realpath($root) ?: $root) || !is_file($fullPath) || pathinfo($fullPath, PATHINFO_EXTENSION) !== 'php') {
    http_response_code(404);
    $target = '/index.php';
    $fullPath = $root . '/index.php';
}

$_SERVER['SCRIPT_NAME'] = $target;
$_SERVER['PHP_SELF'] = $target;

require $fullPath;
