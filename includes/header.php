<?php
$page_title = $page_title ?? 'RealEstate';
$container_class = $container_class ?? 'container';
$logged_in = isset($_SESSION['user_id']);
$is_admin = (($_SESSION['role'] ?? '') === 'admin');
$is_buyer = (($_SESSION['account_type'] ?? '') === 'buyer');
$lockout_nav_disabled = !$logged_in && !empty($is_login_locked);

$unread_count = 0;
if ($logged_in && isset($conn) && $conn instanceof PDO) {
    try {
        $stmt = $conn->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0');
        $stmt->execute([$_SESSION['user_id']]);
        $unread_count = (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        $unread_count = 0;
    }
}

$unread_badge = $unread_count > 0
    ? '<span style="display:inline-flex; align-items:center; justify-content:center; min-width:18px; height:18px; padding:0 4px; margin-left:5px; background:#dc2626; color:#ffffff; border-radius:4px; font-size:11px; font-weight:800; line-height:1;">'
        . ($unread_count > 99 ? '99+' : $unread_count) . '</span>'
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | RealEstate</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>
<body>
    <header>
        <nav class="navbar">
            <a id="navLogoLink" class="logo<?php echo $lockout_nav_disabled ? ' is-disabled' : ''; ?>" <?php
                if ($logged_in) {
                    echo 'aria-disabled="true" tabindex="-1" style="cursor: default;"';
                } elseif ($lockout_nav_disabled) {
                    echo 'href="#" data-href="index.php" aria-disabled="true" tabindex="-1"';
                } else {
                    echo 'href="index.php"';
                }
            ?>>
                <span class="logo-badge">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5 12 3l9 7.5"></path>
                        <path d="M5 9.5V21h14V9.5"></path>
                        <path d="M9.5 21v-6h5v6"></path>
                    </svg>
                </span>
                <span>Real<span class="logo-gold">Estate</span></span>
            </a>
            <ul class="nav-links">
                <?php if ($logged_in): ?>
                    <?php if ($is_admin): ?>
                        <li><a href="index.php" class="nav-link-text">Home</a></li>
                        <li><a href="admin_dashboard.php" class="nav-link-text">Security Dashboard</a></li>
                        <li><a href="account_settings.php" class="nav-link-text">Account Settings</a></li>
                    <?php elseif ($is_buyer): ?>
                        <li><a href="buyer_home.php" class="nav-link-text">Home</a></li>
                        <li><a href="account_settings.php" class="nav-link-text">Account Settings</a></li>
                        <li><a href="favorites.php" class="nav-link-text">Favorites</a></li>
                        <li><a href="messages.php" class="nav-link-text">Messages<?php echo $unread_badge; ?></a></li>
                    <?php else: ?>
                        <li><a href="home.php" class="nav-link-text">Home</a></li>
                        <li><a href="seller_listings.php" class="nav-link-text">My Listings</a></li>
                        <li><a href="seller_messages.php" class="nav-link-text">Messages<?php echo $unread_badge; ?></a></li>
                        <li><a href="seller_transactions.php" class="nav-link-text">Transactions</a></li>
                        <li><a href="account_settings.php" class="nav-link-text">Account Settings</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $is_admin ? 'admin_logout.php' : 'logout.php'; ?>" class="nav-btn-outline">Log-out</a></li>
                <?php else: ?>
                    <li>
                        <a
                            <?php echo $lockout_nav_disabled ? 'href="#" data-href="index.php"' : 'href="index.php"'; ?>
                            id="navHomeLink"
                            class="nav-link-text<?php echo $lockout_nav_disabled ? ' is-disabled' : ''; ?>"
                            <?php echo $lockout_nav_disabled ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
                        >Home</a>
                    </li>
                    <li>
                        <a
                            <?php echo $lockout_nav_disabled ? 'href="#" data-href="register.php"' : 'href="register.php"'; ?>
                            id="navRegisterLink"
                            class="nav-link-text<?php echo $lockout_nav_disabled ? ' is-disabled' : ''; ?>"
                            <?php echo $lockout_nav_disabled ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
                        >Register</a>
                    </li>
                    <li><a href="login.php" class="nav-btn-solid">Log-in</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main class="<?php echo htmlspecialchars($container_class); ?>">
