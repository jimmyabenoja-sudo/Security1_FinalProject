<?php
$page_title = 'Seller Dashboard';
$container_class = 'wide-container';
$body_class = 'dash-shell dash-seller';
$user_dashboard_styles = true;
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'seller') {
    if (($_SESSION['account_type'] ?? '') === 'buyer') {
        header('Location: buyer_dashboard.php');
    } elseif ((($_SESSION['role'] ?? '') === 'admin')) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: home.php');
    }
    exit();
}

$seller_id = (string) $_SESSION['user_id'];
$display_name = trim((string) ($_SESSION['first_name'] ?? '') . ' ' . (string) ($_SESSION['last_name'] ?? ''));
if ($display_name === '') {
    $display_name = (string) ($_SESSION['username'] ?? 'Seller');
}

/* -------------------------------------------------------------------------
   Seller snapshot
   ------------------------------------------------------------------------- */
$stmt = $conn->prepare("SELECT COUNT(*) AS total,
        COALESCE(SUM(status = 'available'), 0) AS available,
        COALESCE(SUM(status = 'sold'), 0) AS sold,
        COALESCE(SUM(status IN ('occupied', 'unavailable')), 0) AS paused
    FROM properties WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$counts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$total_listings = (int) ($counts['total'] ?? 0);
$available_listings = (int) ($counts['available'] ?? 0);
$sold_listings = (int) ($counts['sold'] ?? 0);
$paused_listings = (int) ($counts['paused'] ?? 0);

$stmt = $conn->prepare("SELECT COUNT(DISTINCT m.sender_id)
    FROM messages m
    INNER JOIN properties p ON p.id = m.property_id
    WHERE p.seller_id = ? AND m.sender_id <> ?");
$stmt->execute([$seller_id, $seller_id]);
$inquiry_buyers = (int) $stmt->fetchColumn();

$stmt = $conn->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0');
$stmt->execute([$seller_id]);
$unread_messages = (int) $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM transactions WHERE seller_id = ? AND status = 'completed'");
$stmt->execute([$seller_id]);
$completed_deals = (int) $stmt->fetchColumn();

$stmt = $conn->prepare('SELECT * FROM properties WHERE seller_id = ? ORDER BY created_at DESC, id DESC LIMIT 4');
$stmt->execute([$seller_id]);
$recent_listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare('SELECT m.property_id, m.sender_id, m.message, m.created_at, m.is_read,
        u.username, u.first_name, u.last_name, p.title
    FROM messages m
    LEFT JOIN users u ON u.id_number = m.sender_id
    LEFT JOIN properties p ON p.id = m.property_id
    WHERE m.recipient_id = ?
    ORDER BY m.created_at DESC, m.id DESC
    LIMIT 4');
$stmt->execute([$seller_id]);
$recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$availability_percent = $total_listings > 0
    ? (int) round(($available_listings / $total_listings) * 100)
    : 0;

$status_classes = [
    'available' => 'dash-badge--available',
    'sold' => 'dash-badge--sold',
    'occupied' => 'dash-badge--occupied',
    'unavailable' => 'dash-badge--unavailable',
];

include 'includes/header.php';
?>

<section class="dash-hero" aria-labelledby="sellerDashTitle">
    <div class="dash-hero-main">
        <span class="dash-eyebrow"><span class="dash-live-dot" aria-hidden="true"></span> Seller workspace</span>
        <h1 class="dash-title" id="sellerDashTitle">Welcome back, <span><?php echo htmlspecialchars($display_name); ?></span></h1>
        <p class="dash-sub">
            Member ID <strong>#<?php echo htmlspecialchars($seller_id); ?></strong> &bull;
            <?php echo date('l, F j, Y'); ?> &bull;
            <?php echo $available_listings; ?> live listing<?php echo $available_listings === 1 ? '' : 's'; ?> visible to buyers.
        </p>
    </div>
    <div class="dash-hero-actions">
        <a href="seller_listing_form.php" class="dash-btn dash-btn--primary">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Add listing
        </a>
        <a href="seller_listings.php" class="dash-btn">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
            </svg>
            My listings
        </a>
    </div>
</section>

<div class="dash-stats">
    <article class="dash-stat" style="--i:0">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Total listings</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 10.5 12 3l9 7.5"></path>
                    <path d="M5 9.5V21h14V9.5"></path>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $total_listings; ?>"><?php echo $total_listings; ?></strong>
        <span class="dash-stat-note"><?php echo $available_listings; ?> available &bull; <?php echo $sold_listings; ?> sold</span>
    </article>

    <article class="dash-stat dash-stat--violet" style="--i:1">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Buyer inquiries</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $inquiry_buyers; ?>"><?php echo $inquiry_buyers; ?></strong>
        <span class="dash-stat-note">Buyers who messaged you</span>
    </article>

    <article class="dash-stat dash-stat--warn" style="--i:2">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Unread messages</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $unread_messages; ?>"><?php echo $unread_messages; ?></strong>
        <span class="dash-stat-note">Waiting for your reply</span>
    </article>

    <article class="dash-stat dash-stat--good" style="--i:3">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Completed deals</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $completed_deals; ?>"><?php echo $completed_deals; ?></strong>
        <span class="dash-stat-note">Recorded transactions</span>
    </article>
</div>

<div class="dash-columns">
    <section class="dash-card" aria-labelledby="recentListingsTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="recentListingsTitle">Recent listings</h2>
                <p class="dash-card-sub">Your newest properties and how buyers see them.</p>
            </div>
            <a href="seller_listings.php" class="dash-card-link">Manage all &rarr;</a>
        </div>

        <?php if (count($recent_listings) === 0): ?>
            <div class="dash-empty">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5 12 3l9 7.5"></path>
                    <path d="M5 9.5V21h14V9.5"></path>
                </svg>
                <strong>No listings yet</strong>
                <span>Publish your first property so buyers can find and message you.</span>
                <a href="seller_listing_form.php" class="dash-btn dash-btn--primary" style="margin-top:6px;">Create a listing</a>
            </div>
        <?php else: ?>
            <ul class="dash-list">
                <?php foreach ($recent_listings as $p): ?>
                    <?php $badge_class = $status_classes[$p['status']] ?? 'dash-badge--neutral'; ?>
                    <li>
                        <a class="dash-row" href="property.php?id=<?php echo (int) $p['id']; ?>">
                            <img class="dash-row-thumb" src="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                            <span class="dash-row-body">
                                <span class="dash-row-title"><?php echo htmlspecialchars($p['title']); ?></span>
                                <span class="dash-row-meta">
                                    <?php echo htmlspecialchars($p['city']); ?> &bull; <?php echo htmlspecialchars(property_type_label($p['property_type'])); ?>
                                    <span class="dash-badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(ucfirst($p['status'])); ?></span>
                                </span>
                            </span>
                            <span class="dash-row-price"><?php echo format_property_price($p['price'], $p['listing_type']); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <aside class="dash-card" aria-labelledby="quickActionsTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="quickActionsTitle">Quick actions</h2>
                <p class="dash-card-sub">Everything you need, one tap away.</p>
            </div>
        </div>

        <div class="dash-actions">
            <a class="dash-action" href="seller_listing_form.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                </span>
                <span class="dash-action-text">Add a new listing<small>Publish a property in minutes</small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
            <a class="dash-action" href="seller_messages.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </span>
                <span class="dash-action-text">Reply to buyers<small><?php echo $unread_messages; ?> unread message<?php echo $unread_messages === 1 ? '' : 's'; ?></small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
            <a class="dash-action" href="seller_transactions.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </span>
                <span class="dash-action-text">Sales &amp; transactions<small>Track completed deals</small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
            <a class="dash-action" href="account_settings.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.14.6.66 1.03 1.28 1.03H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                </span>
                <span class="dash-action-text">Account settings<small>Profile, contact and security</small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
        </div>

        <div class="dash-meter">
            <div class="dash-meter-head">
                <span>Live listings</span>
                <strong><?php echo $available_listings; ?> / <?php echo $total_listings; ?></strong>
            </div>
            <div class="dash-meter-track" role="img" aria-label="<?php echo $availability_percent; ?> percent of your listings are available">
                <span class="dash-meter-fill" style="width: <?php echo $availability_percent; ?>%;"></span>
            </div>
        </div>
    </aside>
</div>

<div class="dash-columns">
    <section class="dash-card" aria-labelledby="inquiriesTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="inquiriesTitle">Latest inquiries</h2>
                <p class="dash-card-sub">Buyers waiting to hear from you.</p>
            </div>
            <a href="seller_messages.php" class="dash-card-link">Open inbox &rarr;</a>
        </div>

        <?php if (count($recent_messages) === 0): ?>
            <div class="dash-empty">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <strong>No inquiries yet</strong>
                <span>When a buyer messages you about a listing, it shows up here.</span>
            </div>
        <?php else: ?>
            <div class="dash-list">
                <?php foreach ($recent_messages as $msg): ?>
                    <?php
                    $buyer_name = trim((string) ($msg['first_name'] ?? '') . ' ' . (string) ($msg['last_name'] ?? ''));
                    if ($buyer_name === '') {
                        $buyer_name = (string) ($msg['username'] ?? $msg['sender_id']);
                    }
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $buyer_name) ?: 'B', 0, 1));
                    $chat_url = 'seller_chat.php?property_id=' . (int) $msg['property_id'] . '&buyer_id=' . urlencode((string) $msg['sender_id']);
                    ?>
                    <a class="dash-message<?php echo ((int) $msg['is_read'] === 0) ? ' is-unread' : ''; ?>" href="<?php echo htmlspecialchars($chat_url); ?>">
                        <span class="dash-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></span>
                        <span class="dash-message-body">
                            <span class="dash-message-top">
                                <span class="dash-message-name"><?php echo htmlspecialchars($buyer_name); ?></span>
                                <span class="dash-message-time"><?php echo date('M j', strtotime((string) $msg['created_at'])); ?></span>
                            </span>
                            <span class="dash-message-text"><?php echo htmlspecialchars($msg['message']); ?></span>
                            <span class="dash-row-meta" style="margin-top:2px;">
                                Re: <?php echo htmlspecialchars((string) ($msg['title'] ?? 'Listing')); ?>
                            </span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="dash-card" aria-labelledby="healthTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="healthTitle">Listing health</h2>
                <p class="dash-card-sub">Keep your portfolio visible and up to date.</p>
            </div>
        </div>

        <dl class="dash-facts">
            <div class="dash-fact"><span>Available</span><strong><?php echo $available_listings; ?></strong></div>
            <div class="dash-fact"><span>Sold</span><strong><?php echo $sold_listings; ?></strong></div>
            <div class="dash-fact"><span>Occupied / unavailable</span><strong><?php echo $paused_listings; ?></strong></div>
            <div class="dash-fact"><span>Buyer inquiries</span><strong><?php echo $inquiry_buyers; ?></strong></div>
        </dl>

        <div class="dash-meter">
            <div class="dash-meter-head">
                <span>Portfolio availability</span>
                <strong><?php echo $availability_percent; ?>%</strong>
            </div>
            <div class="dash-meter-track" role="img" aria-label="<?php echo $availability_percent; ?> percent availability">
                <span class="dash-meter-fill" style="width: <?php echo $availability_percent; ?>%;"></span>
            </div>
        </div>
    </section>
</div>

<script src="assets/js/user-dashboard.js?v=<?php echo filemtime(__DIR__ . '/assets/js/user-dashboard.js'); ?>"></script>
<?php include 'includes/footer.php'; ?>
