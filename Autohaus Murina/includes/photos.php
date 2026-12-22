<?php
require_once __DIR__ . '/representative-photos.php';

const PHOTO_MAX_BYTES = 6 * 1024 * 1024;
const PHOTO_MAX_PIXELS = 25000000;
const PHOTO_MAX_PER_VEHICLE = 30;

function vehicle_photos(int $vehicleId): array
{
    return sql(
        'SELECT id, image_path, sort_order, source_type, source_url, source_page_url, license_name, license_url, attribution
         FROM vehicle_images WHERE vehicle_id = ? ORDER BY sort_order, id',
        [$vehicleId]
    )->fetchAll();
}

function photo_url(int|string|null $id): string
{
    return app_url($id === null ? 'assets/vehicle-placeholder.svg' : 'public/photo.php?id=' . $id);
}

function photo_file(string $path): ?string
{
    if (!preg_match('~\Astorage/photos/[a-f0-9]{32}\.jpg\z~', $path)) {
        return null;
    }
    return __DIR__ . '/../' . $path;
}

function remove_photo_file(string $path): void
{
    $file = photo_file($path);
    if ($file !== null && is_file($file) && !@unlink($file)) {
        error_log('Autohaus Murina: Could not remove ' . $path);
    }
}

function prepare_photo(string $bytes, int $maxBytes = PHOTO_MAX_BYTES): array
{
    if ($bytes === '' || strlen($bytes) > $maxBytes) {
        throw new DomainException('Each photograph must be no larger than ' . ($maxBytes / (1024 * 1024)) . ' MiB.');
    }
    $info = @getimagesizefromstring($bytes);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        throw new DomainException('Use a valid JPEG or PNG photograph.');
    }
    [$width, $height] = $info;
    if ($width < 1 || $height < 1 || $width * $height > PHOTO_MAX_PIXELS) {
        throw new DomainException('Photographs may contain at most 25 megapixels.');
    }

    $source = @imagecreatefromstring($bytes);
    if (!$source) {
        throw new DomainException('This photograph could not be decoded.');
    }
    $scale = min(1, 1920 / max($width, $height));
    $targetWidth = max(1, (int) round($width * $scale));
    $targetHeight = max(1, (int) round($height * $scale));
    $photo = imagecreatetruecolor($targetWidth, $targetHeight);
    imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
    imagecopyresampled($photo, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

    return ['image' => $photo, 'sha256' => hash('sha256', $bytes)];
}

function save_photo(int $vehicleId, int $position, array $photo, ?array $source = null): string
{
    $path = 'storage/photos/' . bin2hex(random_bytes(16)) . '.jpg';
    $file = photo_file($path);
    $handle = @fopen($file, 'xb');
    if ($handle === false) {
        throw new RuntimeException('Photo storage is unavailable or not writable.');
    }

    try {
        try {
            if (!@imagejpeg($photo['image'], $handle, 88) || !fflush($handle) || ftell($handle) <= 0) {
                throw new RuntimeException('Could not write the local photograph.');
            }
        } finally {
            fclose($handle);
        }
        sql(
            'INSERT INTO vehicle_images (vehicle_id, image_path, sort_order, sha256, source_type, source_url,
             source_page_url, license_name, license_url, attribution) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $vehicleId, $path, $position, $photo['sha256'], $source ? 'licensed_import' : 'upload',
                $source['url'] ?? null, $source['page'] ?? null, $source['license'] ?? null,
                $source['license_url'] ?? null, $source['author'] ?? null,
            ]
        );
    } catch (Throwable $error) {
        remove_photo_file($path);
        throw $error;
    }
    return $path;
}
