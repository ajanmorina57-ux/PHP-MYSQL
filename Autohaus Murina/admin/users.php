<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/user-status.php';

$admin = require_admin();
$adminPage = true;
$page = 'admin/users.php';
$action = page_action(['list', 'view', 'edit', 'activate', 'deactivate', 'delete']);

if ($action === 'list') {
    read_only();
    $users = sql('SELECT id, first_name, last_name, email, role, is_active FROM users ORDER BY id DESC')->fetchAll();
    $title = 'Manage users';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Users">
        <table>
            <thead><tr>
                <th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th>
                <th scope="col">Status</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <th scope="row">
                        <a href="<?= e(app_url($page . '?action=view&id=' . $user['id'])) ?>">
                            <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
                        </a>
                        <?php if ((int) $user['id'] === (int) $admin['id']): ?>(you)<?php endif; ?>
                    </th>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e(ucfirst($user['role'])) ?></td>
                    <td><span class="status status--<?= $user['is_active'] ? 'active' : 'inactive' ?>"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td><div class="actions">
                        <a href="<?= e(app_url($page . '?action=edit&id=' . $user['id'])) ?>">Edit</a>
                        <?php if ((int) $user['id'] !== (int) $admin['id']): ?>
                            <?php $statusAction = $user['is_active'] ? 'deactivate' : 'activate'; ?>
                            <form method="post" action="<?= e(app_url($page . '?action=' . $statusAction . '&id=' . $user['id'])) ?>">
                                <?php csrf_field(); ?>
                                <button type="submit"><?= e(ucfirst($statusAction)) ?></button>
                            </form>
                            <a href="<?= e(app_url($page . '?action=delete&id=' . $user['id'])) ?>">Delete</a>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    return;
}

$id = record_id();
$user = sql(
    'SELECT id, first_name, last_name, email, role, is_active, created_at FROM users WHERE id = ?',
    [$id]
)->fetch();
if (!$user) {
    abort_request(404, 'User not found.');
}

if (in_array($action, ['activate', 'deactivate', 'delete'], true) && is_post()) {
    try {
        change_user_access((int) $admin['id'], $id, $action);
    } catch (DomainException $error) {
        abort_request(409, $error->getMessage());
    }
    $messages = ['activate' => 'Account activated.', 'deactivate' => 'Account deactivated.', 'delete' => 'Account deleted.'];
    flash($messages[$action]);
    redirect($page);
}

if (in_array($action, ['activate', 'deactivate'], true)) {
    header('Allow: POST');
    abort_request(405, 'Use the buttons on the user list to change account status.');
}

if ($action === 'delete') {
    read_only();
    if ($id === (int) $admin['id']) {
        abort_request(409, 'You cannot delete your own account.');
    }
    $title = 'Delete user';
    require __DIR__ . '/../includes/header.php';
    delete_confirmation($user['email'], $page);
    require __DIR__ . '/../includes/footer.php';
    return;
}

if ($action === 'view') {
    read_only();
    $title = 'User details';
    require __DIR__ . '/../includes/header.php';
    ?>
    <dl>
        <dt>Name</dt><dd><?= e($user['first_name'] . ' ' . $user['last_name']) ?></dd>
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
        <dt>Role</dt><dd><?= e(ucfirst($user['role'])) ?></dd>
        <dt>Status</dt><dd><?= $user['is_active'] ? 'Active' : 'Inactive' ?></dd>
        <dt>Registered</dt><dd><?= e($user['created_at']) ?></dd>
    </dl>
    <p><a href="<?= e(app_url($page)) ?>">Back to users</a></p>
    <?php
    require __DIR__ . '/../includes/footer.php';
    return;
}

$values = ['first_name' => $user['first_name'], 'last_name' => $user['last_name'], 'email' => $user['email']];
$errors = [];
if (is_post()) {
    $values = post_values(array_keys($values));
    $values['email'] = strtolower($values['email']);
    $errors = profile_errors($values);
    if ($errors === []) {
        try {
            sql(
                'UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?',
                [$values['first_name'], $values['last_name'], $values['email'], $id]
            );
            flash('User details saved.');
            redirect($page);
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

$title = 'Edit user';
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<form method="post" class="fields">
    <?php csrf_field(); ?>
    <?php input_field('First name', 'first_name', $values['first_name'], ['required' => true, 'maxlength' => 50]); ?>
    <?php input_field('Last name', 'last_name', $values['last_name'], ['required' => true, 'maxlength' => 50]); ?>
    <?php input_field('Email', 'email', $values['email'], ['required' => true, 'maxlength' => 150, 'type' => 'email']); ?>
    <div class="actions">
        <button type="submit">Save user</button>
        <a href="<?= e(app_url($page)) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
