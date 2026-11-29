<?php
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

if (isset($_SESSION['user_id']) && ($_SESSION['account_type'] ?? '') === 'buyer') {
    header('Location: buyer_home.php');
    exit();
}

$page_title = isset($_SESSION['user_id']) ? 'Seller Home' : 'Client Dashboard';

include 'includes/header.php';

$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : 'Guest';
$user_id = $is_logged_in ? $_SESSION['user_id'] : '';

$seller_stats = ['total' => 0, 'available' => 0, 'sold' => 0];
$seller_listings = [];
$guest_listings = [];

if ($is_logged_in) {
    $stmt = $conn->prepare('SELECT COUNT(*) AS total,
            COALESCE(SUM(status = "available"), 0) AS available,
            COALESCE(SUM(status = "sold"), 0) AS sold
        FROM properties WHERE seller_id = ?');
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($stats) {
        $seller_stats = [
            'total' => (int) $stats['total'],
            'available' => (int) $stats['available'],
            'sold' => (int) $stats['sold'],
        ];
    }

    $stmt = $conn->prepare('SELECT * FROM properties WHERE seller_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$user_id]);
    $seller_listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Guests only see available listings owned by registered seller accounts.
    $stmt = $conn->query("SELECT p.* FROM properties p
        INNER JOIN users u ON u.id_number = p.seller_id AND u.account_type = 'seller'
        WHERE p.status = 'available'
        ORDER BY p.created_at DESC, p.id DESC
        LIMIT 6");
    $guest_listings = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php if ($is_logged_in): ?>
    <!-- Logged In Seller Header -->
    <div class="dashboard-welcome">
        <div class="welcome-info">
            <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
                <span class="badge-dot" style="margin-right: 4px;"></span> Verified Client Portfolio
            </div>
            <h1>Welcome, <span><?php echo htmlspecialchars($username); ?></span></h1>
            <p>Member ID: #<?php echo htmlspecialchars($user_id); ?> &bull; Private Client Tier &bull; Real-time Market Access</p>
        </div>
        <div class="welcome-actions">
            <a href="change_password.php" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 6px;">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                Security Settings
            </a>
            <a href="logout.php" class="btn btn-primary" style="font-size: 13.5px; padding: 9px 18px; background: linear-gradient(135deg, #ef4444, #dc2626);">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 6px;">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Sign Out
            </a>
        </div>
    </div>

    <!-- Portfolio Metrics Grid -->
    <div class="visual-stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 34px;">
        <div class="stat-glass-card" style="background: #ffffff; border: 1px solid #e2e8f0; box-shadow: var(--shadow-sm); padding: 18px 20px;">
            <div class="stat-value" style="color: var(--primary); font-size: 24px;"><?php echo $seller_stats['total']; ?> Listing<?php echo $seller_stats['total'] === 1 ? '' : 's'; ?></div>
            <div class="stat-label" style="color: var(--text-muted); font-size: 12.5px;">Total Published Listings</div>
        </div>
        <div class="stat-glass-card" style="background: #ffffff; border: 1px solid #e2e8f0; box-shadow: var(--shadow-sm); padding: 18px 20px;">
            <div class="stat-value" style="color: var(--brand-blue); font-size: 24px;"><?php echo $seller_stats['available']; ?> Available</div>
            <div class="stat-label" style="color: var(--text-muted); font-size: 12.5px;">Live Listings Buyers Can See</div>
        </div>
        <div class="stat-glass-card" style="background: #ffffff; border: 1px solid #e2e8f0; box-shadow: var(--shadow-sm); padding: 18px 20px;">
            <div class="stat-value" style="color: var(--success); font-size: 24px;"><?php echo $seller_stats['sold']; ?> Sold / Rented</div>
            <div class="stat-label" style="color: var(--text-muted); font-size: 12.5px;">Closed Listings in Your History</div>
        </div>
    </div>
<?php else: ?>
    <!-- Guest Hero Banner -->
    <div class="home-hero">
        <div class="visual-top-badge" style="margin: 0 auto 16px auto;">
            <span class="badge-dot"></span>
            <span class="badge-gold-star">&#9733;</span>
            <span>Premier Real Estate Management</span>
        </div>
        <h1>Find Your Perfect <span>Dream Home</span></h1>
        <p>Browse properties listed by our verified sellers. Sign in to view full details, save favorites, and message the seller.</p>
        <div class="hero-cta-row">
            <a href="login.php" class="btn btn-primary">Sign In to Account</a>
            <a href="register.php" class="btn btn-secondary">Create Account</a>
        </div>
    </div>
<?php endif; ?>

<?php if ($is_logged_in): ?>
    <!-- Seller Home Listings -->
    <div class="section-headline">
        <span class="badge-pill">My Portfolio</span>
        <h2>My Listings</h2>
        <p>All <?php echo count($seller_listings); ?> listing<?php echo count($seller_listings) === 1 ? '' : 's'; ?> you have posted, newest first. Use Manage to edit a listing.</p>
    </div>

    <?php if (count($seller_listings) === 0): ?>
        <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 48px; text-align: center; color: #64748b; margin-bottom: 30px;">
            <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#127968;</div>
            <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">No listings yet.</p>
            <p style="margin-bottom: 18px;">Add your first property so buyers can find and message you.</p>
            <a href="seller_listing_form.php" class="btn btn-primary" style="padding: 10px 24px;">+ Add New Listing</a>
        </div>
    <?php else: ?>
        <div class="property-grid">
            <?php foreach ($seller_listings as $p): ?>
                <?php $status_badge = property_status_badge($p['status']); ?>
                <div class="property-card">
                    <div class="property-img-wrapper">
                        <a href="property.php?id=<?php echo (int) $p['id']; ?>">
                            <img src="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="property-img">
                        </a>
                        <button type="button" class="property-image-zoom"
                                data-full-image="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>"
                                data-image-alt="<?php echo htmlspecialchars($p['title']); ?>"
                                aria-label="View full photo of <?php echo htmlspecialchars($p['title']); ?>"
                                title="View full photo">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <line x1="16.5" y1="16.5" x2="21" y2="21"></line>
                                <line x1="8" y1="11" x2="14" y2="11"></line>
                                <line x1="11" y1="8" x2="11" y2="14"></line>
                            </svg>
                        </button>
                        <span class="property-tag-badge"><?php echo htmlspecialchars(property_type_label($p['property_type'])); ?></span>
                        <span class="property-status-badge" style="background: <?php echo $status_badge['background']; ?>; color: <?php echo $status_badge['color']; ?>;">
                            <?php echo $status_badge['label']; ?>
                        </span>
                    </div>
                    <div class="property-body">
                        <div>
                            <div class="property-location">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <?php echo htmlspecialchars($p['city']); ?>
                            </div>
                            <h3 class="property-title"><?php echo htmlspecialchars($p['title']); ?></h3>
                            <div class="property-features">
                                <span><strong><?php echo (int) $p['beds']; ?></strong> Beds</span> &bull;
                                <span><strong><?php echo rtrim(rtrim(number_format((float) $p['baths'], 1), '0'), '.'); ?></strong> Baths</span> &bull;
                                <span><strong><?php echo number_format((int) $p['area_sqft']); ?></strong> sq ft</span>
                            </div>
                        </div>
                        <div class="property-footer-row">
                            <div class="property-price"><?php echo format_property_price($p['price'], $p['listing_type']); ?></div>
                            <a href="seller_listing_form.php?id=<?php echo (int) $p['id']; ?>" class="badge-pill" style="margin: 0; background: #eff6ff; color: #1d4ed8; text-decoration: none;">Manage</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="seller_listings.php" class="btn btn-secondary" style="padding: 10px 24px;">Manage All My Listings</a>
        </div>
    <?php endif; ?>
<?php else: ?>
    <!-- Guest Listings -->
    <div class="section-headline">
        <span class="badge-pill">Available Listings</span>
        <h2>Properties from Our Sellers</h2>
        <p>Sign in to view full property details and contact the seller.</p>
    </div>

    <?php if (count($guest_listings) === 0): ?>
        <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 48px; text-align: center; color: #64748b;">
            <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#127968;</div>
            <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">No listings available yet.</p>
            <p style="margin-bottom: 18px;">Please check back soon, or create an account to start your property search.</p>
            <a href="register.php" class="btn btn-primary" style="padding: 10px 24px;">Create Account</a>
        </div>
    <?php else: ?>
        <div class="property-grid">
            <?php foreach ($guest_listings as $p): ?>
                <div class="property-card">
                    <div class="property-img-wrapper">
                        <a href="login.php" aria-label="Log in to view details">
                            <img src="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="property-img">
                        </a>
                        <button type="button" class="property-image-zoom"
                                data-full-image="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>"
                                data-image-alt="<?php echo htmlspecialchars($p['title']); ?>"
                                aria-label="View full photo of <?php echo htmlspecialchars($p['title']); ?>"
                                title="View full photo">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <line x1="16.5" y1="16.5" x2="21" y2="21"></line>
                                <line x1="8" y1="11" x2="14" y2="11"></line>
                                <line x1="11" y1="8" x2="11" y2="14"></line>
                            </svg>
                        </button>
                        <span class="property-tag-badge"><?php echo htmlspecialchars(property_type_label($p['property_type'])); ?></span>
                        <span class="property-status-badge"><?php echo $p['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?></span>
                    </div>
                    <div class="property-body">
                        <div>
                            <div class="property-location">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <?php echo htmlspecialchars($p['city']); ?>
                            </div>
                            <h3 class="property-title">
                                <a href="login.php" style="color: inherit; text-decoration: none;"><?php echo htmlspecialchars($p['title']); ?></a>
                            </h3>
                            <div class="property-features">
                                <span><strong><?php echo (int) $p['beds']; ?></strong> Beds</span> &bull;
                                <span><strong><?php echo rtrim(rtrim(number_format((float) $p['baths'], 1), '0'), '.'); ?></strong> Baths</span> &bull;
                                <span><strong><?php echo number_format((int) $p['area_sqft']); ?></strong> sq ft</span>
                            </div>
                        </div>
                        <div class="property-footer-row">
                            <div class="property-price"><?php echo format_property_price($p['price'], $p['listing_type']); ?></div>
                            <a href="login.php" class="badge-pill" style="margin: 0; background: #eff6ff; color: #1d4ed8; text-decoration: none;">Log in to view</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="login.php" class="btn btn-primary" style="padding: 10px 26px;">Log in to View Details</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
