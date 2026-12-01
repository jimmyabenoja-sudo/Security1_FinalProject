<?php
define('SESSION_SECURITY_NO_ENFORCE', true);

require_once 'config/db.php';

session_security_no_cache_headers();
header('Content-Type: application/json; charset=utf-8');

// A "stay" request is sent only when the person clicks "Stay signed in". It
// may renew the session slightly past the idle deadline so a click at the end
// of the countdown is not rejected because of client/server clock drift.
$action = isset($_POST['action']) ? (string) $_POST['action'] : '';
$grace = $action === 'stay' ? session_security_warning_seconds() : 0;

$status = session_security_status($grace);
$login_url = 'login.php?error=' . urlencode('Your session expired due to inactivity. Please log in again.');

if (!$status['authenticated'] || $status['expired']) {
    // Do not destroy the session here. The next real page request enforces the
    // strict timeout; leaving it intact lets a queued "stay" request renew it.
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'authenticated' => false,
        'expired' => true,
        'login' => $login_url,
    ]);
    exit();
}

echo json_encode([
    'ok' => true,
    'authenticated' => true,
    'expired' => false,
    'remaining' => (int) $status['remaining'],
    'idle' => (int) $status['idle'],
    'warning' => (int) $status['warning'],
]);
