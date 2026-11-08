<?php
require_once 'config/db.php';

function favorite_safe_back($back)
{
    $back = trim($back);
    if (in_array($back, ['buyer_home.php', 'favorites.php'], true)) {
        return $back;
    }
    if (preg_match('/^property\.php\?id=\d+$/', $back)) {
        return $back;
    }
    return 'buyer_home.php';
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
$back = favorite_safe_back($_POST['back'] ?? 'buyer_home.php');
$member_id = $_SESSION['user_id'];

if (!$property_id) {
    header('Location: ' . $back);
    exit();
}

$stmt = $conn->prepare('SELECT COUNT(*) FROM properties WHERE id = ?');
$stmt->execute([$property_id]);
if ((int) $stmt->fetchColumn() === 0) {
    header('Location: ' . $back);
    exit();
}

$stmt = $conn->prepare('SELECT id FROM favorites WHERE buyer_id = ? AND property_id = ?');
$stmt->execute([$member_id, $property_id]);
$existing = $stmt->fetchColumn();

if ($existing) {
    $conn->prepare('DELETE FROM favorites WHERE id = ?')->execute([$existing]);
} else {
    $conn->prepare('INSERT INTO favorites (buyer_id, property_id) VALUES (?, ?)')->execute([$member_id, $property_id]);
}

header('Location: ' . $back);
exit();
