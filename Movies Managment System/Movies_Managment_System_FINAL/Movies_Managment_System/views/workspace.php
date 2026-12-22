<?php require __DIR__ . '/head.php'; ?>
<header class="site-header">
  <div class="workspace-header header-inner">
    <a class="brand" href="home.php"><span class="brand-mark" aria-hidden="true"></span>The Screenroom<span class="brand-period" aria-hidden="true">.</span></a>
    <nav class="site-nav" aria-label="Account navigation">
      <a href="home.php">Visit cinema <span aria-hidden="true">↗</span></a>
      <a class="button button-outline" href="logout.php">Sign out</a>
    </nav>
  </div>
</header>
<div class="workspace">
  <aside class="workspace-sidebar">
    <p class="eyebrow"><?php echo $_SESSION['is_admin'] === 'true' ? 'Administration' : 'My account'; ?></p>
    <nav class="workspace-nav" aria-label="Workspace">
      <a href="dashboard.php"<?php if ($activePage === 'dashboard') echo ' aria-current="page"'; ?>><?php echo $_SESSION['is_admin'] === 'true' ? 'Users' : 'Overview'; ?></a>
      <?php if ($_SESSION['is_admin'] === 'true') { ?>
        <a href="list_movies.php"<?php if ($activePage === 'movies') echo ' aria-current="page"'; ?>>Movies</a>
      <?php } ?>
      <a href="bookings.php"<?php if ($activePage === 'bookings') echo ' aria-current="page"'; ?>>Bookings</a>
    </nav>
  </aside>
  <main class="workspace-main" id="main-content">
