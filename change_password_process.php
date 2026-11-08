<?php
require_once 'config/db.php';
require_once 'includes/security_alerts.php';
require_once 'includes/password_reset.php';

$reset_mode = false;
$reset_verified = null;

if (isset($_SESSION['user_id'])) {
    $user_id = (string) $_SESSION['user_id'];
    password_reset_clear_verified();
} else {
    $reset_verified = password_reset_verified_current(900);

    if (!$reset_verified) {
        header('Location: forgot_password.php?error=' . urlencode('Your password reset session has expired. Please start again.'));
        exit();
    }

    $reset_mode = true;
    $user_id = (string) $reset_verified['user_id'];
}

function change_password_fail($message)
{
    header('Location: change_password.php?error=' . urlencode((string) $message));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: change_password.php');
    exit();
}

$current_password = (string) ($_POST['current_password'] ?? '');
$new_password = (string) ($_POST['new_password'] ?? '');
$re_new_password = (string) ($_POST['re_new_password'] ?? '');

if ($new_password !== $re_new_password) {
    change_password_fail('Passwords do not match');
}

if (strlen($new_password) < 8) {
    change_password_fail('New password must be at least 8 characters long');
}

if (strlen($new_password) > 64) {
    change_password_fail('New password must be at most 64 characters long');
}

$password_missing = [];

if (!preg_match('/[a-z]/', $new_password)) {
    $password_missing[] = 'lowercase letter';
}

if (!preg_match('/[A-Z]/', $new_password)) {
    $password_missing[] = 'uppercase letter';
}

if (!preg_match('/[0-9]/', $new_password)) {
    $password_missing[] = 'number';
}

if (!preg_match('/[^A-Za-z0-9]/', $new_password)) {
    $password_missing[] = 'symbol';
}

if ($password_missing) {
    change_password_fail('Password is not strong enough. Add: ' . implode(', ', $password_missing) . '.');
}

$stmt = $conn->prepare(
    'SELECT id_number, username, password, email, first_name, middle_name, last_name
     FROM users
     WHERE id_number = ?
     LIMIT 1'
);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user = $user ?: null;

if (!$user) {
    if ($reset_mode) {
        password_reset_clear();
        password_reset_clear_verified();
        header('Location: forgot_password.php?error=' . urlencode('We could not complete the password reset. Please start again.'));
        exit();
    }

    header('Location: login.php');
    exit();
}

if (!$reset_mode && !password_verify($current_password, $user['password'])) {
    change_password_fail('Current password is incorrect');
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);
$stmt = $conn->prepare('UPDATE users SET password = ? WHERE id_number = ?');
$stmt->execute([$hashed, $user['id_number']]);

activity_log($conn, 'PASSWORD_CHANGED', [
    'mode' => $reset_mode ? 'password_reset' : 'account_settings',
], $user['id_number'], $user['username']);

// Warn the real owner. The alert result is deliberately not shown in the UI.
try {
    security_alert_send_password_changed(
        $conn,
        $user,
        $reset_mode ? 'through the password reset process' : 'from your account settings'
    );
} catch (Throwable $e) {
    error_log('Password-changed alert failed: ' . $e->getMessage());
}

// A successful password change starts a fresh failure/alert streak.
$conn->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$user['username']]);

if ($reset_mode) {
    password_reset_clear();
    password_reset_clear_verified();
    unset($_SESSION['login_lockout']);
    session_regenerate_id(true);

    header('Location: login.php?success=' . urlencode('Password reset successfully. You can now log in with your new password.'));
    exit();
}

header('Location: change_password.php?success=' . urlencode('Successfully Change Password'));
exit();
