<?php
$page_title = 'Exclusive Luxury Estates';
$container_class = 'home-main';
$body_class = 'page-home';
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

<!-- Full-width architectural hero -->
<section class="lux-hero" aria-label="Curated luxury real estate portfolio">
    <div class="lux-hero-inner">
        <div class="lux-hero-badge" data-aos="fade-up">
            <span class="lux-hero-star" aria-hidden="true">&#9733;</span>
            <span>Curated Real Estate Portfolio</span>
        </div>

        <h1 class="lux-hero-title" data-aos="fade-up" data-aos-delay="90">
            Find Your Sanctuary in <span>Architectural Luxury</span>
        </h1>

        <p class="lux-hero-copy" data-aos="fade-up" data-aos-delay="170">
            Discover coastal sanctuaries, modern estates, and verified residential listings tailored for discerning clients worldwide.
        </p>

        <div class="lux-hero-actions" data-aos="fade-up" data-aos-delay="250">
            <a href="login.php" class="lux-btn lux-btn-primary">
                <span>Client Portal</span>
                <span class="lux-btn-arrow" aria-hidden="true">&rarr;</span>
            </a>
            <a href="register.php" class="lux-btn lux-btn-outline">Explore Membership</a>
        </div>
    </div>
</section>

<!-- Listings -->
<section class="lux-listings">
    <div class="lux-container">
        <div class="lux-section-head" data-aos="fade-up">
            <span class="lux-eyebrow">Available Listings</span>
            <h2>Properties from Our Sellers</h2>
            <p><?php echo $is_logged_in ? 'Browse the latest available properties listed by our verified sellers.' : 'Sign in to view full property details and contact the seller.'; ?></p>
        </div>

        <?php if (count($featured_listings) === 0): ?>
            <div class="lux-empty-state" data-aos="fade-up" data-aos-delay="90">
                <div class="lux-empty-icon" aria-hidden="true">&#127968;</div>
                <h3>No listings available yet.</h3>
                <p>Please check back soon, or create an account to start your property search with our concierge team.</p>
                <a href="register.php" class="lux-btn lux-btn-primary">Create Account</a>
            </div>
        <?php else: ?>
            <!-- Property Showcase Grid -->
            <div class="property-grid">
                <?php foreach ($featured_listings as $p): ?>
                    <?php
                    $view_url = $is_logged_in ? 'property.php?id=' . (int) $p['id'] : 'login.php';
                    $view_label = $is_logged_in ? 'View Details' : 'Log in to view';
                    ?>
                    <div class="property-card" data-aos="fade-up">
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
    </div>
</section>

<!-- Value Propositions -->
<section class="lux-values" aria-label="Why choose RealEstate">
    <div class="lux-container">
        <div class="props-grid">
            <div class="prop-card" data-aos="fade-up">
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

            <div class="prop-card" data-aos="fade-up" data-aos-delay="80">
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

            <div class="prop-card" data-aos="fade-up" data-aos-delay="160">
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
    </div>
</section>

<?php include 'includes/footer.php'; ?>
