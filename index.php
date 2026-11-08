<?php
$page_title = 'Exclusive Luxury Estates';
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

$is_logged_in = isset($_SESSION['user_id']);

$stmt = $conn->query("SELECT p.* FROM properties p
    INNER JOIN users u ON u.id_number = p.seller_id AND u.account_type = 'seller'
    WHERE p.status = 'available'
    ORDER BY p.created_at DESC, p.id DESC
    LIMIT 6");
$featured_listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Hero Section -->
<div class="home-hero">
    <div class="visual-top-badge" style="margin: 0 auto 16px auto;">
        <span class="badge-dot"></span>
        <span class="badge-gold-star">&#9733;</span>
        <span>Curated Real Estate Portfolio</span>
    </div>
    <h1>Find Your Sanctuary in <span>Architectural Luxury</span></h1>
    <p>Discover coastal sanctuaries, modern estates, and verified residential listings tailored for discerning clients worldwide.</p>
    <div class="hero-cta-row">
        <a href="login.php" class="btn btn-primary">
            <span>Client Portal</span>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-left:6px;">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
        <a href="register.php" class="btn btn-secondary">Explore Membership</a>
    </div>
</div>

<!-- Section Headline -->
<div class="section-headline">
    <span class="badge-pill">Available Listings</span>
    <h2>Properties from Our Sellers</h2>
    <p><?php echo $is_logged_in ? 'Browse the latest available properties listed by our verified sellers.' : 'Sign in to view full property details and contact the seller.'; ?></p>
</div>

<?php if (count($featured_listings) === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 48px; text-align: center; color: #64748b;">
        <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#127968;</div>
        <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">No listings available yet.</p>
        <p style="margin-bottom: 18px;">Please check back soon, or create an account to start your property search.</p>
        <a href="register.php" class="btn btn-primary" style="padding: 10px 24px;">Create Account</a>
    </div>
<?php else: ?>
    <!-- Property Showcase Grid -->
    <div class="property-grid">
        <?php foreach ($featured_listings as $p): ?>
            <?php
            $view_url = $is_logged_in ? 'property.php?id=' . (int) $p['id'] : 'login.php';
            $view_label = $is_logged_in ? 'View Details' : 'Log in to view';
            ?>
            <div class="property-card">
                <div class="property-img-wrapper">
                    <a href="<?php echo $view_url; ?>" aria-label="<?php echo $view_label; ?>">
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
                            <a href="<?php echo $view_url; ?>" style="color: inherit; text-decoration: none;"><?php echo htmlspecialchars($p['title']); ?></a>
                        </h3>
                        <div class="property-features">
                            <span><strong><?php echo (int) $p['beds']; ?></strong> Beds</span> &bull;
                            <span><strong><?php echo rtrim(rtrim(number_format((float) $p['baths'], 1), '0'), '.'); ?></strong> Baths</span> &bull;
                            <span><strong><?php echo number_format((int) $p['area_sqft']); ?></strong> sq ft</span>
                        </div>
                    </div>
                    <div class="property-footer-row">
                        <div class="property-price"><?php echo format_property_price($p['price'], $p['listing_type']); ?></div>
                        <a href="<?php echo $view_url; ?>" class="btn btn-primary" style="padding: 7px 16px; font-size: 13px;"><?php echo $view_label; ?></a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Value Propositions -->
<div class="props-grid">
    <div class="prop-card">
        <div class="prop-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
        </div>
        <div class="prop-text">
            <h3>Curated Luxury Living</h3>
            <p>Every listed residence passes architectural verification, title clearance, and luxury appraisal criteria.</p>
        </div>
    </div>

    <div class="prop-card">
        <div class="prop-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>
        <div class="prop-text">
            <h3>Bank-Grade Client Portal</h3>
            <p>Private client security questions, encrypted access, and verified credentials safeguard your real estate assets.</p>
        </div>
    </div>

    <div class="prop-card">
        <div class="prop-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 14 14"></polyline>
            </svg>
        </div>
        <div class="prop-text">
            <h3>Bespoke Concierge Advisory</h3>
            <p>Dedicated real estate managers facilitate seamless property viewings, valuations, and contract executions.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
