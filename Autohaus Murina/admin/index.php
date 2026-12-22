<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
read_only();
$stats = sql(
    "SELECT (SELECT COUNT(*) FROM vehicles) AS vehicles,
            (SELECT COUNT(*) FROM vehicles WHERE status = 'Available') AS available,
            (SELECT COUNT(*) FROM vehicles WHERE status = 'Reserved') AS reserved,
            (SELECT COUNT(*) FROM vehicles WHERE status = 'Sold') AS sold,
            (SELECT COUNT(*) FROM users) AS users,
            (SELECT COUNT(*) FROM users WHERE is_active = 1) AS active_users,
            (SELECT COUNT(*) FROM brands) AS manufacturers,
            (SELECT COUNT(*) FROM car_models) AS models,
            (SELECT COUNT(*) FROM vehicle_categories) AS categories,
            (SELECT COUNT(DISTINCT inquiry_id) FROM messages WHERE sender_role = 'user' AND is_read = 0) AS unread_inquiries,
            (SELECT COUNT(*) FROM image_import_jobs WHERE status = 'Pending') AS pending_imports,
            (SELECT COUNT(*) FROM image_import_jobs WHERE status = 'Failed') AS failed_imports"
)->fetch();
$metrics = [
    'vehicles' => 'Total vehicles', 'available' => 'Available',
    'active_users' => 'Active users', 'unread_inquiries' => 'Unread inquiries',
];
$inventoryMetrics = [
    'reserved' => 'Reserved', 'sold' => 'Sold', 'manufacturers' => 'Manufacturers',
    'models' => 'Car models', 'categories' => 'Vehicle categories',
];
$workMetrics = ['users' => 'Total users', 'pending_imports' => 'Pending image imports', 'failed_imports' => 'Failed image imports'];
$adminPage = true;
$title = 'Administration dashboard';
require __DIR__ . '/../includes/header.php';
?>
<dl class="dashboard-metrics">
    <?php foreach ($metrics as $key => $label): ?>
        <div><dt><?= e($label) ?></dt><dd><?= e($stats[$key]) ?></dd></div>
    <?php endforeach; ?>
</dl>
<div class="dashboard-panels">
    <section class="dashboard-panel" aria-labelledby="inventory-title">
        <h2 id="inventory-title">Inventory</h2>
        <dl>
        <?php foreach ($inventoryMetrics as $key => $label): ?>
           <div><dt><?= e($label) ?></dt><dd><?= e($stats[$key]) ?></dd></div>
        <?php endforeach; ?>
        </dl>
        <div class="actions">
            <a class="button button-primary" href="<?= e(app_url('admin/vehicles.php?action=add')) ?>">Add vehicle</a>
            <a class="button button-outline" href="<?= e(app_url('admin/vehicles.php')) ?>">Manage vehicles</a>
        </div>
    </section>
    <section class="dashboard-panel" aria-labelledby="work-title">
        <h2 id="work-title">Customer and import activity</h2>
        <dl>
        <?php foreach ($workMetrics as $key => $label): ?>
           <div><dt><?= e($label) ?></dt><dd><?= e($stats[$key]) ?></dd></div>
        <?php endforeach; ?>
        </dl>
        <div class="actions">
            <a class="button button-outline" href="<?= e(app_url('admin/inbox.php')) ?>">Open inquiries</a>
            <a class="button button-outline" href="<?= e(app_url('admin/imports.php')) ?>">Review import jobs</a>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
