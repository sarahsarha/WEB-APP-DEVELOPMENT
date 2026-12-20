<?php
// On-screen receipt (SRS Figure 15). Dashboard links here as receipt.php?order_id=...
$pageTitle = 'Receipt - LEAFORA';
$extraCss  = ['assets/css/catalogue.css', 'assets/css/checkout.css'];
require __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/order_functions.php';

$memberId = require_member();
$id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
$order = $id ? get_member_order($pdo, $id, $memberId) : null;     // ownership enforced inside the query
if (!$order) { http_response_code(404); exit('Receipt not found.'); }
require __DIR__ . '/includes/header.php';
?>
<main class="cat checkout">
 <div class="receipt">
  <ol class="steps" aria-label="Checkout progress">
    <li class="done"><span class="dot">&#10003;</span> Cart</li>
    <li class="done"><span class="dot">&#10003;</span> Order &amp; Payment</li>
    <li class="now"><span class="dot">3</span> Receipt</li>
  </ol>

  <div class="card">
    <div class="receipt-head">
      <div class="tick" aria-hidden="true">&#10003;</div>
      <h1>Payment Successful</h1>
      <p class="lead" style="margin:0">Thank you, <?= e($order['full_name']) ?>. Your drinks will be ready for collection.</p>
    </div>

    <dl class="meta">
      <dt>Receipt No.</dt><dd><?= e($order['order_number']) ?></dd>
      <dt>Date</dt><dd><?= e(date('j M Y, g:i A', strtotime($order['payment_date']))) ?></dd>
      <dt>Paid via</dt><dd><?= e($order['payment_method']) ?></dd>
    </dl>

    <div class="table-scroll">
    <table class="rcpt-table">
      <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Unit</th><th class="r">Sub-total</th></tr></thead>
      <tbody>
      <?php foreach ($order['items'] as $i): ?>
        <tr><td><strong><?= e($i['beverage_name']) ?></strong><br>
              <span class="chips"><span class="chip"><?= e($i['size_name']) ?></span><span class="chip"><?= e($i['sugar_level']) ?> sugar</span><span class="chip"><?= e($i['ice_level']) ?></span></span></td>
            <td class="r"><?= (int)$i['quantity'] ?></td><td class="r"><?= money($i['unit_price']) ?></td><td class="r"><?= money($i['subtotal']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="total-row"><span>Total Paid</span><strong class="money"><?= money($order['total_amount']) ?></strong></div>

    <?php if ($order['order_notes']): ?><p style="margin:1rem 0 0"><strong>Note:</strong> <?= e($order['order_notes']) ?></p><?php endif; ?>
    <div class="pickup" style="margin-top:1.25rem"><span aria-hidden="true">&#128205;</span><div><strong>Collect at</strong><?= e(PICKUP_LOCATION) ?></div></div>
    <p class="secure">Demo transaction &middot; no real payment was made</p>

    <div class="actions no-print">
      <button type="button" class="cat-btn" onclick="window.print()">Download PDF</button>
      <a class="cat-btn btn-ghost" href="dashboard.php">Back to Dashboard</a>
    </div>
  </div>
 </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
