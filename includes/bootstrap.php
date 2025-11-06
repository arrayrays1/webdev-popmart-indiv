<?php
// Secure session and CSRF utilities

// Set secure session cookie parameters before session_start
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} else {
    session_set_cookie_params(0, '/; samesite=Lax', '', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// CSRF helpers
function csrf_get_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_validate($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

// Simple input helpers
function input_int($key, $default = 0, $min = null, $max = null) {
    $val = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    if ($val === false || $val === null) $val = $default;
    if ($min !== null && $val < $min) $val = $min;
    if ($max !== null && $val > $max) $val = $max;
    return $val;
}

function input_string($key, $default = '') {
    $val = isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
    return $val;
}

?>
