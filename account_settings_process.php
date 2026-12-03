<?php
require_once 'config/db.php';

function settings_fail($message)
{
    header('Location: account_settings.php?error=' . urlencode($message));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: account_settings.php');
    exit();
}

$member_id = $_SESSION['user_id'];

$first_name     = trim($_POST['first_name'] ?? '');
$middle_name    = trim($_POST['middle_name'] ?? '');
$last_name      = trim($_POST['last_name'] ?? '');
$name_extension = trim($_POST['name_extension'] ?? '');
$gender         = trim($_POST['gender'] ?? '');
$birthdate      = trim($_POST['birthdate'] ?? '');
$email          = trim($_POST['email'] ?? '');
$contact_number = trim($_POST['contact_number'] ?? '');
$purok_street   = trim($_POST['purok_street'] ?? '');
$barangay       = trim($_POST['barangay'] ?? '');
$municipal_city = trim($_POST['municipal_city'] ?? '');
$province       = trim($_POST['province'] ?? '');
$country        = trim($_POST['country'] ?? '');
$zip_code       = trim($_POST['zip_code'] ?? '');

if ($first_name === '' || $last_name === '') {
    settings_fail('First name and last name are required.');
}

if (mb_strlen($first_name) > 50 || mb_strlen($middle_name) > 50 || mb_strlen($last_name) > 50) {
    settings_fail('Names must not exceed 50 characters.');
}

if (mb_strlen($name_extension) > 10) {
    settings_fail('Name extension is too long.');
}

if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
    settings_fail('Please select a valid gender.');
}

$birth = DateTime::createFromFormat('Y-m-d', $birthdate);
if (!$birth || $birth->format('Y-m-d') !== $birthdate) {
    settings_fail('Please enter a valid birthdate.');
}

$today = new DateTime();
if ($birth > $today) {
    settings_fail('Birthdate cannot be in the future.');
}

$age = $birth->diff($today)->y;
if ($age < 18) {
    settings_fail('You must be at least 18 years old.');
}
if ($age > 120) {
    settings_fail('Please enter a valid birthdate.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    settings_fail('Please enter a valid email address.');
}

if (mb_strlen($email) > 100) {
    settings_fail('Email address must not exceed 100 characters.');
}

if (!preg_match('/^[0-9+\-\s()]{7,15}$/', $contact_number)) {
    settings_fail('Please enter a valid contact number (7-15 characters).');
}

foreach (['purok_street' => $purok_street, 'barangay' => $barangay, 'municipal_city' => $municipal_city, 'province' => $province] as $field => $value) {
    if ($value === '') {
        settings_fail('Please complete your address.');
    }
}

foreach ([$purok_street, $barangay, $municipal_city, $province, $country] as $value) {
    if (mb_strlen($value) > 100) {
        settings_fail('Address fields must not exceed 100 characters.');
    }
}

if (!preg_match('/^\d{4}$/', $zip_code)) {
    settings_fail('ZIP code must be 4 digits.');
}

$stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id_number <> ?');
$stmt->execute([$email, $member_id]);
if ((int) $stmt->fetchColumn() > 0) {
    settings_fail('That email address is already registered to another account.');
}

$sql = 'UPDATE users SET
    first_name = ?, middle_name = ?, last_name = ?, name_extension = ?,
    gender = ?, birthdate = ?, age = ?, email = ?, contact_number = ?,
    purok_street = ?, barangay = ?, municipal_city = ?, province = ?,
    country = ?, zip_code = ?
    WHERE id_number = ?';

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $first_name, $middle_name, $last_name, $name_extension,
        $gender, $birthdate, $age, $email, contact_encrypt($contact_number),
        $purok_street, $barangay, $municipal_city, $province,
        $country, $zip_code, $member_id
    ]);
} catch (PDOException $e) {
    settings_fail('Your changes could not be saved. Please try again.');
}

$_SESSION['first_name'] = $first_name;

header('Location: account_settings.php?success=' . urlencode('Your profile has been updated successfully.'));
exit();
