<?php
/**
 * Append-only activity logging.
 *
 * This helper ONLY inserts rows into activity_logs. The admin dashboard and every
 * monitoring feature must never UPDATE or DELETE activity_logs. The table is the
 * audit trail: rows are only ever added.
 */

function activity_log(
    PDO $conn,
    $action,
    array $details = [],
    $user_id = null,
    $username = null,
    $ip_address = null,
    $user_agent = null
) {
    try {
        $action = trim((string) $action);

        if ($action === '') {
            return false;
        }

        $json = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            $json = '{}';
        }

        if ($ip_address === null) {
            $ip_address = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        }

        if ($user_agent === null) {
            $user_agent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        }

        $stmt = $conn->prepare(
            'INSERT INTO activity_logs
                (user_id, username, action, details, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $user_id !== null && $user_id !== '' ? substr((string) $user_id, 0, 20) : null,
            $username !== null && $username !== '' ? substr((string) $username, 0, 50) : null,
            substr($action, 0, 64),
            $json,
            $ip_address !== '' ? substr((string) $ip_address, 0, 45) : null,
            $user_agent !== '' ? substr((string) $user_agent, 0, 512) : null,
        ]);

        return true;
    } catch (Throwable $e) {
        error_log('Could not write activity log entry ' . $action . ': ' . $e->getMessage());

        return false;
    }
}

/**
 * Identity from the current browser session, if any.
 *
 * Administrators use the same user session as buyers and sellers, so the role
 * is included for audit callers that need to distinguish an admin request.
 */
function activity_log_current_identity()
{
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'account_type' => $_SESSION['account_type'] ?? null,
        'role' => $_SESSION['role'] ?? null,
    ];
}
