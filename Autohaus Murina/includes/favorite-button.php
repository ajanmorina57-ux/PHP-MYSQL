<?php
function favorite_button(int $vehicleId, bool $saved, string $origin): void
{
    ?>
    <form method="post" action="<?= e(app_url('public/favorites.php')) ?>" class="favorite-form"
          data-favorite-form data-saved-list="<?= $origin === 'favorites' ? 'yes' : 'no' ?>">
        <?php csrf_field(); ?>
        <input type="hidden" name="vehicle_id" value="<?= e($vehicleId) ?>">
        <input type="hidden" name="origin" value="<?= e($origin) ?>">
        <input type="hidden" name="favorite_action" value="<?= $saved ? 'remove' : 'save' ?>">
        <button type="submit" class="button button-outline" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><?= $saved ? 'Remove favorite' : 'Save favorite' ?></button>
        <span class="favorite-feedback" role="status"></span>
    </form>
    <?php
}

function saved_vehicle_ids(int $userId): array
{
    return array_fill_keys(sql('SELECT vehicle_id FROM favorites WHERE user_id = ?', [$userId])->fetchAll(PDO::FETCH_COLUMN), true);
}
