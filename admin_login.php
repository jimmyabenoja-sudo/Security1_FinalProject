<?php
/**
 * The separate administrator portal has been retired.
 *
 * Administrators now sign in through the same login.php + email OTP flow as
 * buyers and sellers. Keep this endpoint as a redirect for old bookmarks.
 */

require_once 'config/db.php';
require_once 'includes/admin_auth.php';

if (admin_is_logged_in()) {
    header('Location: admin_dashboard.php');
    exit();
}

header('Location: login.php');
exit();
