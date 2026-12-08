<?php
session_start();
$loginError = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | AutoManager</title>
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
        <div class="page-heading"><div><p class="eyebrow">ACCOUNT</p><h1>Welcome back</h1><p class="page-subtitle">Sign in to manage your dealership inventory.</p></div></div>
        <?php if ($loginError !== ''): ?><div class="alert alert-error" role="alert"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <section class="panel login-panel">
            <div class="panel-heading"><div><h2>Sign in</h2><p>Enter your account details to continue.</p></div></div>
            <form class="login-form" action="loginlogic.php" method="post">
                <div class="form-field"><label for="inputEmail">Username</label><input type="text" id="inputEmail" name="username" placeholder="Your username" autocomplete="username" required autofocus></div>
                <div class="form-field"><label for="inputPassword">Password</label><input type="password" id="inputPassword" name="password" placeholder="Your password" autocomplete="current-password" required></div>
                <button class="button button-primary login-submit" type="submit" name="submit">Sign in <span>→</span></button>
            </form>
        </section>
        <footer class="page-footer">AutoManager <span>•</span> Dealership inventory</footer>
    </main>
</div>
<script src="js/script.js"></script>
</body>
</html>
