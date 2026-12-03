<?php
/**
 * One-off migration: encrypt existing users.contact_number values.
 *
 * Run once after deploying the AES-256-GCM helper:
 *   D:\xampp\php\php.exe encrypt_contacts.php
 *
 * The script is idempotent: rows that already carry the enc:v1: prefix are
 * skipped, and the users.contact_number column is widened first so the
 * ciphertext fits.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Access denied. Run this script from the command line.\n";
    exit(1);
}

define('SESSION_SECURITY_NO_ENFORCE', true);

require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$conn->exec("ALTER TABLE users MODIFY COLUMN contact_number VARCHAR(255) NOT NULL");

$rows = $conn->query('SELECT id_number, contact_number FROM users')->fetchAll(PDO::FETCH_ASSOC);
$update = $conn->prepare('UPDATE users SET contact_number = ? WHERE id_number = ?');

$encrypted = 0;
$skipped = 0;

foreach ($rows as $row) {
    $stored = (string) ($row['contact_number'] ?? '');

    if ($stored === '' || contact_is_encrypted($stored)) {
        $skipped++;
        continue;
    }

    $update->execute([contact_encrypt($stored), $row['id_number']]);
    $encrypted++;
}

echo "Encrypted {$encrypted} contact number(s); skipped {$skipped} already-encrypted or empty row(s).\n";
