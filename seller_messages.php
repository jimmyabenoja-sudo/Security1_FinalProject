<?php
$page_title = 'Seller Messages';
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

$stmt = $conn->prepare('SELECT m.property_id, m.sender_id AS buyer_id, p.title, p.image, p.listing_type, p.price,
        u.username, u.first_name, u.last_name, MAX(m.created_at) AS last_at
    FROM messages m
    JOIN properties p ON p.id = m.property_id
    LEFT JOIN users u ON u.id_number = m.sender_id
    WHERE p.seller_id = ? AND m.sender_id <> ?
    GROUP BY m.property_id, m.sender_id, p.title, p.image, p.listing_type, p.price, u.username, u.first_name, u.last_name
    ORDER BY last_at DESC');
$stmt->execute([$seller_id, $seller_id]);
$threads = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> Buyer Inquiries
        </div>
        <h1>My <span>Messages</span></h1>
        <p><?php echo count($threads); ?> conversation<?php echo count($threads) === 1 ? '' : 's'; ?> with buyers.</p>
    </div>
    <div class="welcome-actions">
        <a href="seller_listings.php" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;">My Listings</a>
    </div>
</div>

<?php if (count($threads) === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 44px; text-align: center; color: #64748b;">
        <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#9993;</div>
        <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">No messages yet.</p>
        <p>When a buyer sends an inquiry about one of your listings, it will appear here.</p>
    </div>
<?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 14px;">
        <?php foreach ($threads as $thread): ?>
            <?php
            $buyer_name = trim(($thread['first_name'] ?? '') . ' ' . ($thread['last_name'] ?? ''));
            if ($buyer_name === '') {
                $buyer_name = $thread['username'] ?? $thread['buyer_id'];
            }

            $stmt = $conn->prepare('SELECT message, sender_id FROM messages
                WHERE property_id = ?
                AND ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
                ORDER BY created_at DESC, id DESC LIMIT 1');
            $stmt->execute([$thread['property_id'], $thread['buyer_id'], $seller_id, $seller_id, $thread['buyer_id']]);
            $last = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $conn->prepare('SELECT COUNT(*) FROM messages
                WHERE property_id = ? AND sender_id = ? AND recipient_id = ? AND is_read = 0');
            $stmt->execute([$thread['property_id'], $thread['buyer_id'], $seller_id]);
            $thread_unread = (int) $stmt->fetchColumn();
            ?>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px 18px; box-shadow: var(--shadow-sm); display: flex; gap: 14px; align-items: center;">
                <img src="<?php echo htmlspecialchars(property_image_url($thread['image'])); ?>" alt="<?php echo htmlspecialchars($thread['title']); ?>"
                     data-full-image="<?php echo htmlspecialchars(property_image_url($thread['image'])); ?>"
                     data-image-alt="<?php echo htmlspecialchars($thread['title']); ?>"
                     title="View full photo"
                     style="width: 88px; height: 66px; object-fit: cover; border-radius: 10px; flex-shrink: 0; cursor: zoom-in;">

                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div style="font-weight: 700; color: #0b1527; font-size: 14.5px;">
                            <?php echo htmlspecialchars($buyer_name); ?>
                            <?php if ($thread_unread > 0): ?>
                                <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 18px; height: 18px; padding: 0 4px; margin-left: 5px; background: #dc2626; color: #ffffff; border-radius: 4px; font-size: 11px; font-weight: 800; line-height: 1; vertical-align: middle;">
                                    <?php echo $thread_unread > 99 ? '99+' : $thread_unread; ?>
                                </span>
                            <?php endif; ?>
                            <span style="font-size: 12px; color: #94a3b8; font-weight: 500;">&bull; <?php echo htmlspecialchars($thread['username'] ?? ''); ?></span>
                        </div>
                        <div style="font-size: 12px; color: #94a3b8; white-space: nowrap;">
                            <?php echo date('M j, Y g:i A', strtotime($thread['last_at'])); ?>
                        </div>
                    </div>
                    <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">
                        Re: <a href="property.php?id=<?php echo (int) $thread['property_id']; ?>" style="color: #1d4ed8; text-decoration: none; font-weight: 600;">
                            <?php echo htmlspecialchars($thread['title']); ?>
                        </a>
                    </div>
                    <div style="margin-top: 8px; font-size: 13px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?php if ($last): ?>
                            <?php echo $last['sender_id'] === $seller_id ? '<strong>You:</strong> ' : ''; ?>
                            <?php echo htmlspecialchars($last['message']); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <a href="seller_chat.php?property_id=<?php echo (int) $thread['property_id']; ?>&buyer_id=<?php echo urlencode($thread['buyer_id']); ?>"
                   class="btn btn-primary" style="padding: 8px 16px; font-size: 12.5px; white-space: nowrap;">Open Chat</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
