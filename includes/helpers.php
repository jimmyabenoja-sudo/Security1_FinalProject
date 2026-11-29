<?php
/**
 * Shared display helpers for property pages.
 */

function property_image_url($image)
{
    $image = trim((string) $image);

    if ($image === '') {
        return 'assets/images/penthouse.jpg';
    }
    if (strpos($image, 'assets/') === 0) {
        return $image;
    }
    if (strpos($image, 'uploads/') === 0) {
        return 'assets/' . $image;
    }

    return 'assets/images/' . $image;
}

function property_type_label($type)
{
    $labels = [
        'house' => 'House',
        'condo' => 'Condo',
        'apartment' => 'Apartment',
        'villa' => 'Villa',
        'lot' => 'Lot',
        'commercial' => 'Commercial',
    ];

    return $labels[$type] ?? ucfirst((string) $type);
}

function format_property_price($price, $listing_type = 'sale')
{
    $formatted = '&#8369;' . number_format((float) $price, 0);

    return $listing_type === 'rent' ? $formatted . ' / month' : $formatted;
}

/**
 * Returns the gallery rows for a listing, ordered by their display position.
 */
function property_gallery_rows(PDO $conn, $property_id)
{
    $stmt = $conn->prepare('SELECT id, image, sort_order FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$property_id]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Unique buyers who have messaged the seller about a listing.
 */
function property_inquirers(PDO $conn, $property_id, $seller_id)
{
    $stmt = $conn->prepare('SELECT m.sender_id AS buyer_id,
            u.username, u.first_name, u.last_name,
            MIN(m.created_at) AS first_inquiry,
            MAX(m.created_at) AS last_inquiry,
            COUNT(*) AS message_count
        FROM messages m
        LEFT JOIN users u ON u.id_number = m.sender_id
        WHERE m.property_id = ? AND m.sender_id <> ?
        GROUP BY m.sender_id, u.username, u.first_name, u.last_name
        ORDER BY last_inquiry DESC, buyer_id ASC');
    $stmt->execute([$property_id, $seller_id]);

    $inquirers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($inquirers as &$inquirer) {
        $name = trim(($inquirer['first_name'] ?? '') . ' ' . ($inquirer['last_name'] ?? ''));
        if ($name === '') {
            $name = $inquirer['username'] ?? $inquirer['buyer_id'];
        }
        $inquirer['display_name'] = $name;
    }
    unset($inquirer);

    return $inquirers;
}

function property_status_badge($status)
{
    if ($status === 'sold') {
        return ['label' => 'Sold', 'background' => '#fef2f2', 'color' => '#b91c1c'];
    }
    if ($status === 'occupied') {
        return ['label' => 'Occupied', 'background' => '#fffbeb', 'color' => '#b45309'];
    }
    if ($status === 'unavailable') {
        return ['label' => 'Unavailable', 'background' => '#f1f5f9', 'color' => '#475569'];
    }

    return ['label' => 'Available', 'background' => '#f0fdf4', 'color' => '#166534'];
}

/**
 * Records or updates a completed transaction when it is marked as sold/rented.
 * The seller-selected buyer is stored when provided.
 */
function record_sold_transaction(PDO $conn, $property_id, $seller_id, $price, $listing_type, $buyer_id = null, $buyer_name = null)
{
    $buyer_id = $buyer_id !== null ? trim((string) $buyer_id) : '';
    if ($buyer_id === '') {
        $buyer_id = null;
    }

    $buyer_name = $buyer_name !== null ? trim((string) $buyer_name) : '';
    if ($buyer_name === '') {
        $buyer_name = null;
    }

    if ($buyer_id !== null && $buyer_name === null) {
        $stmt = $conn->prepare('SELECT username, first_name, last_name FROM users WHERE id_number = ?');
        $stmt->execute([$buyer_id]);
        $buyer = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($buyer) {
            $full_name = trim(($buyer['first_name'] ?? '') . ' ' . ($buyer['last_name'] ?? ''));
            $buyer_name = $full_name !== '' ? $full_name : ($buyer['username'] ?? $buyer_id);
        }
    }

    $type_label = $listing_type === 'rent' ? 'Rental' : 'Sale';

    $stmt = $conn->prepare("SELECT * FROM transactions
        WHERE property_id = ? AND status = 'completed'
        ORDER BY created_at DESC, id DESC
        LIMIT 1");
    $stmt->execute([$property_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $transaction_id = (int) $existing['id'];
        $final_buyer_id = $buyer_id !== null ? $buyer_id : $existing['buyer_id'];
        $final_buyer_name = $buyer_name !== null ? $buyer_name : $existing['buyer_name'];
        $details = $type_label . ' completed with ' . ($final_buyer_name ?: 'buyer')
            . ' for PHP ' . number_format((float) $price, 0) . '.';

        $stmt = $conn->prepare('UPDATE transactions
            SET buyer_id = ?, buyer_name = ?, amount = ?, transaction_type = ?
            WHERE id = ?');
        $stmt->execute([$final_buyer_id, $final_buyer_name, $price, $listing_type, $transaction_id]);

        try {
            $stmt = $conn->prepare("UPDATE listing_activity
                SET buyer_id = ?, details = ?
                WHERE event_type = 'transaction' AND reference_id = ?");
            $stmt->execute([$final_buyer_id, $details, $transaction_id]);

            if ($stmt->rowCount() === 0) {
                log_listing_activity($conn, $seller_id, $property_id, 'transaction', [
                    'buyer_id' => $final_buyer_id,
                    'reference_id' => $transaction_id,
                    'new_status' => $listing_type === 'rent' ? 'rented' : 'sold',
                    'details' => $details,
                ]);
            }
        } catch (PDOException $e) {
            // Activity logging is optional.
        }

        return;
    }

    // No completed transaction yet. Fall back to the latest inquirer when the
    // caller did not provide a buyer (for example, an older caller).
    if ($buyer_id === null) {
        $stmt = $conn->prepare('SELECT m.sender_id, u.username, u.first_name, u.last_name
            FROM messages m
            LEFT JOIN users u ON u.id_number = m.sender_id
            WHERE m.property_id = ? AND m.sender_id <> ?
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT 1');
        $stmt->execute([$property_id, $seller_id]);
        $buyer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($buyer) {
            $buyer_id = $buyer['sender_id'];
            $full_name = trim(($buyer['first_name'] ?? '') . ' ' . ($buyer['last_name'] ?? ''));
            $buyer_name = $full_name !== '' ? $full_name : ($buyer['username'] ?? $buyer_id);
        }
    }

    $details = $type_label . ' completed with ' . ($buyer_name ?: 'buyer')
        . ' for PHP ' . number_format((float) $price, 0) . '.';

    $stmt = $conn->prepare('INSERT INTO transactions
        (seller_id, property_id, buyer_id, buyer_name, amount, transaction_type, status, notes, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([
        $seller_id,
        $property_id,
        $buyer_id,
        $buyer_name,
        $price,
        $listing_type,
        'completed',
        'Recorded when the listing was marked as sold/rented.'
    ]);

    $transaction_id = (int) $conn->lastInsertId();

    log_listing_activity($conn, $seller_id, $property_id, 'transaction', [
        'buyer_id' => $buyer_id,
        'reference_id' => $transaction_id,
        'new_status' => $listing_type === 'rent' ? 'rented' : 'sold',
        'details' => $details,
    ]);
}

/**
 * Human-readable status for a listing, taking the listing type into account.
 */
function listing_status_label($status, $listing_type = 'sale')
{
    if ($status === 'sold') {
        return $listing_type === 'rent' ? 'Rented' : 'Sold';
    }
    if ($status === 'occupied') {
        return $listing_type === 'rent' ? 'Rented' : 'Occupied';
    }
    if ($status === 'unavailable') {
        return 'Unavailable';
    }

    return 'Available';
}

/**
 * Badge colours for a listing status.
 */
function listing_record_status($status, $listing_type = 'sale')
{
    $label = listing_status_label($status, $listing_type);

    if ($label === 'Rented') {
        return ['key' => 'rented', 'label' => 'Rented', 'background' => '#ecfdf5', 'color' => '#047857'];
    }
    if ($label === 'Sold') {
        return ['key' => 'sold', 'label' => 'Sold', 'background' => '#fef2f2', 'color' => '#b91c1c'];
    }
    if ($label === 'Occupied') {
        return ['key' => 'occupied', 'label' => 'Occupied', 'background' => '#fffbeb', 'color' => '#b45309'];
    }
    if ($label === 'Unavailable') {
        return ['key' => 'unavailable', 'label' => 'Unavailable', 'background' => '#f1f5f9', 'color' => '#475569'];
    }

    return ['key' => 'available', 'label' => 'Available', 'background' => '#f0fdf4', 'color' => '#166534'];
}

/**
 * Record a listing event (published, inquiry, status change, transaction, etc.).
 *
 * Logging is best-effort so a missing optional table never blocks the main action.
 */
function log_listing_activity(PDO $conn, $seller_id, $property_id, $event_type, array $data = [])
{
    $details = $data['details'] ?? null;
    if (is_string($details) && mb_strlen($details) > 500) {
        $details = mb_substr($details, 0, 497) . '...';
    }

    try {
        $stmt = $conn->prepare('INSERT IGNORE INTO listing_activity
            (seller_id, property_id, buyer_id, event_type, reference_id, old_status, new_status, details, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, NOW()))');
        $stmt->execute([
            $seller_id,
            $property_id,
            $data['buyer_id'] ?? null,
            $event_type,
            $data['reference_id'] ?? null,
            $data['old_status'] ?? null,
            $data['new_status'] ?? null,
            $details,
            $data['created_at'] ?? null,
        ]);
    } catch (PDOException $e) {
        // Listing activity is optional; never block the main action.
    }
}

/**
 * Upload paths (property_images + cover) for one listing.
 */
function property_upload_paths(PDO $conn, $property_id)
{
    $property_id = (int) $property_id;
    $paths = [];

    $stmt = $conn->prepare('SELECT image FROM property_images WHERE property_id = ?');
    $stmt->execute([$property_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $image) {
        $paths[] = (string) $image;
    }

    $stmt = $conn->prepare('SELECT image FROM properties WHERE id = ?');
    $stmt->execute([$property_id]);
    $cover = $stmt->fetchColumn();
    if ($cover !== false && $cover !== null && $cover !== '') {
        $paths[] = (string) $cover;
    }

    return array_values(array_unique($paths));
}

/**
 * Delete a listing and every row that references it.
 * Returns the upload paths so the caller can unlink the files.
 */
function delete_property_records(PDO $conn, $property_id)
{
    $property_id = (int) $property_id;
    $paths = property_upload_paths($conn, $property_id);

    $conn->prepare('DELETE FROM favorites WHERE property_id = ?')->execute([$property_id]);
    $conn->prepare('DELETE FROM messages WHERE property_id = ?')->execute([$property_id]);
    $conn->prepare('DELETE FROM transactions WHERE property_id = ?')->execute([$property_id]);
    $conn->prepare('DELETE FROM listing_activity WHERE property_id = ?')->execute([$property_id]);
    $conn->prepare('DELETE FROM property_images WHERE property_id = ?')->execute([$property_id]);
    $conn->prepare('DELETE FROM properties WHERE id = ?')->execute([$property_id]);

    return $paths;
}

/**
 * Remove listing photo files from disk (only files under assets/uploads).
 */
function delete_uploaded_files(array $paths)
{
    $root = dirname(__DIR__);

    foreach ($paths as $path) {
        $path = trim((string) $path);
        if (strpos($path, 'uploads/') === 0) {
            @unlink($root . '/assets/' . $path);
        }
    }
}

/**
 * Delete a seller account and everything they own: listings, gallery photos,
 * inquiries, favorites, transactions, listing activity, OTPs and lockouts.
 * Returns the upload paths so the caller can unlink the files.
 */
function delete_seller_records(PDO $conn, $seller_id)
{
    $seller_id = (string) $seller_id;
    $paths = [];

    $stmt = $conn->prepare('SELECT id FROM properties WHERE seller_id = ?');
    $stmt->execute([$seller_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $property_id) {
        $paths = array_merge($paths, delete_property_records($conn, (int) $property_id));
    }

    $conn->prepare('DELETE FROM messages WHERE sender_id = ? OR recipient_id = ?')->execute([$seller_id, $seller_id]);
    $conn->prepare('DELETE FROM favorites WHERE buyer_id = ?')->execute([$seller_id]);
    $conn->prepare('DELETE FROM transactions WHERE seller_id = ?')->execute([$seller_id]);
    $conn->prepare('DELETE FROM listing_activity WHERE seller_id = ?')->execute([$seller_id]);

    try {
        $conn->prepare('DELETE FROM otp_codes WHERE user_id = ?')->execute([$seller_id]);
    } catch (PDOException $e) {
        // Optional table on older installs.
    }

    $stmt = $conn->prepare('SELECT username FROM users WHERE id_number = ? AND account_type = ?');
    $stmt->execute([$seller_id, 'seller']);
    $username = (string) $stmt->fetchColumn();

    if ($username !== '') {
        $conn->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$username]);
    }

    $conn->prepare('DELETE FROM users WHERE id_number = ? AND account_type = ?')->execute([$seller_id, 'seller']);

    return $paths;
}

/**
 * Render chat bubbles. Each message must have sender_id, sender_name and created_at.
 */
function render_chat_messages(array $messages, $self_id)
{
    if (count($messages) === 0) {
        echo '<p style="color:#64748b; font-size:13.5px; text-align:center; padding:18px 0;">No messages yet. Say hello!</p>';
        return;
    }

    foreach ($messages as $m) {
        $mine = ($m['sender_id'] === $self_id);
        ?>
        <div style="display: flex; justify-content: <?php echo $mine ? 'flex-end' : 'flex-start'; ?>; margin-bottom: 10px;">
            <div style="max-width: 78%;">
                <div style="background: <?php echo $mine ? 'linear-gradient(135deg, #1e40af, #2563eb)' : '#f1f5f9'; ?>;
                            color: <?php echo $mine ? '#ffffff' : '#0f172a'; ?>;
                            padding: 10px 14px;
                            border-radius: 14px;
                            font-size: 13.5px;
                            line-height: 1.55;
                            white-space: pre-wrap;"><?php echo htmlspecialchars($m['message']); ?></div>
                <div style="font-size: 11px; color: #94a3b8; text-align: <?php echo $mine ? 'right' : 'left'; ?>; margin-top: 3px;">
                    <?php echo $mine ? 'You' : htmlspecialchars($m['sender_name'] ?? 'User'); ?>
                    &bull; <?php echo date('M j, g:i A', strtotime($m['created_at'])); ?>
                </div>
            </div>
        </div>
        <?php
    }
}
