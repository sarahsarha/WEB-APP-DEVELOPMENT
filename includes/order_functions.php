<?php
// Order / checkout functions (Member 4). All take the shared $pdo from config/db.php.
declare(strict_types=1);
require_once __DIR__ . '/cart_functions.php';      // Member 3: helpers (e, csrf_token, is_member...) + SUGAR_LEVELS, ICE_LEVELS, MAX_QTY
require_once __DIR__ . '/checkout_config.php';

if (!function_exists('money')) {
    function money(float|string $n): string { return 'RM ' . number_format((float)$n, 2); }
}

/** Members only. Public users go to registration (cart is kept); admins/others go to login. */
function require_member(): int {
    $id = current_member_id();
    if ($id < 1) { header('Location: login.php'); exit; }
    return $id;
}

/** CSRF check for normal HTML forms (Member 3's csrf_check() only reads the JS header). */
function form_csrf_ok(?string $sent): bool {
    return !empty($_SESSION['csrf']) && is_string($sent) && hash_equals($_SESSION['csrf'], $sent);
}

function flash(string $type, string $msg): void { $_SESSION['flash_checkout'] = [$type, $msg]; }
function take_flash(): ?array { $f = $_SESSION['flash_checkout'] ?? null; unset($_SESSION['flash_checkout']); return $f; }

/** Cart lines from the DATABASE cart, priced from the database (never from the browser). */
function get_cart_lines(PDO $pdo, int $memberId, bool $lock = false): array {
    $sql = "SELECT ci.cart_item_id, ci.beverage_id, ci.size_id, ci.quantity, ci.sugar_level, ci.ice_level,
                   b.beverage_name, b.base_price, b.availability_status,
                   bs.size_name, bs.additional_price
            FROM cart c
            JOIN cart_item ci ON ci.cart_id = c.cart_id
            JOIN beverage b ON b.beverage_id = ci.beverage_id
            JOIN beverage_size bs ON bs.size_id = ci.size_id AND bs.beverage_id = ci.beverage_id
            WHERE c.member_id = ?
            ORDER BY ci.cart_item_id" . ($lock ? " FOR UPDATE" : "");
    $st = $pdo->prepare($sql);
    $st->execute([$memberId]);
    $lines = $st->fetchAll();
    foreach ($lines as &$l) {
        $l['unit_price'] = round((float)$l['base_price'] + (float)$l['additional_price'], 2);
        $l['subtotal']   = round($l['unit_price'] * (int)$l['quantity'], 2);
    }
    return $lines;
}

/** One order + payment + items, only if it belongs to this member (blocks viewing other people's receipts). */
function get_member_order(PDO $pdo, int $orderId, int $memberId): ?array {
    $st = $pdo->prepare("SELECT o.*, p.payment_method, p.payment_status, p.payment_date, m.full_name, m.email
                         FROM orders o JOIN payment p ON p.order_id = o.order_id
                         JOIN member m ON m.member_id = o.member_id
                         WHERE o.order_id = ? AND o.member_id = ?");
    $st->execute([$orderId, $memberId]);
    $order = $st->fetch();
    if (!$order) return null;
    $st = $pdo->prepare("SELECT oi.*, b.beverage_name, bs.size_name
                         FROM order_item oi JOIN beverage b ON b.beverage_id = oi.beverage_id
                         JOIN beverage_size bs ON bs.size_id = oi.size_id
                         WHERE oi.order_id = ? ORDER BY oi.order_item_id");
    $st->execute([$orderId]);
    $order['items'] = $st->fetchAll();
    return $order;
}
