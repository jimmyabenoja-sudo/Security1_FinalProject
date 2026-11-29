<?php
/**
 * Admin seller management.
 *
 * Deleting a seller removes the account, every listing they posted, and the
 * related gallery photos, inquiries, favorites, transactions and activity.
 */

$page_title = 'Manage Sellers';
require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/helpers.php';

admin_require_login($conn);

$search = trim((string) ($_GET['q'] ?? ''));
$success = trim((string) ($_GET['success'] ?? ''));
$error = trim((string) ($_GET['error'] ?? ''));

$sql = "SELECT u.id_number, u.username, u.first_name, u.last_name, u.email, u.created_at,
        (SELECT COUNT(*) FROM properties p WHERE p.seller_id = u.id_number) AS listing_count,
        (SELECT COUNT(DISTINCT m.sender_id)
            FROM messages m
            INNER JOIN properties p2 ON p2.id = m.property_id
            WHERE p2.seller_id = u.id_number AND m.sender_id <> u.id_number) AS inquiry_count
    FROM users u
    WHERE u.account_type = 'seller' AND u.role <> 'admin'";
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $sql .= ' AND (u.username LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.id_number LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql .= ' ORDER BY u.created_at DESC, u.username ASC';

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_listings = 0;
foreach ($sellers as $seller) {
    $total_listings += (int) $seller['listing_count'];
}

$show_admin_nav = true;
include 'includes/admin_header.php';
?>

<div class="security-dashboard-head" style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:22px;">
    <div>
        <div class="portal-tag security-tag">Account Management</div>
        <h1 style="margin:6px 0 4px;">Manage Sellers</h1>
        <p style="margin:0; color:#94a3b8; font-size:13.5px;">
            Deleting a seller also deletes every listing they posted and all related inquiries.
        </p>
    </div>
    <div class="admin-head-actions">
        <a href="admin_seller_form.php" class="btn btn-primary">Add Seller</a>
        <a href="admin_listings.php" class="btn btn-secondary admin-btn-ghost">All Listings</a>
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
        <div class="admin-stat-label">Sellers</div>
        <div class="admin-stat-value"><?php echo number_format(count($sellers)); ?></div>
        <div class="admin-stat-foot">Registered seller accounts</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Their listings</div>
        <div class="admin-stat-value"><?php echo number_format($total_listings); ?></div>
        <div class="admin-stat-foot">Deleted with the seller</div>
    </div>
</div>

<div class="admin-card" style="padding:18px 18px 6px; margin-bottom:18px;">
    <form action="admin_sellers.php" method="get" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1 1 280px;">
            <label for="seller-search" style="display:block; font-size:12px; font-weight:700; color:#cbd5e1; margin-bottom:6px;">Search sellers</label>
            <input type="text" id="seller-search" name="q" value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Name, username, email, or ID"
                   autocomplete="off"
                   style="width:100%; padding:9px 12px; border:1px solid rgba(148,163,184,0.35); border-radius:8px; font-size:13px;">
        </div>
        <button type="submit" class="btn btn-primary" style="padding:9px 18px;">Search</button>
        <?php if ($search !== ''): ?>
            <a href="admin_sellers.php" class="btn btn-secondary admin-btn-ghost">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card">
    <?php if (!$sellers): ?>
        <div class="admin-empty">No seller accounts found.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Seller</th>
                        <th>Email</th>
                        <th>Listings</th>
                        <th>Buyer inquiries</th>
                        <th>Joined</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sellers as $seller): ?>
                        <?php
                        $display_name = trim(($seller['first_name'] ?? '') . ' ' . ($seller['last_name'] ?? ''));
                        if ($display_name === '') {
                            $display_name = $seller['username'];
                        }
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight:700; color:#f1f5f9;"><?php echo htmlspecialchars($display_name); ?></div>
                                <div style="font-size:12px; color:#94a3b8;">
                                    @<?php echo htmlspecialchars($seller['username']); ?> &bull;
                                    <?php echo htmlspecialchars($seller['id_number']); ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($seller['email']); ?></td>
                            <td>
                                <a href="admin_listings.php?q=<?php echo urlencode($seller['username']); ?>"
                                   style="color:#7dd3fc; font-weight:700; text-decoration:none;">
                                    <?php echo (int) $seller['listing_count']; ?>
                                </a>
                            </td>
                            <td><?php echo (int) $seller['inquiry_count']; ?></td>
                            <td style="white-space:nowrap;">
                                <?php echo htmlspecialchars(date('M j, Y', strtotime($seller['created_at']))); ?>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a href="admin_listings.php?q=<?php echo urlencode($seller['username']); ?>"
                                   class="btn admin-btn-view">Listings</a>
                                <a href="admin_seller_form.php?id=<?php echo urlencode($seller['id_number']); ?>"
                                   class="btn admin-btn-edit">Edit</a>
                                <form action="admin_seller_delete.php" method="POST" style="display:inline; margin:0;"
                                      onsubmit="return confirm('Delete this seller, their <?php echo (int) $seller['listing_count']; ?> listing(s), and all related inquiries? This cannot be undone.');">
                                    <input type="hidden" name="seller_id" value="<?php echo htmlspecialchars($seller['id_number']); ?>">
                                    <button type="submit" class="btn admin-btn-danger">Delete Seller</button>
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
