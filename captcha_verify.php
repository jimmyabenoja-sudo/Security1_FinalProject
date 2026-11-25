<?php
require_once 'config/db.php';
require_once 'includes/captcha.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'message' => 'Please submit the CAPTCHA using the form.',
        'reset' => false,
    ]);
    exit();
}

$result = captcha_verify($_POST['captcha_code'] ?? '', false);

echo json_encode([
    'ok' => $result['ok'],
    'message' => $result['ok'] ? 'CAPTCHA is correct.' : $result['error'],
    'reset' => !empty($result['reset']),
]);
