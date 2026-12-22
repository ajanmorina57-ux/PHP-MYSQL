<?php
require __DIR__ . '/../includes/bootstrap.php';

read_only();
$user = require_user();
$title = 'My account';
$mainClass = 'account-main';
require __DIR__ . '/../includes/header.php';
?>
<dl class="account-profile">
    <dt>Name</dt><dd><?= e($user['first_name'] . ' ' . $user['last_name']) ?></dd>
    <dt>Email</dt><dd><?= e($user['email']) ?></dd>
    <dt>Role</dt><dd><?= e(ucfirst($user['role'])) ?></dd>
</dl>
<?php if ($user['role'] === 'user'): ?>
    <div class="actions">
        <a class="button button-primary" href="<?= e(app_url('public/favorites.php')) ?>">My favorites</a>
        <a class="button button-outline" href="<?= e(app_url('public/inbox.php')) ?>">My inbox</a>
    </div>
<?php else: ?>
    <a class="button button-primary" href="<?= e(app_url('admin/index.php')) ?>">Open administration</a>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
