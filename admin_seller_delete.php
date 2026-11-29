<?php
/**
 * Admin action: delete a seller account together with every listing and all
 * related rows (gallery photos, inquiries, favorites, transactions, activity).
 */

require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/helpers.php';

admin_require_login($conn);

function admin_seller_delete_redirect($message, $is_error = false)
{
    $param = $is_error ? 'error' : 'success';
    header('Location: admin_sellers.php?' . $param . '=' . urlencode($message));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_sellers.php');
    exit();
}

$seller_id = trim((string) ($_POST['seller_id'] ?? ''));

if ($seller_id === '') {
    admin_seller_delete_redirect('Invalid seller.', true);
}

$stmt = $conn->prepare("SELECT id_number, username, first_name, last_name
    FROM users
    WHERE id_number = ? AND account_type = 'seller' AND role <> 'admin'");
$stmt->execute([$seller_id]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    admin_seller_delete_redirect('That seller account could not be found.', true);
}

$display_name = trim(($seller['first_name'] ?? '') . ' ' . ($seller['last_name'] ?? ''));
if ($display_name === '') {
    $display_name = $seller['username'];
}

try {
    $conn->beginTransaction();
    $upload_paths = delete_seller_records($conn, $seller_id);
    $conn->commit();

    delete_uploaded_files($upload_paths);

    admin_seller_delete_redirect('Seller "' . $display_name . '" and all of their listings were deleted.');
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    admin_seller_delete_redirect('The seller could not be deleted. Please try again.', true);
}
