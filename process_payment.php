<?php
// "Pay Now": validate, then create orders + order_item + payment and empty the cart in ONE transaction.
require __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/order_functions.php';
require_once __DIR__ . '/includes/mailer.php';

$memberId = require_member();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: checkout.php'); exit; }
if (!form_csrf_ok($_POST['csrf'] ?? null)) { http_response_code(400); exit('Invalid request. Please go back and try again.'); }

$method = $_POST['payment_method'] ?? '';
if (!in_array($method, PAYMENT_METHODS, true)) { flash('error', 'Please choose a payment method.'); header('Location: checkout.php'); exit; }

$note = trim((string)($_POST['order_notes'] ?? ''));
$note = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $note) ?? '';       // strip control characters
if (mb_strlen($note) > MAX_NOTE_LENGTH) { flash('error', 'Order note must be at most ' . MAX_NOTE_LENGTH . ' characters.'); header('Location: checkout.php'); exit; }
$note = $note === '' ? null : $note;                                  // stored as typed; escaped with e() on output

try {
    $pdo->beginTransaction();

    $lines = get_cart_lines($pdo, $memberId, true);                   // locks the cart rows
    if (!$lines) throw new RuntimeException('Your cart is empty.');

    $total = 0.0;
    foreach ($lines as $l) {
        if ($l['availability_status'] !== 'available')
            throw new RuntimeException($l['beverage_name'] . ' is no longer available. Please remove it from your cart.');
        if ((int)$l['quantity'] < 1 || (int)$l['quantity'] > MAX_QTY)
            throw new RuntimeException('Invalid quantity in cart.');
        if (!in_array($l['sugar_level'], SUGAR_LEVELS, true) || !in_array($l['ice_level'], ICE_LEVELS, true))
            throw new RuntimeException('Invalid drink customisation in cart.');
        $total += $l['subtotal'];
    }
    $total = round($total, 2);

    $pdo->prepare("INSERT INTO orders (member_id, order_number, order_date, total_amount, order_status, order_notes)
                   VALUES (?, ?, NOW(), ?, 'paid', ?)")
        ->execute([$memberId, 'TMP' . bin2hex(random_bytes(8)), $total, $note]);
    $orderId = (int)$pdo->lastInsertId();
    $pdo->prepare("UPDATE orders SET order_number = ? WHERE order_id = ?")
        ->execute([sprintf('LF-%s-%04d', date('Ymd'), $orderId), $orderId]);

    $ins = $pdo->prepare("INSERT INTO order_item (order_id, beverage_id, size_id, quantity, sugar_level, ice_level, unit_price, subtotal)
                          VALUES (?,?,?,?,?,?,?,?)");
    foreach ($lines as $l) {
        $ins->execute([$orderId, $l['beverage_id'], $l['size_id'], $l['quantity'],
                       $l['sugar_level'], $l['ice_level'], $l['unit_price'], $l['subtotal']]);
    }

    // simulated payment: no card data is collected or stored
    $pdo->prepare("INSERT INTO payment (order_id, payment_date, payment_method, payment_amount, payment_status)
                   VALUES (?, NOW(), ?, ?, 'success')")->execute([$orderId, $method, $total]);

    $pdo->prepare("DELETE ci FROM cart_item ci JOIN cart c ON c.cart_id = ci.cart_id WHERE c.member_id = ?")->execute([$memberId]);
    $pdo->commit();
} catch (RuntimeException $ex) {                  // expected business error: safe to show
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $ex->getMessage());
    header('Location: checkout.php'); exit;
} catch (Throwable $ex) {                         // unexpected: log, show a generic message
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Checkout failed: ' . $ex->getMessage());
    flash('error', 'Payment could not be completed. You have not been charged. Please try again.');
    header('Location: checkout.php'); exit;
}

$_SESSION['cart'] = [];                            // clear Member 3's session cart too (DB cart already emptied)

try {                                              // email AFTER commit: a mail failure never undoes a paid order
    $order = get_member_order($pdo, $orderId, $memberId);
    if ($order) send_order_email($order);
} catch (Throwable $ex) { error_log('Order email failed: ' . $ex->getMessage()); }

unset($_SESSION['csrf']);
header('Location: receipt.php?order_id=' . $orderId);   // redirect so a refresh cannot pay twice
exit;
