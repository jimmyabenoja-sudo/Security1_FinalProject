<?php
require_once 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/mailer.php';

function otp_resend_fail($message)
{
    $_SESSION['otp_flash_error'] = $message;
    header('Location: verify_otp.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: verify_otp.php');
    exit();
}

$flow = otp_current_flow();

if (!$flow) {
    header('Location: login.php?error=' . urlencode('Your verification session has expired. Please sign in or register again.'));
    exit();
}

if (!otp_flow_token_valid($_POST['flow_token'] ?? '')) {
    otp_resend_fail('Your verification session is invalid. Please try again.');
}

$issue = otp_issue($conn, $flow['user_id'], $flow['purpose']);

if (!$issue['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'resend_issue',
        'purpose' => $flow['purpose'],
        'reason' => $issue['reason'] ?? 'unknown',
        'message' => $issue['error'] ?? '',
    ], $flow['user_id'], $flow['username'] ?? null);

    otp_resend_fail($issue['error']);
}

$to_name = $flow['name'] ?? ($flow['first_name'] ?? '');
$sent = send_otp_email(
    $flow['email'],
    $to_name,
    $flow['purpose'],
    $issue['code'],
    $issue['expires_at']
);

if (!$sent['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'resend_email',
        'purpose' => $flow['purpose'],
        'message' => $sent['error'] ?? '',
    ], $flow['user_id'], $flow['username'] ?? null);

    // The new code could not be delivered, so remove it rather than leaving an
    // unusable code active. The previous code was already invalidated above.
    $conn->prepare('DELETE FROM otp_codes WHERE id = ? AND used_at IS NULL')->execute([$issue['id']]);
    otp_resend_fail($sent['error']);
}

activity_log($conn, 'OTP_SENT', [
    'purpose' => $flow['purpose'],
    'resend' => true,
    'expires_at' => $issue['expires_sql'] ?? null,
    'resends_left' => $issue['resends_left'] ?? null,
], $flow['user_id'], $flow['username'] ?? null);

$_SESSION['otp_flash_success'] = 'A new 6-digit code has been sent. The previous code is no longer valid.';
header('Location: verify_otp.php');
exit();
