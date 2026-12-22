<header class="site-header">
  <div class="frame header-inner">
    <a class="brand" href="home.php"><span class="brand-mark" aria-hidden="true"></span>The Screenroom<span class="brand-period" aria-hidden="true">.</span></a>
    <nav class="site-nav" aria-label="Main navigation">
      <a href="home.php#movies">Now showing</a>
      <?php if (!empty($_SESSION['id'])) { ?>
        <a class="button button-outline" href="dashboard.php">My account</a>
      <?php } else { ?>
        <a class="button button-outline" href="login.php">Sign in <span aria-hidden="true">↗</span></a>
      <?php } ?>
    </nav>
  </div>
</header>
