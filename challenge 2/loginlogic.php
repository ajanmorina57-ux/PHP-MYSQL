<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['submit'])) {
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Enter both your username and password.';
    header('Location: login.php');
    exit;
}

try {
    $sql = 'SELECT * FROM users WHERE username=:username';
    $query = $pdo->prepare($sql);
    $query->bindParam(':username', $username, PDO::PARAM_STR);
    $query->execute();
    $user = $query->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['username'] = $user['username'];
        header('Location: index.php');
        exit;
    }

    $_SESSION['login_error'] = 'Username or password is incorrect.';
} catch (PDOException $error) {
    $_SESSION['login_error'] = 'Sign in is unavailable. Check that the users table exists in the configured database.';
}

header('Location: login.php');
exit;
?>
