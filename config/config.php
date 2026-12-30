<?php
declare(strict_types=1);

/**
 * Savourly — Central Configuration & .env Loader
 */
function load_env(string $path): void
{
    if (!is_readable($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

load_env(dirname(__DIR__) . '/.env');

define('SITE_NAME', 'Savourly');
define('BRAND_COLOR', '#B91422');
define('RECIPES_API_URL', 'https://pakistani.recipes/api/recipes.json');
define('AI_API_KEY', getenv('AI_API_KEY') ?: '');
define('AI_API_ENDPOINT', getenv('AI_API_ENDPOINT') ?: '');
define('IS_HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'));

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => IS_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
