<?php
require __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('public/account.php');
}

$values = ['first_name' => '', 'last_name' => '', 'email' => ''];
$errors = [];
if (is_post()) {
    $values = post_values(array_keys($values));
    $values['email'] = strtolower($values['email']);
    $errors = profile_errors($values);
    $password = $_POST['password'] ?? null;
    $confirmation = $_POST['password_confirmation'] ?? null;
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $errors[] = 'Use a password of 8 to 72 bytes.';
    } elseif ($password !== $confirmation) {
        $errors[] = 'The passwords must match.';
    }

    if ($errors === []) {
        try {
            sql(
                "INSERT INTO users (first_name, last_name, email, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, 'user', 1)",
                [$values['first_name'], $values['last_name'], $values['email'], password_hash($password, PASSWORD_DEFAULT)]
            );
            flash('Account created. You can now log in.');
            redirect('public/login.php');
        } catch (PDOException $error) {
            if (!database_error_is($error, 1062)) {
                throw $error;
            }
            $errors[] = 'This email address is already registered.';
        }
    }
    http_response_code(422);
} else {
    read_only();
}

$title = 'Register';
$mainClass = 'auth-main';
$pageDescription = 'Create a customer account to save vehicles and contact the dealership.';
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<form method="post" class="fields">
    <?php csrf_field(); ?>
    <?php input_field('First name', 'first_name', $values['first_name'], ['required' => true, 'maxlength' => 50, 'autocomplete' => 'given-name']); ?>
    <?php input_field('Last name', 'last_name', $values['last_name'], ['required' => true, 'maxlength' => 50, 'autocomplete' => 'family-name']); ?>
    <?php input_field('Email', 'email', $values['email'], ['required' => true, 'type' => 'email', 'maxlength' => 150, 'autocomplete' => 'email']); ?>
    <label>Password <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
    <label>Confirm password <input type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password"></label>
    <div><button type="submit">Create account</button></div>
</form>
<p class="auth-switch">Already registered? <a href="<?= e(app_url('public/login.php')) ?>">Log in</a>.</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
