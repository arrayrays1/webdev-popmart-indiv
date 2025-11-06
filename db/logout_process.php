<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Unset all session variables
$_SESSION = [];

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

// Destroy session
session_destroy();

// Redirect to home page
header("Location: /website-popmart/index.php");
exit();
?>
