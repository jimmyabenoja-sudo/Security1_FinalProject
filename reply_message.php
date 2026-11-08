<?php
require_once 'config/db.php';

function reply_fail($target, $message)
{
    header('Location: ' . $target . '?error=' . urlencode($message));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: messages.php');
    exit();
}

$role = $_SESSION['account_type'] ?? 'buyer';
$user_id = $_SESSION['user_id'];
$property_id = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$message = trim($_POST['message'] ?? '');

$fallback = $role === 'seller' ? 'seller_messages.php' : 'messages.php';

if (!$property_id) {
    header('Location: ' . $fallback);
    exit();
}

if ($message === '') {
    reply_fail($role === 'seller' ? 'seller_chat.php?property_id=' . $property_id : 'buyer_chat.php?property_id=' . $property_id, 'Please write a message before sending.');
}

if (mb_strlen($message) > 1000) {
    reply_fail($role === 'seller' ? 'seller_chat.php?property_id=' . $property_id : 'buyer_chat.php?property_id=' . $property_id, 'Messages must not exceed 1000 characters.');
}

$stmt = $conn->prepare('SELECT id, seller_id FROM properties WHERE id = ?');
$stmt->execute([$property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    header('Location: ' . $fallback);
    exit();
}

if ($role === 'seller') {
    if ($property['seller_id'] !== $user_id) {
        header('Location: seller_messages.php');
        exit();
    }

    $buyer_id = trim($_POST['buyer_id'] ?? '');
    if ($buyer_id === '') {
        header('Location: seller_messages.php');
        exit();
    }

    $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE id_number = ?');
    $stmt->execute([$buyer_id]);
    if ((int) $stmt->fetchColumn() === 0) {
        header('Location: seller_messages.php');
        exit();
    }

    $recipient_id = $buyer_id;
    $redirect = 'seller_chat.php?property_id=' . $property_id . '&buyer_id=' . urlencode($buyer_id) . '&sent=1';
} else {
    $recipient_id = $property['seller_id'];
    $redirect = 'buyer_chat.php?property_id=' . $property_id . '&sent=1';
}

$stmt = $conn->prepare('INSERT INTO messages (property_id, sender_id, recipient_id, message) VALUES (?, ?, ?, ?)');
$stmt->execute([$property_id, $user_id, $recipient_id, $message]);

header('Location: ' . $redirect);
exit();
