<?php
require_once __DIR__ . '/views/message.php';
function requireLogin()
{
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}

	// Redirect guests before opening a database connection.
	if (!empty($_SESSION['id'])) {
		global $conn;
		require_once __DIR__ . '/config.php';
		refreshSignedInUser($conn);
	}

	if (empty($_SESSION['id'])) {
		header('Location: login.php');
		exit;
	}
}

function requireAdmin()
{
	requireLogin();

	if (($_SESSION['is_admin'] ?? '') !== 'true') {
		http_response_code(403);
		showMessage('You do not have permission to access this page.', 'dashboard.php', 'Back to my account');
	}
}

function refreshSignedInUser($conn)
{
	if (empty($_SESSION['id'])) {
		return;
	}

	$id = $_SESSION['id'];
	$selectUser = $conn->prepare('SELECT username, emri, email, is_admin FROM users WHERE id = :id');
	$selectUser->bindParam(':id', $id);
	$selectUser->execute();
	$user = $selectUser->fetch(PDO::FETCH_ASSOC);
	if (!$user) {
		$_SESSION = [];
		return;
	}

	$_SESSION['username'] = $user['username'];
	$_SESSION['emri'] = $user['emri'];
	$_SESSION['email'] = $user['email'];
	$_SESSION['is_admin'] = $user['is_admin'];
}

function postText($field)
{
	$value = $_POST[$field] ?? '';
	if (!is_string($value)) {
		http_response_code(400);
		showMessage('A form field contained an invalid value.', 'dashboard.php', 'Back to my account');
	}
	return $value;
}

function h($value)
{
	return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken()
{
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}

	return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token)
{
	return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
