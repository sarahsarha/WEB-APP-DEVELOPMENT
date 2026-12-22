<?php
/**
 * Shopping cart logic (Member 3).
 *
 * HOW THE CART WORKS
 *  - Everyone (public user or member) has a cart in $_SESSION['cart'].
 *  - If a member is logged in ($_SESSION['member_id']), every change is ALSO saved
 *    to the cart / cart_item tables, so the cart survives logout.
 *  - Prices are NEVER taken from the browser. They are recalculated from the database
 *    (base_price + size additional_price) every time the cart is read.
 *
 * Session line format:  $_SESSION['cart'][$key] = [beverage_id, size_id, sugar, ice, qty]
 */
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

const SUGAR_LEVELS = ['0%', '25%', '50%', '75%', '100%'];
const ICE_LEVELS   = ['No ice', 'Less ice', 'Normal ice'];
const MAX_QTY      = 20;   // per cart line

function cart_key(int $beverageId, int $sizeId, string $sugar, string $ice): string
{
    return sprintf('%d_%d_%s_%s', $beverageId, $sizeId, rtrim($sugar, '%'), str_replace(' ', '', $ice));
}

/** Number of drinks in the cart (session only, no DB call: used by the header badge). */
function cart_count(): int
{
    $n = 0;
    foreach ($_SESSION['cart'] ?? [] as $line) {
        $n += (int)$line['qty'];
    }
    return $n;
}

/** Add a drink. Returns [bool ok, string message]. */
function cart_add(PDO $pdo, int $beverageId, int $sizeId, string $sugar, string $ice, int $qty): array
{
    cart_merge_once($pdo);
    if (!in_array($sugar, SUGAR_LEVELS, true) || !in_array($ice, ICE_LEVELS, true)) {
        return [false, 'Choose a valid sugar level and ice level.'];
    }
    if ($qty < 1 || $qty > MAX_QTY) {
        return [false, 'Quantity must be between 1 and ' . MAX_QTY . '.'];
    }

    // The size must belong to this beverage, and the beverage must be available (FR-PU-09).
    $st = $pdo->prepare(
        'SELECT b.availability_status
           FROM beverage b
           JOIN beverage_size s ON s.beverage_id = b.beverage_id
          WHERE b.beverage_id = ? AND s.size_id = ?'
    );
    $st->execute([$beverageId, $sizeId]);
    $row = $st->fetch();
    if (!$row) {
        return [false, 'That drink or size does not exist.'];
    }
    if ($row['availability_status'] !== 'available') {
        return [false, 'Sorry, this drink is currently unavailable.'];
    }

    $key = cart_key($beverageId, $sizeId, $sugar, $ice);
    $current = $_SESSION['cart'][$key]['qty'] ?? 0;
    $_SESSION['cart'][$key] = [
        'beverage_id' => $beverageId,
        'size_id'     => $sizeId,
        'sugar'       => $sugar,
        'ice'         => $ice,
        'qty'         => min(MAX_QTY, $current + $qty),
    ];
    cart_sync_to_db($pdo);
    return [true, 'Added to cart.'];
}

/** Change quantity. Quantity 0 removes the line. */
function cart_update(PDO $pdo, string $key, int $qty): array
{
    cart_merge_once($pdo);
    if (!isset($_SESSION['cart'][$key])) {
        return [false, 'That item is not in your cart.'];
    }
    if ($qty < 0 || $qty > MAX_QTY) {
        return [false, 'Quantity must be between 1 and ' . MAX_QTY . '.'];
    }
    if ($qty === 0) {
        unset($_SESSION['cart'][$key]);
    } else {
        $_SESSION['cart'][$key]['qty'] = $qty;
    }
    cart_sync_to_db($pdo);
    return [true, 'Cart updated.'];
}

function cart_remove(PDO $pdo, string $key): array
{
    cart_merge_once($pdo);
    if (!isset($_SESSION['cart'][$key])) {
        return [false, 'That item is not in your cart.'];
    }
    unset($_SESSION['cart'][$key]);
    cart_sync_to_db($pdo);
    return [true, 'Item removed.'];
}

/**
 * Cart contents with prices recalculated from the database.
 * Returns ['items' => [...], 'total' => float, 'count' => int]
 * Lines whose drink was deleted are dropped; lines now "unavailable" are flagged
 * and left out of the total.
 */
