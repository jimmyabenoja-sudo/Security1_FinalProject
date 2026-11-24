<?php
require_once 'config/db.php';
require_once 'includes/captcha.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$code = captcha_refresh();

echo json_encode([
    'ok' => true,
    'html' => captcha_letters_html($code),
]);
