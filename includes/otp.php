<?php
/**
 * One-time password (OTP) service.
 *
 * OTPs are generated with random_int(), stored as password hashes, and are
 * single-use. Every OTP has a purpose, an expiry time and an attempt counter.
 */

function otp_config()
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/../config/otp.php';
    }

    return $config;
}

function otp_utc_now()
{
    return new DateTimeImmutable('now', new DateTimeZone('UTC'));
}

function otp_parse_utc($value)
{
    return new DateTimeImmutable((string) $value, new DateTimeZone('UTC'));
}

function otp_generate_code()
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function otp_hash_code($code)
{
    return password_hash($code, PASSWORD_DEFAULT);
}

function otp_format_expiry(DateTimeImmutable $expires_at)
{
    return $expires_at
        ->setTimezone(new DateTimeZone('Asia/Manila'))
        ->format('F j, Y \a\t g:i A') . ' (Asia/Manila)';
}

function otp_mask_email($email)
{
    $email = (string) $email;
    $at = strpos($email, '@');

    if ($at === false || $at < 1) {
        return $email;
    }

    $local = substr($email, 0, $at);
    $domain = substr($email, $at);
    $visible = substr($local, 0, 1);

    return $visible . str_repeat('*', max(2, strlen($local) - 1)) . $domain;
}

function otp_purpose_text($purpose)
{
    $texts = [
        'register' => [
            'title' => 'Verify your account',
            'subtitle' => 'Enter the 6-digit code we emailed you to activate your RealEstate account.',
            'email_subject' => 'Verify your account',
            'email_heading' => 'Verify your RealEstate account',
            'email_intro' => 'Use the code below to verify your email address and activate your account.',
        ],
        'login' => [
            'title' => 'Two-step verification',
            'subtitle' => 'Enter the 6-digit log-in code we emailed you to finish signing in.',
            'email_subject' => 'Your log-in code',
            'email_heading' => 'Your RealEstate log-in code',
            'email_intro' => 'Use the code below to finish signing in to your RealEstate account.',
        ],
        'reset' => [
            'title' => 'Password reset verification',
            'subtitle' => 'Enter the 6-digit password reset code we emailed you to continue.',
            'email_subject' => 'Password reset code',
            'email_heading' => 'Your RealEstate password reset code',
            'email_intro' => 'Use the code below to continue resetting your RealEstate password.',
        ],
    ];

    return $texts[$purpose] ?? $texts['register'];
}

/**
 * Create and store a fresh OTP, cancelling any previous active OTP.
 *
 * Returns ok=false without changing anything when the 60-second cooldown or
 * the three-resends-per-15-minutes limit is still active.
 */
