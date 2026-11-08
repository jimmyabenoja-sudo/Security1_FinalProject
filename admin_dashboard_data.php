<?php
/**
 * JSON feed for the admin security dashboard.
 *
 * The dashboard polls this endpoint every 60 seconds. It deliberately does NOT
 * extend the admin idle timer: background polling must not keep an unattended
 * session alive. Callers without a current admin session get an empty 403.
 */

// Handle the idle check here rather than in config/db.php so polling with
// $touch = false cannot extend the session.
define('SESSION_SECURITY_NO_ENFORCE', true);

require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/admin_monitoring.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Load-bearing authorization check: no admin session, no JSON.
$status = admin_session_status($conn, false);

if (!$status['ok']) {
    http_response_code(403);
    exit();
}

$filters = [
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
    'event' => trim((string) ($_GET['event'] ?? '')),
    'username' => trim((string) ($_GET['username'] ?? '')),
    'ip' => trim((string) ($_GET['ip'] ?? '')),
];

try {
    $payload = admin_monitoring_payload($conn, $filters);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE
        | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Dashboard data is temporarily unavailable.']);
}

exit();
