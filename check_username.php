<?php
require_once 'config/db.php';
header('Content-Type: application/json');

if (isset($_POST['username'])) {
    $username = trim($_POST['username']);
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $count = $stmt->fetchColumn();
    echo json_encode(['exists' => $count > 0]);
} else {
    echo json_encode(['exists' => false]);
}
?>
