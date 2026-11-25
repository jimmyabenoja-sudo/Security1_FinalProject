<?php
require_once 'config/db.php';
require_once 'includes/captcha.php';
require_once 'includes/captcha_font.php';

$code = captcha_ensure_code();

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

echo captcha_render_svg($code);
