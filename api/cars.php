<?php
/**
 * AJAX JSON Endpoint: returns filtered and sorted published vehicles as JSON.
 * Used by assets/js/cars.js without reloading the page.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/cars-repo.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDbConnection();

    $search = trim((string) ($_GET['search'] ?? ''));
    $category = trim((string) ($_GET['category'] ?? ''));
    $maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? max(0, (int) $_GET['max_price']) : 0;
    $sort = trim((string) ($_GET['sort'] ?? 'recommended'));

    $rows = searchPublishedCars($pdo, $search, $category, $maxPrice, $sort);
    $cars = [];

    foreach ($rows as $row) {
        $cars[] = [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'brand' => (string) $row['brand'],
            'model' => (string) $row['model'],
            'name' => (string) $row['name'],
            'model_year' => (int) $row['model_year'],
            'category_slug' => (string) $row['category_slug'],
            'category_name' => (string) $row['category_name'],
            'transmission' => (string) $row['transmission'],
            'seats' => (int) $row['seats'],
            'fuel_type' => (string) $row['fuel_type'],
            'luggage' => (int) $row['luggage'],
            'price_per_day' => (int) $row['price_per_day'],
            'currency' => (string) $row['currency'],
            'image_path' => (string) $row['image_path'],
            'location_label' => (string) $row['location_label'],
        ];
    }

    echo json_encode([
        'status' => 'ok',
        'count' => count($cars),
        'cars' => $cars,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to load vehicles.',
    ], JSON_UNESCAPED_UNICODE);
}
