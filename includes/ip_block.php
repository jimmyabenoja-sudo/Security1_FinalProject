<?php
/**
 * IP block enforcement for security_monitor.php.
 *
 * The dashboard is read-only. This helper is used by the request bootstrap to
 * deny requests from IP addresses that the monitoring script has blocked.
 */

function security_ip_is_blocked(PDO $conn, $ip_address)
{
    $ip_address = trim((string) $ip_address);

    if ($ip_address === '') {
        return false;
    }

    try {
        $stmt = $conn->prepare(
            'SELECT id
             FROM blocked_ips
             WHERE ip_address = ?
               AND (blocked_until IS NULL OR blocked_until > NOW())
             LIMIT 1'
        );
        $stmt->execute([$ip_address]);

        return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        // A missing or unavailable monitoring table must not take the site down.
        return false;
    }
}

function security_enforce_ip_block(PDO $conn)
{
    $ip_address = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

    if ($ip_address === '') {
        return;
    }

    $config = session_security_config();

    if (empty($config['enforce_ip_blocks'])) {
        return;
    }

    if (!security_ip_is_blocked($conn, $ip_address)) {
        return;
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    echo 'Access denied.';
    exit();
}
