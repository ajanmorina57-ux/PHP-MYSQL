<?php
session_start();
include_once('auth.php');
?>
<?php
$pageTitle = 'Sign in';
require __DIR__ . '/views/head.php';
require __DIR__ . '/views/header.php';
?>
<main class="frame auth-page" id="main-content">
  <div class="auth-layout">
    <div class="auth-visual"><img src="assets/screenroom.webp" alt=""></div>
    <div class="auth-panel panel">
      <h1>Sign in</h1>
      <form action="loginLogic.php" method="post" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
    <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" autocomplete="username" required></div>
    <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
    <button class="button button-primary" type="submit" name="submit">Sign in <span aria-hidden="true">↗</span></button>
  </form>
      <p class="auth-switch">New to The Screenroom? <a href="index.php">Create an account</a></p>
    </div>
  </div>
</main>
<?php require __DIR__ . '/views/footer.php'; ?>
