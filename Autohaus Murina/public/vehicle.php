<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';
require __DIR__ . '/../includes/favorite-button.php';
require __DIR__ . '/../includes/vehicle-presentation.php';

read_only();
$vehicle = sql('SELECT * FROM vehicle_catalog WHERE id = ?', [record_id()])->fetch();
if (!$vehicle) {
    abort_request(404, 'Vehicle not found.');
}
$title = vehicle_name($vehicle);
$hidePageTitle = true;
$mainClass = 'vehicle-detail';
$customer = current_user();
$favoriteScript = $customer && $customer['role'] === 'user';
$photos = vehicle_photos((int) $vehicle['id']);
if (!$vehicle['is_demo']) {
    $photos = array_values(array_filter($photos, fn ($photo) => $photo['source_type'] === 'upload'));
}
$primaryPhoto = $photos[0] ?? null;
$specs = [
    'Production year' => $vehicle['production_year'],
    'Mileage' => format_mileage((int) $vehicle['mileage']),
    'Fuel' => $vehicle['fuel_type'],
    'Transmission' => $vehicle['transmission'],
    'Power' => $vehicle['horsepower'] . ' hp',
    'Body style' => $vehicle['body_type'],
];
if ($vehicle['color'] !== null && $vehicle['color'] !== '') {
    $specs['Colour'] = $vehicle['color'];
}
require __DIR__ . '/../includes/header.php';
?>
<p class="back-link"><a href="<?= e(app_url('public/index.php#inventory')) ?>">← Back to vehicles</a></p>
<div class="vehicle-detail-layout">
    <div class="detail-gallery" data-gallery>
        <figure>
            <img class="primary-photo <?= $primaryPhoto === null ? 'placeholder-image' : '' ?>" src="<?= e(photo_url($primaryPhoto['id'] ?? null)) ?>"
                 alt="<?= e($primaryPhoto ? $title . ' photograph 1' : 'Vehicle photograph unavailable') ?>" width="1200" height="800" data-primary-photo>
            <figcaption class="photo-credit" data-photo-credit>
                <?php $photo = $primaryPhoto; require __DIR__ . '/../includes/photo-credit.php'; ?>
            </figcaption>
        </figure>
        <?php if (count($photos) > 1): ?>
            <div class="gallery-thumbs" aria-label="Vehicle photographs">
                <?php foreach ($photos as $index => $photo): ?>
                    <?php $captionId = 'photo-credit-' . $photo['id']; ?>
                    <a href="<?= e(photo_url($photo['id'])) ?>" aria-label="<?= e('View photograph ' . ($index + 1)) ?>"
                       data-gallery-photo data-alt="<?= e($title . ' photograph ' . ($index + 1)) ?>"
                       data-credit="<?= e($captionId) ?>" <?= $index === 0 ? 'aria-current="true"' : '' ?>>
                        <img src="<?= e(photo_url($photo['id'])) ?>" alt="" width="96" height="64" loading="lazy">
                    </a>
                    <template id="<?= e($captionId) ?>"><?php require __DIR__ . '/../includes/photo-credit.php'; ?></template>
                <?php endforeach; ?>
            </div>
            <noscript>
                <?php foreach (array_slice($photos, 1) as $photo): ?>
                    <p class="photo-credit"><?php require __DIR__ . '/../includes/photo-credit.php'; ?></p>
                <?php endforeach; ?>
            </noscript>
        <?php endif; ?>
    </div>
    <div class="vehicle-detail-content">
        <p class="detail-inventory"><?= $vehicle['is_demo'] ? 'Demonstration vehicle' : 'Dealership inventory' ?></p>
        <h1><?= e($vehicle['brand'] . ' ' . $vehicle['model']) ?></h1>
        <?php if (!empty($vehicle['trim_level'])): ?><p class="detail-trim"><?= e($vehicle['trim_level']) ?></p><?php endif; ?>
        <div class="detail-price-row">
            <strong class="vehicle-price"><?= e(format_price($vehicle['price'])) ?></strong>
            <span class="status status--<?= e(strtolower($vehicle['status'])) ?>"><?= e($vehicle['status']) ?></span>
        </div>
        <?php if ($favoriteScript): ?>
            <div class="detail-actions">
                <a class="button button-primary" href="<?= e(app_url('public/inquiry.php?id=' . $vehicle['id'])) ?>">Contact dealership</a>
                <?php favorite_button((int) $vehicle['id'], isset(saved_vehicle_ids((int) $customer['id'])[$vehicle['id']]), 'detail'); ?>
            </div>
        <?php elseif (!$customer): ?>
            <div class="detail-actions">
                <a class="button button-primary" href="<?= e(app_url('public/login.php?vehicle=' . $vehicle['id'])) ?>">Log in to contact dealership</a>
            </div>
        <?php endif; ?>
        <section class="technical-specs" aria-labelledby="technical-title">
            <h2 id="technical-title">Technical specifications</h2>
            <dl>
                <?php foreach ($specs as $label => $value): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>
</div>
<?php if ($vehicle['description'] !== null && $vehicle['description'] !== ''): ?>
    <section class="detail-description" aria-labelledby="description-title">
        <h2 id="description-title">Vehicle description</h2>
        <p><?= nl2br(e($vehicle['description'])) ?></p>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
