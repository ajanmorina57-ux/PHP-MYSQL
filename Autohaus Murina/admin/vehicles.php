<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';
require __DIR__ . '/../includes/vehicle-presentation.php';

require_admin();
$adminPage = true;
$page = 'admin/vehicles.php';
$action = page_action(['list', 'add', 'edit', 'delete']);

if ($action === 'list') {
    read_only();
    $vehicles = sql(
        'SELECT id, brand, model, trim_level, production_year, price, mileage, status, is_demo FROM vehicle_catalog
         ORDER BY id DESC'
    )->fetchAll();
    $title = 'Manage vehicles';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="admin-toolbar"><a class="button button-primary" href="<?= e(app_url($page . '?action=add')) ?>">Add vehicle</a></div>
    <?php
    require __DIR__ . '/../includes/vehicle-table.php';
    require __DIR__ . '/../includes/footer.php';
    return;
}

$vehicle = null;
if ($action !== 'add') {
    $id = record_id();
    $vehicle = sql('SELECT * FROM vehicle_catalog WHERE id = ?', [$id])->fetch();
    if (!$vehicle) {
        abort_request(404, 'Vehicle not found.');
    }
}

if ($action === 'delete') {
    if (is_post()) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            sql('SELECT id FROM vehicles WHERE id = ? FOR UPDATE', [$id]);
            $photos = vehicle_photos($id);
            sql('DELETE FROM vehicles WHERE id = ?', [$id]);
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        foreach ($photos as $photo) {
            remove_photo_file($photo['image_path']);
        }
        flash('Vehicle deleted.');
        redirect($page);
    }
    read_only();
    $title = 'Delete vehicle';
    require __DIR__ . '/../includes/header.php';
    delete_confirmation($vehicle['brand'] . ' ' . $vehicle['model'] . ' (#' . $id . ')', $page);
    require __DIR__ . '/../includes/footer.php';
    return;
}

$brands = named_options('SELECT id, name FROM brands ORDER BY name');
$categories = named_options('SELECT id, name FROM vehicle_categories ORDER BY name');
$models = sql(
    'SELECT m.id, m.brand_id, m.name, b.name AS brand FROM car_models m
     JOIN brands b ON b.id = m.brand_id ORDER BY b.name, m.name'
)->fetchAll();
$modelsById = array_column($models, null, 'id');
$fuels = ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'LPG'];
$transmissions = ['Manual', 'Automatic'];
$statuses = ['Available', 'Reserved', 'Sold'];
$maxYear = (int) date('Y') + 1;
$values = $vehicle ?? [
    'brand_id' => '', 'model_id' => '', 'category_id' => '', 'trim_level' => '', 'production_year' => '',
    'price' => '', 'mileage' => '', 'horsepower' => '', 'fuel_type' => '', 'transmission' => '',
    'color' => '', 'description' => '', 'status' => 'Available',
];
$errors = [];

