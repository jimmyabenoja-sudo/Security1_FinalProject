<?php
require_once 'config/db.php';

$timed_out = isset($_GET['timeout']) && $_GET['timeout'] === '1';

if (isset($_SESSION['user_id'])) {
    $is_admin = (string) ($_SESSION['role'] ?? 'user') === 'admin';

    activity_log(
        $conn,
        $is_admin ? 'ADMIN_LOGOUT' : 'LOGOUT',
        [
            'timed_out' => $timed_out,
            'account_type' => $_SESSION['account_type'] ?? null,
            'role' => $_SESSION['role'] ?? null,
        ],
        $_SESSION['user_id'],
        $_SESSION['username'] ?? null
    );
}

session_security_no_cache_headers();
session_security_destroy();

if ($timed_out) {
    header('Location: login.php?error=' . urlencode('Your session expired due to inactivity. Please log in again.'));
} else {
    header('Location: index.php');
}
exit();
