<?php
$page_title = 'Chat with Seller';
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

$buyer_id = $_SESSION['user_id'];
$property_id = filter_input(INPUT_GET, 'property_id', FILTER_VALIDATE_INT);

if (!$property_id) {
    header('Location: messages.php');
    exit();
}

$stmt = $conn->prepare('SELECT * FROM properties WHERE id = ?');
$stmt->execute([$property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    header('Location: messages.php');
    exit();
}

$stmt = $conn->prepare('SELECT COUNT(*) FROM messages WHERE property_id = ? AND (sender_id = ? OR recipient_id = ?)');
$stmt->execute([$property_id, $buyer_id, $buyer_id]);
if ((int) $stmt->fetchColumn() === 0) {
    header('Location: messages.php');
    exit();
}

$seller_id = $property['seller_id'];

$stmt = $conn->prepare('SELECT username, first_name, last_name FROM users WHERE id_number = ?');
$stmt->execute([$seller_id]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

$seller_name = $seller ? trim(($seller['first_name'] ?? '') . ' ' . ($seller['last_name'] ?? '')) : '';
if ($seller_name === '') {
    $seller_name = $property['seller_name'] ?: ($seller['username'] ?? $seller_id);
}

$conn->prepare('UPDATE messages SET is_read = 1 WHERE property_id = ? AND recipient_id = ?')->execute([$property_id, $buyer_id]);

$stmt = $conn->prepare('SELECT m.*, u.username AS sender_name, u.first_name, u.last_name
    FROM messages m
    LEFT JOIN users u ON u.id_number = m.sender_id
    WHERE m.property_id = ?
    AND ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
    ORDER BY m.created_at ASC, m.id ASC');
$stmt->execute([$property_id, $buyer_id, $seller_id, $seller_id, $buyer_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px;">
    <a href="messages.php" style="color: #475569; font-size: 13.5px; font-weight: 600; text-decoration: none;">&larr; Back to Messages</a>
    <a href="property.php?id=<?php echo (int) $property['id']; ?>" class="btn" style="padding: 8px 16px; font-size: 12.5px; background: #eff6ff; color: #1d4ed8;">View Property</a>
</div>

<?php if (isset($_GET['sent'])): ?>
    <div class="alert alert-success" role="alert" style="margin-bottom: 18px;">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <span>Your reply was sent to the seller.</span>
    </div>
<?php endif; ?>

<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden; max-width: 860px; margin: 0 auto;">
    <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 14px;">
        <img src="<?php echo htmlspecialchars(property_image_url($property['image'])); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>"
             data-full-image="<?php echo htmlspecialchars(property_image_url($property['image'])); ?>"
             data-image-alt="<?php echo htmlspecialchars($property['title']); ?>"
             title="View full photo"
             style="width: 64px; height: 48px; object-fit: cover; border-radius: 8px; cursor: zoom-in;">
        <div style="flex: 1; min-width: 0;">
            <div style="font-weight: 700; color: #0b1527; font-size: 15px;"><?php echo htmlspecialchars($seller_name); ?></div>
            <div style="font-size: 12.5px; color: #64748b;">
                <?php echo htmlspecialchars($property['title']); ?> &bull; <?php echo format_property_price($property['price'], $property['listing_type']); ?>
            </div>
        </div>
    </div>

    <div style="padding: 20px; background: #f8fafc; max-height: 460px; overflow-y: auto;">
        <?php render_chat_messages($messages, $buyer_id); ?>
    </div>

    <div style="padding: 14px 20px; border-top: 1px solid #e2e8f0;">
        <form action="reply_message.php" method="POST">
            <input type="hidden" name="property_id" value="<?php echo (int) $property['id']; ?>">
            <div style="display: flex; gap: 10px; align-items: flex-end;">
                <textarea name="message" rows="2" maxlength="1000" required
                          placeholder="Type your message..."
                          style="flex: 1; padding: 10px 12px; border: 1.5px solid var(--border-color); border-radius: var(--radius-sm); font-size: 13.5px; font-family: var(--font-body); background: #f8fafc; resize: vertical; box-sizing: border-box;"></textarea>
                <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">Send</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
