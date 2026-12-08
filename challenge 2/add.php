<?php
session_start();
require 'config.php';

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$message = '';
$brand = trim($_POST['brand'] ?? '');
$model = trim($_POST['model'] ?? '');
$price = trim($_POST['price'] ?? '');
$status = $_POST['status'] ?? 'Available';
$statuses = ['Available', 'Reserved', 'Sold'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Your form session expired. Please reload the page and try again.';
    } elseif ($brand === '' || $model === '' || !is_numeric($price) || (float) $price < 0 || !in_array($status, $statuses, true)) {
        $message = 'Enter a brand, model, valid non-negative price and status.';
    } else {
        try {
            $sql = 'INSERT INTO vehicles (brand, model, price, status) VALUES (:brand, :model, :price, :status)';
            $prep = $pdo->prepare($sql);
            $prep->bindParam(':brand', $brand, PDO::PARAM_STR);
            $prep->bindParam(':model', $model, PDO::PARAM_STR);
            $prep->bindParam(':price', $price);
            $prep->bindParam(':status', $status, PDO::PARAM_STR);
            $prep->execute();
            header('Location: vehicles.php?created=1');
            exit;
        } catch (PDOException $error) {
            $message = 'The vehicle could not be saved. Check that the vehicles table is set up correctly.';
        }
    }
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add vehicle | AutoManager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">A</span><span>Auto<span class="brand-light">Manager</span></span></a><div class="topbar-right"><span class="topbar-label">DEALERSHIP WORKSPACE</span><span class="avatar">AD</span><span class="admin-name">Administrator</span></div></header>
<div class="app-layout">
    <aside class="sidebar"><p class="sidebar-label">MENU</p><nav class="navigation" aria-label="Main navigation"><a href="index.php"><span class="nav-icon">▦</span>Dashboard</a><a href="vehicles.php"><span class="nav-icon">▤</span>Inventory</a><a href="vehicles.php?status=Sold"><span class="nav-icon">✓</span>Sold vehicles</a><a class="active" href="add.php"><span class="nav-icon">＋</span>Add vehicle</a></nav><div class="sidebar-note"><span class="note-dot"></span><div><strong>Inventory overview</strong><small>Keep your showroom up to date</small></div></div><div class="sidebar-footer">AUTOMANAGER <span>•</span> v1.0</div></aside>
    <main class="main-content">
        <div class="page-heading"><div><p class="eyebrow">INVENTORY</p><h1>Add vehicle</h1><p class="page-subtitle">Enter the details for a vehicle in your showroom.</p></div><a class="button button-quiet" href="vehicles.php">← Back to inventory</a></div>
        <?php if ($message !== ''): ?><div class="alert alert-error" role="alert"><?= h($message) ?></div><?php endif; ?>
        <form method="post" action="add.php" class="vehicle-form">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <section class="panel form-panel"><div class="panel-heading"><div><h2>Vehicle details</h2><p>Fields marked with * are required.</p></div><span class="form-step">01 <span>/ 01</span></span></div>
                <div class="form-grid">
                    <div class="form-field"><label for="brand">Brand <span>*</span></label><input id="brand" name="brand" type="text" maxlength="50" value="<?= h($brand) ?>" placeholder="e.g. BMW" required></div>
                    <div class="form-field"><label for="model">Model <span>*</span></label><input id="model" name="model" type="text" maxlength="50" value="<?= h($model) ?>" placeholder="e.g. 3 Series" required></div>
                    <div class="form-field"><label for="price">Price (€) <span>*</span></label><div class="input-affix"><span>€</span><input id="price" name="price" type="number" min="0" step="0.01" value="<?= h($price) ?>" placeholder="0.00" required></div></div>
                    <div class="form-field"><label for="status">Status <span>*</span></label><select id="status" name="status" required><?php foreach ($statuses as $option): ?><option value="<?= h($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></div>
                </div>
            </section>
            <div class="form-actions"><a class="button button-quiet" href="vehicles.php">Cancel</a><button class="button button-primary" type="submit">Save vehicle <span>→</span></button></div>
        </form>
        <footer class="page-footer">AutoManager <span>•</span> Dealership inventory</footer>
    </main>
</div>
<script src="js/script.js"></script>
</body>
</html>
