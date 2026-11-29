<?php
$page_title = $page_title ?? 'RealEstate';
$container_class = $container_class ?? 'container';
$body_class = $body_class ?? '';
$logged_in = isset($_SESSION['user_id']);
$is_admin = (($_SESSION['role'] ?? '') === 'admin');
$is_buyer = (($_SESSION['account_type'] ?? '') === 'buyer');

// Administrators keep the dashboard look on pages that use the public header.
// Property details keep their light public layout; only the top bar is shared.
if ($logged_in && $is_admin
    && strpos(' ' . $body_class . ' ', ' admin-shell ') === false
    && strpos(' ' . $body_class . ' ', ' page-property ') === false) {
    $body_class = trim($body_class . ' admin-shell');
}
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

$current_script = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$nav_is_active = static function (array $pages) use ($current_script): bool {
    return in_array($current_script, $pages, true);
};
$nav_class = static function (array $pages, string $extra = '') use ($nav_is_active): string {
    $base = $nav_is_active($pages) ? 'nav-btn-solid is-active' : 'nav-link-text';
    return $extra !== '' ? $base . ' ' . $extra : $base;
};
$nav_aria_current = static function (array $pages) use ($nav_is_active): string {
    return $nav_is_active($pages) ? ' aria-current="page"' : '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | RealEstate</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/aos/aos.css?v=<?php echo filemtime(__DIR__ . '/../assets/vendor/aos/aos.css'); ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
    <link rel="stylesheet" href="assets/css/luxury.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/luxury.css'); ?>">
    <?php if ($logged_in && $is_admin): ?>
        <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/admin.css'); ?>">
    <?php endif; ?>
    <?php if (!empty($user_dashboard_styles)): ?>
        <link rel="stylesheet" href="assets/css/user-dashboard.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/user-dashboard.css'); ?>">
    <?php endif; ?>
</head>
<body class="<?php echo htmlspecialchars($body_class); ?>">
    <?php if ($logged_in && $is_admin): ?>
        <?php include __DIR__ . '/admin_nav.php'; ?>
    <?php else: ?>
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
                    <?php if ($is_buyer): ?>
                        <li><a href="buyer_dashboard.php" class="<?php echo $nav_class(['buyer_dashboard.php']); ?>"<?php echo $nav_aria_current(['buyer_dashboard.php']); ?>>Dashboard</a></li>
                        <li><a href="buyer_home.php" class="<?php echo $nav_class(['buyer_home.php', 'property.php']); ?>"<?php echo $nav_aria_current(['buyer_home.php', 'property.php']); ?>>Home</a></li>
                        <li><a href="account_settings.php" class="<?php echo $nav_class(['account_settings.php', 'change_password.php']); ?>"<?php echo $nav_aria_current(['account_settings.php', 'change_password.php']); ?>>Account Settings</a></li>
                        <li><a href="favorites.php" class="<?php echo $nav_class(['favorites.php']); ?>"<?php echo $nav_aria_current(['favorites.php']); ?>>Favorites</a></li>
                        <li><a href="messages.php" class="<?php echo $nav_class(['messages.php', 'buyer_chat.php']); ?>"<?php echo $nav_aria_current(['messages.php', 'buyer_chat.php']); ?>>Messages<?php echo $unread_badge; ?></a></li>
                    <?php else: ?>
                        <li><a href="seller_dashboard.php" class="<?php echo $nav_class(['seller_dashboard.php']); ?>"<?php echo $nav_aria_current(['seller_dashboard.php']); ?>>Dashboard</a></li>
                        <li><a href="home.php" class="<?php echo $nav_class(['home.php', 'property.php']); ?>"<?php echo $nav_aria_current(['home.php', 'property.php']); ?>>Home</a></li>
                        <li><a href="seller_listings.php" class="<?php echo $nav_class(['seller_listings.php', 'seller_listing_form.php']); ?>"<?php echo $nav_aria_current(['seller_listings.php', 'seller_listing_form.php']); ?>>My Listings</a></li>
                        <li><a href="seller_messages.php" class="<?php echo $nav_class(['seller_messages.php', 'seller_chat.php']); ?>"<?php echo $nav_aria_current(['seller_messages.php', 'seller_chat.php']); ?>>Messages<?php echo $unread_badge; ?></a></li>
                        <li><a href="seller_transactions.php" class="<?php echo $nav_class(['seller_transactions.php']); ?>"<?php echo $nav_aria_current(['seller_transactions.php']); ?>>Transactions</a></li>
                        <li><a href="account_settings.php" class="<?php echo $nav_class(['account_settings.php', 'change_password.php']); ?>"<?php echo $nav_aria_current(['account_settings.php', 'change_password.php']); ?>>Account Settings</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $is_admin ? 'admin_logout.php' : 'logout.php'; ?>" class="nav-btn-outline">Log-out</a></li>
                <?php else: ?>
                    <li>
                        <a
                            <?php echo $lockout_nav_disabled ? 'href="#" data-href="index.php"' : 'href="index.php"'; ?>
                            id="navHomeLink"
                            class="<?php echo $nav_class(['index.php', ''], $lockout_nav_disabled ? 'is-disabled' : ''); ?>"
                            <?php echo $nav_aria_current(['index.php', '']); ?>
                            <?php echo $lockout_nav_disabled ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
                        >Home</a>
                    </li>
                    <li>
                        <a
                            <?php echo $lockout_nav_disabled ? 'href="#" data-href="register.php"' : 'href="register.php"'; ?>
                            id="navRegisterLink"
                            class="<?php echo $nav_class(['register.php'], $lockout_nav_disabled ? 'is-disabled' : ''); ?>"
                            <?php echo $nav_aria_current(['register.php']); ?>
                            <?php echo $lockout_nav_disabled ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
                        >Register</a>
                    </li>
                    <li>
                        <a
                            href="login.php"
                            class="<?php echo $nav_class(['login.php', 'verify_otp.php', 'forgot_password.php']); ?>"
                            <?php echo $nav_aria_current(['login.php', 'verify_otp.php', 'forgot_password.php']); ?>
                        >Log-in</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <?php endif; ?>
    <main class="<?php echo htmlspecialchars($container_class); ?>">
