<?php
/**
 * GET api/beverages.php?category=2&q=peach
 * Returns the categories (for the tabs) and the beverages that match the filter.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['error' => 'Method not allowed.'], 405);
}

$category = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
$q = trim((string)($_GET['q'] ?? ''));
$q = function_exists('mb_substr') ? mb_substr($q, 0, 50) : substr($q, 0, 50);

$sql    = 'SELECT b.beverage_id, b.beverage_name, b.description, b.base_price,
                  b.availability_status, b.image, b.category_id
             FROM beverage b WHERE 1=1';
$params = [];
if ($category > 0) {
    $sql     .= ' AND b.category_id = ?';
    $params[] = $category;
}
if ($q !== '') {
    // escape LIKE wildcards typed by the user so "%" or "_" are searched literally
    $like     = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';
    $sql     .= " AND b.beverage_name LIKE ? ESCAPE '|'";
    $params[] = $like;
}
$sql .= ' ORDER BY b.category_id, b.beverage_name';

try {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $drinks = array_map(fn($r) => [
        'id'          => (int)$r['beverage_id'],
        'name'        => $r['beverage_name'],
        'description' => $r['description'],
        'price'       => (float)$r['base_price'],
        'available'   => $r['availability_status'] === 'available',
        'image'       => beverage_image_url($r['image']),
        'category_id' => (int)$r['category_id'],
    ], $st->fetchAll());

    $cats = $pdo->query('SELECT category_id, category_name FROM category ORDER BY category_id')->fetchAll();
    $cats = array_map(fn($c) => ['id' => (int)$c['category_id'], 'name' => $c['category_name']], $cats);

    json_out(['categories' => $cats, 'beverages' => $drinks]);
} catch (Throwable $ex) {
    error_log('beverages api: ' . $ex->getMessage());
    json_out(['error' => 'Could not load the menu. Please try again.'], 500);
}