function otp_issue(PDO $conn, $user_id, $purpose)
{
    $config = otp_config();
    $now = otp_utc_now();
    $window_start = $now
        ->modify('-' . (int) $config['resend_window_minutes'] . ' minutes')
        ->format('Y-m-d H:i:s');

    $stmt = $conn->prepare(
        'SELECT COUNT(*) AS send_count, MIN(created_at) AS oldest_send, MAX(created_at) AS latest_send
         FROM otp_codes
         WHERE user_id = ? AND purpose = ? AND created_at >= ?'
    );
    $stmt->execute([$user_id, $purpose, $window_start]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $send_count = (int) ($stats['send_count'] ?? 0);
    $max_sends = 1 + (int) $config['resend_limit'];

    if ($send_count >= $max_sends) {
        $oldest = otp_parse_utc($stats['oldest_send']);
        $retry_after = max(0, $oldest
            ->modify('+' . (int) $config['resend_window_minutes'] . ' minutes')
            ->getTimestamp() - $now->getTimestamp());

        return [
            'ok' => false,
            'reason' => 'limit',
            'retry_after' => $retry_after,
            'error' => 'You have reached the resend limit. Please try again in '
                . otp_countdown_text($retry_after) . '.',
        ];
    }

    if ($send_count > 0) {
        $latest = otp_parse_utc($stats['latest_send']);
        $retry_after = max(0, $latest
            ->modify('+' . (int) $config['resend_cooldown_seconds'] . ' seconds')
            ->getTimestamp() - $now->getTimestamp());

        if ($retry_after > 0) {
            return [
                'ok' => false,
                'reason' => 'cooldown',
                'retry_after' => $retry_after,
                'error' => 'Please wait ' . otp_countdown_text($retry_after)
                    . ' before requesting a new code.',
            ];
        }
    }

    $code = otp_generate_code();
    $expires_at = $now->modify('+' . (int) $config['expiry_minutes'] . ' minutes');
    $now_sql = $now->format('Y-m-d H:i:s');

    try {
        $conn->beginTransaction();

        // A new OTP always invalidates the previous one.
        $stmt = $conn->prepare(
            'UPDATE otp_codes
             SET cancelled_at = ?
             WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND cancelled_at IS NULL'
        );
        $stmt->execute([$now_sql, $user_id, $purpose]);

        $stmt = $conn->prepare(
            'INSERT INTO otp_codes (user_id, purpose, code_hash, expires_at, attempts, created_at)
             VALUES (?, ?, ?, ?, 0, ?)'
        );
        $stmt->execute([
            $user_id,
            $purpose,
            otp_hash_code($code),
            $expires_at->format('Y-m-d H:i:s'),
            $now_sql,
        ]);

        $otp_id = (int) $conn->lastInsertId();
        $conn->commit();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        return [
            'ok' => false,
            'reason' => 'database',
            'error' => 'We could not create a verification code. Please try again.',
        ];
    }

    // send_count is the number of codes sent before this one. The first send is
    // the initial code, so every send after that counts as a resend.
    $resends_left = max(0, (int) $config['resend_limit'] - $send_count);

    return [
        'ok' => true,
        'id' => $otp_id,
        'code' => $code,
        'expires_at' => $expires_at,
        'expires_sql' => $expires_at->format('Y-m-d H:i:s'),
        'expiry_minutes' => (int) $config['expiry_minutes'],
        'resends_left' => $resends_left,
        'cooldown_seconds' => (int) $config['resend_cooldown_seconds'],
    ];
}

/**
 * Current OTP state for the verification page.
 */
function otp_status(PDO $conn, $user_id, $purpose)
{
    $config = otp_config();
    $now = otp_utc_now();
    $window_start = $now
        ->modify('-' . (int) $config['resend_window_minutes'] . ' minutes')
        ->format('Y-m-d H:i:s');

    $stmt = $conn->prepare(
        'SELECT COUNT(*) AS send_count, MIN(created_at) AS oldest_send, MAX(created_at) AS latest_send
         FROM otp_codes
         WHERE user_id = ? AND purpose = ? AND created_at >= ?'
    );
    $stmt->execute([$user_id, $purpose, $window_start]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $send_count = (int) ($stats['send_count'] ?? 0);
    $resends_left = max(0, (int) $config['resend_limit'] - max(0, $send_count - 1));

    $cooldown_remaining = 0;
    if ($send_count > 0) {
        $latest = otp_parse_utc($stats['latest_send']);
        $cooldown_remaining = max(0, $latest
            ->modify('+' . (int) $config['resend_cooldown_seconds'] . ' seconds')
            ->getTimestamp() - $now->getTimestamp());
    }

    $limit_remaining = 0;
    if ($send_count >= 1 + (int) $config['resend_limit']) {
        $oldest = otp_parse_utc($stats['oldest_send']);
        $limit_remaining = max(0, $oldest
            ->modify('+' . (int) $config['resend_window_minutes'] . ' minutes')
            ->getTimestamp() - $now->getTimestamp());
    }

    $stmt = $conn->prepare(
        'SELECT id, created_at, expires_at, attempts, cancelled_at, used_at
         FROM otp_codes
         WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND cancelled_at IS NULL
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->execute([$user_id, $purpose]);
    $active = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $expired = false;
    if ($active) {
        $expires_at = otp_parse_utc($active['expires_at']);
        if ($expires_at <= $now) {
            $expired = true;
            $active = null;
        }
    }

    $stmt = $conn->prepare(
        'SELECT id, created_at, expires_at, attempts, cancelled_at, used_at
         FROM otp_codes
         WHERE user_id = ? AND purpose = ?
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->execute([$user_id, $purpose]);
    $last = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $last_cancelled_after_attempts = $last
        && $last['cancelled_at'] !== null
        && (int) $last['attempts'] >= (int) $config['max_attempts'];

    return [
        'active' => $active,
        'expired' => $expired,
        'last' => $last,
        'last_cancelled_after_attempts' => $last_cancelled_after_attempts,
        'attempts_left' => $active
            ? max(0, (int) $config['max_attempts'] - (int) $active['attempts'])
            : 0,
        'expires_at' => $active ? otp_parse_utc($active['expires_at']) : null,
        'send_count' => $send_count,
        'resends_left' => $resends_left,
        'cooldown_remaining' => $cooldown_remaining,
        'limit_remaining' => $limit_remaining,
        'can_resend' => $resends_left > 0 && $cooldown_remaining === 0 && $limit_remaining === 0,
    ];
}

/**
 * Verify a submitted OTP.
 *
 * A wrong code increments the attempt counter. The third wrong code cancels
 * the OTP, so even the correct code will fail afterwards.
 */
function otp_verify(PDO $conn, $user_id, $purpose, $code)
{
    $config = otp_config();
    $code = trim((string) $code);

    if (!preg_match('/^\d{6}$/', $code)) {
        return [
            'ok' => false,
            'error' => 'Please enter the 6-digit code from your email.',
        ];
    }

    $now = otp_utc_now();
    $now_sql = $now->format('Y-m-d H:i:s');

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare(
            'SELECT *
             FROM otp_codes
             WHERE user_id = ? AND purpose = ? AND used_at IS NULL AND cancelled_at IS NULL
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE'
        );
        $stmt->execute([$user_id, $purpose]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$row) {
            $conn->commit();

            return [
                'ok' => false,
                'error' => 'This code is invalid or has expired. Please request a new code.',
            ];
        }

        if (otp_parse_utc($row['expires_at']) <= $now) {
            $conn->prepare('UPDATE otp_codes SET cancelled_at = ? WHERE id = ?')
                ->execute([$now_sql, $row['id']]);
            $conn->commit();

            return [
                'ok' => false,
                'error' => 'This code has expired. Please request a new code.',
            ];
        }

        if ((int) $row['attempts'] >= (int) $config['max_attempts']) {
            $conn->prepare('UPDATE otp_codes SET cancelled_at = ? WHERE id = ?')
                ->execute([$now_sql, $row['id']]);
            $conn->commit();

            return [
                'ok' => false,
                'error' => 'This code has been canceled. Please request a new code.',
            ];
        }

        if (!password_verify($code, $row['code_hash'])) {
            $attempts = (int) $row['attempts'] + 1;
            $cancelled_at = $attempts >= (int) $config['max_attempts'] ? $now_sql : null;

            $conn->prepare('UPDATE otp_codes SET attempts = ?, cancelled_at = ? WHERE id = ?')
                ->execute([$attempts, $cancelled_at, $row['id']]);
            $conn->commit();

            if ($cancelled_at !== null) {
                return [
                    'ok' => false,
                    'cancelled' => true,
                    'attempts_left' => 0,
                    'error' => 'Too many incorrect attempts. This code has been canceled. Please request a new code.',
                ];
            }

            $attempts_left = (int) $config['max_attempts'] - $attempts;

            return [
                'ok' => false,
                'cancelled' => false,
                'attempts_left' => $attempts_left,
                'error' => 'Incorrect code. ' . $attempts_left . ' attempt(s) left.',
            ];
        }

        // Correct code: mark it used immediately so it cannot be replayed.
        $conn->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')
            ->execute([$now_sql, $row['id']]);
        $conn->commit();

        return [
            'ok' => true,
            'id' => (int) $row['id'],
        ];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        return [
            'ok' => false,
            'error' => 'We could not verify the code. Please try again.',
        ];
    }
}

function otp_cancel(PDO $conn, $otp_id)
{
    $stmt = $conn->prepare('UPDATE otp_codes SET cancelled_at = ? WHERE id = ? AND used_at IS NULL AND cancelled_at IS NULL');
    $stmt->execute([otp_utc_now()->format('Y-m-d H:i:s'), $otp_id]);
}

function otp_start_flow($user_id, $purpose, $email, array $extra = [])
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['otp_flow'] = array_merge([
        'user_id' => (string) $user_id,
        'purpose' => $purpose,
        'email' => (string) $email,
        'started_at' => time(),
        'flow_token' => bin2hex(random_bytes(16)),
    ], $extra);

    return $_SESSION['otp_flow'];
}

function otp_current_flow()
{
    if (!isset($_SESSION['otp_flow']) || !is_array($_SESSION['otp_flow'])) {
        return null;
    }

    $flow = $_SESSION['otp_flow'];
    $started_at = (int) ($flow['started_at'] ?? 0);

    if ($started_at <= 0 || time() - $started_at > 1800) {
        unset($_SESSION['otp_flow']);
        return null;
    }

    return $flow;
}

function otp_clear_flow()
{
    unset($_SESSION['otp_flow']);
    unset($_SESSION['otp_flash_error']);
    unset($_SESSION['otp_flash_success']);
}

function otp_flow_token_valid($token)
{
    $flow = otp_current_flow();

    return $flow
        && isset($flow['flow_token'])
        && is_string($token)
        && hash_equals($flow['flow_token'], $token);
}

function otp_countdown_text($seconds)
{
    $seconds = max(0, (int) $seconds);
    $minutes = intdiv($seconds, 60);
    $remaining = $seconds % 60;

    return sprintf('%d:%02d', $minutes, $remaining);
}
