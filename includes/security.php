<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

/**
 * Security Helpers:
 * - Hardened sessions (HttpOnly, SameSite=Lax, Secure on HTTPS)
 * - CSRF tokens for every form and AJAX POST
 * - XSS escaping helper e()
 * - Brute-force login attempt limiter
 * - Server-side role & premium plan guards
 */

class SavourlyDbSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        try {
            $stmt = $this->pdo->prepare('SELECT data FROM sessions WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetchColumn();
            return is_string($row) ? $row : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO sessions (id, data, last_activity) VALUES (:id, :data, :ts)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)'
            );
            return $stmt->execute([':id' => $id, ':data' => $data, ':ts' => time()]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE last_activity < :cutoff');
            $stmt->execute([':cutoff' => time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return false;
        }
    }
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
    $isPublicGuestGet = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && empty($_COOKIE['SAVOURLY_SESS'])
        && empty($_GET['lang'])
        && ($scriptPath === '/index.php' || $scriptPath === '' || str_ends_with($scriptPath, '/index.php'))
        && !str_contains($scriptPath, '/admin/')
        && !str_contains($scriptPath, '/user/');

    // On Vercel public guest GET (/), skip session_start() so Edge CDN caches HTML cleanly
    if ($isPublicGuestGet && (getenv('VERCEL') !== false || env_val('VERCEL', '') !== '')) {
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        return;
    }

    $useDbSessions = strtolower(env_val('SESSION_DRIVER', '')) === 'db'
        || getenv('VERCEL') !== false
        || env_val('VERCEL', '') !== '';

    if ($useDbSessions) {
        $pdo = db();
        if ($pdo) {
            session_set_save_handler(new SavourlyDbSessionHandler($pdo), true);
        }
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_cache_limiter('');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('SAVOURLY_SESS');
    session_start();
}

start_secure_session();

/**
 * Escape any output safely for HTML context (prevents XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or fetch current session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function public_stateless_csrf(): string
{
    $secret = env_val('DB_PASS', 'savourly') . '|' . env_val('APP_NAME', 'Savourly');
    return hash_hmac('sha256', 'public_form_' . date('Y-m-d'), $secret);
}

function csrf_field(): string
{
    $tok = (getenv('VERCEL') !== false && empty($_COOKIE['SAVOURLY_SESS']))
        ? public_stateless_csrf()
        : csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($tok) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $candidate = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($candidate) || $candidate === '') {
        return false;
    }
    if (hash_equals(csrf_token(), $candidate)) {
        return true;
    }
    if (getenv('VERCEL') !== false && hash_equals(public_stateless_csrf(), $candidate)) {
        return true;
    }
    return false;
}

/**
 * Authentication & Role helpers
 */
function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function refresh_current_user(): void
{
    $user = current_user();
    $pdo = db();
    if (!$user || !$pdo || empty($user['id'])) {
        return;
    }
    try {
        $stmt = $pdo->prepare('SELECT id, full_name, email, role, plan, status, preferred_lang, bio, phone, plan_expires_at, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int)$user['id']]);
        $fresh = $stmt->fetch();
        if (!$fresh || $fresh['status'] === 'suspended') {
            logout_session();
            return;
        }
        $_SESSION['user'] = $fresh;
    } catch (Throwable $e) {
        error_log('[Savourly Auth] refresh failed: ' . $e->getMessage());
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && strtolower(trim((string)($user['role'] ?? 'user'))) === 'admin';
}

function is_premium(): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    return ($user['plan'] ?? 'free') === 'premium' || ($user['role'] ?? 'user') === 'admin';
}

function login_user(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$userRow['id'],
        'full_name' => (string)$userRow['full_name'],
        'email' => (string)$userRow['email'],
        'role' => (string)$userRow['role'],
        'plan' => (string)$userRow['plan'],
        'status' => (string)($userRow['status'] ?? 'active'),
        'preferred_lang' => (string)($userRow['preferred_lang'] ?? 'en'),
        'bio' => (string)($userRow['bio'] ?? ''),
        'phone' => (string)($userRow['phone'] ?? ''),
        'plan_expires_at' => $userRow['plan_expires_at'] ?? null,
        'created_at' => $userRow['created_at'] ?? date('Y-m-d H:i:s'),
    ];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . url('auth/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
        exit;
    }
}

function require_admin(): void
{
    if (!is_logged_in()) {
        header('Location: ' . url('auth/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
        exit;
    }
    refresh_current_user();
    if (!is_admin()) {
        http_response_code(403);
        header('Location: ' . url('user/dashboard.php?error=forbidden'));
        exit;
    }
}

/**
 * Brute-force login rate limit (max 5 failed attempts per 15 minutes per IP/email).
 */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function is_login_rate_limited(string $email): bool
{
    $pdo = db();
    $ip = client_ip();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM login_attempts
                 WHERE (ip_address = :ip OR email = :email)
                 AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)'
            );
            $stmt->execute([':ip' => $ip, ':email' => strtolower(trim($email))]);
            return (int)$stmt->fetchColumn() >= 5;
        } catch (Throwable $e) {
            error_log('[Savourly RateLimit] ' . $e->getMessage());
        }
    }

    $attempts = $_SESSION['login_attempts_local'] ?? [];
    $cutoff = time() - 900;
    $recent = array_filter($attempts, static fn($t) => (int)$t >= $cutoff);
    $_SESSION['login_attempts_local'] = array_values($recent);
    return count($recent) >= 5;
}

function record_failed_login(string $email): void
{
    $pdo = db();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip)');
            $stmt->execute([':email' => strtolower(trim($email)), ':ip' => client_ip()]);
        } catch (Throwable $e) {
            error_log('[Savourly RateLimit] record failed: ' . $e->getMessage());
        }
    }
    $_SESSION['login_attempts_local'][] = time();
}

function clear_login_attempts(string $email): void
{
    $pdo = db();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip OR email = :email');
            $stmt->execute([':ip' => client_ip(), ':email' => strtolower(trim($email))]);
        } catch (Throwable $e) {
            error_log('[Savourly RateLimit] clear failed: ' . $e->getMessage());
        }
    }
    unset($_SESSION['login_attempts_local']);
}

/**
 * Simple session-based rate limiter for Chatbot API (e.g., 25 requests / 5 minutes).
 */
function check_chatbot_rate_limit(int $maxRequests = 25, int $windowSeconds = 300): bool
{
    $now = time();
    $hits = $_SESSION['chatbot_rate_hits'] ?? [];
    $hits = array_values(array_filter($hits, static fn($t) => ($now - (int)$t) < $windowSeconds));
    if (count($hits) >= $maxRequests) {
        $_SESSION['chatbot_rate_hits'] = $hits;
        return false;
    }
    $hits[] = $now;
    $_SESSION['chatbot_rate_hits'] = $hits;
    return true;
}

/**
 * Flash message helpers
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
