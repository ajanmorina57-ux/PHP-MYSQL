<?php if ($vehicles === []): ?>
    <p>No vehicles found.</p>
<?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Vehicles">
        <table>
            <thead><tr>
                <th scope="col">Vehicle</th><th scope="col">Year</th><th scope="col">Price</th>
                <th scope="col">Mileage</th><th scope="col">Availability</th>
                <th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($vehicles as $vehicle): ?>
                <tr>
                    <th scope="row">
                        <a href="<?= e(app_url('public/vehicle.php?id=' . $vehicle['id'])) ?>">
                            <?= e(vehicle_name($vehicle)) ?>
                        </a>
                        <small class="inventory-label"><?= $vehicle['is_demo'] ? 'Demonstration vehicle' : 'Dealership inventory' ?></small>
                    </th>
                    <td><?= e($vehicle['production_year']) ?></td>
                    <td><?= e(format_price($vehicle['price'])) ?></td>
                    <td><?= e(format_mileage((int) $vehicle['mileage'])) ?></td>
                    <td><span class="status status--<?= e(strtolower($vehicle['status'])) ?>"><?= e($vehicle['status']) ?></span></td>
                    <td><div class="actions">
                        <a href="<?= e(app_url('admin/vehicles.php?action=edit&id=' . $vehicle['id'])) ?>">Edit</a>
                        <a href="<?= e(app_url('admin/photos.php?id=' . $vehicle['id'])) ?>">Photographs</a>
                        <a href="<?= e(app_url('admin/vehicles.php?action=delete&id=' . $vehicle['id'])) ?>">Delete</a>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
