<?php
function vehicle_name(array $vehicle): string
{
    return trim($vehicle['brand'] . ' ' . $vehicle['model'] . ' ' . ($vehicle['trim_level'] ?? ''));
}

function format_price(string|int $price): string
{
    return number_format((float) $price, 2, ',', '.') . ' €';
}

function format_mileage(int $mileage): string
{
    return number_format($mileage, 0, ',', '.') . ' km';
}
