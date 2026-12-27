<?php

declare(strict_types=1);

function is_logged_in(): bool
{
    return !empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function require_auth(): void
{
    if (!is_logged_in()) {
        redirect_to(app_url('login.php'));
    }
}

/**
 * @return array{ok: bool, error: string}
 */
function attempt_login(string $username, string $password): array
{
    $now = time();
    $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
    if ($lockedUntil > $now) {
        $remaining = max(1, (int) ceil(($lockedUntil - $now) / 60));
        return [
            'ok' => false,
            'error' => "Too many failed attempts. Please wait {$remaining} minute(s) and try again.",
        ];
    }

    $expectedUser = env_get('BLOG_ADMIN_USERNAME', 'admin');
    $expectedHash = env_get('BLOG_ADMIN_PASSWORD_HASH', '');

    if ($expectedHash === '') {
        return [
            'ok' => false,
            'error' => 'Admin password hash is not configured in .env.',
        ];
    }

    $userMatches = hash_equals($expectedUser, $username);
    $passMatches = password_verify($password, $expectedHash);

    if ($userMatches && $passMatches) {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        $_SESSION['admin_user'] = $expectedUser;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

        return ['ok' => true, 'error' => ''];
    }

    $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_locked_until'] = $now + 300;
        $_SESSION['login_attempts'] = 0;
    }

    usleep(300000);
    return ['ok' => false, 'error' => 'Invalid credentials. Please try again.'];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    session_destroy();
}
