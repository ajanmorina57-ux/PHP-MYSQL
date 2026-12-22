<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/catalogue.php';
require __DIR__ . '/../includes/photos.php';
require __DIR__ . '/../includes/favorite-button.php';
require __DIR__ . '/../includes/vehicle-presentation.php';

read_only();
$sortOptions = [
    'name' => 'Manufacturer and model', 'price_asc' => 'Lowest price', 'price_desc' => 'Highest price',
    'year_desc' => 'Newest production year', 'mileage_asc' => 'Lowest mileage', 'recent' => 'Recently added',
];
$inventoryOptions = ['stock' => 'Dealership inventory', 'demo' => 'Demonstration vehicles'];
$choices = [
    'brand_id' => named_options('SELECT id, name FROM brands ORDER BY name'),
    'model_id' => named_options(
        "SELECT m.id, CONCAT(b.name, ' ', m.name) FROM car_models m JOIN brands b ON m.brand_id = b.id ORDER BY b.name, m.name"
    ),
    'category_id' => named_options('SELECT id, name FROM vehicle_categories ORDER BY name'),
    'fuel_type' => array_combine(['Petrol', 'Diesel', 'Hybrid', 'Electric', 'LPG'], ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'LPG']),
    'transmission' => ['Manual' => 'Manual', 'Automatic' => 'Automatic'],
    'inventory' => $inventoryOptions,
    'sort' => $sortOptions,
];
$labels = [
    'brand_id' => 'Manufacturer', 'model_id' => 'Model', 'category_id' => 'Category',
    'fuel_type' => 'Fuel type', 'transmission' => 'Transmission', 'inventory' => 'Inventory type', 'sort' => 'Sort by',
];
$filters = [];
$errors = [];
foreach (['q', 'min_price', 'max_price', 'max_mileage', 'production_year', ...array_keys($choices)] as $field) {
    $value = $_GET[$field] ?? ($field === 'sort' ? 'name' : '');
    if (!is_string($value)) {
        $errors[] = 'Use one value per filter.';
        $value = $field === 'sort' ? 'name' : '';
    }
    $filters[$field] = trim($value);
}
foreach ($choices as $field => $options) {
    if (($filters[$field] !== '' || $field === 'sort') && !isset($options[$filters[$field]])) {
        $errors[] = 'Select a valid option for ' . strtolower($labels[$field]) . '.';
    }
}
if (!valid_text($filters['q'], 120, false)) {
    $errors[] = 'Search keywords must be at most 120 characters.';
}
foreach (['min_price', 'max_price'] as $field) {
    if ($filters[$field] !== '' && !preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $filters[$field])) {
        $errors[] = 'Enter prices from 0 to 99999999.99 with up to two decimals.';
        break;
    }
}
if ($filters['min_price'] !== '' && $filters['max_price'] !== '' && (float) $filters['min_price'] > (float) $filters['max_price']) {
    $errors[] = 'The minimum price must be less than or equal to the maximum.';
}
if ($filters['max_mileage'] !== '' && filter_var($filters['max_mileage'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 0, 'max_range' => 4294967295],
]) === false) {
    $errors[] = 'Enter a valid maximum mileage.';
}
if ($filters['production_year'] !== '' && filter_var($filters['production_year'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1886, 'max_range' => (int) date('Y') + 1],
]) === false) {
    $errors[] = 'Enter a valid production year.';
}

if (!$errors) {
    [$vehicles, $total, $page, $lastPage] = catalogue_results($filters);
    $query = array_filter($filters, fn ($value) => $value !== '');
} else {
    http_response_code(422);
}

$title = 'Vehicle catalog';
$showHomepage = $_GET === [];
$activeFilters = count(array_diff_key($query ?? [], ['sort' => true]));
$hidePageTitle = true;
$mainClass = 'catalogue-main';
$categoryLinks = $choices['category_id'];
if ($showHomepage) {
    $featured = sql(
        "SELECT id, brand, model, trim_level, production_year, price, mileage, status, is_demo,
                (SELECT i.id FROM vehicle_images i WHERE i.vehicle_id = v.id
                 AND (v.is_demo = 1 OR i.source_type = 'upload') ORDER BY i.sort_order, i.id LIMIT 1) AS photo_id
         FROM vehicle_catalog v WHERE status = 'Available'
         ORDER BY is_demo ASC, (photo_id IS NULL) ASC, created_at DESC, id DESC LIMIT 3"
    )->fetchAll();
}
$customer = current_user();
if ($customer && $customer['role'] === 'user') {
    $favoriteScript = true;
    $favoriteOrigin = 'catalogue';
    $savedIds = saved_vehicle_ids((int) $customer['id']);
}
require __DIR__ . '/../includes/header.php';
?>
<?php if ($showHomepage): ?>
    <section class="showroom-hero" aria-labelledby="homepage-title">
        <div class="site-width hero-layout">
            <div class="hero-copy">
                <h1 id="homepage-title">Find your<br> next car.</h1>
                <p>Explore vehicles by make, mileage and price. Save the ones you like or ask the dealership a question.</p>
                <a class="button button-primary" href="#inventory">Browse vehicles <span aria-hidden="true">↓</span></a>
            </div>
            <div class="hero-media">
                <img src="<?= e(app_url('assets/showroom.webp')) ?>" alt="Graphite estate car outside a modern showroom" width="1500" height="1000" fetchpriority="high">
            </div>
        </div>
    </section>
    <div class="site-width showroom-browse">
        <form method="get" action="<?= e(app_url('public/index.php#inventory')) ?>" class="quick-search">
            <?php input_field('Search vehicles', 'q', '', ['type' => 'search', 'maxlength' => 120, 'placeholder' => 'Make, model or keyword']); ?>
            <?php select_field('Manufacturer', 'brand_id', $choices['brand_id'], '', false, 'All manufacturers'); ?>
            <?php select_field('Body style', 'category_id', $categoryLinks, '', false, 'All body styles'); ?>
            <button type="submit" class="button button-primary">Search vehicles</button>
        </form>
        <nav class="category-nav" aria-label="Vehicle categories">
            <span>Browse by body style</span>
            <?php foreach ($categoryLinks as $id => $label): ?>
                <a href="<?= e(app_url('public/index.php?category_id=' . $id . '#inventory')) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($featured): ?>
            <section class="featured" aria-labelledby="featured-title">
                <div class="section-heading">
                    <h2 id="featured-title">Featured vehicles</h2>
                    <a href="#inventory" class="text-link">View the catalogue</a>
                </div>
                <?php $catalogueVehicles = $vehicles; ?>
                <?php $vehicles = $featured; ?>
                <?php require __DIR__ . '/../includes/vehicle-grid.php'; ?>
                <?php $vehicles = $catalogueVehicles; ?>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>

