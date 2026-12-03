<?php
/**
 * Idempotent database seeder.
 *
 * Usage:
 *   php seed.php
 *
 * Seeds:
 *   - the administrator user (users table)
 *   - seller property listings when the properties table is empty
 *
 * Safe to run repeatedly. Existing users and listings are not duplicated.
 */

$host = 'localhost';
$dbname = 'realstate_db';
$db_user = 'root';
$db_pass = '';

$admin_config = require __DIR__ . '/config/admin.php';
$admin_email = (string) ($admin_config['email'] ?? 'laarn8@gmail.com');

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $db_user,
        $db_pass
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    fwrite(STDERR, "Database connection failed. Run setup.php first.\n");
    exit(1);
}

// Ensure the administrator schema exists on older installations.
$columnCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($columnCheck->rowCount() === 0) {
    $conn->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER account_type");
}

$conn->exec("ALTER TABLE users MODIFY COLUMN account_type ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer'");

$admin_hash = '$2y$10$UUhTpPRRj0zzuy6e4K4L1uPTrrHiWJLK6eqOYvV6N.M78Clvl8un2';
$answer_hash = '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi';

$find = $conn->prepare(
    "SELECT id_number, username, role FROM users
     WHERE id_number = 'ADMIN-0001' OR username = 'Admin'
     LIMIT 1"
);
$find->execute();
$existing = $find->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    if ((string) ($existing['role'] ?? 'user') !== 'admin'
        && (string) $existing['id_number'] !== 'ADMIN-0001') {
        fwrite(STDERR, "A non-admin user already owns the username Admin. Seed skipped.\n");
        exit(1);
    }

    $update = $conn->prepare(
        "UPDATE users
         SET email = ?,
             role = 'admin',
             account_type = 'admin',
             email_verified_at = COALESCE(email_verified_at, NOW())
         WHERE id_number = ?"
    );
    $update->execute([$admin_email, $existing['id_number']]);
    $admin_action = 'updated';
} else {
    $insert = $conn->prepare(
        "INSERT INTO users (
            id_number, username, account_type, role, password,
            first_name, middle_name, last_name, name_extension,
            birthdate, age, gender, email, contact_number,
            purok_street, barangay, municipal_city, province, country, zip_code,
            auth_question1, auth_answer1, auth_question2, auth_answer2,
            auth_question3, auth_answer3, created_at, email_verified_at
        ) VALUES (
            'ADMIN-0001', 'Admin', 'admin', 'admin', ?,
            'System', NULL, 'Administrator', NULL,
            '2000-01-01', 26, 'Other', ?, ?,
            'Admin Office', 'Admin', 'Admin', 'Admin', 'Philippines', '0000',
            'Admin account recovery', ?, 'Admin account recovery', ?,
            'Admin account recovery', ?, NOW(), NOW()
        )"
    );
    $insert->execute([
        $admin_hash,
        $admin_email,
        contact_encrypt('00000000000'),
        $answer_hash,
        $answer_hash,
        $answer_hash,
    ]);
    $admin_action = 'inserted';
}

$property_count = (int) $conn->query('SELECT COUNT(*) FROM properties')->fetchColumn();

// Reuse the existing property seeder. It only inserts when the table is
// empty and always ensures each listing has a gallery row.
include __DIR__ . '/seed_properties.php';

$property_count_after = (int) $conn->query('SELECT COUNT(*) FROM properties')->fetchColumn();

echo "Administrator {$admin_action}: Admin / @dm1n\n";
echo "Administrator email: {$admin_email}\n";
echo "Properties before seed: {$property_count}\n";
echo "Properties after seed:  {$property_count_after}\n";
echo "Seed complete.\n";
