<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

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

$upload_paths = delete_property_records($conn, $property_id);
delete_uploaded_files($upload_paths);

delete_redirect('"' . $property['title'] . '" was deleted.');