<section class="inventory-section site-width" id="inventory" aria-labelledby="inventory-title">
    <div class="section-heading inventory-heading">
        <?php if ($showHomepage): ?>
            <h2 id="inventory-title">Vehicle catalogue</h2>
        <?php else: ?>
            <h1 id="inventory-title">Vehicle catalogue</h1>
        <?php endif; ?>
        <a class="text-link" href="<?= e(app_url('public/index.php?inventory=demo#inventory')) ?>">View demonstration vehicles</a>
    </div>
    <?php form_errors($errors); ?>
    <div class="inventory-layout">
        <details class="filter-panel" open>
            <summary>Filter vehicles<?= $activeFilters ? ' (' . e($activeFilters) . ' active)' : '' ?></summary>
            <form method="get" action="<?= e(app_url('public/index.php#inventory')) ?>" class="catalogue-filters" id="catalogue-filters">
                <?php input_field('Search vehicles', 'q', $filters['q'], ['type' => 'search', 'maxlength' => 120]); ?>
                <?php foreach ($choices as $field => $options): ?>
                    <?php if ($field !== 'sort'): ?>
                        <?php select_field($labels[$field], $field, $options, $filters[$field], false, 'Any'); ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="filter-range">
                    <?php input_field('Min. price (€)', 'min_price', $filters['min_price'], ['inputmode' => 'decimal']); ?>
                    <?php input_field('Max. price (€)', 'max_price', $filters['max_price'], ['inputmode' => 'decimal']); ?>
                </div>
                <?php input_field('Max. mileage (km)', 'max_mileage', $filters['max_mileage'], ['type' => 'number', 'min' => 0]); ?>
                <?php input_field('Production year', 'production_year', $filters['production_year'], ['type' => 'number', 'min' => 1886, 'max' => (int) date('Y') + 1]); ?>
                <div class="filter-actions">
                    <button class="button button-primary" type="submit">Apply filters</button>
                    <a href="<?= e(app_url('public/index.php#inventory')) ?>">Clear filters</a>
                </div>
            </form>
        </details>

        <div class="inventory-results">
            <div class="result-bar">
                <?php if (!$errors): ?>
                    <p><strong><?= e($total) ?></strong> <?= $total === 1 ? 'vehicle' : 'vehicles' ?> found</p>
                <?php endif; ?>
                <div class="sort-controls">
                    <label>Sort by
                        <select name="sort" form="catalogue-filters">
                            <?php foreach ($sortOptions as $id => $label): ?>
                                <option value="<?= e($id) ?>" <?= $id === $filters['sort'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="button button-outline" form="catalogue-filters" type="submit">Apply sort</button>
                </div>
            </div>
            <?php if (!$errors && !$vehicles): ?>
                <div class="empty-state">
                    <h3>No vehicles match your search</h3>
                    <p>Try a different search term, a wider price range, or clear the filters.</p>
                    <a class="button button-outline" href="<?= e(app_url('public/index.php#inventory')) ?>">Clear filters</a>
                </div>
            <?php elseif (!$errors): ?>
                <?php require __DIR__ . '/../includes/vehicle-grid.php'; ?>
                <?php if ($lastPage > 1): ?>
                    <nav class="pagination" aria-label="Catalog pages">
                        <?php if ($page > 1): ?>
                            <a class="button button-outline" rel="prev" href="<?= e(app_url('public/index.php?' . http_build_query($query + ['page' => $page - 1]) . '#inventory')) ?>">Previous</a>
                        <?php endif; ?>
                        <span>Page <?= e($page) ?> of <?= e($lastPage) ?></span>
                        <?php if ($page < $lastPage): ?>
                            <a class="button button-outline" rel="next" href="<?= e(app_url('public/index.php?' . http_build_query($query + ['page' => $page + 1]) . '#inventory')) ?>">Next</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
