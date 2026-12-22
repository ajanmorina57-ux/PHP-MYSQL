<?php
class ImportPaused extends RuntimeException
{
}

function commons_url(string $url, string $host, string $prefix): bool
{
    $parts = parse_url($url);
    return $parts && ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === $host
        && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
        && str_starts_with($parts['path'] ?? '', $prefix);
}

function commons_get(string $url, int $maxBytes): string
{
    $api = commons_url($url, 'commons.wikimedia.org', '/w/api.php');
    if (!$api && !commons_url($url, 'upload.wikimedia.org', '/wikipedia/commons/')) {
        throw new DomainException('The image address is outside the permitted Wikimedia hosts.');
    }

    $body = '';
    $oversize = false;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 9,
        CURLOPT_USERAGENT => 'AutohausMurina/2.0 (' . (getenv('MURINA_IMPORT_CONTACT') ?: 'https://github.com/ajanmorina57-ux/PHP-MYSQL') . ')',
        CURLOPT_WRITEFUNCTION => function ($curl, string $chunk) use (&$body, &$oversize, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) {
                $oversize = true;
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if (in_array($status, [403, 429, 503], true)) {
        throw new ImportPaused("Wikimedia returned HTTP $status. Import paused. Retry later.");
    }
    if ($oversize) {
        throw new DomainException('The Wikimedia response exceeded the size limit.');
    }
    if (!$ok || $status !== 200) {
        throw new DomainException($status ? "Wikimedia returned HTTP $status." : 'Wikimedia could not be reached.');
    }
    return $body;
}

function import_vehicle_identity(array $job): string
{
    return trim($job['production_year'] . ' ' . $job['brand'] . ' ' . $job['model'] . ' ' . ($job['trim_level'] ?? ''));
}

function reviewed_commons_title(array $job): ?string
{
    // These file pages were checked for the vehicle shown and the stated reuse licence.
    $known = [
        '2023 Mercedes-Benz E-Class E 220 d' => 'File:Mercedes-Benz E 220 d (W213, 2023) (54719743819).jpg',
        '2023 BMW M4 Competition' => 'File:2023 BMW M4 Competition Auto.jpg',
        '2022 Volkswagen Golf GTI' => 'File:2022 Volkswagen Golf GTI in Oryx White Pearl, Front Left, 04-24-2022.jpg',
        '2022 Audi RS6 Avant' => 'File:Audi RS 6 Avant (2022) (52565765987).jpg',
        '2023 Ford Ranger Wildtrak' => 'File:Ford Ranger 4x2 Wildtrak 2023.jpg',
    ];
    $vehicle = import_vehicle_identity($job);
    return representative_commons_photos()[$vehicle]['title'] ?? $known[$vehicle] ?? null;
}

function commons_candidates(array $job): array
{
    $reviewed = reviewed_commons_title($job);
    $params = ['action' => 'query', 'format' => 'json', 'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata'];
    if ($reviewed !== null) {
        $params['titles'] = $reviewed;
    } else {
        $search = preg_replace('/\s+exterior\s*$/i', '', $job['search_query']);
        $params += [
            'generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 10,
            'gsrsearch' => $job['production_year'] . ' ' . $search,
        ];
    }
    $url = 'https://commons.wikimedia.org/w/api.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $data = json_decode(commons_get($url, 1024 * 1024), true);
    if (!is_array($data)) {
        throw new DomainException('Wikimedia returned invalid search data.');
    }
    if (isset($data['error'])) {
        $reason = $data['error']['info'] ?? 'The request could not be completed.';
        throw new ImportPaused('Wikimedia search: ' . mb_substr($reason, 0, 250));
    }
    $pages = array_values($data['query']['pages'] ?? []);
    usort($pages, fn ($left, $right) => ($left['index'] ?? 0) <=> ($right['index'] ?? 0));
    return $pages;
}

function commons_match(array $candidate, array $job): ?array
{
    $title = $candidate['title'] ?? '';
    $info = $candidate['imageinfo'][0] ?? [];
    $reviewed = $title === reviewed_commons_title($job);
    $representative = representative_commons_photos()[import_vehicle_identity($job)] ?? null;
    $maxBytes = $reviewed ? ($representative['max_bytes'] ?? PHOTO_MAX_BYTES) : PHOTO_MAX_BYTES;
    if (!preg_match('/\AFile:.*\.(?:jpe?g|png)\z/i', $title)
        || preg_match('/\b(interior|dashboard|wheel|engine|badge|brochure|logo|render)\b/i', $title)
        || !in_array($info['mime'] ?? null, ['image/jpeg', 'image/png'], true)
        || (int) ($info['size'] ?? 0) < 1 || (int) $info['size'] > $maxBytes
        || (float) ($info['width'] ?? 0) * (float) ($info['height'] ?? 0) > PHOTO_MAX_PIXELS) {
        return null;
    }
    $identity = strtolower($job['production_year'] . ' ' . $job['brand'] . ' ' . $job['model'] . ' ' . ($job['trim_level'] ?? ''));
    $required = preg_split('/[^a-z0-9]+/', $identity, -1, PREG_SPLIT_NO_EMPTY);
    $words = preg_split('/[^a-z0-9]+/', strtolower($title), -1, PREG_SPLIT_NO_EMPTY);
    if (!$reviewed && array_diff($required, $words)) {
        return null;
    }

    $metadata = $info['extmetadata'] ?? [];
    $author = trim(html_entity_decode(strip_tags($metadata['Artist']['value'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $ownWork = strtolower(trim(strip_tags($metadata['Credit']['value'] ?? ''))) === 'own work';
    $reviewedFlickr = $reviewed && in_array(
        'Flickr images reviewed by FlickreviewR 2',
        explode('|', $metadata['Categories']['value'] ?? ''),
        true
    );
    $licenseUrl = $metadata['LicenseUrl']['value'] ?? '';
    // Commons also uses http links in older licensing records. Store the HTTPS equivalent.
    $licenseUrl = preg_replace('~^http://creativecommons\.org/~', 'https://creativecommons.org/', $licenseUrl);
    if (!valid_text($author, 500) || (!$ownWork && !$reviewedFlickr) || !empty($metadata['Restrictions']['value'])) {
        return null;
    }
    if (preg_match('~\Ahttps://creativecommons\.org/publicdomain/zero/1\.0(?:/deed\.en)?/?\z~', $licenseUrl)) {
        $license = 'CC0 1.0';
    } elseif (preg_match('~\Ahttps://creativecommons\.org/licenses/(by|by-sa)/(2\.0|2\.5|3\.0|4\.0)/?\z~', $licenseUrl, $parts)) {
        $license = 'CC ' . strtoupper($parts[1]) . ' ' . $parts[2];
    } else {
        return null;
    }

    $url = explode('?', $info['url'] ?? '', 2)[0];
    $page = $info['descriptionurl'] ?? '';
    if (!commons_url($url, 'upload.wikimedia.org', '/wikipedia/commons/')
        || !commons_url($page, 'commons.wikimedia.org', '/wiki/File:')) {
        return null;
    }
    return ['url' => $url, 'page' => $page, 'license' => $license, 'license_url' => $licenseUrl,
        'author' => $author, 'size' => (int) $info['size'], 'max_bytes' => $maxBytes];
}

function import_job(?int $jobId): array
{
    if ((int) sql("SELECT GET_LOCK('autohaus_murina_v3_image_import', 0)")->fetchColumn() !== 1) {
        return ['message' => 'An image import is already running.', 'continue' => false];
    }
    try {
        $state = "(j.status IN ('Pending', 'Failed') OR (j.status = 'Processing' AND j.updated_at < NOW() - INTERVAL 10 MINUTE))";
        $job = sql(
            'SELECT j.id, j.vehicle_id, j.search_query, v.brand, v.model, v.trim_level, v.production_year
             FROM image_import_jobs j JOIN vehicle_catalog v ON v.id = j.vehicle_id WHERE v.is_demo = 1 AND '
             . ($jobId === null ? "j.status = 'Pending'" : "j.id = ? AND $state")
             . ' ORDER BY j.id LIMIT 1',
            $jobId === null ? [] : [$jobId]
        )->fetch();
        if (!$job) {
            return ['message' => 'No eligible demonstration image job was found.', 'continue' => false];
        }
        sql(
            "UPDATE image_import_jobs SET status = 'Processing', attempts = attempts + 1, last_error = NULL, completed_at = NULL WHERE id = ?",
            [$job['id']]
        );

        $paused = false;
        try {
            download_job_photo($job);
            $result = 'Completed';
            $reason = null;
        } catch (DomainException | ImportPaused $error) {
            $result = 'Failed';
            $reason = $error->getMessage();
            $paused = $error instanceof ImportPaused;
        } catch (Throwable $error) {
            error_log('Autohaus Murina image import: ' . $error->getMessage());
            $result = 'Failed';
            $reason = 'Could not save the import. Check the application error log and photo storage.';
            $paused = true;
        }

        if ($result === 'Completed') {
            sql("UPDATE image_import_jobs SET status = 'Completed', completed_at = NOW() WHERE id = ?", [$job['id']]);
        } else {
            sql("UPDATE image_import_jobs SET status = 'Failed', last_error = ? WHERE id = ?", [$reason, $job['id']]);
        }
        $pending = (bool) sql(
            "SELECT EXISTS(SELECT 1 FROM image_import_jobs j JOIN vehicles v ON v.id = j.vehicle_id WHERE j.status = 'Pending' AND v.is_demo = 1)"
        )->fetchColumn();
        return [
            'message' => 'Job #' . $job['id'] . ' ' . strtolower($result) . ($reason ? '. ' . $reason : '.'),
            'continue' => !$paused && $pending,
        ];
    } finally {
        sql("SELECT RELEASE_LOCK('autohaus_murina_v3_image_import')");
    }
}

function download_job_photo(array $job): void
{
    $vehicleId = (int) $job['vehicle_id'];
    $failure = reviewed_commons_title($job) === null
        ? 'No photograph with a matching year, model, trim and supported reuse licence was found on Wikimedia Commons.'
        : 'The reviewed Wikimedia Commons file could not be verified for reuse.';
    foreach (commons_candidates($job) as $candidate) {
        $source = commons_match($candidate, $job);
        if (!$source) {
            continue;
        }
        $existing = sql(
            'SELECT vehicle_id, image_path FROM vehicle_images WHERE source_url = ? ORDER BY (vehicle_id = ?) DESC LIMIT 1',
            [$source['url'], $vehicleId]
        )->fetch();
        if ($existing) {
            $file = photo_file($existing['image_path']);
            if ((int) $existing['vehicle_id'] === $vehicleId && $file !== null && is_file($file)) {
                return;
            }
            $failure = 'The matching photograph is already recorded.';
            continue;
        }

        try {
            $bytes = commons_get($source['url'], $source['max_bytes']);
            if (strlen($bytes) !== $source['size']) {
                throw new DomainException('The download size differs from the Wikimedia file record.');
            }
            $photo = prepare_photo($bytes, $source['max_bytes']);
        } catch (DomainException $error) {
            $failure = $error->getMessage();
            // One binary request per job keeps a blocked or invalid source from causing repeated downloads.
            break;
        }

        if (sql('SELECT id FROM vehicle_images WHERE sha256 = ? LIMIT 1', [$photo['sha256']])->fetch()) {
            throw new DomainException('A photograph with the same SHA-256 hash is already stored.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        $path = null;
        try {
            if (!sql('SELECT id FROM vehicles WHERE id = ? AND is_demo = 1 FOR UPDATE', [$vehicleId])->fetch()) {
                throw new DomainException('Only demonstration vehicles can receive imported photographs.');
            }
            $photos = vehicle_photos($vehicleId);
            if (count($photos) >= PHOTO_MAX_PER_VEHICLE) {
                throw new DomainException('This demonstration vehicle has reached the photograph limit.');
            }
            $position = $photos ? (int) end($photos)['sort_order'] + 1 : 0;
            $path = save_photo($vehicleId, $position, $photo, $source);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($path !== null) {
                remove_photo_file($path);
            }
            throw $error;
        }
        return;
    }
    throw new DomainException($failure);
}
