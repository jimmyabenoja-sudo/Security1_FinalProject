<?php
/**
 * Admin action: create or update a seller account.
 *
 * Accounts created here are marked as email-verified so the seller can sign in
 * immediately with the password chosen by the administrator.
 */

require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/helpers.php';

admin_require_login($conn);

function admin_seller_redirect($message, $is_error = false, $id_number = '')
{
    $param = $is_error ? 'error' : 'success';
    $target = 'admin_sellers.php?' . $param . '=' . urlencode($message);
    header('Location: ' . $target);
    exit();
}

function admin_seller_fail($message, $id_number = '')
{
    $_SESSION['admin_seller_errors'] = [$message];

    $keep = $_POST;
    unset(
        $keep['password'],
        $keep['confirm_password'],
        $keep['auth_answer1'],
        $keep['auth_answer2'],
        $keep['auth_answer3']
    );
    $_SESSION['admin_seller_old'] = $keep;

    $target = 'admin_seller_form.php';
    if ($id_number !== '') {
        $target .= '?id=' . urlencode($id_number);
    }

    header('Location: ' . $target);
    exit();
}

function admin_seller_generate_id(PDO $conn)
{
    do {
        $candidate = sprintf('%04d-%04d', random_int(0, 9999), random_int(0, 9999));
        $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE id_number = ?');
        $stmt->execute([$candidate]);
        $exists = (int) $stmt->fetchColumn() > 0;
    } while ($exists);

    return $candidate;
}

