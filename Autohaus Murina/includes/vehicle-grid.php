<?php
$demoPhotoIds = [];
foreach ($vehicles as $vehicle) {
    if ($vehicle['is_demo'] && $vehicle['photo_id'] !== null) {
        $demoPhotoIds[] = $vehicle['photo_id'];
    }
}
$demoSources = [];
if ($demoPhotoIds) {
    $placeholders = implode(', ', array_fill(0, count($demoPhotoIds), '?'));
    $demoSources = sql(
        "SELECT id, source_page_url FROM vehicle_images WHERE source_type = 'licensed_import' AND id IN ($placeholders)",
        $demoPhotoIds
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}
?>
<div class="vehicle-grid">
<?php foreach ($vehicles as $vehicle): ?>
    <?php
    $vehicleName = vehicle_name($vehicle);
    $detailUrl = app_url('public/vehicle.php?id=' . $vehicle['id']);
    ?>
    <article class="vehicle-card" data-vehicle-card>
        <a class="vehicle-card-media" href="<?= e($detailUrl) ?>" aria-label="<?= e('View ' . $vehicleName) ?>">
            <img src="<?= e(photo_url($vehicle['photo_id'])) ?>" alt="" width="640" height="360" loading="lazy"
                 class="<?= $vehicle['photo_id'] === null ? 'placeholder-image' : '' ?>">
            <span class="vehicle-card-label"><?= $vehicle['is_demo'] ? 'Demonstration vehicle' : 'Dealership inventory' ?></span>
        </a>
        <div class="vehicle-card-body">
            <div class="vehicle-card-heading">
                <h3><a href="<?= e($detailUrl) ?>"><?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?></a></h3>
                <?php if (!empty($vehicle['trim_level'])): ?><p><?= e($vehicle['trim_level']) ?></p><?php endif; ?>
            </div>
            <ul class="vehicle-meta" aria-label="Vehicle specifications">
                <li><?= e($vehicle['production_year']) ?></li>
                <li><?= e(format_mileage((int) $vehicle['mileage'])) ?></li>
            </ul>
            <?php if (representative_photo_note($demoSources[$vehicle['photo_id']] ?? null) !== null): ?>
                <small class="inventory-label">Representative photo</small>
            <?php endif; ?>
            <div class="vehicle-card-bottom">
                <strong class="vehicle-price"><?= e(format_price($vehicle['price'])) ?></strong>
                <span class="status status--<?= e(strtolower($vehicle['status'])) ?>"><?= e($vehicle['status']) ?></span>
            </div>
            <?php if (isset($favoriteOrigin)): ?>
                <?php favorite_button((int) $vehicle['id'], isset($savedIds[$vehicle['id']]), $favoriteOrigin); ?>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
