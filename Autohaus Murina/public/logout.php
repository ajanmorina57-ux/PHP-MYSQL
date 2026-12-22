<?php
require __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    header('Allow: POST');
    abort_request(405, 'Use the log out button to end your session.');
}

$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $cookie['path'],
    'domain' => $cookie['domain'],
    'secure' => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'],
]);
session_destroy();
redirect('public/index.php');
