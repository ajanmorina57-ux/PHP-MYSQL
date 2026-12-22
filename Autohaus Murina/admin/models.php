<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$adminPage = true;
$page = 'admin/models.php';
$action = page_action(['list', 'add', 'edit', 'delete']);
$errors = [];

if ($action === 'list') {
    read_only();
    $models = sql(
        'SELECT m.id, m.name, b.name AS brand, c.name AS category FROM car_models m
         JOIN brands b ON b.id = m.brand_id
         LEFT JOIN vehicle_categories c ON c.id = m.default_category_id ORDER BY b.name, m.name'
    )->fetchAll();
    $title = 'Manage car models';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="admin-toolbar"><a class="button button-primary" href="<?= e(app_url($page . '?action=add')) ?>">Add car model</a></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Car models">
        <table>
            <thead><tr>
                <th scope="col">Manufacturer</th><th scope="col">Model</th>
                <th scope="col">Default category</th><th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($models as $model): ?>
                <tr>
                    <td><?= e($model['brand']) ?></td>
                    <th scope="row"><?= e($model['name']) ?></th>
                    <td><?= e($model['category'] ?? 'None') ?></td>
                    <td><div class="actions">
                        <a href="<?= e(app_url($page . '?action=edit&id=' . $model['id'])) ?>">Edit</a>
                        <a href="<?= e(app_url($page . '?action=delete&id=' . $model['id'])) ?>">Delete</a>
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

$values = ['brand_id' => '', 'name' => '', 'default_category_id' => ''];
if ($action !== 'add') {
    $id = record_id();
    $values = sql('SELECT brand_id, name, default_category_id FROM car_models WHERE id = ?', [$id])->fetch();
    if (!$values) {
        abort_request(404, 'Car model not found.');
    }
}

if ($action === 'delete') {
    if (is_post()) {
        try {
            sql('DELETE FROM car_models WHERE id = ?', [$id]);
            flash('Car model deleted.');
            redirect($page);
        } catch (PDOException $error) {
            if (!database_error_is($error, 1451)) {
                throw $error;
            }
            $errors[] = 'This car model is still used by a vehicle.';
            http_response_code(409);
        }
    } else {
        read_only();
    }
    $title = 'Delete car model';
    require __DIR__ . '/../includes/header.php';
    form_errors($errors);
    delete_confirmation($values['name'] . ' (#' . $id . ')', $page);
    require __DIR__ . '/../includes/footer.php';
    return;
}

$brands = named_options('SELECT id, name FROM brands ORDER BY name');
$categories = named_options('SELECT id, name FROM vehicle_categories ORDER BY name');
if (is_post()) {
    $values = post_values(array_keys($values));
    $brandId = positive_id($values['brand_id']);
    $categoryId = $values['default_category_id'] === '' ? null : positive_id($values['default_category_id']);
    if ($brandId === false || !isset($brands[$brandId])) {
        $errors[] = 'Select an existing manufacturer.';
    }
    if ($categoryId !== null && ($categoryId === false || !isset($categories[$categoryId]))) {
        $errors[] = 'Select an existing category or leave the default empty.';
    }
    if (!valid_text($values['name'], 100)) {
        $errors[] = 'Enter a model name up to 100 characters.';
    }
    if ($errors === []) {
        $parameters = [$brandId, $values['name'], $categoryId];
        try {
            if ($action === 'add') {
                sql('INSERT INTO car_models (brand_id, name, default_category_id) VALUES (?, ?, ?)', $parameters);
            } else {
                $parameters[] = $id;
                sql('UPDATE car_models SET brand_id = ?, name = ?, default_category_id = ? WHERE id = ?', $parameters);
            }
            flash('Car model saved.');
            redirect($page);
        } catch (PDOException $error) {
            if (database_error_is($error, 1062)) {
                $errors[] = 'A model with that name already exists for this manufacturer.';
            } elseif (database_error_is($error, 1451)) {
                $errors[] = 'Change the model on the vehicles using it before moving the model to another manufacturer.';
            } elseif (database_error_is($error, 1452)) {
                $errors[] = 'The manufacturer or category changed. Reload the form and try again.';
            } else {
                throw $error;
            }
        }
    }
    http_response_code(422);
} else {
    read_only();
}

$title = ucfirst($action) . ' car model';
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<form method="post" class="fields">
    <?php csrf_field(); ?>
    <?php select_field('Manufacturer', 'brand_id', $brands, $values['brand_id']); ?>
    <?php input_field('Model name', 'name', $values['name'], ['required' => true, 'maxlength' => 100]); ?>
    <?php select_field('Default category', 'default_category_id', $categories, $values['default_category_id'], false); ?>
    <div class="actions">
        <button type="submit">Save model</button>
        <a href="<?= e(app_url($page)) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
