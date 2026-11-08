<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

function status_redirect($message, $is_error = false)
{
    $param = $is_error ? 'error' : 'success';
    header('Location: seller_listings.php?' . $param . '=' . urlencode($message));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'seller') {
    header('Location: buyer_home.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: seller_listings.php');
    exit();
}

$seller_id = $_SESSION['user_id'];
$property_id = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$action = trim($_POST['action'] ?? '');
$buyer_id = trim($_POST['buyer_id'] ?? '');

if (!$property_id || !in_array($action, ['sold', 'occupied', 'available', 'unavailable'], true)) {
    status_redirect('Invalid status request.', true);
}

$stmt = $conn->prepare('SELECT id, price, listing_type, status FROM properties WHERE id = ? AND seller_id = ?');
$stmt->execute([$property_id, $seller_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    status_redirect('That listing could not be found.', true);
}

$inquirers = property_inquirers($conn, $property_id, $seller_id);
$selected_buyer = null;

if ($buyer_id !== '') {
    foreach ($inquirers as $inquirer) {
        if ((string) $inquirer['buyer_id'] === $buyer_id) {
            $selected_buyer = $inquirer;
            break;
        }
    }

    if (!$selected_buyer) {
        status_redirect('The selected buyer is not linked to this listing.', true);
    }
}

$needs_buyer = in_array($action, ['occupied', 'sold'], true);
if ($needs_buyer && count($inquirers) > 0 && !$selected_buyer) {
    status_redirect('Please select the buyer who occupied or bought this listing.', true);
}

if (!$needs_buyer) {
    $selected_buyer = null;
}

$old_status = $property['status'];
$selected_buyer_id = $selected_buyer['buyer_id'] ?? null;
$selected_buyer_name = $selected_buyer['display_name'] ?? null;

$stmt = $conn->prepare('UPDATE properties SET status = ? WHERE id = ? AND seller_id = ?');
$stmt->execute([$action, $property_id, $seller_id]);

if ($old_status !== $action || $selected_buyer_id !== null) {
    $status_details = 'Status changed from ' . listing_status_label($old_status, $property['listing_type'])
        . ' to ' . listing_status_label($action, $property['listing_type']) . '.';
    if ($selected_buyer_name) {
        $status_details .= ' Buyer: ' . $selected_buyer_name . '.';
    }

    log_listing_activity($conn, $seller_id, $property_id, 'status_changed', [
        'old_status' => $old_status,
        'new_status' => $action,
        'buyer_id' => $selected_buyer_id,
        'details' => $status_details,
    ]);
}

if ($action === 'sold' || ($action === 'occupied' && $property['listing_type'] === 'rent')) {
    record_sold_transaction(
        $conn,
        $property_id,
        $seller_id,
        $property['price'],
        $property['listing_type'],
        $selected_buyer_id,
        $selected_buyer_name
    );

    $action_label = $property['listing_type'] === 'rent' ? 'rented' : 'sold';
    $message = 'Listing marked as ' . $action_label;
    if ($selected_buyer_name) {
        $message .= ' to ' . $selected_buyer_name;
    }
    status_redirect($message . '. The transaction record was updated.');
}

if ($action === 'occupied') {
    $message = 'Listing marked as occupied';
    if ($selected_buyer_name) {
        $message .= ' by ' . $selected_buyer_name;
    }
    status_redirect($message . '.');
}

if ($action === 'available') {
    status_redirect('Listing is now available.');
}

status_redirect('Listing is now unavailable.');
