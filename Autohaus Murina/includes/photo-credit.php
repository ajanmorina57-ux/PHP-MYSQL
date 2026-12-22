<?php if (($photo['source_type'] ?? '') === 'licensed_import'): ?>
    <?php $representativeNote = representative_photo_note($photo['source_page_url']); ?>
    <?php if ($representativeNote !== null): ?>
        <strong>Representative photo.</strong> <?= e($representativeNote) ?>
    <?php endif; ?>
    Demonstration photograph by <?= e($photo['attribution']) ?>.
    <?php if (str_starts_with($photo['source_page_url'] ?? '', 'https://commons.wikimedia.org/wiki/File:')): ?>
        <a href="<?= e($photo['source_page_url']) ?>" rel="noreferrer">Wikimedia Commons source</a>.
    <?php endif; ?>
    <?php if (str_starts_with($photo['license_url'] ?? '', 'https://creativecommons.org/')): ?>
        <a href="<?= e($photo['license_url']) ?>" rel="noreferrer"><?= e($photo['license_name']) ?></a>.
    <?php endif; ?>
    Resized and re-encoded for this catalog.
<?php endif; ?>