if (is_post()) {
    $values = post_values([
        'brand_id', 'model_id', 'category_id', 'trim_level', 'production_year', 'price', 'mileage',
        'horsepower', 'fuel_type', 'transmission', 'color', 'description', 'status',
    ]);
    $brandId = positive_id($values['brand_id']);
    $modelId = positive_id($values['model_id']);
    $categoryId = positive_id($values['category_id']);
    if ($brandId === false || $modelId === false || !isset($modelsById[$modelId])
        || (int) $modelsById[$modelId]['brand_id'] !== $brandId) {
        $errors[] = 'Select a model belonging to the selected manufacturer.';
    }
    if ($categoryId === false || !isset($categories[$categoryId])) {
        $errors[] = 'Select an existing vehicle category.';
    }
    $numbers = [
        'production_year' => [1886, $maxYear, 'Production year'],
        'mileage' => [0, 4294967295, 'Mileage'],
        'horsepower' => [1, 65535, 'Horsepower'],
    ];
    foreach ($numbers as $field => [$min, $max, $label]) {
        if (filter_var($values[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false) {
            $errors[] = "$label must be a whole number from $min to $max.";
        }
    }
    if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $values['price'])) {
        $errors[] = 'Enter a price from 0 to 99999999.99 with up to two decimal places.';
    }
    foreach (['fuel_type' => $fuels, 'transmission' => $transmissions, 'status' => $statuses] as $field => $options) {
        if (!in_array($values[$field], $options, true)) {
            $errors[] = 'Select a valid ' . str_replace('_', ' ', $field) . '.';
        }
    }
    if (!valid_text($values['trim_level'], 100, false) || !valid_text($values['color'], 50, false)
        || !valid_text($values['description'], 16000, false)) {
        $errors[] = 'Use up to 100 characters for trim, 50 for color and 16,000 for the description.';
    }

    if ($errors === []) {
        $parameters = [
            $brandId, $modelId, $categoryId, $values['trim_level'] === '' ? null : $values['trim_level'],
            $values['production_year'], $values['price'], $values['mileage'], $values['horsepower'],
            $values['fuel_type'], $values['transmission'], $values['color'] === '' ? null : $values['color'],
            $values['description'] === '' ? null : $values['description'], $values['status'],
        ];
        try {
            if ($action === 'add') {
                sql(
                    'INSERT INTO vehicles (brand_id, model_id, category_id, trim_level, production_year,
                     price, mileage, horsepower, fuel_type, transmission, color, description, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    $parameters
                );
            } else {
                $parameters[] = $id;
                sql(
                    'UPDATE vehicles SET brand_id = ?, model_id = ?, category_id = ?, trim_level = ?,
                     production_year = ?, price = ?, mileage = ?, horsepower = ?, fuel_type = ?,
                     transmission = ?, color = ?, description = ?, status = ? WHERE id = ?',
                    $parameters
                );
            }
            flash($action === 'add' ? 'Vehicle added.' : 'Vehicle updated.');
            redirect($page);
        } catch (PDOException $error) {
            if (!database_error_is($error, 1452)) {
                throw $error;
            }
            $errors[] = 'The selected model or category changed. Reload the form and try again.';
        }
    }
    http_response_code(422);
} else {
    read_only();
}

$title = $action === 'add' ? 'Add vehicle' : 'Edit vehicle';
$vehicleFormScript = true;
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<div class="admin-form-links">
    <a href="<?= e(app_url('admin/models.php?action=add')) ?>">Add a car model</a>
    <?php if ($action === 'edit'): ?>
        <a href="<?= e(app_url('admin/photos.php?id=' . $id)) ?>">Manage photographs</a>
    <?php endif; ?>
</div>
<form method="post" class="fields vehicle-edit-form" id="vehicle-form">
    <?php csrf_field(); ?>
    <?php select_field('Manufacturer', 'brand_id', $brands, $values['brand_id']); ?>
    <label>Model
        <select name="model_id" required>
            <option value="">Select…</option>
            <?php foreach ($models as $model): ?>
                <option value="<?= e($model['id']) ?>" data-brand="<?= e($model['brand_id']) ?>"
                    <?= (string) $model['id'] === (string) $values['model_id'] ? 'selected' : '' ?>>
                    <?= e($model['brand'] . ' ' . $model['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php select_field('Category', 'category_id', $categories, $values['category_id']); ?>
    <?php input_field('Trim level', 'trim_level', $values['trim_level'], ['maxlength' => 100]); ?>
    <?php input_field('Production year', 'production_year', $values['production_year'], ['type' => 'number', 'min' => 1886, 'max' => $maxYear, 'required' => true]); ?>
    <?php input_field('Price (€)', 'price', $values['price'], ['inputmode' => 'decimal', 'maxlength' => 11, 'required' => true]); ?>
    <?php input_field('Mileage (km)', 'mileage', $values['mileage'], ['type' => 'number', 'min' => 0, 'max' => 4294967295, 'required' => true]); ?>
    <?php input_field('Horsepower', 'horsepower', $values['horsepower'], ['type' => 'number', 'min' => 1, 'max' => 65535, 'required' => true]); ?>
    <?php select_field('Fuel type', 'fuel_type', array_combine($fuels, $fuels), $values['fuel_type']); ?>
    <?php select_field('Transmission', 'transmission', array_combine($transmissions, $transmissions), $values['transmission']); ?>
    <?php input_field('Color', 'color', $values['color'], ['maxlength' => 50]); ?>
    <label class="wide-field">Description <textarea name="description" rows="5" maxlength="16000"><?= e($values['description']) ?></textarea></label>
    <?php select_field('Availability', 'status', array_combine($statuses, $statuses), $values['status']); ?>
    <div class="actions">
        <button type="submit">Save vehicle</button>
        <a href="<?= e(app_url($page)) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
