<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/photos.php';

ini_set('display_errors', '0');
set_exception_handler(function (Throwable $error): void {
    error_log('Autohaus Murina photo delivery: ' . $error->getMessage());
    abort_request(500, 'The photograph could not be loaded.');
});

read_only();
$photo = sql(
    "SELECT i.image_path FROM vehicle_images i JOIN vehicles v ON v.id = i.vehicle_id
     WHERE i.id = ? AND (v.is_demo = 1 OR i.source_type = 'upload')",
    [record_id()]
)->fetch();
$file = $photo ? photo_file($photo['image_path']) : null;
$stream = $file === null ? false : @fopen($file, 'rb');
if ($stream === false) {
    $stream = fopen(__DIR__ . '/../assets/vehicle-placeholder.svg', 'rb');
    header('Content-Type: image/svg+xml');
} else {
    header('Content-Type: image/jpeg');
}
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: no-cache');
header('Content-Length: ' . fstat($stream)['size']);
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    fpassthru($stream);
}
fclose($stream);
