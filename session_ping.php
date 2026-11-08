<?php
define('SESSION_SECURITY_NO_ENFORCE', true);

require_once 'config/db.php';

session_security_no_cache_headers();
header('Content-Type: application/json; charset=utf-8');

$status = session_security_status();
$login_url = 'login.php?error=' . urlencode('Your session expired due to inactivity. Please log in again.');

if (!$status['authenticated']) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'authenticated' => false,
        'expired' => true,
        'login' => $login_url,
    ]);
    exit();
}

if ($status['expired']) {
    session_security_destroy();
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