function cart_get(PDO $pdo): array
{
    cart_merge_once($pdo);
    $items = [];
    $total = 0.0;

    $st = $pdo->prepare(
        'SELECT b.beverage_name, b.base_price, b.availability_status, b.image,
                s.size_name, s.additional_price
           FROM beverage b
           JOIN beverage_size s ON s.beverage_id = b.beverage_id
          WHERE b.beverage_id = ? AND s.size_id = ?'
    );

    foreach ($_SESSION['cart'] ?? [] as $key => $line) {
        $st->execute([$line['beverage_id'], $line['size_id']]);
        $row = $st->fetch();
        if (!$row) {                       // drink or size deleted by admin
            unset($_SESSION['cart'][$key]);
            continue;
        }
        $unit      = round((float)$row['base_price'] + (float)$row['additional_price'], 2);
        $available = $row['availability_status'] === 'available';
        $subtotal  = round($unit * $line['qty'], 2);
        if ($available) {
            $total += $subtotal;
        }
        $items[] = [
            'key'         => (string)$key,
            'beverage_id' => (int)$line['beverage_id'],
            'size_id'     => (int)$line['size_id'],
            'name'        => $row['beverage_name'],
            'size'        => $row['size_name'],
            'sugar'       => $line['sugar'],
            'ice'         => $line['ice'],
            'qty'         => (int)$line['qty'],
            'unit_price'  => $unit,
            'subtotal'    => $subtotal,
            'available'   => $available,
            'image'       => beverage_image_url($row['image']),
        ];
    }

    return ['items' => $items, 'total' => round($total, 2), 'count' => cart_count()];
}

/** Empty the cart (session + database). Member 4 calls this AFTER a successful payment. */
function cart_clear(PDO $pdo): void
{
    $_SESSION['cart'] = [];
    cart_sync_to_db($pdo);
}

/**
 * HANDOVER TO MEMBER 4 (checkout).
 * Returns only the available lines, with server-calculated prices, ready to be copied
 * into orders / order_item. Each item has: beverage_id, size_id, name, size, sugar, ice,
 * qty, unit_price, subtotal.
 */
function cart_for_checkout(PDO $pdo): array
{
    $cart  = cart_get($pdo);
    $items = array_values(array_filter($cart['items'], fn($i) => $i['available']));
    return ['items' => $items, 'total' => $cart['total']];
}

/** Mirror the session cart into cart / cart_item for a logged-in member. */
function cart_sync_to_db(PDO $pdo): void
{
    if (!is_member()) {
        return;
    }
    $memberId = current_member_id();

    try {
        $pdo->beginTransaction();

        $st = $pdo->prepare('SELECT cart_id FROM cart WHERE member_id = ?');
        $st->execute([$memberId]);
        $cartId = $st->fetchColumn();

        if ($cartId === false) {
            $pdo->prepare('INSERT INTO cart (member_id, created_at, updated_at) VALUES (?, NOW(), NOW())')
                ->execute([$memberId]);
            $cartId = (int)$pdo->lastInsertId();
        } else {
            $cartId = (int)$cartId;
            $pdo->prepare('UPDATE cart SET updated_at = NOW() WHERE cart_id = ?')->execute([$cartId]);
        }

        $pdo->prepare('DELETE FROM cart_item WHERE cart_id = ?')->execute([$cartId]);

        $ins = $pdo->prepare(
            'INSERT INTO cart_item (cart_id, beverage_id, size_id, quantity, sugar_level, ice_level)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($_SESSION['cart'] ?? [] as $line) {
            $ins->execute([$cartId, $line['beverage_id'], $line['size_id'], $line['qty'], $line['sugar'], $line['ice']]);
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('cart_sync_to_db failed: ' . $ex->getMessage());
    }
}

/**
 * MEMBER 2: call this ONCE right after a successful login (after setting
 * the login session and session_regenerate_id(true); do NOT destroy the session,
 * or the guest cart is lost).
 * It merges the cart saved in the database with the guest cart built before login
 * (FR-MR-08: items are kept through registration and login).
 */
function cart_merge_on_login(PDO $pdo): void
{
    if (!is_member()) {
        return;
    }
    $st = $pdo->prepare(
        'SELECT ci.beverage_id, ci.size_id, ci.quantity, ci.sugar_level, ci.ice_level
           FROM cart c JOIN cart_item ci ON ci.cart_id = c.cart_id
          WHERE c.member_id = ?'
    );
    $st->execute([current_member_id()]);

    foreach ($st->fetchAll() as $r) {
        if (!in_array($r['sugar_level'], SUGAR_LEVELS, true) || !in_array($r['ice_level'], ICE_LEVELS, true)) {
            continue;
        }
        $key = cart_key((int)$r['beverage_id'], (int)$r['size_id'], $r['sugar_level'], $r['ice_level']);
        $have = $_SESSION['cart'][$key]['qty'] ?? 0;
        $_SESSION['cart'][$key] = [
            'beverage_id' => (int)$r['beverage_id'],
            'size_id'     => (int)$r['size_id'],
            'sugar'       => $r['sugar_level'],
            'ice'         => $r['ice_level'],
            'qty'         => min(MAX_QTY, $have + (int)$r['quantity']),
        ];
    }
    cart_sync_to_db($pdo);
    $_SESSION['cart_merged_for'] = current_member_id();
}

/**
 * Safety net: if a member is logged in and the guest cart has not been merged yet
 * (for example login.php did not call cart_merge_on_login), do it now, once.
 * The cart functions call this first, so checkout always finds the cart in the database.
 */
function cart_merge_once(PDO $pdo): void
{
    $memberId = current_member_id();
    if ($memberId > 0 && (int)($_SESSION['cart_merged_for'] ?? 0) !== $memberId) {
        cart_merge_on_login($pdo);
    }
}
