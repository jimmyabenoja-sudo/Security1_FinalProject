<?php
require_once 'config/db.php';
require_once 'includes/password_reset.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['username'])) {
    echo json_encode(['error' => 'Please enter your username.']);
    exit();
}

$username = trim((string) $_POST['username']);

if ($username === '') {
    echo json_encode(['error' => 'Please enter your username.']);
    exit();
}

$stmt = $conn->prepare('SELECT auth_question1, auth_question2, auth_question3 FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user = $user ?: null;
$questions = password_reset_questions_for($user, $username);

// Existing and missing usernames return the same response shape. Missing
// accounts receive the same decoy set used by the server-rendered flow.
echo json_encode([
    'q1' => $questions[0],
    'q2' => $questions[1],
    'q3' => $questions[2],
]);
