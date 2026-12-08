<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: vehicles.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$csrfToken = $_POST['csrf_token'] ?? '';

if (!$id || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    header('Location: vehicles.php?delete_error=1');
    exit;
}

try {
    $prep = $pdo->prepare('DELETE FROM vehicles WHERE id = :id');
    $prep->bindParam(':id', $id, PDO::PARAM_INT);
    $prep->execute();
    header('Location: vehicles.php?deleted=1');
} catch (PDOException $error) {
    header('Location: vehicles.php?delete_error=1');
}
exit;
?>
