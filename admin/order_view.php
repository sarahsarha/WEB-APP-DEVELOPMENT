<?php
/** One order in full (items, sugar/ice, payment). Read only. */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare(
    "SELECT o.*, m.full_name, m.email, m.phone_number,
            p.payment_method, p.payment_status, p.payment_date, p.payment_amount
       FROM orders o
       JOIN member m ON m.member_id = o.member_id
       LEFT JOIN payment p ON p.order_id = o.order_id
      WHERE o.order_id = ?"
);
$st->execute([$id]);
$order = $st->fetch();
if (!$order) {
    admin_flash('error', 'Order not found.');
    admin_redirect('transactions.php');
}
$st = $pdo->prepare(
    "SELECT oi.*, b.beverage_name, bs.size_name
       FROM order_item oi
       JOIN beverage b ON b.beverage_id = oi.beverage_id
       JOIN beverage_size bs ON bs.size_id = oi.size_id
      WHERE oi.order_id = ? ORDER BY oi.order_item_id"
);
$st->execute([$id]);
$items = $st->fetchAll();

$pageTitle  = 'Order ' . $order['order_number'] . ' - LEAFORA Admin';
$heading    = 'Order ' . $order['order_number'];
$activePage = 'transactions';
require __DIR__ . '/includes/admin_header.php';
?>

<p style="margin-bottom:1rem" class="no-print">
  <a href="javascript:history.back()" class="receipt-link">&larr; Back</a>
  &nbsp;&middot;&nbsp; <button type="button" class="btn-link" data-print>Print</button>
</p>

<div class="admin-grid">
  <section class="panel">
    <h2>Items</h2>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Beverage</th><th>Size</th><th>Sugar</th><th>Ice</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e($it['beverage_name']) ?></td>
            <td><?= e($it['size_name']) ?></td>
            <td><?= e($it['sugar_level']) ?></td>
            <td><?= e($it['ice_level']) ?></td>
            <td class="num"><?= (int)$it['quantity'] ?></td>
            <td class="num"><?= rm($it['unit_price']) ?></td>
            <td class="num"><?= rm($it['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="6">Total</td><td class="num"><?= rm($order['total_amount']) ?></td></tr></tfoot>
      </table>
    </div>
    <?php if (!empty($order['order_notes'])): ?>
      <p style="margin-top:1rem"><strong>Note from customer:</strong> <?= e($order['order_notes']) ?></p>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2>Details</h2>
    <table class="admin-table">
      <tr><th>Status</th><td><span class="badge badge-<?= e($order['order_status']) ?>"><?= e(ucfirst($order['order_status'])) ?></span></td></tr>
      <tr><th>Ordered</th><td><?= e(date('d M Y, g:i A', strtotime($order['order_date']))) ?></td></tr>
      <tr><th>Member</th><td><?= e($order['full_name']) ?><br><span class="muted"><?= e($order['email']) ?> &middot; <?= e($order['phone_number']) ?></span></td></tr>
      <tr><th>Payment</th><td><?= e($order['payment_method'] ?? 'No payment record') ?>
        <?php if ($order['payment_status']): ?><br><span class="muted"><?= e(ucfirst($order['payment_status'])) ?>, <?= rm($order['payment_amount']) ?></span><?php endif; ?></td></tr>
    </table>
  </section>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
