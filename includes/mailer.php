<?php
/**
 * PHPMailer SMTP wrapper for OTP and security-alert emails.
 */

require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/otp.php';

use PHPMailer\PHPMailer\PHPMailer;

function mail_config()
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/../config/mail.php';
    }

    return $config;
}

/**
 * Send one HTML/plain-text email through the configured SMTP server.
 *
 * Returns ['ok' => bool, 'error' => string]. The error message is safe to show
 * to an authenticated user, but callers should normally decide whether to show
 * it rather than exposing SMTP details.
 */
function send_app_email(
    $to_email,
    $to_name,
    $subject,
    $html,
    $plain,
    $failure_message = 'We could not send the email. Please try again in a moment.'
) {
    $config = mail_config();
    $safe_name = trim((string) $to_name);

    if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok' => false,
            'error' => 'The account email address is invalid.',
        ];
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = (int) $config['port'];
        $mail->Timeout = (int) $config['timeout'];
        $mail->SMTPAuth = $config['username'] !== '';

        if ($mail->SMTPAuth) {
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
        }

        $encryption = strtolower((string) $config['encryption']);
        if ($encryption === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->SMTPAutoTLS = true;
        } elseif ($encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->CharSet = 'UTF-8';
        $mail->MessageDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))
            ->format('D, d M Y H:i:s O');
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($to_email, $safe_name !== '' ? $safe_name : $to_email);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $plain;
        $mail->send();

        return ['ok' => true];
    } catch (Throwable $e) {
        error_log('Email failed for ' . $to_email . ': ' . $e->getMessage());

        return [
            'ok' => false,
            'error' => $failure_message,
        ];
    }
}

/**
 * Send a single OTP email. Returns ['ok' => bool, 'error' => string].
 */
function send_otp_email($to_email, $to_name, $purpose, $code, DateTimeImmutable $expires_at)
{
    $purpose_text = otp_purpose_text($purpose);
    $expiry_text = otp_format_expiry($expires_at);
    $safe_name = trim((string) $to_name);
    $greeting_name = $safe_name !== '' ? $safe_name : 'there';

    if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok' => false,
            'error' => 'The account email address is invalid.',
        ];
    }

    $subject = 'RealEstate - ' . $purpose_text['email_subject'];
    $heading = htmlspecialchars($purpose_text['email_heading'], ENT_QUOTES, 'UTF-8');
    $intro = htmlspecialchars($purpose_text['email_intro'], ENT_QUOTES, 'UTF-8');
    $safe_greeting = htmlspecialchars($greeting_name, ENT_QUOTES, 'UTF-8');
    $safe_code = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $safe_expiry = htmlspecialchars($expiry_text, ENT_QUOTES, 'UTF-8');

    $html = '<!DOCTYPE html>
<html lang="en">
<body style="margin:0; padding:0; background:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#0f172a;">
    <div style="max-width:560px; margin:0 auto; padding:28px 16px;">
        <div style="background:#0f172a; color:#ffffff; padding:18px 24px; border-radius:14px 14px 0 0;">
            <div style="font-size:20px; font-weight:800; letter-spacing:.2px;">Real<span style="color:#fbbf24;">Estate</span></div>
        </div>
        <div style="background:#ffffff; padding:26px 24px 28px; border-radius:0 0 14px 14px; border:1px solid #e2e8f0; border-top:0;">
            <h1 style="margin:0 0 12px; font-size:22px; line-height:1.3; color:#0f172a;">' . $heading . '</h1>
            <p style="margin:0 0 14px; font-size:15px; line-height:1.6;">Hello ' . $safe_greeting . ',</p>
            <p style="margin:0 0 18px; font-size:15px; line-height:1.6;">' . $intro . '</p>
            <div style="margin:0 0 16px; padding:16px 12px; border-radius:12px; background:#eff6ff; border:1px solid #bfdbfe; text-align:center;">
                <div style="font-size:12px; font-weight:700; letter-spacing:1.4px; text-transform:uppercase; color:#1d4ed8; margin-bottom:6px;">Your 6-digit code</div>
                <div style="font-size:34px; line-height:1.2; font-weight:800; letter-spacing:9px; color:#1e3a8a;">' . $safe_code . '</div>
            </div>
            <p style="margin:0 0 14px; font-size:14px; line-height:1.6;"><strong>This code expires on ' . $safe_expiry . '.</strong></p>
            <p style="margin:0 0 14px; font-size:14px; line-height:1.6;">If you did not request this code, ignore this email and consider changing your password.</p>
            <p style="margin:0; padding-top:14px; border-top:1px solid #e2e8f0; font-size:12px; line-height:1.6; color:#64748b;">For your security, never share this code. RealEstate will never ask for your password.</p>
        </div>
    </div>
</body>
</html>';

    $plain = "RealEstate\n\n"
        . $purpose_text['email_heading'] . "\n\n"
        . "Hello " . $greeting_name . ",\n\n"
        . $purpose_text['email_intro'] . "\n\n"
        . "Your 6-digit code: " . $code . "\n\n"
        . "This code expires on " . $expiry_text . ".\n\n"
        . "If you did not request this code, ignore this email and consider changing your password.\n\n"
        . "For your security, never share this code. RealEstate will never ask for your password.\n";

    return send_app_email(
        $to_email,
        $safe_name,
        $subject,
        $html,
        $plain,
        'We could not send the verification email. Please try again in a moment.'
    );
}