function admin_seller_valid_name($value, $label, $required = false)
{
    if ($value === '') {
        if ($required) {
            admin_seller_fail($label . ' is required.', $_POST['id_number'] ?? '');
        }
        return;
    }

    if (preg_match('/[0-9]/', $value)) {
        admin_seller_fail($label . ' must not contain numbers.', $_POST['id_number'] ?? '');
    }

    if (strpos($value, '  ') !== false) {
        admin_seller_fail($label . ' must not contain double spaces.', $_POST['id_number'] ?? '');
    }

    if (mb_strlen($value) > 50) {
        admin_seller_fail($label . ' must not exceed 50 characters.', $_POST['id_number'] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_sellers.php');
    exit();
}

$id_number = trim((string) ($_POST['id_number'] ?? ''));
$editing = $id_number !== '';
$existing = null;

if ($editing) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ? AND account_type = 'seller' AND role <> 'admin'");
    $stmt->execute([$id_number]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        admin_seller_redirect('That seller account could not be found.', true);
    }
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirm_password = (string) ($_POST['confirm_password'] ?? '');
$first_name = trim((string) ($_POST['first_name'] ?? ''));
$middle_name = trim((string) ($_POST['middle_name'] ?? ''));
$last_name = trim((string) ($_POST['last_name'] ?? ''));
$name_extension = trim((string) ($_POST['name_extension'] ?? ''));
$gender = trim((string) ($_POST['gender'] ?? ''));
$birthdate = trim((string) ($_POST['birthdate'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$contact_input = preg_replace('/[\s\-()]/', '', trim((string) ($_POST['contact_number'] ?? '')));
$purok_street = trim((string) ($_POST['purok_street'] ?? ''));
$barangay = trim((string) ($_POST['barangay'] ?? ''));
$municipal_city = trim((string) ($_POST['municipal_city'] ?? ''));
$province = trim((string) ($_POST['province'] ?? ''));
$country = trim((string) ($_POST['country'] ?? ''));
$zip_code = trim((string) ($_POST['zip_code'] ?? ''));

if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{5,17}$/', $username)) {
    admin_seller_fail('Username must be 6-18 characters long and start with a letter.', $id_number);
}

if (!$editing || $password !== '' || $confirm_password !== '') {
    if (strlen($password) < 8) {
        admin_seller_fail('Password must be at least 8 characters long.', $id_number);
    }

    $missing = [];
    if (!preg_match('/[a-z]/', $password)) {
        $missing[] = 'lowercase letter';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $missing[] = 'uppercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $missing[] = 'number';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $missing[] = 'symbol';
    }
    if ($missing) {
        admin_seller_fail('Password is not strong enough. Add: ' . implode(', ', $missing) . '.', $id_number);
    }

    if ($password !== $confirm_password) {
        admin_seller_fail('Passwords do not match.', $id_number);
    }
}

admin_seller_valid_name($first_name, 'First name', true);
admin_seller_valid_name($middle_name, 'Middle name');
admin_seller_valid_name($last_name, 'Last name', true);
admin_seller_valid_name($municipal_city, 'Municipality / City', true);
admin_seller_valid_name($province, 'Province', true);

if (mb_strlen($name_extension) > 10) {
    admin_seller_fail('Name extension is too long.', $id_number);
}

if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
    admin_seller_fail('Please select a valid gender.', $id_number);
}

$birth = DateTime::createFromFormat('Y-m-d', $birthdate);
if (!$birth || $birth->format('Y-m-d') !== $birthdate) {
    admin_seller_fail('Please enter a valid birthdate.', $id_number);
}

$today = new DateTime();
if ($birth > $today) {
    admin_seller_fail('Birthdate cannot be in the future.', $id_number);
}

$age = $birth->diff($today)->y;
if ($age < 18) {
    admin_seller_fail('The seller must be at least 18 years old.', $id_number);
}
if ($age > 120) {
    admin_seller_fail('Please enter a valid birthdate.', $id_number);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    admin_seller_fail('Please enter a valid email address.', $id_number);
}

if (mb_strlen($email) > 100) {
    admin_seller_fail('Email address must not exceed 100 characters.', $id_number);
}

$contact_number = $contact_input;
if (preg_match('/^0(9\d{9})$/', $contact_input, $matches)) {
    $contact_number = '+63' . $matches[1];
} elseif (preg_match('/^(9\d{9})$/', $contact_input, $matches)) {
    $contact_number = '+63' . $matches[1];
} elseif (preg_match('/^\+?63(9\d{9})$/', $contact_input, $matches)) {
    $contact_number = '+63' . $matches[1];
}

if (!preg_match('/^\+639\d{9}$/', $contact_number)) {
    admin_seller_fail('Please enter a valid Philippine mobile number (e.g., 09171234567).', $id_number);
}

foreach (['purok_street' => $purok_street, 'barangay' => $barangay, 'municipal_city' => $municipal_city, 'province' => $province] as $label => $value) {
    if ($value === '') {
        admin_seller_fail('Please complete the seller\'s address.', $id_number);
    }
}

foreach ([$purok_street, $barangay, $municipal_city, $province, $country] as $value) {
    if (mb_strlen($value) > 100) {
        admin_seller_fail('Address fields must not exceed 100 characters.', $id_number);
    }
}

if (!preg_match('/^\d{4}$/', $zip_code)) {
    admin_seller_fail('ZIP code must be 4 digits.', $id_number);
}

// Username and email must stay unique across all accounts.
$stmt = $conn->prepare('SELECT id_number, username, email FROM users WHERE id_number <> ? AND (LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?))');
$stmt->execute([$id_number, $username, $email]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (strcasecmp($row['username'], $username) === 0) {
        admin_seller_fail('That username is already taken.', $id_number);
    }
    if (strcasecmp($row['email'], $email) === 0) {
        admin_seller_fail('This email is already registered to another account.', $id_number);
    }
}

// Security questions.
$questions = [];
$answers = [];
for ($i = 1; $i <= 3; $i++) {
    $questions[$i] = trim((string) ($_POST['auth_question' . $i] ?? ''));
    $answers[$i] = trim((string) ($_POST['auth_answer' . $i] ?? ''));

    if ($questions[$i] === '') {
        admin_seller_fail('Please select security question ' . $i . '.', $id_number);
    }

    if ($editing) {
        $stored_question = (string) ($existing['auth_question' . $i] ?? '');
        if ($answers[$i] === '' && $questions[$i] !== $stored_question) {
            admin_seller_fail('Provide an answer for Security Question ' . $i . ' because its question changed.', $id_number);
        }
    } elseif ($answers[$i] === '') {
        admin_seller_fail('Please answer security question ' . $i . '.', $id_number);
    }
}

if (count(array_unique($questions)) !== 3) {
    admin_seller_fail('Please choose three different security questions.', $id_number);
}

$hashed_answers = [];
for ($i = 1; $i <= 3; $i++) {
    if ($answers[$i] !== '') {
        $hashed_answers[$i] = password_hash($answers[$i], PASSWORD_DEFAULT);
    } elseif ($editing) {
        $hashed_answers[$i] = (string) $existing['auth_answer' . $i];
    }
}

try {
    if ($editing) {
        $sql = 'UPDATE users SET
            username = ?, first_name = ?, middle_name = ?, last_name = ?, name_extension = ?,
            gender = ?, birthdate = ?, age = ?, email = ?, contact_number = ?,
            purok_street = ?, barangay = ?, municipal_city = ?, province = ?,
            country = ?, zip_code = ?,
            auth_question1 = ?, auth_answer1 = ?,
            auth_question2 = ?, auth_answer2 = ?,
            auth_question3 = ?, auth_answer3 = ?';

        $params = [
            $username, $first_name, $middle_name, $last_name, $name_extension,
            $gender, $birthdate, $age, $email, contact_encrypt($contact_number),
            $purok_street, $barangay, $municipal_city, $province,
            $country, $zip_code,
            $questions[1], $hashed_answers[1],
            $questions[2], $hashed_answers[2],
            $questions[3], $hashed_answers[3],
        ];

        if ($password !== '') {
            $sql .= ', password = ?';
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id_number = ? AND account_type = \'seller\'';
        $params[] = $id_number;

        $conn->prepare($sql)->execute($params);

        // Keep lockout records attached to the renamed account.
        if (strcasecmp($username, (string) $existing['username']) !== 0) {
            $conn->prepare('UPDATE login_attempts SET username = ? WHERE username = ?')
                ->execute([$username, $existing['username']]);
        }

        activity_log($conn, 'ADMIN_UPDATED_SELLER', [
            'seller_id' => $id_number,
            'username' => $username,
        ], $_SESSION['user_id'] ?? null, $_SESSION['username'] ?? null);

        admin_seller_redirect('Seller "' . $username . '" was updated.');
    }

    $new_id = admin_seller_generate_id($conn);

    $sql = "INSERT INTO users
        (id_number, username, account_type, role, password, first_name, middle_name, last_name, name_extension,
         birthdate, age, gender, email, contact_number, purok_street, barangay, municipal_city,
         province, country, zip_code, auth_question1, auth_answer1, auth_question2, auth_answer2,
         auth_question3, auth_answer3, email_verified_at)
        VALUES (?, ?, 'seller', 'user', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $conn->prepare($sql)->execute([
        $new_id, $username, password_hash($password, PASSWORD_DEFAULT),
        $first_name, $middle_name, $last_name, $name_extension,
        $birthdate, $age, $gender, $email, contact_encrypt($contact_number),
        $purok_street, $barangay, $municipal_city, $province, $country, $zip_code,
        $questions[1], $hashed_answers[1],
        $questions[2], $hashed_answers[2],
        $questions[3], $hashed_answers[3],
    ]);

    activity_log($conn, 'ADMIN_CREATED_SELLER', [
        'seller_id' => $new_id,
        'username' => $username,
    ], $_SESSION['user_id'] ?? null, $_SESSION['username'] ?? null);

    admin_seller_redirect('Seller "' . $username . '" was added.');
} catch (Throwable $e) {
    admin_seller_fail('The seller account could not be saved. Please try again.', $id_number);
}
