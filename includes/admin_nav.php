<?php
/**
 * Shared admin top bar. Included by includes/admin_header.php and by the
 * public header when an administrator is signed in, so the navigation looks
 * exactly the same everywhere in the admin area.
 */
$show_admin_nav = $show_admin_nav ?? true;
$admin_display_name = $admin_display_name ?? (function_exists('admin_display_name')
    ? admin_display_name()
    : (trim((string) ($_SESSION['first_name'] ?? '') . ' ' . (string) ($_SESSION['last_name'] ?? '')) ?: ($_SESSION['username'] ?? 'Administrator')));

// Work out which navigation item matches the page being viewed. Several
// scripts belong to the same section (for example property.php is part of
// Listings for an administrator).
$admin_current_script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$admin_active_page = '';

if ($admin_current_script === 'admin_dashboard.php') {
    $admin_active_page = 'dashboard';
} elseif (in_array($admin_current_script, [
    'admin_listings.php',
    'admin_listing_delete.php',
    'seller_listing_form.php',
    'property.php',
], true)) {
    $admin_active_page = 'listings';
} elseif (in_array($admin_current_script, [
    'admin_sellers.php',
    'admin_seller_form.php',
    'admin_seller_save.php',
    'admin_seller_delete.php',
], true)) {
    $admin_active_page = 'sellers';
}

$admin_nav_items = [
    'dashboard' => [
        'label' => 'Dashboard',
        'href' => 'admin_dashboard.php',
        'icon' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
    ],
    'listings' => [
        'label' => 'Listings',
        'href' => 'admin_listings.php',
        'icon' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    ],
    'sellers' => [
        'label' => 'Sellers',
        'href' => 'admin_sellers.php',
        'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ],
];
?>
<header class="admin-topbar">
    <a class="admin-brand" href="<?php echo $show_admin_nav ? 'admin_dashboard.php' : 'index.php'; ?>">
        <span class="admin-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10.5 12 3l9 7.5"></path>
                <path d="M5 9.5V21h14V9.5"></path>
                <path d="M10 21v-6h4v6"></path>
            </svg>
        </span>
        <span><span class="admin-brand-gold">RealEstate</span> Admin</span>
    </a>
    <nav class="admin-nav">
        <?php if ($show_admin_nav): ?>
            <span class="admin-signed-in">
                Signed in as <strong><?php echo htmlspecialchars($admin_display_name); ?></strong>
            </span>
            <?php foreach ($admin_nav_items as $key => $item): ?>
                <a href="<?php echo $item['href']; ?>"
                   class="admin-nav-link<?php echo $admin_active_page === $key ? ' is-active' : ''; ?>"
                   <?php echo $admin_active_page === $key ? 'aria-current="page"' : ''; ?>>
                    <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?php echo $item['icon']; ?>
                    </svg>
                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                </a>
            <?php endforeach; ?>
            <a href="admin_logout.php" class="admin-logout">
                <svg class="admin-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Log out</span>
            </a>
        <?php else: ?>
            <a href="index.php">Back to site</a>
            <a href="login.php">Sign in</a>
        <?php endif; ?>
    </nav>
</header>
