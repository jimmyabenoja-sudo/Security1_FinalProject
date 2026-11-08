<?php
$page_title = 'My Favorites';
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'buyer') {
    header('Location: home.php');
    exit();
}

$member_id = $_SESSION['user_id'];

$stmt = $conn->prepare('SELECT p.*, f.created_at AS saved_at
    FROM favorites f
    JOIN properties p ON p.id = f.property_id
    WHERE f.buyer_id = ?
    ORDER BY f.created_at DESC, f.id DESC');
$stmt->execute([$member_id]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

function favorites_price($price, $listing_type)
{
    $formatted = '&#8369;' . number_format((float) $price, 0);
    return $listing_type === 'rent' ? $formatted . ' / month' : $formatted;
}

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(220,38,38,0.22); color: #fca5a5; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> Saved Properties
        </div>
        <h1>My <span>Favorites</span></h1>
        <p><?php echo count($properties); ?> propert<?php echo count($properties) === 1 ? 'y' : 'ies'; ?> saved to your account.</p>
    </div>
    <div class="welcome-actions">
        <a href="buyer_home.php" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;">Browse Properties</a>
    </div>
</div>

<?php if (count($properties) === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 44px; text-align: center; color: #64748b;">
        <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#9825;</div>
        <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">You have no favorites yet.</p>
        <p style="margin-bottom: 18px;">Open a property and click &ldquo;Save to Favorites&rdquo; to keep it here.</p>
        <a href="buyer_home.php" class="btn btn-primary" style="padding: 10px 24px;">Find a Property</a>
    </div>
<?php else: ?>
    <div class="property-grid">
        <?php foreach ($properties as $p): ?>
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
                    <span class="property-tag-badge"><?php echo htmlspecialchars(ucfirst($p['property_type'])); ?></span>
                    <?php if ($p['status'] === 'sold'): ?>
                        <span class="property-status-badge" style="background: #ef4444;">Sold</span>
                    <?php elseif ($p['status'] === 'occupied'): ?>
                        <span class="property-status-badge" style="background: #d97706;">Occupied</span>
                    <?php elseif ($p['status'] === 'unavailable'): ?>
                        <span class="property-status-badge" style="background: #64748b;">Unavailable</span>
                    <?php else: ?>
                        <span class="property-status-badge"><?php echo $p['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?></span>
                    <?php endif; ?>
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
                            <a href="property.php?id=<?php echo (int) $p['id']; ?>" style="color: inherit; text-decoration: none;">
                                <?php echo htmlspecialchars($p['title']); ?>
                            </a>
                        </h3>
                        <div class="property-features">
                            <span><strong><?php echo (int) $p['beds']; ?></strong> Beds</span> &bull;
                            <span><strong><?php echo rtrim(rtrim(number_format((float) $p['baths'], 1), '0'), '.'); ?></strong> Baths</span> &bull;
                            <span><strong><?php echo number_format((int) $p['area_sqft']); ?></strong> sq ft</span>
                        </div>
                    </div>
                    <div class="property-footer-row">
                        <div class="property-price"><?php echo favorites_price($p['price'], $p['listing_type']); ?></div>
                        <form action="favorite_toggle.php" method="POST" style="margin: 0;">
                            <input type="hidden" name="property_id" value="<?php echo (int) $p['id']; ?>">
                            <input type="hidden" name="back" value="favorites.php">
                            <button type="submit" style="background: none; border: none; cursor: pointer; color: #dc2626; font-weight: 700; font-size: 13px;">
                                Remove
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
