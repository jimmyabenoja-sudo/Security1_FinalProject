<?php
require_once 'config/db.php';
require_once 'includes/admin_auth.php';

if (admin_is_logged_in()) {
    activity_log(
        $conn,
        'ADMIN_LOGOUT',
        [
            'user_id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? null,
            'role' => $_SESSION['role'] ?? null,
        ],
        $_SESSION['user_id'] ?? null,
        $_SESSION['username'] ?? null
    );
}

session_security_no_cache_headers();
session_security_destroy();

header('Location: login.php?success=' . urlencode('You have been signed out.'));
exit();
