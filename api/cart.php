<?php
/**
 * Cart API.
 *   GET  api/cart.php                       -> current cart
 *   POST api/cart.php  {"action":"add","beverage_id":1,"size_id":2,"sugar":"50%","ice":"Less ice","qty":1}
 *   POST api/cart.php  {"action":"update","key":"1_2_50_Lessice","qty":3}
 *   POST api/cart.php  {"action":"remove","key":"1_2_50_Lessice"}
 * POST requests must send the X-CSRF-Token header.
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/cart_functions.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    json_out(['ok' => true, 'cart' => cart_get($pdo)]);
}
if ($method !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}
if (!csrf_check()) {
    json_out(['ok' => false, 'message' => 'Your session expired. Please refresh the page.'], 403);
}

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) {
    json_out(['ok' => false, 'message' => 'Invalid request.'], 400);
}

// strict integer/string checks: anything unexpected becomes a harmless default that fails validation
$int = fn($v) => filter_var($v, FILTER_VALIDATE_INT) !== false ? (int)$v : 0;
$str = fn($v) => is_string($v) ? $v : '';
$key = $str($in['key'] ?? '');

switch ($str($in['action'] ?? '')) {
    case 'add':
        [$ok, $msg] = cart_add($pdo, $int($in['beverage_id'] ?? 0), $int($in['size_id'] ?? 0),
                               $str($in['sugar'] ?? ''), $str($in['ice'] ?? ''), $int($in['qty'] ?? 0));
        break;
    case 'update':
    case 'remove':
        if (!preg_match('/^\d+_\d+_\d+_[A-Za-z]+$/', $key)) {
            [$ok, $msg] = [false, 'Invalid cart item.'];
        } elseif ($in['action'] === 'update') {
            [$ok, $msg] = cart_update($pdo, $key, $int($in['qty'] ?? -1));
        } else {
            [$ok, $msg] = cart_remove($pdo, $key);
        }
        break;
    default:
        [$ok, $msg] = [false, 'Unknown action.'];
}

json_out(['ok' => $ok, 'message' => $msg, 'cart' => cart_get($pdo)], $ok ? 200 : 422);
