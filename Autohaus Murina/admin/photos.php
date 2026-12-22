<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';

require_admin();
$adminPage = true;
$id = record_id();
$page = 'admin/photos.php?id=' . $id;
$vehicle = sql('SELECT brand, model, trim_level FROM vehicle_catalog WHERE id = ?', [$id])->fetch();
if (!$vehicle) {
    abort_request(404, 'Vehicle not found.');
}

$errors = [];
if (is_post()) {
    $action = $_POST['action'] ?? '';
    if (!in_array($action, ['upload', 'delete', 'up', 'down', 'primary'], true)) {
        abort_request(422, 'Invalid photograph action.');
    }

    $pdo = db();
    $newFiles = [];
    $removedFile = null;
    $pdo->beginTransaction();
    try {
        if (!sql('SELECT id FROM vehicles WHERE id = ? FOR UPDATE', [$id])->fetch()) {
            throw new DomainException('This vehicle no longer exists.');
        }
        $photos = vehicle_photos($id);
        if ($action === 'upload') {
            $files = $_FILES['photos'] ?? [];
            $names = $files['name'] ?? [];
            if (!is_array($names) || count($names) < 1 || count($names) > 5) {
                throw new DomainException('Choose between one and five photographs.');
            }
            if (count($photos) + count($names) > PHOTO_MAX_PER_VEHICLE) {
                throw new DomainException('A vehicle may have up to 30 photographs.');
            }
            $position = $photos ? (int) end($photos)['sort_order'] + 1 : 0;
            foreach (array_keys($names) as $index) {
                $file = $files['tmp_name'][$index] ?? null;
                if (($files['error'][$index] ?? null) !== UPLOAD_ERR_OK || !is_string($file) || !is_uploaded_file($file)) {
                    throw new DomainException('Upload failed. Choose JPEG or PNG files of up to 6 MiB each.');
                }
                $bytes = file_get_contents($file, false, null, 0, PHOTO_MAX_BYTES + 1);
                if ($bytes === false) {
                    throw new DomainException('An uploaded file could not be read.');
                }
                $photo = prepare_photo($bytes);
                $newFiles[] = save_photo($id, $position++, $photo);
            }
        } else {
            $photoId = positive_id($_POST['photo_id'] ?? null);
            $ids = array_map('intval', array_column($photos, 'id'));
            $position = array_search($photoId, $ids, true);
            if ($position === false) {
                throw new DomainException('This photograph does not belong to the vehicle.');
            }
            if ($action === 'delete') {
                sql('DELETE FROM vehicle_images WHERE id = ? AND vehicle_id = ?', [$photoId, $id]);
                $removedFile = $photos[$position]['image_path'];
            } else {
                $target = match ($action) {
                    'primary' => 0,
                    'up' => max(0, $position - 1),
                    'down' => min(count($ids) - 1, $position + 1),
                };
                array_splice($ids, $position, 1);
                array_splice($ids, $target, 0, [$photoId]);
                foreach ($ids as $order => $orderedId) {
                    sql('UPDATE vehicle_images SET sort_order = ? WHERE id = ? AND vehicle_id = ?', [$order, $orderedId, $id]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($newFiles as $path) {
            remove_photo_file($path);
        }
        if ($error instanceof DomainException) {
            $errors[] = $error->getMessage();
        } elseif ($error instanceof PDOException && database_error_is($error, 1062)) {
            $errors[] = 'One of the selected photographs is already on this vehicle.';
        } else {
            error_log('Autohaus Murina photo management: ' . $error->getMessage());
            $errors[] = 'The photographs could not be saved. Check that the local photo directory is writable.';
        }
        http_response_code(422);
    }

    if (!$errors) {
        if ($removedFile !== null) {
            remove_photo_file($removedFile);
        }
        flash('Vehicle photographs updated.');
        redirect($page);
    }
} else {
    read_only();
}

$photos = vehicle_photos($id);
$title = 'Photographs for ' . trim($vehicle['brand'] . ' ' . $vehicle['model'] . ' ' . ($vehicle['trim_level'] ?? ''));
if (!is_post() && isset($_GET['remove'])) {
    $removeId = positive_id($_GET['remove']);
    $byId = array_column($photos, null, 'id');
    if ($removeId === false || !isset($byId[$removeId])) {
        abort_request(404, 'Photograph not found for this vehicle.');
    }
    $title = 'Delete photograph';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="admin-confirm" aria-label="Confirm photograph deletion">
    <p>Delete this photograph from the vehicle?</p>
    <img class="vehicle-photo" src="<?= e(photo_url($removeId)) ?>" alt="Photograph selected for deletion">
    <form method="post" class="actions">
        <?php csrf_field(); ?>
        <input type="hidden" name="photo_id" value="<?= e($removeId) ?>">
        <button class="danger" type="submit" name="action" value="delete">Confirm deletion</button>
        <a href="<?= e(app_url($page)) ?>">Cancel</a>
    </form>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    return;
}

$photoFormScript = true;
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<p><a href="<?= e(app_url('admin/vehicles.php?action=edit&id=' . $id)) ?>">Edit vehicle</a></p>
<form method="post" class="fields" enctype="multipart/form-data" id="photo-upload">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="upload">
    <label>JPEG or PNG photographs (up to 5 files, 6 MiB each)
        <input type="file" name="photos[]" accept="image/jpeg,image/png" multiple required>
    </label>
    <div id="upload-preview" class="photo-grid"></div>
    <div><button type="submit">Upload photographs</button></div>
</form>

<h2>Current photographs</h2>
<?php if (!$photos): ?>
    <p>The vehicle is using the placeholder.</p>
    <img class="vehicle-photo" src="<?= e(photo_url(null)) ?>" alt="Vehicle photograph unavailable">
<?php else: ?>
    <p>The first photograph is the primary image shown in the catalog.</p>
    <div class="photo-grid">
    <?php foreach ($photos as $index => $photo): ?>
        <figure>
            <img class="vehicle-photo" src="<?= e(photo_url($photo['id'])) ?>" alt="<?= e('Vehicle photograph ' . ($index + 1)) ?>">
            <figcaption><?= $index === 0 ? 'Primary photograph' : 'Photograph ' . e($index + 1) ?></figcaption>
            <form method="post" class="actions">
                <?php csrf_field(); ?>
                <input type="hidden" name="photo_id" value="<?= e($photo['id']) ?>">
                <?php if ($index > 0): ?>
                    <button type="submit" name="action" value="primary">Make primary</button>
                    <button type="submit" name="action" value="up">Move earlier</button>
                <?php endif; ?>
                <?php if ($index < count($photos) - 1): ?>
                    <button type="submit" name="action" value="down">Move later</button>
                <?php endif; ?>
                <a href="<?= e(app_url($page . '&remove=' . $photo['id'])) ?>">Delete</a>
            </form>
        </figure>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
