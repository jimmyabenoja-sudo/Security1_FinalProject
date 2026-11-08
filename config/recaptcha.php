<?php
/**
 * Google reCAPTCHA v2 settings.
 *
 * The defaults below are Google's public test keys. They are safe for local
 * development but MUST be replaced with your own keys before deployment.
 *
 * The secret key is used only by the server. Never expose it in JavaScript.
 *
 * For real keys, copy config/recaptcha.local.example.php to
 * config/recaptcha.local.php and fill it in. The local file is ignored by Git.
 */
$config = [
    'site_key' => '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
    'secret_key' => '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe',
    'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
    'timeout' => 10,
];

$local_file = __DIR__ . '/recaptcha.local.php';
if (is_file($local_file)) {
    $local = require $local_file;

    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

$config['timeout'] = (int) $config['timeout'];

return $config;
