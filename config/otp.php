<?php
/**
 * One-time password (OTP) settings.
 *
 * Change expiry_minutes to the number of minutes your OTP should remain valid.
 * The other values implement the required resend cooldown and limits.
 */
return [
    'expiry_minutes' => 10,
    'max_attempts' => 3,
    'resend_cooldown_seconds' => 60,
    'resend_limit' => 3,
    'resend_window_minutes' => 15,
];
