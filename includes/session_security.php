<?php
/**
 * Session hardening and idle-timeout helpers.
 */

function session_security_config()
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/../config/login_security.php';
    }

    return $config;
}

function session_security_idle_seconds()
{
    $config = session_security_config();

    // Prefer an explicit seconds value so short demo timeouts work; older
    // configurations that only set idle_timeout_minutes keep working.
    if (isset($config['idle_timeout_seconds'])) {
        return max(1, (int) $config['idle_timeout_seconds']);
    }

    $minutes = max(1, (int) ($config['idle_timeout_minutes'] ?? 10));

    return $minutes * 60;
}

function session_security_warning_seconds()
{
    $config = session_security_config();
    $idle = session_security_idle_seconds();
    $warning = max(0, (int) ($config['idle_warning_seconds'] ?? 60));

    return min($warning, max(0, $idle - 1));
}

function session_security_no_cache_headers()
{
    if (headers_sent()) {
        return;
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function session_security_destroy()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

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

/**
 * Return the current session state and refresh last_activity when valid.
 *
 * A small grace window lets an explicit "Stay signed in" request renew the
 * session even when the browser and server clocks drift by a second. Normal
 * page requests always use the strict timeout.
 *
 * @param int $grace Extra seconds allowed past the idle timeout.
 * @return array{authenticated: bool, expired: bool, remaining: int, idle: int, warning: int}
 */
function session_security_status($grace = 0)
{
    $idle = session_security_idle_seconds();
    $grace = max(0, (int) $grace);
    $warning = session_security_warning_seconds();

    if (!isset($_SESSION['user_id'])) {
        return [
            'authenticated' => false,
            'expired' => false,
            'remaining' => 0,
            'idle' => $idle,
            'warning' => $warning,
        ];
    }

    $now = time();

    if (!isset($_SESSION['last_activity']) || !is_numeric($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = $now;

        return [
            'authenticated' => true,
            'expired' => false,
            'remaining' => $idle,
            'idle' => $idle,
            'warning' => $warning,
        ];
    }

    $elapsed = max(0, $now - (int) $_SESSION['last_activity']);

    if ($elapsed >= $idle + $grace) {
        return [
            'authenticated' => true,
            'expired' => true,
            'remaining' => 0,
            'idle' => $idle,
            'warning' => $warning,
        ];
    }

    $_SESSION['last_activity'] = $now;

    return [
        'authenticated' => true,
        'expired' => false,
        'remaining' => max(0, $idle - $elapsed),
        'idle' => $idle,
        'warning' => $warning,
    ];
}

/**
 * Enforce the idle timeout before a page can render.
 */
function session_security_enforce()
{
    session_security_no_cache_headers();

    $status = session_security_status();

    if ($status['authenticated'] && $status['expired']) {
        session_security_destroy();
        header('Location: login.php?error=' . urlencode('Your session expired due to inactivity. Please log in again.'));
        exit();
    }
}
