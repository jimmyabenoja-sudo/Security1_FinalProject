<?php
require_once 'config/db.php';
require_once 'includes/otp.php';

function otp_verify_fail($message)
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
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'verify',
        'purpose' => $flow['purpose'],
        'reason' => 'invalid_flow_token',
    ], $flow['user_id'], $flow['username'] ?? null);

    otp_verify_fail('Your verification session is invalid. Please try again.');
}

$code = trim($_POST['otp_code'] ?? '');
$result = otp_verify($conn, $flow['user_id'], $flow['purpose'], $code);

if (!$result['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'verify',
        'purpose' => $flow['purpose'],
        'reason' => !empty($result['cancelled']) ? 'code_cancelled' : 'invalid_code',
        'message' => $result['error'] ?? '',
        'attempts_left' => $result['attempts_left'] ?? null,
    ], $flow['user_id'], $flow['username'] ?? null);

    otp_verify_fail($result['error']);
}

$purpose = $flow['purpose'];

activity_log($conn, 'OTP_VERIFIED', [
    'purpose' => $purpose,
], $flow['user_id'], $flow['username'] ?? null);

if ($purpose === 'register') {
    $stmt = $conn->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id_number = ?');
    $stmt->execute([otp_utc_now()->format('Y-m-d H:i:s'), $flow['user_id']]);

    if (!empty($flow['username'])) {
        $conn->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$flow['username']]);
    }

    activity_log($conn, 'ACCOUNT_VERIFIED', [
        'purpose' => 'register',
    ], $flow['user_id'], $flow['username'] ?? null);

    otp_clear_flow();
    session_regenerate_id(true);
    unset($_SESSION['login_lockout']);

    header('Location: login.php?success=' . urlencode('Your account has been verified. You can now log in.'));
    exit();
}

if ($purpose === 'login') {
    $stmt = $conn->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
    $stmt->execute([$flow['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['email_verified_at'] === null) {
        otp_clear_flow();
        header('Location: login.php?error=' . urlencode('Your account is not verified. Please complete registration verification first.'));
        exit();
    }

    $conn->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$user['username']]);

    $is_admin = (string) ($user['role'] ?? 'user') === 'admin';

    activity_log($conn, $is_admin ? 'ADMIN_LOGIN_SUCCESS' : 'LOGIN_SUCCESS', [
        'purpose' => 'login',
        'account_type' => $user['account_type'] ?? null,
        'role' => $user['role'] ?? 'user',
    ], $user['id_number'], $user['username']);

    otp_clear_flow();
    session_regenerate_id(true);
    unset($_SESSION['login_lockout']);

    // Drop any legacy separate-admin session keys before using the shared
    // buyer/seller session for this login.
    unset(
        $_SESSION['admin_logged_in'],
        $_SESSION['admin_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_display_name'],
        $_SESSION['admin_role'],
        $_SESSION['admin_last_activity'],
        $_SESSION['admin_csrf_token'],
        $_SESSION['admin_login_failures'],
        $_SESSION['admin_locked_until']
    );

    $_SESSION['user_id'] = $user['id_number'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';
    $_SESSION['account_type'] = $user['account_type'] ?? 'buyer';
    $_SESSION['role'] = (string) ($user['role'] ?? 'user');
    $_SESSION['last_activity'] = time();

    if ($is_admin) {
        header('Location: admin_dashboard.php');
    } elseif ($_SESSION['account_type'] === 'buyer') {
        header('Location: buyer_dashboard.php');
    } else {
        header('Location: seller_dashboard.php');
    }
    exit();
}

if ($purpose === 'reset') {
    $stmt = $conn->prepare('SELECT id_number, username, email FROM users WHERE id_number = ? LIMIT 1');
    $stmt->execute([$flow['user_id']]);
    $reset_user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reset_user) {
        otp_clear_flow();
        header('Location: forgot_password.php?error=' . urlencode('We could not complete the password reset. Please start again.'));
        exit();
    }

    // A correct OTP opens the Change Password step. The password itself is not
    // collected or changed before this point.
    $verified_user_id = (string) $reset_user['id_number'];
    $verified_username = (string) $reset_user['username'];

    otp_clear_flow();
    session_regenerate_id(true);
    unset($_SESSION['login_lockout']);

    $_SESSION['password_reset_verified'] = [
        'user_id' => $verified_user_id,
        'username' => $verified_username,
        'email' => (string) $reset_user['email'],
        'verified_at' => time(),
    ];

    header('Location: change_password.php');
    exit();
}

otp_clear_flow();
header('Location: login.php?error=' . urlencode('Unknown verification step. Please try again.'));
exit();
