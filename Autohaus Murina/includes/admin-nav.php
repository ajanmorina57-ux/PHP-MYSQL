<?php
$adminLinks = [
    'index.php' => 'Dashboard', 'vehicles.php' => 'Vehicles', 'users.php' => 'Users',
    'brands.php' => 'Manufacturers', 'models.php' => 'Car models', 'categories.php' => 'Categories',
    'imports.php' => 'Image imports', 'inbox.php' => 'Customer messages',
];
$activePage = match ($currentPage) {
    'photos.php' => 'vehicles.php',
    'conversation.php' => 'inbox.php',
    default => $currentPage,
};
?>
<aside class="admin-sidebar">
    <a class="brand" href="<?= e(app_url('admin/index.php')) ?>">
        <span class="brand-mark" aria-hidden="true"></span>
        <span>Autohaus <strong>Murina</strong></span>
    </a>
    <details class="admin-menu" open>
        <summary>Administration menu</summary>
        <nav aria-label="Administration">
            <?php foreach ($adminLinks as $file => $label): ?>
                <a <?= $file === $activePage ? 'aria-current="page"' : '' ?> href="<?= e(app_url('admin/' . $file)) ?>">
                    <?= e($label) ?>
                    <?php if ($file === 'inbox.php'): ?><span data-unread-threads><?= $unreadThreads ? '(' . e($unreadThreads) . ')' : '' ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </details>
</aside>
