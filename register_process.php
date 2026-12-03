<?php
require_once 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/mailer.php';
require_once 'includes/captcha.php';

function register_fail($message)
{
    // Keep the user's non-sensitive answers so the multi-step form can be
    // prefilled after a server-side validation error. Passwords, security
    // answers, and the CAPTCHA are intentionally never stored.
    $keep = $_POST;
    unset(
        $keep['password'],
        $keep['confirm_password'],
        $keep['captcha_code'],
        $keep['auth_answer1'],
        $keep['auth_answer2'],
        $keep['auth_answer3']
    );
    $_SESSION['register_old'] = $keep;

    header('Location: register.php?error=' . urlencode($message));
    exit();
}

function register_generate_id($conn)
{
    do {
        $candidate = sprintf('%04d-%04d', random_int(0, 9999), random_int(0, 9999));
        $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE id_number = ?');
        $stmt->execute([$candidate]);
        $exists = (int) $stmt->fetchColumn() > 0;
    } while ($exists);

    return $candidate;
}

function register_validate_name($value, $label, $required = false)
{
    if ($value === '') {
        if ($required) {
            register_fail($label . ' is required.');
        }
        return;
    }

    if (preg_match('/[0-9]/', $value)) {
        register_fail($label . ' must not contain numbers.');
    }

    if (preg_match('/[^A-Za-z ]/', $value)) {
        register_fail($label . ' must not contain special characters.');
    }

    if (strpos($value, '  ') !== false) {
        register_fail($label . ' must not contain double spaces.');
    }

    if (preg_match('/([A-Za-z])\1\1/i', $value)) {
        register_fail($label . ' must not contain three consecutive identical letters.');
    }

    if ($value === strtoupper($value) && preg_match('/[A-Za-z]{2,}/', $value)) {
        register_fail($label . ' must not be in ALL CAPS.');
    }

    if (!preg_match('/^[A-Z][A-Za-z]*(?: [A-Za-z]+)*$/', $value)) {
        register_fail($label . ' must start with a capital letter.');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit();
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    register_fail('Your session expired. Please reload the page and try again.');
}

// Hidden honeypot: real users never fill this off-screen field.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    register_fail('Registration failed. Please try again.');
}

$captcha = captcha_verify($_POST['captcha_code'] ?? '');
if (!$captcha['ok']) {
    register_fail($captcha['error']);
}

$account_type     = trim($_POST['account_type'] ?? '');
$username         = trim($_POST['username'] ?? '');
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$first_name       = trim($_POST['first_name'] ?? '');
$middle_name      = trim($_POST['middle_name'] ?? '');
$last_name        = trim($_POST['last_name'] ?? '');
$name_extension   = trim($_POST['name_extension'] ?? '');
$gender           = trim($_POST['gender'] ?? '');
$birthdate        = trim($_POST['birthdate'] ?? '');
$email            = trim($_POST['email'] ?? '');
$contact_input    = preg_replace('/[\s\-()]/', '', trim($_POST['contact_number'] ?? ''));
$contact_number   = $contact_input;

if (preg_match('/^0(9\d{9})$/', $contact_input, $contact_matches)) {
    $contact_number = '+63' . $contact_matches[1];
} elseif (preg_match('/^(9\d{9})$/', $contact_input, $contact_matches)) {
    $contact_number = '+63' . $contact_matches[1];
} elseif (preg_match('/^\+?63(9\d{9})$/', $contact_input, $contact_matches)) {
    $contact_number = '+63' . $contact_matches[1];
}
$purok_street     = trim($_POST['purok_street'] ?? '');
$barangay         = trim($_POST['barangay'] ?? '');
$municipal_city   = trim($_POST['municipal_city'] ?? '');
$province         = trim($_POST['province'] ?? '');
$country          = trim($_POST['country'] ?? 'Philippines');
$zip_code         = trim($_POST['zip_code'] ?? '');

$auth_question1 = trim($_POST['auth_question1'] ?? '');
$auth_answer1   = trim($_POST['auth_answer1'] ?? '');
$auth_question2 = trim($_POST['auth_question2'] ?? '');
$auth_answer2   = trim($_POST['auth_answer2'] ?? '');
$auth_question3 = trim($_POST['auth_question3'] ?? '');
$auth_answer3   = trim($_POST['auth_answer3'] ?? '');

/* ------------------------------------------------------------------
   Validation
   ------------------------------------------------------------------ */
if (!in_array($account_type, ['buyer', 'seller'], true)) {
    register_fail('Please choose whether you are registering as a buyer or a seller.');
}

if (empty($_POST['privacy_consent'])) {
    register_fail('You must agree to the Privacy Notice to create an account.');
}

if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{5,17}$/', $username)) {
    register_fail('Username must be 6-18 characters long and start with a letter.');
}

if (strlen($password) < 8) {
    register_fail('Password must be at least 8 characters long.');
}

$password_missing = [];
if (!preg_match('/[a-z]/', $password)) {
    $password_missing[] = 'lowercase letter';
}
if (!preg_match('/[A-Z]/', $password)) {
    $password_missing[] = 'uppercase letter';
}
if (!preg_match('/[0-9]/', $password)) {
    $password_missing[] = 'number';
}
if (!preg_match('/[^A-Za-z0-9]/', $password)) {
    $password_missing[] = 'symbol';
}
if ($password_missing) {
    register_fail('Password is not strong enough. Add: ' . implode(', ', $password_missing) . '.');
}

if ($password !== $confirm_password) {
    register_fail('Passwords do not match.');
}

register_validate_name($first_name, 'First name', true);
register_validate_name($middle_name, 'Middle name');
register_validate_name($last_name, 'Last name', true);
register_validate_name($municipal_city, 'Municipality / City', true);
register_validate_name($province, 'Province', true);

