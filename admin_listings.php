<?php
/**
 * Admin listing management.
 *
 * Administrators can review every seller listing, see which buyers inquired
 * about each property, edit a listing, or remove it (including its photos and
 * related inquiry/transaction rows).
 */

$page_title = 'Seller Listings';
require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/helpers.php';

admin_require_login($conn);

$search = trim((string) ($_GET['q'] ?? ''));
$success = trim((string) ($_GET['success'] ?? ''));
$error = trim((string) ($_GET['error'] ?? ''));

$sql = "SELECT p.*,
        u.username AS seller_username,
        u.email AS seller_email,
        (SELECT COUNT(DISTINCT m.sender_id)
            FROM messages m
            WHERE m.property_id = p.id AND m.sender_id <> p.seller_id) AS inquiry_count
    FROM properties p
    LEFT JOIN users u ON u.id_number = p.seller_id
    WHERE 1=1";
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $sql .= ' AND (p.title LIKE ? OR p.city LIKE ? OR p.address LIKE ?
        OR p.seller_name LIKE ? OR u.username LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql .= ' ORDER BY p.created_at DESC, p.id DESC';

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_inquiries = 0;
foreach ($listings as &$listing) {
    $listing['inquirers'] = property_inquirers($conn, (int) $listing['id'], $listing['seller_id']);
    $listing['inquiry_count'] = count($listing['inquirers']);
    $total_inquiries += $listing['inquiry_count'];
}
unset($listing);

$seller_count = count(array_unique(array_column($listings, 'seller_id')));

$show_admin_nav = true;
include 'includes/admin_header.php';
?>

<div class="security-dashboard-head" style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:22px;">
    <div>
        <div class="portal-tag security-tag">Listing Management</div>
        <h1 style="margin:6px 0 4px;">Seller Listings</h1>
        <p style="margin:0; color:#94a3b8; font-size:13.5px;">
            Review every listing posted by sellers, the buyers who inquired, and moderate listings.
        </p>
    </div>
    <div class="admin-head-actions">
        <a href="admin_sellers.php" class="btn btn-secondary admin-btn-ghost">Manage Sellers</a>
        <a href="admin_dashboard.php" class="btn btn-secondary admin-btn-ghost">Security Dashboard</a>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success" role="alert" style="margin-bottom:18px;">
        <span><?php echo htmlspecialchars($success); ?></span>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert" style="margin-bottom:18px;">
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<div class="admin-stat-grid">
    <div class="admin-stat">
        <div class="admin-stat-label">Listings</div>
        <div class="admin-stat-value"><?php echo number_format(count($listings)); ?></div>
        <div class="admin-stat-foot">All seller-posted properties</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Sellers</div>
        <div class="admin-stat-value"><?php echo number_format($seller_count); ?></div>
        <div class="admin-stat-foot">Sellers with listings</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Buyer inquiries</div>
        <div class="admin-stat-value"><?php echo number_format($total_inquiries); ?></div>
        <div class="admin-stat-foot">Unique buyers who messaged</div>
    </div>
</div>

