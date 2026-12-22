<?php
session_start();
include_once('auth.php');
?>
<?php
$pageTitle = 'Create an account';
require __DIR__ . '/views/head.php';
require __DIR__ . '/views/header.php';
?>
<main class="frame auth-page" id="main-content">
  <div class="auth-layout">
    <div class="auth-visual"><img src="assets/screenroom.webp" alt=""></div>
    <div class="auth-panel panel">
      <h1>Create an account</h1>
      <form action="register.php" method="post" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
    <div class="field"><label for="emri">Name</label><input type="text" id="emri" name="emri" autocomplete="name" maxlength="255" required></div>
    <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" autocomplete="username" maxlength="255" required></div>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" autocomplete="email" maxlength="255" required></div>
    <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="new-password" required></div>
    <div class="field"><label for="confirm-password">Confirm password</label><input type="password" id="confirm-password" name="confirm_password" autocomplete="new-password" required></div>
    <button class="button button-primary" type="submit" name="submit">Create account <span aria-hidden="true">↗</span></button>
  </form>
      <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
  </div>
</main>
<?php require __DIR__ . '/views/footer.php'; ?>