if (mb_strlen($first_name) > 50 || mb_strlen($middle_name) > 50 || mb_strlen($last_name) > 50) {
    register_fail('Names must not exceed 50 characters.');
}

if (mb_strlen($name_extension) > 10) {
    register_fail('Name extension is too long.');
}

if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
    register_fail('Please select a valid gender.');
}

$birth = DateTime::createFromFormat('Y-m-d', $birthdate);
if (!$birth || $birth->format('Y-m-d') !== $birthdate) {
    register_fail('Please enter a valid birthdate.');
}

$today = new DateTime();
if ($birth > $today) {
    register_fail('Birthdate cannot be in the future.');
}

$age = $birth->diff($today)->y;
if ($age < 18) {
    register_fail('You must be at least 18 years old to register.');
}
if ($age > 120) {
    register_fail('Please enter a valid birthdate.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    register_fail('Please enter a valid email address.');
}

if (mb_strlen($email) > 100) {
    register_fail('Email address must not exceed 100 characters.');
}

if (!preg_match('/^\+639\d{9}$/', $contact_number)) {
    register_fail('Please enter a valid 10-digit Philippine mobile number after +63 (e.g., 9171234567).');
}

foreach (['purok_street' => $purok_street, 'barangay' => $barangay, 'municipal_city' => $municipal_city, 'province' => $province] as $field => $value) {
    if ($value === '') {
        register_fail('Please complete your address.');
    }
}

foreach ([$purok_street, $barangay, $municipal_city, $province, $country] as $value) {
    if (mb_strlen($value) > 100) {
        register_fail('Address fields must not exceed 100 characters.');
    }
}

if (!preg_match('/^\d{4}$/', $zip_code)) {
    register_fail('ZIP code must be 4 digits.');
}

foreach ([1 => [$auth_question1, $auth_answer1], 2 => [$auth_question2, $auth_answer2], 3 => [$auth_question3, $auth_answer3]] as $n => $pair) {
    if ($pair[0] === '' || $pair[1] === '') {
        register_fail("Please select and answer security question $n.");
    }
}

if (count(array_unique([$auth_question1, $auth_question2, $auth_question3])) !== 3) {
    register_fail('Please choose three different security questions.');
}

/* ------------------------------------------------------------------
   Duplicate checks
   ------------------------------------------------------------------ */
$stmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);
$existing = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($existing as $row) {
    if (strcasecmp($row['username'], $username) === 0) {
        register_fail('That username is already taken.');
    }
    if (strcasecmp($row['email'], $email) === 0) {
        register_fail('This email is already registered.');
    }
}

/* ------------------------------------------------------------------
   Save
   ------------------------------------------------------------------ */
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$hashed_answer1  = password_hash($auth_answer1, PASSWORD_DEFAULT);
$hashed_answer2  = password_hash($auth_answer2, PASSWORD_DEFAULT);
$hashed_answer3  = password_hash($auth_answer3, PASSWORD_DEFAULT);

$id_number = register_generate_id($conn);

$sql = "INSERT INTO users
        (id_number, username, account_type, password, first_name, middle_name, last_name, name_extension,
         birthdate, age, gender, email, contact_number, purok_street, barangay, municipal_city,
         province, country, zip_code, auth_question1, auth_answer1, auth_question2, auth_answer2,
         auth_question3, auth_answer3, privacy_consent_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $id_number, $username, $account_type, $hashed_password, $first_name, $middle_name, $last_name, $name_extension,
        $birthdate, $age, $gender, $email, contact_encrypt($contact_number), $purok_street, $barangay, $municipal_city,
        $province, $country, $zip_code, $auth_question1, $hashed_answer1, $auth_question2, $hashed_answer2,
        $auth_question3, $hashed_answer3
    ]);
} catch (PDOException $e) {
    register_fail('Registration failed. Please try again.');
}

/* ------------------------------------------------------------------
   Email verification OTP
   ------------------------------------------------------------------ */
$full_name = trim($first_name . ' ' . $last_name);

activity_log($conn, 'USER_REGISTERED', [
    'account_type' => $account_type,
    'email_verified' => false,
], $id_number, $username);

$issue = otp_issue($conn, $id_number, 'register');

if (!$issue['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'register_issue',
        'purpose' => 'register',
        'reason' => $issue['reason'] ?? 'unknown',
        'message' => $issue['error'] ?? '',
    ], $id_number, $username);

    $conn->prepare('DELETE FROM otp_codes WHERE user_id = ?')->execute([$id_number]);
    $conn->prepare('DELETE FROM users WHERE id_number = ?')->execute([$id_number]);
    register_fail($issue['error']);
}

$sent = send_otp_email($email, $full_name, 'register', $issue['code'], $issue['expires_at']);

if (!$sent['ok']) {
    activity_log($conn, 'OTP_FAILED', [
        'stage' => 'register_email',
        'purpose' => 'register',
        'message' => $sent['error'] ?? '',
    ], $id_number, $username);

    $conn->prepare('DELETE FROM otp_codes WHERE user_id = ?')->execute([$id_number]);
    $conn->prepare('DELETE FROM users WHERE id_number = ?')->execute([$id_number]);
    register_fail($sent['error']);
}

activity_log($conn, 'OTP_SENT', [
    'purpose' => 'register',
    'expires_at' => $issue['expires_sql'] ?? null,
    'resends_left' => $issue['resends_left'] ?? null,
], $id_number, $username);

otp_start_flow($id_number, 'register', $email, [
    'first_name' => $first_name,
    'name' => $full_name,
    'username' => $username,
]);

unset($_SESSION['register_old']);

header('Location: verify_otp.php');
exit();
