<?php
/**
 * Database connection and session bootstrap.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../includes/session_security.php';
require_once __DIR__ . '/../includes/csrf.php';

if (!defined('SESSION_SECURITY_NO_ENFORCE')) {
    session_security_enforce();
}

// Local development defaults. Real credentials belong in the ignored
// config/db.local.php; config/db.local.example.php shows the expected shape.
$db_config = [
    'host' => 'localhost',
    'dbname' => 'realstate_db',
    'user' => 'root',
    'pass' => '',
];

$db_local = __DIR__ . '/db.local.php';
if (is_file($db_local)) {
    $override = require $db_local;
    if (is_array($override)) {
        $db_config = array_merge($db_config, $override);
    }
}

$host = (string) $db_config['host'];
$dbname = (string) $db_config['dbname'];
$db_user = (string) $db_config['user'];
$db_pass = (string) $db_config['pass'];

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Database connection failed. Please try again later.');
}

require_once __DIR__ . '/../includes/activity_log.php';
require_once __DIR__ . '/../includes/contact_crypto.php';
require_once __DIR__ . '/../includes/ip_block.php';

// Blocked addresses are refused before the page or JSON endpoint can render.
// CLI scripts (the monitoring job) are allowed to run so they can manage blocks.
if (PHP_SAPI !== 'cli') {
    security_enforce_ip_block($conn);
}
