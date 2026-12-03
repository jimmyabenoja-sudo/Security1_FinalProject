<?php
require_once 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/mailer.php';
require_once 'includes/captcha.php';
require_once 'includes/password_reset.php';

$reset_security = session_security_config();
$d1_seconds = max(0, (int) ($reset_security['d1_seconds'] ?? 4));

function forgot_fail($message)
{
    header('Location: forgot_password.php?error=' . urlencode((string) $message));
    exit();
}

function forgot_question_step()
{
    header('Location: forgot_password.php');
    exit();
}

if (isset($_SESSION['user_id'])) {
    header('Location: change_password.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit();
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    forgot_fail('Your session expired. Please reload the page and try again.');
}

$action = (string) ($_POST['action'] ?? '');

// Hidden honeypot: real users never fill this off-screen field.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    forgot_fail('We could not process that request. Please try again.');
}

if ($action === 'identify') {
    // The CAPTCHA belongs to the identify step only.
    $captcha = captcha_verify($_POST['captcha_code'] ?? '');

    if (!$captcha['ok']) {
        forgot_fail($captcha['error']);
    }

    $username = trim((string) ($_POST['username'] ?? ''));

    if ($username === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_]{5,17}$/', $username)) {
        forgot_fail('Please enter your username.');
    }

    $stmt = $conn->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $user = $user ?: null;

    // A new recovery attempt replaces any earlier notice for another account.
    unset($_SESSION['login_lockout']);
    password_reset_clear();
    password_reset_clear_verified();

    // This is the same for existing and missing usernames: the next screen is
    // always the question step, with either the account's questions or decoys.
    password_reset_start($username, $user);

    header('Location: forgot_password.php');
    exit();
}

if ($action !== 'answer') {
    forgot_fail('Your recovery session has expired. Please start again.');
}

$reset = password_reset_current();

if (!$reset || !password_reset_token_valid($_POST['flow_token'] ?? '')) {
    password_reset_clear();
    forgot_fail('Your recovery session has expired. Please start again.');
}

$username = (string) $reset['username'];
$attempt = login_lockout_get($conn, $username);

// A locked account may see the question step, but no answer is checked until
// the countdown ends. The row is also used for nonexistent usernames.
if ($attempt && !empty($attempt['is_locked'])) {
    forgot_question_step();
}

$question_index = (int) ($_POST['question_index'] ?? 0);
$answer = trim((string) ($_POST['answer'] ?? ''));
$reanswer = trim((string) ($_POST['reanswer'] ?? ''));

if ($question_index < 1 || $question_index > 3) {
    forgot_fail('Please choose one of your security questions.');
}

if ($answer === '') {
    forgot_fail('Please enter your answer.');
}

if (strlen($answer) > 1024 || strlen($reanswer) > 1024) {
    forgot_fail('Please enter your answer.');
}

// The two answers must match before the stored hash is checked. A mismatch is
// a form error, not a credential failure, so it does not affect the lockout.
if ($answer !== $reanswer) {
    forgot_fail('The answers do not match.');
}

$stmt = $conn->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user = $user ?: null;

$stored_hash = $user ? (string) ($user['auth_answer' . $question_index] ?? '') : '';

if ($user && $stored_hash !== '') {
    $answer_correct = password_verify($answer, $stored_hash);
} else {
    // Keep the missing-account path as slow as a real bcrypt check.
    password_verify($answer, password_reset_dummy_answer_hash());
    $answer_correct = false;
}

if (!$answer_correct) {
    // Existing and missing usernames use the same shared lockout path. Only a
    // real account can receive the security alert email.
    $failure = login_record_failure($conn, $username, $attempt, $d1_seconds, $user);

    if (!empty($failure['locked'])) {
        forgot_question_step();
    }

    forgot_fail('Incorrect answer.');
}

// The answer is correct. Send the reset OTP using the shared OTP service, which
// enforces expiry, attempts, cooldown and resend limits.
$issue = otp_issue($conn, $user['id_number'], 'reset');

if (!$issue['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'issue',
        'purpose' => 'reset',
        'reason' => $issue['reason'] ?? 'unknown',
        'message' => $issue['error'] ?? '',
    ], $user['id_number'], $user['username']);

    forgot_fail($issue['error']);
}

$full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$sent = send_otp_email($user['email'], $full_name, 'reset', $issue['code'], $issue['expires_at']);

if (!$sent['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'email',
        'purpose' => 'reset',
        'message' => $sent['error'] ?? '',
    ], $user['id_number'], $user['username']);

    $conn->prepare('DELETE FROM otp_codes WHERE id = ? AND used_at IS NULL')->execute([$issue['id']]);
    forgot_fail($sent['error']);
}

activity_log($conn, 'OTP_SENT', [
    'purpose' => 'reset',
    'expires_at' => $issue['expires_sql'] ?? null,
    'resends_left' => $issue['resends_left'] ?? null,
], $user['id_number'], $user['username']);

otp_start_flow($user['id_number'], 'reset', $user['email'], [
    'first_name' => $user['first_name'] ?? '',
    'name' => $full_name,
    'username' => $user['username'],
]);

password_reset_clear();
password_reset_clear_verified();

header('Location: verify_otp.php');
exit();
