<?php
$page_title = $page_title ?? 'Admin';
$show_admin_nav = $show_admin_nav ?? (function_exists('admin_is_logged_in') && admin_is_logged_in());
$admin_display_name = function_exists('admin_display_name')
    ? admin_display_name()
    : (trim((string) ($_SESSION['first_name'] ?? '') . ' ' . (string) ($_SESSION['last_name'] ?? '')) ?: ($_SESSION['username'] ?? 'Administrator'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($page_title); ?> | RealEstate Admin</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>
<body class="admin-shell">
    <header class="admin-topbar">
        <a class="admin-brand" href="<?php echo $show_admin_nav ? 'admin_dashboard.php' : 'index.php'; ?>">
            <span class="admin-brand-gold">RealEstate</span> Admin
        </a>
        <nav class="admin-nav">
            <?php if ($show_admin_nav): ?>
                <span style="color: #94a3b8; font-size: 12.5px; padding: 0 4px;">
                    Signed in as <strong style="color: #e2e8f0;"><?php echo htmlspecialchars($admin_display_name); ?></strong>
                </span>
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="index.php" target="_blank" rel="noopener">View site</a>
                <a href="admin_logout.php" class="admin-logout">Log out</a>
            <?php else: ?>
                <a href="index.php">Back to site</a>
                <a href="login.php">Sign in</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="admin-main">
