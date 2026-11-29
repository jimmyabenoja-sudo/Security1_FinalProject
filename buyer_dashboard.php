<?php
$page_title = 'Buyer Dashboard';
$container_class = 'wide-container';
$body_class = 'dash-shell dash-buyer';
$user_dashboard_styles = true;
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'buyer') {
    if (($_SESSION['account_type'] ?? '') === 'seller') {
        header('Location: seller_dashboard.php');
    } elseif ((($_SESSION['role'] ?? '') === 'admin')) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: home.php');
    }
    exit();
}

$buyer_id = (string) $_SESSION['user_id'];
$display_name = trim((string) ($_SESSION['first_name'] ?? '') . ' ' . (string) ($_SESSION['last_name'] ?? ''));
if ($display_name === '') {
    $display_name = (string) ($_SESSION['username'] ?? 'Buyer');
}

/* -------------------------------------------------------------------------
   Buyer snapshot
   ------------------------------------------------------------------------- */
$stmt = $conn->prepare('SELECT COUNT(*) FROM favorites WHERE buyer_id = ?');
$stmt->execute([$buyer_id]);
$saved_count = (int) $stmt->fetchColumn();

$stmt = $conn->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND is_read = 0');
$stmt->execute([$buyer_id]);
$unread_messages = (int) $stmt->fetchColumn();

$stmt = $conn->prepare('SELECT COUNT(DISTINCT property_id) FROM messages WHERE sender_id = ?');
$stmt->execute([$buyer_id]);
$inquiries_sent = (int) $stmt->fetchColumn();

$available_total = (int) $conn->query("SELECT COUNT(*) FROM properties WHERE status = 'available'")->fetchColumn();

