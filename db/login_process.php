<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  echo "Invalid request method"; exit;
}

// CSRF validation
$csrf = $_POST['csrf_token'] ?? '';
if (!csrf_validate($csrf)) { echo "invalid_csrf"; exit; }

// Input validation
$email = filter_var($_POST['loginEmail'] ?? '', FILTER_VALIDATE_EMAIL);
$password = (string)($_POST['loginPassword'] ?? '');
if (!$email || $password === '') { echo "Invalid request"; exit; }

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
  if (password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['email'] = $user['email'];
    echo "success";
  } else {
    echo "invalid_password";
  }
} else {
  echo "no_user";
}
?>
