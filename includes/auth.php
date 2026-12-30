<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: /login.html');
        exit;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? 'user') !== 'admin') {
        http_response_code(403);
        header('Location: /user/dashboard.html');
        exit;
    }
    return $user;
}

function is_premium_user(?array $user): bool
{
    if (!$user) {
        return false;
    }
    return ($user['plan'] ?? 'free') === 'premium' || ($user['role'] ?? 'user') === 'admin';
}

function is_login_rate_limited(PDO $pdo, string $ip): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip_address = :ip AND attempted_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmt->execute([':ip' => $ip]);
    return ((int) $stmt->fetchColumn()) >= 5;
}
