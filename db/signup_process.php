<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") { echo "Invalid request method"; exit; }

// CSRF
if (!csrf_validate($_POST['csrf_token'] ?? '')) { echo "invalid_csrf"; exit; }

// Basic validation
$firstName = trim((string)($_POST['firstName'] ?? ''));
$lastName  = trim((string)($_POST['lastName'] ?? ''));
$emailRaw  = (string)($_POST['signupEmail'] ?? '');
$email     = filter_var($emailRaw, FILTER_VALIDATE_EMAIL);
$contact   = preg_replace('/\D+/', '', (string)($_POST['contactNumber'] ?? ''));
$passRaw   = (string)($_POST['signupPassword'] ?? '');

if (!$email || $firstName === '' || $lastName === '' || strlen($passRaw) < 8) { echo "Invalid request"; exit; }

$password = password_hash($passRaw, PASSWORD_DEFAULT);

try {
  $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, contact_number, password) VALUES (?, ?, ?, ?, ?)");
  $stmt->execute([$firstName, $lastName, $email, $contact, $password]);
  echo "success";
} catch (PDOException $e) {
  if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
    echo "duplicate_email";
  } else {
    error_log('Signup error: ' . $e->getMessage());
    echo "error";
  }
}
?>
