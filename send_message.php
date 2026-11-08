<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

function message_fail($property_id, $message)
{
    if ($property_id) {
        $target = 'property.php?id=' . (int) $property_id . '&error=';
    } else {
        $target = 'buyer_home.php?error=';
    }
    header('Location: ' . $target . urlencode($message));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'buyer') {
    header('Location: home.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: buyer_home.php');
    exit();
}

$property_id = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$message = trim($_POST['message'] ?? '');

if (!$property_id) {
    header('Location: buyer_home.php');
    exit();
}

$stmt = $conn->prepare('SELECT seller_id FROM properties WHERE id = ?');
$stmt->execute([$property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    message_fail(null, 'That property could not be found.');
}

if ($message === '') {
    message_fail($property_id, 'Please write a message before sending.');
}

if (mb_strlen($message) > 1000) {
    message_fail($property_id, 'Messages must not exceed 1000 characters.');
}

// Only the first message from a buyer counts as a new inquiry in the record.
$stmt = $conn->prepare('SELECT COUNT(*) FROM messages WHERE property_id = ? AND sender_id = ?');
$stmt->execute([$property_id, $_SESSION['user_id']]);
$is_first_inquiry = ((int) $stmt->fetchColumn() === 0);

$stmt = $conn->prepare('INSERT INTO messages (property_id, sender_id, recipient_id, message) VALUES (?, ?, ?, ?)');
$stmt->execute([$property_id, $_SESSION['user_id'], $property['seller_id'], $message]);

if ($is_first_inquiry) {
    $snippet = mb_strlen($message) > 180 ? mb_substr($message, 0, 177) . '...' : $message;

    log_listing_activity($conn, $property['seller_id'], $property_id, 'inquiry', [
        'buyer_id' => $_SESSION['user_id'],
        'reference_id' => (int) $conn->lastInsertId(),
        'details' => 'Inquiry received: ' . $snippet,
    ]);
}

header('Location: property.php?id=' . $property_id . '&sent=1');
exit();
