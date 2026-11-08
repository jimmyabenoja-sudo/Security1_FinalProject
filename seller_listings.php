<?php
$page_title = 'My Listings';
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'seller') {
    header('Location: buyer_home.php');
    exit();
}

$seller_id = $_SESSION['user_id'];

$stmt = $conn->prepare('SELECT * FROM properties WHERE seller_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$seller_id]);
$listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Remember the buyer already linked to a completed transaction.
$transaction_buyers = [];
$stmt = $conn->prepare("SELECT property_id, buyer_id FROM transactions
    WHERE seller_id = ? AND status = 'completed' AND buyer_id IS NOT NULL
    ORDER BY created_at DESC, id DESC");
$stmt->execute([$seller_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $property_key = (int) $row['property_id'];
    if (!isset($transaction_buyers[$property_key])) {
        $transaction_buyers[$property_key] = (string) $row['buyer_id'];
    }
}

// Also remember buyers selected through a status change (e.g. occupied).
$status_buyers = [];
try {
    $stmt = $conn->prepare("SELECT property_id, buyer_id FROM listing_activity
        WHERE seller_id = ? AND event_type = 'status_changed' AND buyer_id IS NOT NULL
        ORDER BY created_at DESC, id DESC");
    $stmt->execute([$seller_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $property_key = (int) $row['property_id'];
        if (!isset($status_buyers[$property_key])) {
            $status_buyers[$property_key] = (string) $row['buyer_id'];
        }
    }
} catch (PDOException $e) {
    $status_buyers = [];
}

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> Seller Listings
        </div>
        <h1>My <span>Listings</span></h1>
        <p><?php echo count($listings); ?> listing<?php echo count($listings) === 1 ? '' : 's'; ?> published under your account.</p>
    </div>
    <div class="welcome-actions">
        <a href="seller_listing_form.php" class="btn btn-primary" style="font-size: 13.5px; padding: 9px 18px;">+ Add New Listing</a>
    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success" role="alert" style="margin-bottom: 18px;">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <span><?php echo htmlspecialchars($_GET['success']); ?></span>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error" role="alert" style="margin-bottom: 18px;">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <span><?php echo htmlspecialchars($_GET['error']); ?></span>
    </div>
<?php endif; ?>

<?php if (count($listings) === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 48px; text-align: center; color: #64748b;">
        <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#127968;</div>
        <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">No listings yet.</p>
        <p style="margin-bottom: 18px;">Add your first property so buyers can find and message you.</p>
        <a href="seller_listing_form.php" class="btn btn-primary" style="padding: 10px 24px;">+ Add New Listing</a>
    </div>
<?php else: ?>
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: var(--shadow-sm); overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 13.5px; min-width: 860px;">
            <thead>
                <tr style="background: #f8fafc; text-align: left; color: #475569; font-size: 12px; text-transform: uppercase; letter-spacing: 0.4px;">
                    <th style="padding: 14px 16px;">Property</th>
                    <th style="padding: 14px 16px;">Type</th>
                    <th style="padding: 14px 16px;">Price</th>
                    <th style="padding: 14px 16px;">Status</th>
                    <th style="padding: 14px 16px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listings as $p): ?>
                    <?php $status_badge = property_status_badge($p['status']); ?>
                    <tr style="border-top: 1px solid #e2e8f0; vertical-align: middle;">
                        <td style="padding: 12px 16px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <img src="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>"
                                     data-full-image="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>"
                                     data-image-alt="<?php echo htmlspecialchars($p['title']); ?>"
                                     title="View full photo"
                                     style="width: 76px; height: 56px; object-fit: cover; border-radius: 8px; flex-shrink: 0; cursor: zoom-in;">
                                <div>
                                    <a href="property.php?id=<?php echo (int) $p['id']; ?>" style="font-weight: 700; color: #0b1527; text-decoration: none;">
                                        <?php echo htmlspecialchars($p['title']); ?>
                                    </a>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                        <?php echo htmlspecialchars($p['city']); ?> &bull;
                                        <?php echo $p['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 12px 16px; color: #475569;">
                            <?php echo htmlspecialchars(property_type_label($p['property_type'])); ?>
                        </td>
                        <td style="padding: 12px 16px; font-weight: 700; color: #1e40af; white-space: nowrap;">
                            <?php echo format_property_price($p['price'], $p['listing_type']); ?>
                        </td>
                        <td style="padding: 12px 16px;">
                            <span style="background: <?php echo $status_badge['background']; ?>; color: <?php echo $status_badge['color']; ?>; border-radius: 999px; padding: 4px 10px; font-size: 12px; font-weight: 700;">
                                <?php echo $status_badge['label']; ?>
                            </span>
                        </td>
                        <td style="padding: 12px 16px;">
                            <div style="display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap;">
                                <a href="seller_listing_form.php?id=<?php echo (int) $p['id']; ?>"
                                   class="btn" style="padding: 6px 12px; font-size: 12px; background: #eff6ff; color: #1d4ed8;">Edit</a>

                                <?php
                                $inquirers = property_inquirers($conn, (int) $p['id'], $seller_id);
                                $selected_buyer = $transaction_buyers[(int) $p['id']]
                                    ?? ($status_buyers[(int) $p['id']] ?? '');
                                ?>
                                <form action="seller_listing_status.php" method="POST" class="listing-status-form"
                                      onsubmit="return validateListingStatusForm(this);"
                                      style="margin: 0; display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                    <input type="hidden" name="property_id" value="<?php echo (int) $p['id']; ?>">
                                    <select name="action" aria-label="Change listing status" onchange="toggleListingBuyer(this)"
                                            style="padding: 6px 10px; font-size: 12px; font-weight: 600; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; color: #334155; cursor: pointer;">
                                        <?php if (!in_array($p['status'], ['available', 'occupied', 'sold', 'unavailable'], true)): ?>
                                            <option value="<?php echo htmlspecialchars($p['status']); ?>" selected><?php echo ucfirst(htmlspecialchars($p['status'])); ?></option>
                                        <?php endif; ?>
                                        <option value="available" <?php echo $p['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                        <option value="occupied" <?php echo $p['status'] === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                        <option value="sold" <?php echo $p['status'] === 'sold' ? 'selected' : ''; ?>>Sold</option>
                                        <option value="unavailable" <?php echo $p['status'] === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                    </select>
                                    <select name="buyer_id" aria-label="Select the buyer who occupied or bought this listing"
                                            data-has-buyers="<?php echo count($inquirers) > 0 ? '1' : '0'; ?>"
                                            style="display: none; max-width: 190px; padding: 6px 10px; font-size: 12px; font-weight: 600; border: 1px solid #cbd5e1; border-radius: 6px; background: #ffffff; color: #334155;">
                                        <?php if (count($inquirers) > 0): ?>
                                            <option value="">Select buyer</option>
                                            <?php foreach ($inquirers as $inquirer): ?>
                                                <option value="<?php echo htmlspecialchars($inquirer['buyer_id']); ?>"
                                                    <?php echo $selected_buyer === (string) $inquirer['buyer_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($inquirer['display_name']); ?>
                                                    <?php if (!empty($inquirer['username'])): ?> (@<?php echo htmlspecialchars($inquirer['username']); ?>)<?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No buyer inquiries yet</option>
                                        <?php endif; ?>
                                    </select>
                                    <button type="submit" class="btn" style="padding: 6px 10px; font-size: 12px; background: #eff6ff; color: #1d4ed8;">Update</button>
                                </form>

                                <form action="seller_listing_delete.php" method="POST" style="margin: 0;"
                                      onsubmit="return confirm('Delete this listing? This cannot be undone.');">
                                    <input type="hidden" name="property_id" value="<?php echo (int) $p['id']; ?>">
                                    <button type="submit" class="btn" style="padding: 6px 12px; font-size: 12px; background: #fef2f2; color: #dc2626;">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
function toggleListingBuyer(select) {
    var form = select.form;
    if (!form) {
        return;
    }

    var buyer = form.querySelector('select[name="buyer_id"]');
    if (!buyer) {
        return;
    }

    var needsBuyer = select.value === 'occupied' || select.value === 'sold';
    buyer.style.display = needsBuyer ? 'inline-block' : 'none';
    buyer.disabled = !needsBuyer;
    buyer.required = needsBuyer && buyer.getAttribute('data-has-buyers') === '1';

    if (!needsBuyer) {
        buyer.value = '';
    }
}

function validateListingStatusForm(form) {
    var action = form.querySelector('select[name="action"]').value;
    var buyer = form.querySelector('select[name="buyer_id"]');

    if ((action === 'occupied' || action === 'sold')
        && buyer.getAttribute('data-has-buyers') === '1'
        && buyer.value === '') {
        alert('Please select the buyer who occupied or bought this listing.');
        buyer.focus();
        return false;
    }

    if (action === 'sold') {
        return confirm('Mark this listing as sold? The selected buyer will be recorded in the transaction history.');
    }

    if (action === 'occupied') {
        return confirm('Mark this listing as occupied/rented by the selected buyer?');
    }

    return true;
}

document.querySelectorAll('.listing-status-form select[name="action"]').forEach(function (select) {
    toggleListingBuyer(select);
});
</script>

<?php include 'includes/footer.php'; ?>
