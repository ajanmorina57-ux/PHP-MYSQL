<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/forms.php';

ini_set('display_errors', '0');
set_exception_handler(function (Throwable $error): void {
    error_log('Autohaus Murina: ' . $error->getMessage());
    abort_request(500, 'The application could not complete the request.');
});

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

session_name('MURINA_SESSION');
session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_path' => app_url(''),
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
]);

if (is_post()) {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        abort_request(403, 'The form expired. Return to the form and try again.');
    }
}
