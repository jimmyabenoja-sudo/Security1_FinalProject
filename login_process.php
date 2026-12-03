<?php
require_once 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/mailer.php';
require_once 'includes/login_lockout.php';
require_once 'includes/captcha.php';

$login_security = session_security_config();
$d1_seconds = max(0, (int) ($login_security['d1_seconds'] ?? 4));

function login_fail($message = '', array $params = [])
{
    if ($message !== '') {
        $params['error'] = $message;
    }

    $location = 'login.php';

    if ($params) {
        $location .= '?' . http_build_query($params);
    }

    header('Location: ' . $location);
    exit();
}

if (defined('LOGIN_PROCESS_FUNCTIONS_ONLY')) {
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    login_fail('Your session expired. Please reload the page and try again.');
}

$username = isset($_POST['username']) && is_string($_POST['username'])
    ? trim($_POST['username'])
    : '';

// Hidden honeypot: real users never fill this off-screen field.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    activity_log($conn, 'LOGIN_FAILED', [
        'reason' => 'honeypot',
    ], null, $username);

    login_fail('Invalid username or password.');
}

// Server-side letter CAPTCHA check. A missing or invalid code is refused
// before any credential or lockout logic runs. The username is still carried
// back so only the CAPTCHA and password need to be entered again.
$captcha = captcha_verify($_POST['captcha_code'] ?? '');
if (!$captcha['ok']) {
    activity_log($conn, 'LOGIN_FAILED', [
        'reason' => 'captcha_failed',
        'message' => $captcha['error'],
    ], null, $username);

    $captcha_params = [];
    if ($username !== '' && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,49}$/', $username)) {
        $captcha_params['attempt_user'] = $username;
    }

    login_fail($captcha['error'], $captcha_params);
}

$password = isset($_POST['password']) && is_string($_POST['password'])
    ? $_POST['password']
    : '';
$generic_error = 'Invalid username or password.';

// A new attempt replaces any lockout notice left from a previous username.
unset($_SESSION['login_lockout']);

// Login accepts any existing account name length. Registration enforces the
// stricter 6-18 character policy, but legacy accounts and the seeded
// administrator may use shorter names.
if ($username === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_]{0,49}$/', $username)) {
    activity_log($conn, 'LOGIN_FAILED', [
        'reason' => 'invalid_username_format',
    ], null, $username);

    login_fail($generic_error);
}

// Current lockout state for this username (if any).
$attempt = login_lockout_get($conn, $username);

if ($attempt && $attempt['is_locked']) {
    $seconds_left = max(1, (int) $attempt['seconds_left']);

    $_SESSION['login_lockout'] = [
        'username' => (string) $username,
        'locked_until' => time() + $seconds_left,
        'failures' => (int) $attempt['consecutive_failures'],
    ];

    activity_log($conn, 'LOGIN_FAILED', [
        'reason' => 'account_locked',
        'seconds_left' => $seconds_left,
        'failures' => (int) $attempt['consecutive_failures'],
    ], null, $username);

    login_fail();
}

$stmt = $conn->prepare('SELECT * FROM users WHERE username = ?');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Password complexity belongs to registration and password changes. Login only
// checks that a password was supplied so legacy accounts (including the seeded
// administrator) can still authenticate.
$password_valid = $password !== '' && strlen($password) <= 64;
$failure_action = (is_array($user) && (string) ($user['role'] ?? 'user') === 'admin')
    ? 'ADMIN_LOGIN_FAILED'
    : 'LOGIN_FAILED';

if (!$password_valid) {
    $failure = login_record_failure($conn, $username, $attempt, $d1_seconds, $user ?: null);

    activity_log($conn, $failure_action, [
        'reason' => 'invalid_password_format',
        'failures' => $failure['failures'],
        'locked' => $failure['locked'],
        'lock_seconds' => $failure['lock_seconds'],
    ], is_array($user) ? $user['id_number'] : null, $username);

    login_fail(
        $failure['locked'] ? '' : $generic_error,
        $failure['locked'] ? [] : [
            'attempts_left' => (int) ($failure['attempts_left'] ?? 0),
            'attempt_user' => $username,
        ]
    );
}

if ($user && password_verify($password, $user['password'])) {
    // A correct password is only the first step. The account is not signed in
    // until the email OTP is verified.
    unset($_SESSION['login_lockout']);

    $purpose = $user['email_verified_at'] === null ? 'register' : 'login';
    $issue = otp_issue($conn, $user['id_number'], $purpose);

    if (!$issue['ok']) {
        activity_log($conn, 'OTP_FAILED', [
            'stage' => 'issue',
            'purpose' => $purpose,
            'reason' => $issue['reason'] ?? 'unknown',
            'message' => $issue['error'] ?? '',
        ], $user['id_number'], $user['username']);

        $pending = otp_current_flow();

        if ($pending && $pending['user_id'] === $user['id_number'] && $pending['purpose'] === $purpose) {
            $_SESSION['otp_flash_error'] = $issue['error'];
            header('Location: verify_otp.php');
            exit();
        }

        login_fail($issue['error']);
    }

    $full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    $sent = send_otp_email($user['email'], $full_name, $purpose, $issue['code'], $issue['expires_at']);

    if (!$sent['ok']) {
        activity_log($conn, 'OTP_FAILED', [
            'stage' => 'email',
            'purpose' => $purpose,
            'message' => $sent['error'] ?? '',
        ], $user['id_number'], $user['username']);

        $conn->prepare('DELETE FROM otp_codes WHERE id = ? AND used_at IS NULL')->execute([$issue['id']]);

        $pending = otp_current_flow();
        if ($pending && $pending['user_id'] === $user['id_number'] && $pending['purpose'] === $purpose) {
            $_SESSION['otp_flash_error'] = $sent['error'];
            header('Location: verify_otp.php');
            exit();
        }

        login_fail($sent['error']);
    }

    activity_log($conn, 'OTP_SENT', [
        'purpose' => $purpose,
        'expires_at' => $issue['expires_sql'] ?? null,
        'resends_left' => $issue['resends_left'] ?? null,
    ], $user['id_number'], $user['username']);

    otp_start_flow($user['id_number'], $purpose, $user['email'], [
        'first_name' => $user['first_name'] ?? '',
        'name' => $full_name,
        'username' => $user['username'],
    ]);

    header('Location: verify_otp.php');
    exit();
}

// The username exists or not; the response and message are identical.
$failure = login_record_failure($conn, $username, $attempt, $d1_seconds, $user ?: null);

activity_log($conn, $failure_action, [
    'reason' => 'invalid_credentials',
    'failures' => $failure['failures'],
    'locked' => $failure['locked'],
    'lock_seconds' => $failure['lock_seconds'],
], is_array($user) ? $user['id_number'] : null, $username);

login_fail(
    $failure['locked'] ? '' : $generic_error,
    $failure['locked'] ? [] : [
        'attempts_left' => (int) ($failure['attempts_left'] ?? 0),
        'attempt_user' => $username,
    ]
);
