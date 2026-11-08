<?php
/**
 * Seeded administrator settings.
 *
 * The administrator is created directly in the database by setup.php,
 * reset_db.php, or sql/admin_migration.sql. The public registration form never
 * creates an admin account. The password is always the bcrypt hash for @dm1n;
 * sign-in still requires the normal email OTP.
 *
 * Set ADMIN_EMAIL or create config/admin.local.php (ignored by Git) to use a
 * real mailbox for admin OTP delivery.
 */
$config = [
    'email' => getenv('ADMIN_EMAIL') ?: 'kenjeeabenoja@gmail.com',
];

$local_file = __DIR__ . '/admin.local.php';
if (is_file($local_file)) {
    $local = require $local_file;

    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

return $config;
