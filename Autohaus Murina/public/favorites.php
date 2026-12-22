<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';
require __DIR__ . '/../includes/favorite-button.php';
require __DIR__ . '/../includes/vehicle-presentation.php';

$user = require_user();
if ($user['role'] !== 'user') {
    abort_request(403, 'Favorites are available to customer accounts.');
}

if (is_post()) {
    $ajax = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    $values = post_values(['vehicle_id', 'origin', 'favorite_action']);
    $vehicleId = positive_id($values['vehicle_id']);
    if ($vehicleId === false || !in_array($values['favorite_action'], ['save', 'remove'], true)) {
        abort_request(422, 'Invalid favorite request.');
    }

    $saved = $values['favorite_action'] === 'save';
    if ($saved) {
        try {
            sql(
                'INSERT INTO favorites (user_id, vehicle_id) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE user_id = favorites.user_id',
                [$user['id'], $vehicleId]
            );
        } catch (PDOException $error) {
            if (!database_error_is($error, 1452)) {
                throw $error;
            }
            if ($ajax) {
                json_response(['message' => 'This vehicle is no longer available.'], 404);
            }
            abort_request(404, 'This vehicle is no longer available.');
        }
    } else {
        sql('DELETE FROM favorites WHERE user_id = ? AND vehicle_id = ?', [$user['id'], $vehicleId]);
    }

    $message = $saved ? 'Vehicle saved.' : 'Vehicle removed from favorites.';
    if ($ajax) {
        json_response(['saved' => $saved, 'message' => $message]);
    }
    flash($message);
    $returnTo = match ($values['origin']) {
        'detail' => 'public/vehicle.php?id=' . $vehicleId,
        'catalogue' => 'public/index.php',
        default => 'public/favorites.php',
    };
    redirect($returnTo);
}

read_only();
$vehicles = sql(
    "SELECT v.id, v.brand, v.model, v.trim_level, v.production_year, v.price, v.mileage, v.status, v.is_demo,
            (SELECT i.id FROM vehicle_images i WHERE i.vehicle_id = v.id
             AND (v.is_demo = 1 OR i.source_type = 'upload') ORDER BY i.sort_order, i.id LIMIT 1) AS photo_id
     FROM favorites f JOIN vehicle_catalog v ON v.id = f.vehicle_id
     WHERE f.user_id = ? ORDER BY f.created_at DESC, v.id DESC",
    [$user['id']]
)->fetchAll();
$savedIds = array_fill_keys(array_column($vehicles, 'id'), true);
$favoriteOrigin = 'favorites';
$favoriteScript = true;
$title = 'My favorites';
$pageDescription = 'Vehicles you have saved from the catalogue.';
require __DIR__ . '/../includes/header.php';
?>
<?php if (!$vehicles): ?>
    <div class="empty-state">
        <h2>You have no saved vehicles</h2>
        <a class="button button-primary" href="<?= e(app_url('public/index.php#inventory')) ?>">Browse the vehicle catalog</a>
    </div>
<?php else: ?>
    <?php require __DIR__ . '/../includes/vehicle-grid.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
