<?php
/**
 * Security alert emails.
 *
 * These emails warn the real account owner about lockouts and password changes.
 * They never contain an attempted password or the real password, and callers
 * must not expose the alert result to the person making the request.
 */

require_once __DIR__ . '/mailer.php';

function security_alert_now_philippine()
{
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));

    return $now->format('F j, Y \a\t g:i A') . ' (PHT)';
}

function security_alert_ip_address()
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

    return $ip !== '' ? substr($ip, 0, 45) : 'Unknown';
}

function security_alert_user_agent()
{
    $agent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

    if ($agent === '') {
        return 'Unknown';
    }

    return substr($agent, 0, 500);
}

function security_alert_base_url()
{
    $configured = getenv('APP_URL');

    if (is_string($configured) && trim($configured) !== '') {
        return rtrim(trim($configured), '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));

    if ($host === '') {
        $server_name = trim((string) ($_SERVER['SERVER_NAME'] ?? ''));
        $server_port = trim((string) ($_SERVER['SERVER_PORT'] ?? ''));

        if ($server_name !== '') {
            $host = $server_name;

            if ($server_port !== '' && !in_array($server_port, ['80', '443'], true)) {
                $host .= ':' . $server_port;
            }
        }
    }

    if ($host === '') {
        $host = '127.0.0.1:8000';
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $directory = $script !== '' ? rtrim(str_replace('\\', '/', dirname($script)), '/') : '';

    if ($directory === '.' || $directory === '/') {
        $directory = '';
    }

    return $scheme . '://' . $host . $directory;
}

function security_alert_user_name(array $user)
{
    $name = trim(
        (string) ($user['first_name'] ?? '') . ' ' .
        (string) ($user['middle_name'] ?? '') . ' ' .
        (string) ($user['last_name'] ?? '')
    );

    $name = preg_replace('/\s+/', ' ', $name);

    if ($name !== '') {
        return $name;
    }

    $username = trim((string) ($user['username'] ?? ''));

    return $username !== '' ? $username : 'there';
}

function security_alert_failed_attempt_count(PDO $conn, $username)
{
    try {
        $stmt = $conn->prepare(
            'SELECT consecutive_failures
             FROM login_attempts
             WHERE username = ?
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([(string) $username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? max(0, (int) $row['consecutive_failures']) : 0;
    } catch (Throwable $e) {
        error_log('Could not read failed-attempt count for alert: ' . $e->getMessage());

        return 0;
    }
}

/**
 * Write an alert result to the activity log.
 */
function security_alert_log_activity(PDO $conn, $user_id, $username, $action, array $details)
{
    try {
        $json = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            $json = '{}';
        }

        $stmt = $conn->prepare(
            'INSERT INTO activity_logs
                (user_id, username, action, details, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $user_id !== null && $user_id !== '' ? (string) $user_id : null,
            $username !== null && $username !== '' ? (string) $username : null,
            (string) $action,
            $json,
            security_alert_ip_address(),
            security_alert_user_agent(),
        ]);
    } catch (Throwable $e) {
        error_log('Could not write activity log entry ' . $action . ': ' . $e->getMessage());
    }
}

/**
 * Build the shared security-alert email body.
 */
function security_alert_build_email($heading, $intro, array $rows, $reset_url)
{
    $safe_heading = htmlspecialchars((string) $heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_intro = htmlspecialchars((string) $intro, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safe_reset_url = htmlspecialchars((string) $reset_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $row_html = '';
    foreach ($rows as $label => $value) {
        $row_html .= '<tr>'
            . '<td style="padding:10px 12px; border-bottom:1px solid #e2e8f0; font-size:14px; font-weight:700; color:#334155; width:42%; vertical-align:top;">'
            . htmlspecialchars((string) $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td>'
            . '<td style="padding:10px 12px; border-bottom:1px solid #e2e8f0; font-size:14px; line-height:1.55; color:#0f172a; vertical-align:top;">'
            . htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</td>'
            . '</tr>';
    }

    $html = '<!DOCTYPE html>
<html lang="en">
<body style="margin:0; padding:0; background:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#0f172a;">
    <div style="max-width:560px; margin:0 auto; padding:28px 16px;">
        <div style="background:#0f172a; color:#ffffff; padding:18px 24px; border-radius:14px 14px 0 0;">
            <div style="font-size:20px; font-weight:800; letter-spacing:.2px;">Real<span style="color:#fbbf24;">Estate</span></div>
        </div>
        <div style="background:#ffffff; padding:26px 24px 28px; border-radius:0 0 14px 14px; border:1px solid #e2e8f0; border-top:0;">
            <h1 style="margin:0 0 12px; font-size:22px; line-height:1.3; color:#0f172a;">' . $safe_heading . '</h1>
            <p style="margin:0 0 16px; font-size:15px; line-height:1.6;">' . $safe_intro . '</p>
            <table style="width:100%; border-collapse:collapse; margin:0 0 20px; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">'
                . $row_html .
            '</table>
            <p style="margin:0 0 14px; font-size:15px; line-height:1.6;"><strong>If this was not you, reset your password now:</strong> <a href="' . $safe_reset_url . '" style="color:#1d4ed8; font-weight:700;">Forgot Password</a>.</p>
            <p style="margin:0 0 14px; font-size:14px; line-height:1.6;">If this was you, you can ignore this email.</p>
            <p style="margin:0; padding-top:14px; border-top:1px solid #e2e8f0; font-size:12px; line-height:1.6; color:#64748b;">For your security, this email never includes your password or the password that was attempted.</p>
        </div>
    </div>
</body>
</html>';

    $plain = "RealEstate\n\n"
        . $heading . "\n\n"
        . $intro . "\n\n";

    foreach ($rows as $label => $value) {
        $plain .= $label . ': ' . $value . "\n";
    }

    $plain .= "\nIf this was not you, reset your password now:\n"
        . "Forgot Password: " . $reset_url . "\n\n"
        . "If this was you, you can ignore this email.\n\n"
        . "For your security, this email never includes your password or the password that was attempted.\n";

    return [
        'html' => $html,
        'plain' => $plain,
    ];
}

function security_alert_send_email($to_email, $to_name, $subject, $heading, $intro, array $rows, $reset_url)
{
    $body = security_alert_build_email($heading, $intro, $rows, $reset_url);

    return send_app_email(
        $to_email,
        $to_name,
        $subject,
        $body['html'],
        $body['plain'],
        'We could not send the security alert email.'
    );
}

/**
 * Send the lockout alert at most once per tier in a failure streak.
 *
 * Returns ['ok' => bool, 'error' => string].
 */
function security_alert_send_lockout(PDO $conn, array $user, $tier, $failures)
{
    $tier = max(1, min(3, (int) $tier));
    $failures = max(0, (int) $failures);
    $recipient = (string) ($user['email'] ?? '');
    $name = security_alert_user_name($user);
    $occurred = security_alert_now_philippine();
    $ip = security_alert_ip_address();
    $agent = security_alert_user_agent();
    $reset_url = security_alert_base_url() . '/forgot_password.php';

    $sent = security_alert_send_email(
        $recipient,
        $name,
        'Failed sign-in attempts on your account',
        'Failed sign-in attempts on your account',
        'We detected repeated failed sign-in attempts on your RealEstate account.',
        [
            'Failed sign-in attempts' => (string) $failures,
            'Date and time' => $occurred,
            'IP address' => $ip,
            'Browser or device' => $agent,
        ],
        $reset_url
    );

    $details = [
        'alert' => 'failed_sign_in_attempts',
        'tier' => $tier,
        'failed_attempts' => $failures,
        'occurred_at_ph' => $occurred,
        'ip_address' => $ip,
        'user_agent' => $agent,
        'recipient' => $recipient,
    ];

    if ($sent['ok']) {
        security_alert_log_activity(
            $conn,
            $user['id_number'] ?? null,
            $user['username'] ?? null,
            'ALERT_EMAIL_SENT',
            $details
        );
    } else {
        security_alert_log_activity(
            $conn,
            $user['id_number'] ?? null,
            $user['username'] ?? null,
            'ALERT_EMAIL_FAILED',
            $details
        );
    }

    return $sent;
}

/**
 * Send the password-changed alert.
 *
 * Returns ['ok' => bool, 'error' => string].
 */
function security_alert_send_password_changed(PDO $conn, array $user, $context = '')
{
    $recipient = (string) ($user['email'] ?? '');
    $name = security_alert_user_name($user);
    $occurred = security_alert_now_philippine();
    $ip = security_alert_ip_address();
    $agent = security_alert_user_agent();
    $reset_url = security_alert_base_url() . '/forgot_password.php';
    $failures = security_alert_failed_attempt_count($conn, $user['username'] ?? '');

    $intro = 'The password for your RealEstate account was changed successfully';

    if (trim((string) $context) !== '') {
        $intro .= ' ' . trim((string) $context);
    }

    $intro .= '.';

    $sent = security_alert_send_email(
        $recipient,
        $name,
        'Your password was changed',
        'Your password was changed',
        $intro,
        [
            'Failed sign-in attempts' => (string) $failures,
            'Date and time' => $occurred,
            'IP address' => $ip,
            'Browser or device' => $agent,
        ],
        $reset_url
    );

    $details = [
        'alert' => 'password_changed',
        'failed_attempts' => $failures,
        'occurred_at_ph' => $occurred,
        'ip_address' => $ip,
        'user_agent' => $agent,
        'recipient' => $recipient,
    ];

    if ($sent['ok']) {
        security_alert_log_activity(
            $conn,
            $user['id_number'] ?? null,
            $user['username'] ?? null,
            'ALERT_EMAIL_SENT',
            $details
        );
    } else {
        security_alert_log_activity(
            $conn,
            $user['id_number'] ?? null,
            $user['username'] ?? null,
            'ALERT_EMAIL_FAILED',
            $details
        );
    }

    return $sent;
}