<div class="admin-card" style="padding:18px 18px 6px; margin-bottom:18px;">
    <form action="admin_listings.php" method="get" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1 1 280px;">
            <label for="listing-search" style="display:block; font-size:12px; font-weight:700; color:#cbd5e1; margin-bottom:6px;">Search listings</label>
            <input type="text" id="listing-search" name="q" value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Title, city, address, seller name, or username"
                   autocomplete="off"
                   style="width:100%; padding:9px 12px; border:1px solid rgba(148,163,184,0.35); border-radius:8px; font-size:13px;">
        </div>
        <button type="submit" class="btn btn-primary" style="padding:9px 18px;">Search</button>
        <?php if ($search !== ''): ?>
            <a href="admin_listings.php" class="btn btn-secondary admin-btn-ghost">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card">
    <?php if (!$listings): ?>
        <div class="admin-empty">No seller listings found.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Seller</th>
                        <th>Type / Price</th>
                        <th>Status</th>
                        <th>Buyer inquiries</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listings as $listing): ?>
                        <?php $status = property_status_badge($listing['status']); ?>
                        <tr>
                            <td style="min-width:220px;">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <img src="<?php echo htmlspecialchars(property_image_url($listing['image'])); ?>"
                                         alt="<?php echo htmlspecialchars($listing['title']); ?>"
                                         style="width:64px; height:48px; object-fit:cover; border-radius:8px; flex-shrink:0;">
                                    <div>
                                        <a href="property.php?id=<?php echo (int) $listing['id']; ?>"
                                           style="font-weight:700; color:#f1f5f9; text-decoration:none;">
                                            <?php echo htmlspecialchars($listing['title']); ?>
                                        </a>
                                        <div style="font-size:12px; color:#94a3b8; margin-top:2px;">
                                            #<?php echo (int) $listing['id']; ?> &bull;
                                            <?php echo htmlspecialchars($listing['city']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600;"><?php echo htmlspecialchars($listing['seller_name']); ?></div>
                                <div style="font-size:12px; color:#94a3b8;">
                                    <?php echo htmlspecialchars($listing['seller_id']); ?>
                                    <?php if (!empty($listing['seller_username'])): ?>
                                        &bull; @<?php echo htmlspecialchars($listing['seller_username']); ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <div><?php echo htmlspecialchars(property_type_label($listing['property_type'])); ?></div>
                                <div style="font-size:12px; color:#94a3b8;">
                                    <?php echo $listing['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?> &bull;
                                    <?php echo format_property_price($listing['price'], $listing['listing_type']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="admin-pill" style="background: <?php echo $status['background']; ?>; color: <?php echo $status['color']; ?>;">
                                    <?php echo $status['label']; ?>
                                </span>
                            </td>
                            <td style="min-width:200px;">
                                <?php if ($listing['inquiry_count'] === 0): ?>
                                    <span style="font-size:12.5px; color:#94a3b8;">No inquiries yet</span>
                                <?php else: ?>
                                    <details>
                                        <summary style="cursor:pointer; font-weight:600; color:#7dd3fc; font-size:12.5px;">
                                            <?php echo (int) $listing['inquiry_count']; ?> buyer<?php echo $listing['inquiry_count'] === 1 ? '' : 's'; ?>
                                        </summary>
                                        <div style="margin-top:8px; display:grid; gap:6px;">
                                            <?php foreach ($listing['inquirers'] as $inquirer): ?>
                                                <div style="font-size:12px; color:#cbd5e1; padding:6px 8px; background:rgba(255,255,255,0.05); border:1px solid rgba(148,163,184,0.18); border-radius:6px;">
                                                    <strong style="color:#f1f5f9;"><?php echo htmlspecialchars($inquirer['display_name']); ?></strong>
                                                    <?php if (!empty($inquirer['username'])): ?>
                                                        <span style="color:#94a3b8;">(@<?php echo htmlspecialchars($inquirer['username']); ?>)</span>
                                                    <?php endif; ?>
                                                    <div style="color:#94a3b8; margin-top:2px;">
                                                        <?php echo (int) $inquirer['message_count']; ?> message<?php echo (int) $inquirer['message_count'] === 1 ? '' : 's'; ?>
                                                        &bull; last <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($inquirer['last_inquiry']))); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a href="property.php?id=<?php echo (int) $listing['id']; ?>"
                                   class="btn admin-btn-view">View</a>
                                <a href="seller_listing_form.php?id=<?php echo (int) $listing['id']; ?>"
                                   class="btn admin-btn-edit">Edit</a>
                                <form action="admin_listing_delete.php" method="POST" style="display:inline; margin:0;"
                                      onsubmit="return confirm('Delete this listing and all of its inquiries? This cannot be undone.');">
                                    <input type="hidden" name="property_id" value="<?php echo (int) $listing['id']; ?>">
                                    <button type="submit" class="btn admin-btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/admin_footer.php'; ?>
