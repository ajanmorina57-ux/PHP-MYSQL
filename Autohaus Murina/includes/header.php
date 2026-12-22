<?php
$viewer = current_user();
$notice = take_flash();
require_once __DIR__ . '/messaging.php';
$unreadThreads = $viewer ? unread_threads($viewer) : 0;
$isAdminLayout = !empty($adminPage);
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$scripts = ['site.js'];
foreach ([
    'vehicle-form.js' => $vehicleFormScript ?? false,
    'photo-form.js' => $photoFormScript ?? false,
    'import-jobs.js' => $importScript ?? false,
    'favorites.js' => $favoriteScript ?? false,
    'conversation.js' => $conversationScript ?? false,
] as $script => $enabled) {
    if ($enabled) {
        $scripts[] = $script;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Autohaus Murina</title>
    <meta name="theme-color" content="#18191b">
    <link rel="stylesheet" href="<?= e(app_url('assets/style.css')) ?>">
    <?php foreach ($scripts as $script): ?>
        <script src="<?= e(app_url('assets/' . $script)) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body class="<?= $isAdminLayout ? 'admin-ui' : 'public-ui' ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<?php if ($isAdminLayout): ?>
    <div class="admin-layout">
        <?php require __DIR__ . '/admin-nav.php'; ?>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <span>Dealership administration</span>
                <div class="actions">
                    <a href="<?= e(app_url('public/index.php')) ?>">View website</a>
                    <form method="post" action="<?= e(app_url('public/logout.php')) ?>">
                        <?php csrf_field(); ?>
                        <button class="button button-quiet" type="submit">Log out</button>
                    </form>
                </div>
            </header>
<?php else: ?>
    <header class="site-header">
        <div class="site-width site-header-inner">
            <a class="brand" href="<?= e(app_url('public/index.php')) ?>">
                <span class="brand-mark" aria-hidden="true"></span>
                <span>Autohaus <strong>Murina</strong></span>
            </a>
            <nav class="site-nav" aria-label="Main navigation">
                <a class="site-inventory-link" href="<?= e(app_url('public/index.php#inventory')) ?>">Vehicles</a>
                <?php if ($viewer && $viewer['role'] === 'user'): ?>
                    <a <?= $currentPage === 'favorites.php' ? 'aria-current="page"' : '' ?> href="<?= e(app_url('public/favorites.php')) ?>">Favorites</a>
                    <a <?= $currentPage === 'inbox.php' ? 'aria-current="page"' : '' ?> href="<?= e(app_url('public/inbox.php')) ?>">Inbox <span data-unread-threads><?= $unreadThreads ? '(' . e($unreadThreads) . ')' : '' ?></span></a>
                <?php endif; ?>
            </nav>
            <div class="site-session">
                <?php if ($viewer): ?>
                    <details class="account-menu">
                        <summary><?= e($viewer['first_name']) ?></summary>
                        <div>
                            <a href="<?= e(app_url('public/account.php')) ?>">My account</a>
                            <?php if ($viewer['role'] === 'admin'): ?>
                                <a href="<?= e(app_url('admin/index.php')) ?>">Administration</a>
                            <?php endif; ?>
                            <form method="post" action="<?= e(app_url('public/logout.php')) ?>">
                                <?php csrf_field(); ?>
                                <button class="button button-quiet" type="submit">Log out</button>
                            </form>
                        </div>
                    </details>
                <?php else: ?>
                    <a href="<?= e(app_url('public/login.php')) ?>">Log in</a>
                    <a class="button button-outline" href="<?= e(app_url('public/register.php')) ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
<?php endif; ?>
<main id="main-content" tabindex="-1" class="<?= $isAdminLayout ? 'admin-main' : 'public-main' ?> <?= e($mainClass ?? '') ?>">
    <?php if (empty($hidePageTitle)): ?>
        <div class="page-heading">
            <h1><?= e($title) ?></h1>
            <?php if (!empty($pageDescription)): ?><p><?= e($pageDescription) ?></p><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($notice !== null): ?>
        <p class="notice" role="status"><?= e($notice) ?></p>
    <?php endif; ?>
