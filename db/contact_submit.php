<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/db_connect.php';

// CSRF
if (!csrf_validate($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success'=>false,'message'=>'Invalid request.']);
    exit;
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if ($name === '' || !$email || $message === '') {
    echo json_encode(['success'=>false,'message'=>'All fields are required.']);
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
    $ok = $stmt->execute([$name, $email, $message]);
    echo json_encode(['success'=>$ok]);
} catch (PDOException $e) {
    error_log('Contact submit error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Server error. Please try again later.']);
}
?>


