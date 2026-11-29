<?php
$page_title = $page_title ?? 'Admin';
$show_admin_nav = $show_admin_nav ?? (function_exists('admin_is_logged_in') && admin_is_logged_in());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($page_title); ?> | RealEstate Admin</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/admin.css'); ?>">
</head>
<body class="admin-shell">
    <?php include __DIR__ . '/admin_nav.php'; ?>
    <main class="admin-main">
