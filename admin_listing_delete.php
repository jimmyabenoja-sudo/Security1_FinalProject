<?php
/**
 * Admin action: permanently remove a listing posted by any seller.
 */

require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/helpers.php';

admin_require_login($conn);

function admin_listing_delete_redirect($message, $is_error = false)
{
    $param = $is_error ? 'error' : 'success';
    header('Location: admin_listings.php?' . $param . '=' . urlencode($message));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_listings.php');
    exit();
}

$property_id = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);

if (!$property_id) {
    admin_listing_delete_redirect('Invalid listing.', true);
}

$stmt = $conn->prepare('SELECT id, title, seller_id FROM properties WHERE id = ?');
$stmt->execute([$property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$property) {
    admin_listing_delete_redirect('That listing could not be found.', true);
}

try {
    $conn->beginTransaction();
    $upload_paths = delete_property_records($conn, $property_id);
    $conn->commit();

    delete_uploaded_files($upload_paths);

    admin_listing_delete_redirect('"' . $property['title'] . '" was deleted.');
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    admin_listing_delete_redirect('The listing could not be deleted. Please try again.', true);
}
