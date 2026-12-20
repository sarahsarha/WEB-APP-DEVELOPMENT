<?php
/** GET api/beverage.php?id=3 : one drink plus its sizes (for the customise panel). */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['error' => 'Method not allowed.'], 405);
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    json_out(['error' => 'Invalid drink.'], 400);
}

try {
    $st = $pdo->prepare(
        'SELECT b.beverage_id, b.beverage_name, b.description, b.base_price, b.availability_status,
                b.image, c.category_name
           FROM beverage b JOIN category c ON c.category_id = b.category_id
          WHERE b.beverage_id = ?'
    );
    $st->execute([$id]);
    $b = $st->fetch();
    if (!$b) {
        json_out(['error' => 'Drink not found.'], 404);
    }

    $ss = $pdo->prepare('SELECT size_id, size_name, additional_price FROM beverage_size
                          WHERE beverage_id = ? ORDER BY additional_price, size_id');
    $ss->execute([$id]);
    $sizes = array_map(fn($s) => [
        'id'    => (int)$s['size_id'],
        'name'  => $s['size_name'],
        'extra' => (float)$s['additional_price'],
    ], $ss->fetchAll());

    json_out([
        'id'          => (int)$b['beverage_id'],
        'name'        => $b['beverage_name'],
        'description' => $b['description'],
        'category'    => $b['category_name'],
        'price'       => (float)$b['base_price'],
        'available'   => $b['availability_status'] === 'available',
        'image'       => beverage_image_url($b['image']),
        'sizes'       => $sizes,
        'sugar'       => ['0%', '25%', '50%', '75%', '100%'],
        'ice'         => ['No ice', 'Less ice', 'Normal ice'],
    ]);
} catch (Throwable $ex) {
    error_log('beverage api: ' . $ex->getMessage());
    json_out(['error' => 'Could not load this drink.'], 500);
}
