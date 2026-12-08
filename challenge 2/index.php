<?php
require 'config.php';

$databaseError = '';
$vehicles = [];
$stats = ['total' => 0, 'available' => 0, 'sold' => 0, 'reserved' => 0];

try {
    $stats['total'] = (int) $pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();
    $stats['available'] = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Available'")->fetchColumn();
    $stats['sold'] = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Sold'")->fetchColumn();
    $stats['reserved'] = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Reserved'")->fetchColumn();
    $vehicles = $pdo->query('SELECT id, brand, model, price, status FROM vehicles ORDER BY id DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    $databaseError = 'The vehicle list is unavailable. Check that the database named in config.php contains a vehicles table with id, brand, model, price and status.';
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
    <title>Dashboard | AutoManager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">A</span><span>Auto<span class="brand-light">Manager</span></span></a>
    <div class="topbar-right"><span class="topbar-label">DEALERSHIP WORKSPACE</span><span class="avatar">AD</span><span class="admin-name">Administrator</span></div>
</header>
<div class="app-layout">
    <aside class="sidebar">
        <p class="sidebar-label">MENU</p>
        <nav class="navigation" aria-label="Main navigation">
            <a class="active" href="index.php"><span class="nav-icon">▦</span>Dashboard</a>
            <a href="vehicles.php"><span class="nav-icon">▤</span>Inventory</a>
            <a href="vehicles.php?status=Sold"><span class="nav-icon">✓</span>Sold vehicles</a>
            <a href="add.php"><span class="nav-icon">＋</span>Add vehicle</a>
        </nav>
        <div class="sidebar-note"><span class="note-dot"></span><div><strong>Inventory overview</strong><small>Keep your showroom up to date</small></div></div>
        <div class="sidebar-footer">AUTOMANAGER <span>•</span> v1.0</div>
    </aside>

    <main class="main-content">
        <div class="page-heading"><div><p class="eyebrow">OVERVIEW</p><h1>Dashboard</h1><p class="page-subtitle">Here’s what’s happening with your inventory.</p></div><a class="button button-primary" href="add.php"><span>＋</span> Add vehicle</a></div>

        <?php if ($databaseError !== ''): ?><div class="alert alert-error" role="alert"><?= h($databaseError) ?></div><?php endif; ?>
        <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Vehicle updated successfully.</div><?php endif; ?>

        <section class="stats-grid" aria-label="Inventory statistics">
            <article class="stat-card"><div class="stat-top"><span>Total vehicles</span><span class="stat-icon blue">▤</span></div><strong><?= $databaseError ? '—' : $stats['total'] ?></strong><small>In your inventory</small></article>
            <article class="stat-card"><div class="stat-top"><span>Available</span><span class="stat-icon green">↗</span></div><strong><?= $databaseError ? '—' : $stats['available'] ?></strong><small>Ready for sale</small></article>
            <article class="stat-card"><div class="stat-top"><span>Reserved</span><span class="stat-icon orange">◷</span></div><strong><?= $databaseError ? '—' : $stats['reserved'] ?></strong><small>Awaiting collection</small></article>
            <article class="stat-card"><div class="stat-top"><span>Sold</span><span class="stat-icon red">✓</span></div><strong><?= $databaseError ? '—' : $stats['sold'] ?></strong><small>Completed sales</small></article>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>Recently added</h2><p>Your latest vehicles at a glance.</p></div><a class="text-link" href="vehicles.php">View inventory <span>→</span></a></div>
            <?php if ($databaseError === ''): ?>
                <?php if ($vehicles): ?>
                    <div class="table-wrap"><table class="vehicle-table"><thead><tr><th>VEHICLE</th><th>PRICE</th><th>STATUS</th><th class="align-right">ACTIONS</th></tr></thead><tbody>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <tr><td><div class="vehicle-name"><span class="vehicle-thumb">◈</span><div><strong><?= h($vehicle['brand']) ?> <?= h($vehicle['model']) ?></strong><small>Vehicle #<?= (int) $vehicle['id'] ?></small></div></div></td><td class="price-cell">€<?= number_format((float) $vehicle['price'], 2, ',', '.') ?></td><td><span class="status status-<?= strtolower(h($vehicle['status'])) ?>"><i></i><?= h($vehicle['status']) ?></span></td><td class="align-right"><a class="table-action" href="edit.php?id=<?= (int) $vehicle['id'] ?>">Edit</a></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php else: ?>
                    <div class="empty-state"><span class="empty-icon">▤</span><h3>No vehicles yet</h3><p>Add your first vehicle to start building your inventory.</p><a class="button button-primary" href="add.php">＋ Add your first vehicle</a></div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <footer class="page-footer">AutoManager <span>•</span> Dealership inventory</footer>
    </main>
</div>
<script src="js/script.js"></script>
</body>
</html>
