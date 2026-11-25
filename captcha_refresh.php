<?php
require_once 'config/db.php';
require_once 'includes/captcha.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

captcha_refresh();
$nonce = time() . '-' . random_int(1000, 9999);

echo json_encode([
    'ok' => true,
    'image_url' => 'captcha_image.php?t=' . rawurlencode($nonce),
]);
