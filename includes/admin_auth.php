<?php
/**
 * Administrator session helpers.
 *
 * Administrators are ordinary user accounts with the `admin` role. They sign in
 * through the same login.php + email OTP flow as buyers and sellers, so this
 * file validates the normal user session against users.role before any
 * monitoring data is shown.
 */

require_once __DIR__ . '/session_security.php';
require_once __DIR__ . '/activity_log.php';

function admin_is_logged_in()
{
    return !empty($_SESSION['user_id'])
        && (string) ($_SESSION['role'] ?? '') === 'admin';
}

function admin_display_name()
{
    $name = trim(
        (string) ($_SESSION['first_name'] ?? '') . ' '
        . (string) ($_SESSION['last_name'] ?? '')
    );

    if ($name !== '') {
        return $name;
    }

    $username = trim((string) ($_SESSION['username'] ?? ''));

    return $username !== '' ? $username : 'Administrator';
}

/**
 * Return the signed-in administrator, but only when the database still says the
 * account has the admin role. The session role is refreshed from the database so
 * a stale or downgraded session can never keep dashboard access.
 */
function admin_fetch_current(PDO $conn)
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    try {
        $stmt = $conn->prepare(
            'SELECT id_number, username, first_name, last_name, account_type, role
             FROM users
             WHERE id_number = ?
             LIMIT 1'
        );
        $stmt->execute([(string) $_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        // Keep the shared user session in sync with the database role.
        $_SESSION['role'] = (string) ($user['role'] ?? 'user');
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['first_name'] = (string) ($user['first_name'] ?? '');
        $_SESSION['last_name'] = (string) ($user['last_name'] ?? '');
        $_SESSION['account_type'] = (string) ($user['account_type'] ?? 'user');

        return $_SESSION['role'] === 'admin' ? $user : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Validate the administrator session and, when $touch is true, extend its idle
 * timer.
 *
 * The JSON auto-refresh calls this with $touch = false so background polling
 * cannot keep an unattended session alive forever.
 *
 * @return array{ok: bool, reason: string, expired: bool}
 */
function admin_session_status(PDO $conn, $touch = true)
{
    if (empty($_SESSION['user_id'])) {
        return ['ok' => false, 'reason' => 'no_admin_session', 'expired' => false];
    }

    $last_activity = (int) ($_SESSION['last_activity'] ?? 0);

    if ($last_activity > 0 && time() - $last_activity >= session_security_idle_seconds()) {
        return ['ok' => false, 'reason' => 'session_expired', 'expired' => true];
    }

    if (!admin_fetch_current($conn)) {
        return ['ok' => false, 'reason' => 'role_not_authorized', 'expired' => false];
    }

    if ($touch) {
        $_SESSION['last_activity'] = time();
    }

    return ['ok' => true, 'reason' => '', 'expired' => false];
}

/**
 * Clear the authenticated identity without destroying unrelated session data.
 */
function admin_logout_session()
{
    unset(
        $_SESSION['user_id'],
        $_SESSION['username'],
        $_SESSION['first_name'],
        $_SESSION['last_name'],
        $_SESSION['account_type'],
        $_SESSION['role'],
        $_SESSION['last_activity'],
        // Legacy keys from the retired separate admin portal.
        $_SESSION['admin_logged_in'],
        $_SESSION['admin_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_display_name'],
        $_SESSION['admin_role'],
        $_SESSION['admin_last_activity'],
        $_SESSION['admin_csrf_token'],
        $_SESSION['admin_login_failures'],
        $_SESSION['admin_locked_until']
    );
}

/**
 * Log a denied dashboard request without revealing whether an admin account
 * exists. Buyer/seller identity is recorded when present.
 */
function admin_log_access_denied(PDO $conn, $reason)
{
    $identity = activity_log_current_identity();
    $username = $identity['username'];

    activity_log(
        $conn,
        'ADMIN_ACCESS_DENIED',
        [
            'reason' => (string) $reason,
            'requested_path' => (string) ($_SERVER['REQUEST_URI'] ?? 'admin_dashboard.php'),
            'session_user_id' => $identity['user_id'],
            'session_username' => $identity['username'],
            'session_account_type' => $identity['account_type'],
            'session_role' => $identity['role'],
        ],
        $identity['user_id'],
        $username
    );
}

/**
 * Redirect helper for pages that should not render an access-denied view.
 * The monitoring dashboard uses admin_session_status() directly instead.
 */
function admin_require_login(PDO $conn = null)
{
    if ($conn instanceof PDO) {
        $status = admin_session_status($conn, true);

        if (!$status['ok']) {
            $location = 'login.php';

            if ($status['expired']) {
                $location .= '?error=' . urlencode('Your session expired due to inactivity. Please log in again.');
            }

            header('Location: ' . $location);
            exit();
        }

        return;
    }

    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit();
    }

    $_SESSION['last_activity'] = time();
}
