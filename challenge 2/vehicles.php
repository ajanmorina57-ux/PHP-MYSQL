<?php
session_start();
require 'config.php';
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$databaseError = '';
$vehicles = [];
$statuses = ['Available', 'Reserved', 'Sold'];
$selectedStatus = $_GET['status'] ?? '';
if (!in_array($selectedStatus, $statuses, true)) {
    $selectedStatus = '';
}

try {
    if ($selectedStatus !== '') {
        $prep = $pdo->prepare('SELECT id, brand, model, price, status FROM vehicles WHERE status = :status ORDER BY id DESC');
        $prep->bindParam(':status', $selectedStatus, PDO::PARAM_STR);
    } else {
        $prep = $pdo->prepare('SELECT id, brand, model, price, status FROM vehicles ORDER BY id DESC');
    }
    $prep->execute();
    $vehicles = $prep->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    $databaseError = 'The inventory is unavailable. Check that the database named in config.php contains a vehicles table with id, brand, model, price and status.';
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
    <title>Inventory | AutoManager</title>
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
            <a href="index.php"><span class="nav-icon">▦</span>Dashboard</a>
            <a class="<?= $selectedStatus === '' ? 'active' : '' ?>" href="vehicles.php"><span class="nav-icon">▤</span>Inventory</a>
            <a class="<?= $selectedStatus === 'Sold' ? 'active' : '' ?>" href="vehicles.php?status=Sold"><span class="nav-icon">✓</span>Sold vehicles</a>
            <a href="add.php"><span class="nav-icon">＋</span>Add vehicle</a>
        </nav>
        <div class="sidebar-note"><span class="note-dot"></span><div><strong>Inventory overview</strong><small>Keep your showroom up to date</small></div></div>
        <div class="sidebar-footer">AUTOMANAGER <span>•</span> v1.0</div>
    </aside>
    <main class="main-content">
        <div class="page-heading"><div><p class="eyebrow">SHOWROOM</p><h1>Vehicle inventory</h1><p class="page-subtitle">Manage the vehicles in your dealership.</p></div><a class="button button-primary" href="add.php"><span>＋</span> Add vehicle</a></div>
        <?php if (isset($_GET['created'])): ?><div class="alert alert-success">Vehicle added successfully.</div><?php endif; ?>
        <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Vehicle updated successfully.</div><?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Vehicle deleted successfully.</div><?php endif; ?>
        <?php if (isset($_GET['delete_error'])): ?><div class="alert alert-error" role="alert">The vehicle could not be deleted. Please try again.</div><?php endif; ?>
        <?php if ($databaseError !== ''): ?><div class="alert alert-error" role="alert"><?= h($databaseError) ?></div><?php endif; ?>
        <section class="panel inventory-panel">
            <div class="panel-heading inventory-heading"><div><h2>All vehicles</h2><p><?= $databaseError ? 'Inventory could not be loaded.' : count($vehicles) . ' vehicle' . (count($vehicles) === 1 ? '' : 's') . ' in this view' ?></p></div>
                <div class="inventory-tools"><label class="search-box"><span>⌕</span><input type="search" id="vehicle-search" placeholder="Search inventory" aria-label="Search inventory"></label>
                    <select class="filter-select" id="status-filter" aria-label="Filter by status"><option value="vehicles.php" <?= $selectedStatus === '' ? 'selected' : '' ?>>All statuses</option><?php foreach ($statuses as $status): ?><option value="vehicles.php?status=<?= rawurlencode($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= h($status) ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <?php if ($databaseError === ''): ?>
                <?php if ($vehicles): ?>
                    <div class="table-wrap"><table class="vehicle-table" id="inventory-table"><thead><tr><th>VEHICLE</th><th>PRICE</th><th>STATUS</th><th class="align-right">ACTIONS</th></tr></thead><tbody>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <tr class="inventory-row"><td><div class="vehicle-name"><span class="vehicle-thumb">◈</span><div><strong><?= h($vehicle['brand']) ?> <?= h($vehicle['model']) ?></strong><small>Vehicle #<?= (int) $vehicle['id'] ?></small></div></div></td><td class="price-cell">€<?= number_format((float) $vehicle['price'], 2, ',', '.') ?></td><td><span class="status status-<?= strtolower(h($vehicle['status'])) ?>"><i></i><?= h($vehicle['status']) ?></span></td><td class="align-right"><div class="row-actions"><a class="button button-small button-edit" href="edit.php?id=<?= (int) $vehicle['id'] ?>">Edit</a><form action="delete.php" method="post" class="inline-form" data-confirm="Delete <?= h($vehicle['brand'] . ' ' . $vehicle['model']) ?>? This cannot be undone."><input type="hidden" name="id" value="<?= (int) $vehicle['id'] ?>"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token'] ?? '') ?>"><button class="button button-small button-delete" type="submit">Delete</button></form></div></td></tr>
                    <?php endforeach; ?>
                    </tbody></table><p class="no-search-results" id="no-search-results" hidden>No vehicles match that search.</p></div>
                <?php else: ?>
                    <div class="empty-state"><span class="empty-icon">▤</span><h3><?= $selectedStatus ? 'No ' . h(strtolower($selectedStatus)) . ' vehicles' : 'No vehicles yet' ?></h3><p><?= $selectedStatus ? 'There are no vehicles with this status.' : 'Add your first vehicle to start building your inventory.' ?></p><?php if (!$selectedStatus): ?><a class="button button-primary" href="add.php">＋ Add your first vehicle</a><?php else: ?><a class="text-link" href="vehicles.php">View all vehicles →</a><?php endif; ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <footer class="page-footer">AutoManager <span>•</span> Dealership inventory</footer>
    </main>
</div>
<script src="js/script.js"></script>
</body>
</html>
