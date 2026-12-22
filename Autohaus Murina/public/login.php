<?php
require __DIR__ . '/../includes/bootstrap.php';

$returnVehicle = positive_id($_GET['vehicle'] ?? null);
$customerDestination = $returnVehicle === false ? 'public/account.php' : 'public/inquiry.php?id=' . $returnVehicle;
if ($viewer = current_user()) {
    redirect($viewer['role'] === 'admin' ? 'admin/index.php' : $customerDestination);
}

$email = '';
$errors = [];
if (is_post()) {
    $email = strtolower(post_values(['email'])['email']);
    $password = $_POST['password'] ?? null;
    if (valid_text($email, 150) && filter_var($email, FILTER_VALIDATE_EMAIL)
        && is_string($password) && $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0")) {
        $user = sql('SELECT id, password_hash, role, is_active FROM users WHERE email = ?', [$email])->fetch();
        // Keep password verification work comparable for unknown email addresses.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (password_verify($password, $hash) && $user && (int) $user['is_active'] === 1) {
            session_regenerate_id(true);
            $_SESSION = ['user_id' => (int) $user['id']];
            redirect($user['role'] === 'admin' ? 'admin/index.php' : $customerDestination);
        }
    }
    $errors[] = 'Login failed. Check your email and password or ask an administrator about your account.';
    http_response_code(422);
} else {
    read_only();
}

$title = 'Log in';
$mainClass = 'auth-main';
$pageDescription = $returnVehicle === false ? 'Access your saved vehicles and dealership messages.' : 'Log in to send your vehicle inquiry.';
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<form method="post" class="fields">
    <?php csrf_field(); ?>
    <?php input_field('Email', 'email', $email, ['required' => true, 'type' => 'email', 'maxlength' => 150, 'autocomplete' => 'username']); ?>
    <label>Password <input type="password" name="password" required maxlength="72" autocomplete="current-password"></label>
    <div><button type="submit">Log in</button></div>
</form>
<p class="auth-switch">New to Autohaus Murina? <a href="<?= e(app_url('public/register.php')) ?>">Create an account</a>.</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
