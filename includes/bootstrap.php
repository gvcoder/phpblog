<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('BLOG_ENV_FILE', APP_ROOT . '/.env');

/**
 * Parse a .env file into an associative array without shell variable expansion.
 *
 * @return array<string, string>
 */
function load_env(string $path): array
{
    static $cache = [];
    if (isset($cache[$path])) {
        return $cache[$path];
    }

    $vars = [];
    if (!is_file($path) || !is_readable($path)) {
        $cache[$path] = $vars;
        return $vars;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        $cache[$path] = $vars;
        return $vars;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $vars[$key] = $value;
    }

    $cache[$path] = $vars;
    return $vars;
}

function env_get(string $key, string $default = ''): string
{
    $env = load_env(BLOG_ENV_FILE);
    if (array_key_exists($key, $env)) {
        return $env[$key];
    }

    $system = getenv($key);
    if ($system !== false) {
        return (string) $system;
    }

    return $default;
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? null) == 443) {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    return false;
}

function start_secure_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline'; " .
        "style-src 'self' 'unsafe-inline'; " .
        "img-src 'self' data: https:; " .
        "base-uri 'self'; " .
        "form-action 'self'; " .
        "frame-ancestors 'self'"
    );
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals((string) $_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!verify_csrf(is_string($token) ? $token : null)) {
        http_response_code(403);
        echo 'Invalid or expired security token. Please go back, refresh, and try again.';
        exit;
    }
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * @return array{type: string, message: string}|null
 */
function flash_get(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return [
        'type' => (string) ($flash['type'] ?? 'notice'),
        'message' => (string) ($flash['message'] ?? ''),
    ];
}

function blog_title(): string
{
    return env_get('BLOG_TITLE', 'Tech Notes');
}

function blog_subtitle(): string
{
    return env_get('BLOG_SUBTITLE', 'Thoughts on technology, software, and engineering.');
}

function pretty_urls_enabled(): bool
{
    return in_array(strtolower(env_get('APP_PRETTY_URLS', 'false')), ['1', 'true', 'yes', 'on'], true);
}

function base_path(): string
{
    $configured = trim(env_get('APP_BASE_PATH', ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    if (PHP_SAPI === 'cli') {
        return '';
    }

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = str_replace('\\', '/', dirname($scriptName));
    if ($dir === '/' || $dir === '.') {
        return '';
    }

    return rtrim($dir, '/');
}

function app_url(string $path = ''): string
{
    $base = base_path();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

function post_url(string $slug): string
{
    if (pretty_urls_enabled()) {
        return app_url('post/' . rawurlencode($slug));
    }
    return app_url('post.php?slug=' . urlencode($slug));
}

function tag_url(string $slug): string
{
    if (pretty_urls_enabled()) {
        return app_url('tag/' . rawurlencode($slug));
    }
    return app_url('index.php?tag=' . urlencode($slug));
}

function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    if ($slug === '') {
        return 'post-' . bin2hex(random_bytes(4));
    }
    return substr($slug, 0, 140);
}

function reading_time(string $content): int
{
    $plain = trim(strip_tags($content));
    if ($plain === '') {
        return 1;
    }
    $words = preg_split('/\s+/', $plain);
    $count = is_array($words) ? count($words) : 0;
    return max(1, (int) ceil($count / 200));
}

function format_date(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    return date('M j, Y', $ts);
}

function theme_init_script(): string
{
    return <<<'HTML'
<script>
(function () {
    try {
        var saved = localStorage.getItem('phpblog-theme');
        if (saved === 'dark' || saved === 'light') {
            document.documentElement.dataset.theme = saved;
        }
    } catch (e) {}
})();
</script>
HTML;
}

function redirect_to(string $url): never
{
    header('Location: ' . $url);
    exit;
}

start_secure_session();
send_security_headers();
