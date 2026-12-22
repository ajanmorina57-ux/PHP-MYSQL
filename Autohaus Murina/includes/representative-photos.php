<?php
function representative_commons_photos(): array
{
    return [
        '2022 BMW X5 xDrive30d' => [
            'title' => 'File:BMW X5 xDrive30d (G05, 2020) (52100943347).jpg',
            'note' => 'The photo shows a white 2020 BMW X5 xDrive30d.',
            'max_bytes' => 13 * 1024 * 1024,
        ],
        '2021 Mercedes-Benz V-Class V 220 d' => [
            'title' => 'File:Mercedes-Benz W447 V220D 2021.jpg',
            'note' => 'The photo shows a white 2021 Mercedes-Benz V 220 d.',
        ],
        '2021 Porsche 718 Boxster Base' => [
            'title' => 'File:Porsche 718 Boxter black (1).jpg',
            'note' => 'The photo shows a black 718 Boxster. Its model year and exact trim are unverified.',
        ],
    ];
}

function representative_photo_note(?string $sourcePage): ?string
{
    $prefix = 'https://commons.wikimedia.org/wiki/';
    if ($sourcePage === null || !str_starts_with($sourcePage, $prefix)) {
        return null;
    }
    $title = str_replace('_', ' ', rawurldecode(substr($sourcePage, strlen($prefix))));
    foreach (representative_commons_photos() as $photo) {
        if ($photo['title'] === $title) {
            return $photo['note'];
        }
    }
    return null;
}
