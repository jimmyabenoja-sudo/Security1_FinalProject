<?php
/**
 * Copy this file to config/recaptcha.local.php and fill in your own
 * Google reCAPTCHA v2 keys.
 *
 * config/recaptcha.local.php is ignored by Git. Never commit the secret key.
 *
 * Create keys at:
 * https://www.google.com/recaptcha/admin/create
 * Choose reCAPTCHA v2 -> "I'm not a robot" checkbox.
 */
return [
    'site_key' => 'your-recaptcha-site-key',
    'secret_key' => 'your-recaptcha-secret-key',
];
