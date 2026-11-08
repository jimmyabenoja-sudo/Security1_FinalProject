<?php
require_once 'config/db.php';

function delete_redirect($message, $is_error = false)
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

if (!$property_id) {
    delete_redirect('Invalid listing.', true);
}

$stmt = $conn->prepare('SELECT id, image, title FROM properties WHERE id = ? AND seller_id = ?');
$stmt->execute([$property_id, $seller_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    delete_redirect('That listing could not be found.', true);
}

$conn->prepare('DELETE FROM favorites WHERE property_id = ?')->execute([$property_id]);
$conn->prepare('DELETE FROM messages WHERE property_id = ?')->execute([$property_id]);
$conn->prepare('DELETE FROM transactions WHERE property_id = ?')->execute([$property_id]);
$conn->prepare('DELETE FROM listing_activity WHERE property_id = ?')->execute([$property_id]);

$stmt = $conn->prepare('SELECT image FROM property_images WHERE property_id = ?');
$stmt->execute([$property_id]);
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $image_path) {
    if (strpos($image_path, 'uploads/') === 0) {
        @unlink(__DIR__ . '/assets/' . $image_path);
    }
}
$conn->prepare('DELETE FROM property_images WHERE property_id = ?')->execute([$property_id]);
$conn->prepare('DELETE FROM properties WHERE id = ? AND seller_id = ?')->execute([$property_id, $seller_id]);

if (strpos($property['image'], 'uploads/') === 0) {
    @unlink(__DIR__ . '/assets/' . $property['image']);
}

delete_redirect('"' . $property['title'] . '" was deleted.');
