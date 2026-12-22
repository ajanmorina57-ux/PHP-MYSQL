<?php
function catalogue_results(array $filters): array
{
    $conditions = [];
    $parameters = [];
    if ($filters['q'] !== '') {
        $words = preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY);
        foreach ($words as $word) {
            $conditions[] = "CONCAT_WS(' ', brand, model, trim_level, body_type, production_year, color, fuel_type, transmission, description) LIKE ? ESCAPE '!'";
            $parameters[] = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
    }

    $comparisons = [
        'brand_id' => 'brand_id = ?', 'model_id' => 'model_id = ?', 'category_id' => 'category_id = ?',
        'min_price' => 'price >= ?', 'max_price' => 'price <= ?', 'max_mileage' => 'mileage <= ?',
        'production_year' => 'production_year = ?', 'fuel_type' => 'fuel_type = ?', 'transmission' => 'transmission = ?',
    ];
    foreach ($comparisons as $filter => $comparison) {
        if ($filters[$filter] !== '') {
            $conditions[] = $comparison;
            $parameters[] = $filters[$filter];
        }
    }
    if ($filters['inventory'] !== '') {
        $conditions[] = 'is_demo = ?';
        $parameters[] = $filters['inventory'] === 'demo' ? 1 : 0;
    }

    $ordering = [
        'name' => 'brand, model, id',
        'price_asc' => 'price ASC, id',
        'price_desc' => 'price DESC, id',
        'year_desc' => 'production_year DESC, id',
        'mileage_asc' => 'mileage ASC, id',
        'recent' => 'created_at DESC, id DESC',
    ];
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $total = (int) sql('SELECT COUNT(*) FROM vehicle_catalog' . $where, $parameters)->fetchColumn();
    $perPage = 6;
    $lastPage = max(1, (int) ceil($total / $perPage));
    $page = min($lastPage, positive_id($_GET['page'] ?? '') ?: 1);
    $offset = ($page - 1) * $perPage;

    $vehicles = sql(
        "SELECT id, brand, model, trim_level, production_year, price, mileage, status, is_demo,
                (SELECT i.id FROM vehicle_images i WHERE i.vehicle_id = v.id
                 AND (v.is_demo = 1 OR i.source_type = 'upload') ORDER BY i.sort_order, i.id LIMIT 1) AS photo_id
         FROM vehicle_catalog v" . $where . ' ORDER BY ' . $ordering[$filters['sort']] . " LIMIT $perPage OFFSET $offset",
        $parameters
    )->fetchAll();

    return [$vehicles, $total, $page, $lastPage];
}