$stmt = $conn->prepare('SELECT p.*, f.created_at AS saved_at
    FROM favorites f
    INNER JOIN properties p ON p.id = f.property_id
    WHERE f.buyer_id = ?
    ORDER BY f.created_at DESC, f.id DESC
    LIMIT 4');
$stmt->execute([$buyer_id]);
$saved_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT * FROM properties WHERE status = 'available' ORDER BY created_at DESC, id DESC LIMIT 3");
$newest_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare('SELECT m.property_id, m.sender_id, m.message, m.created_at, m.is_read,
        u.username, u.first_name, u.last_name, p.title
    FROM messages m
    LEFT JOIN users u ON u.id_number = m.sender_id
    LEFT JOIN properties p ON p.id = m.property_id
    WHERE m.recipient_id = ?
    ORDER BY m.created_at DESC, m.id DESC
    LIMIT 4');
$stmt->execute([$buyer_id]);
$recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare('SELECT created_at FROM users WHERE id_number = ? LIMIT 1');
$stmt->execute([$buyer_id]);
$member_since = (string) $stmt->fetchColumn();

$saved_percent = $available_total > 0
    ? (int) round((min($saved_count, $available_total) / $available_total) * 100)
    : 0;

$status_classes = [
    'available' => 'dash-badge--available',
    'sold' => 'dash-badge--sold',
    'occupied' => 'dash-badge--occupied',
    'unavailable' => 'dash-badge--unavailable',
];

include 'includes/header.php';
?>

<section class="dash-hero" aria-labelledby="buyerDashTitle">
    <div class="dash-hero-main">
        <span class="dash-eyebrow"><span class="dash-live-dot" aria-hidden="true"></span> Buyer workspace</span>
        <h1 class="dash-title" id="buyerDashTitle">Welcome back, <span><?php echo htmlspecialchars($display_name); ?></span></h1>
        <p class="dash-sub">
            Member ID <strong>#<?php echo htmlspecialchars($buyer_id); ?></strong> &bull;
            <?php echo date('l, F j, Y'); ?> &bull;
            <?php echo $available_total; ?> home<?php echo $available_total === 1 ? '' : 's'; ?> available right now.
        </p>
    </div>
    <div class="dash-hero-actions">
        <a href="buyer_home.php" class="dash-btn dash-btn--primary">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <line x1="16.5" y1="16.5" x2="21" y2="21"></line>
            </svg>
            Browse properties
        </a>
        <a href="favorites.php" class="dash-btn">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
            Saved homes
        </a>
    </div>
</section>

<div class="dash-stats">
    <article class="dash-stat dash-stat--rose" style="--i:0">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Saved homes</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $saved_count; ?>"><?php echo $saved_count; ?></strong>
        <span class="dash-stat-note">Properties on your shortlist</span>
    </article>

    <article class="dash-stat dash-stat--warn" style="--i:1">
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
        <span class="dash-stat-note">Replies from sellers</span>
    </article>

    <article class="dash-stat dash-stat--violet" style="--i:2">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Inquiries sent</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $inquiries_sent; ?>"><?php echo $inquiries_sent; ?></strong>
        <span class="dash-stat-note">Conversations you started</span>
    </article>

    <article class="dash-stat dash-stat--good" style="--i:3">
        <div class="dash-stat-head">
            <span class="dash-stat-label">Available homes</span>
            <span class="dash-stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 10.5 12 3l9 7.5"></path>
                    <path d="M5 9.5V21h14V9.5"></path>
                    <path d="M9.5 21v-6h5v6"></path>
                </svg>
            </span>
        </div>
        <strong class="dash-stat-value" data-count="<?php echo $available_total; ?>"><?php echo $available_total; ?></strong>
        <span class="dash-stat-note">Live on the market now</span>
    </article>
</div>

<div class="dash-columns">
    <section class="dash-card" aria-labelledby="savedTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="savedTitle">Saved homes</h2>
                <p class="dash-card-sub">Your shortlist, ready when you are.</p>
            </div>
            <a href="favorites.php" class="dash-card-link">View all &rarr;</a>
        </div>

        <?php if (count($saved_properties) === 0): ?>
            <div class="dash-empty">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                <strong>Nothing saved yet</strong>
                <span>Tap the heart on any listing to keep it here for later.</span>
                <a href="buyer_home.php" class="dash-btn dash-btn--primary" style="margin-top:6px;">Find a property</a>
            </div>
        <?php else: ?>
            <ul class="dash-list">
                <?php foreach ($saved_properties as $p): ?>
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

    <aside class="dash-card" aria-labelledby="buyerActionsTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="buyerActionsTitle">Quick actions</h2>
                <p class="dash-card-sub">Keep your search moving.</p>
            </div>
        </div>

        <div class="dash-actions">
            <a class="dash-action" href="buyer_home.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"></circle>
                        <line x1="16.5" y1="16.5" x2="21" y2="21"></line>
                    </svg>
                </span>
                <span class="dash-action-text">Browse properties<small>Search by city, type and price</small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
            <a class="dash-action" href="favorites.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                </span>
                <span class="dash-action-text">Saved homes<small><?php echo $saved_count; ?> propert<?php echo $saved_count === 1 ? 'y' : 'ies'; ?> on your list</small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
            <a class="dash-action" href="messages.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </span>
                <span class="dash-action-text">Messages<small><?php echo $unread_messages; ?> unread repl<?php echo $unread_messages === 1 ? 'y' : 'ies'; ?></small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
            <a class="dash-action" href="account_settings.php">
                <span class="dash-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </span>
                <span class="dash-action-text">Account settings<small>Profile and security</small></span>
                <span class="dash-action-arrow" aria-hidden="true">&rsaquo;</span>
            </a>
        </div>

        <div class="dash-meter">
            <div class="dash-meter-head">
                <span>Shortlist coverage</span>
                <strong><?php echo $saved_percent; ?>%</strong>
            </div>
            <div class="dash-meter-track" role="img" aria-label="<?php echo $saved_percent; ?> percent of available homes saved">
                <span class="dash-meter-fill" style="width: <?php echo $saved_percent; ?>%;"></span>
            </div>
        </div>
    </aside>
</div>

<div class="dash-columns">
    <section class="dash-card" aria-labelledby="newestTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="newestTitle">Newest on the market</h2>
                <p class="dash-card-sub">Fresh listings you might want to see.</p>
            </div>
            <a href="buyer_home.php" class="dash-card-link">Browse all &rarr;</a>
        </div>

        <?php if (count($newest_properties) === 0): ?>
            <div class="dash-empty">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5 12 3l9 7.5"></path>
                    <path d="M5 9.5V21h14V9.5"></path>
                </svg>
                <strong>No available listings right now</strong>
                <span>New properties appear here as soon as sellers publish them.</span>
            </div>
        <?php else: ?>
            <ul class="dash-list">
                <?php foreach ($newest_properties as $p): ?>
                    <li>
                        <a class="dash-row" href="property.php?id=<?php echo (int) $p['id']; ?>">
                            <img class="dash-row-thumb" src="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                            <span class="dash-row-body">
                                <span class="dash-row-title"><?php echo htmlspecialchars($p['title']); ?></span>
                                <span class="dash-row-meta">
                                    <?php echo htmlspecialchars($p['city']); ?> &bull; <?php echo htmlspecialchars(property_type_label($p['property_type'])); ?>
                                    &bull; <?php echo (int) $p['beds']; ?> beds
                                </span>
                            </span>
                            <span class="dash-row-price"><?php echo format_property_price($p['price'], $p['listing_type']); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="dash-card" aria-labelledby="buyerMessagesTitle">
        <div class="dash-card-head">
            <div>
                <h2 class="dash-card-title" id="buyerMessagesTitle">Seller replies</h2>
                <p class="dash-card-sub">The latest answers to your inquiries.</p>
            </div>
            <a href="messages.php" class="dash-card-link">Inbox &rarr;</a>
        </div>

        <?php if (count($recent_messages) === 0): ?>
            <div class="dash-empty">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <strong>No messages yet</strong>
                <span>Message a seller from any listing and their reply lands here.</span>
            </div>
        <?php else: ?>
            <div class="dash-list">
                <?php foreach ($recent_messages as $msg): ?>
                    <?php
                    $seller_name = trim((string) ($msg['first_name'] ?? '') . ' ' . (string) ($msg['last_name'] ?? ''));
                    if ($seller_name === '') {
                        $seller_name = (string) ($msg['username'] ?? $msg['sender_id']);
                    }
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $seller_name) ?: 'S', 0, 1));
                    $chat_url = 'buyer_chat.php?property_id=' . (int) $msg['property_id'];
                    ?>
                    <a class="dash-message<?php echo ((int) $msg['is_read'] === 0) ? ' is-unread' : ''; ?>" href="<?php echo htmlspecialchars($chat_url); ?>">
                        <span class="dash-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></span>
                        <span class="dash-message-body">
                            <span class="dash-message-top">
                                <span class="dash-message-name"><?php echo htmlspecialchars($seller_name); ?></span>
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

        <dl class="dash-facts" style="margin-top:14px;">
            <div class="dash-fact"><span>Member since</span><strong><?php echo $member_since !== '' ? date('M j, Y', strtotime($member_since)) : '—'; ?></strong></div>
            <div class="dash-fact"><span>Inquiries sent</span><strong><?php echo $inquiries_sent; ?></strong></div>
            <div class="dash-fact"><span>Saved homes</span><strong><?php echo $saved_count; ?></strong></div>
        </dl>
    </section>
</div>

<script src="assets/js/user-dashboard.js?v=<?php echo filemtime(__DIR__ . '/assets/js/user-dashboard.js'); ?>"></script>
<?php include 'includes/footer.php'; ?>
