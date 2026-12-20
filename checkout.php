<?php
// Checkout page (SRS Figure 10). Members only. Cart.php's Checkout button points here.
$pageTitle = 'Checkout - LEAFORA';
$extraCss  = ['assets/css/catalogue.css', 'assets/css/checkout.css'];
require __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/order_functions.php';

if (!is_member()) { header('Location: register.php?next=checkout'); exit; }   // public users -> register (FR-PU-08)
$memberId = require_member();

$lines = get_cart_lines($pdo, $memberId);
if (!$lines) { header('Location: cart.php'); exit; }

$flash   = take_flash();
$total   = array_sum(array_column($lines, 'subtotal'));
$blocked = array_filter($lines, fn($l) => $l['availability_status'] !== 'available');
require __DIR__ . '/includes/header.php';
?>
<main class="cat checkout">
  <h1>Checkout</h1>
  <p class="lead">Review your order and complete your demo payment.</p>

  <ol class="steps" aria-label="Checkout progress">
    <li class="done"><span class="dot">&#10003;</span> Cart</li>
    <li class="now"><span class="dot">2</span> Order &amp; Payment</li>
    <li><span class="dot">3</span> Receipt</li>
  </ol>

  <?php if ($flash): ?><p class="msg <?= e($flash[0]) ?>" role="alert"><?= e($flash[1]) ?></p><?php endif; ?>

  <div class="layout">
    <section class="card" aria-labelledby="sum-h">
      <h2 id="sum-h">Order Summary</h2>
      <ul class="items">
      <?php foreach ($lines as $l): ?>
        <li class="item">
          <div>
            <p class="item-name"><?= e($l['beverage_name']) ?></p>
            <p class="chips">
              <span class="chip"><?= e($l['size_name']) ?></span>
              <span class="chip"><?= e($l['sugar_level']) ?> sugar</span>
              <span class="chip"><?= e($l['ice_level']) ?></span>
            </p>
          </div>
          <span class="qty">&times; <?= (int)$l['quantity'] ?></span>
          <span class="price money"><?= money($l['subtotal']) ?></span>
          <?php if ($l['availability_status'] !== 'available'): ?>
            <p class="unavail">This drink is unavailable. Please remove it from your cart.</p>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
      <div class="total-row"><span>Total</span><strong class="money"><?= money($total) ?></strong></div>
    </section>

    <form method="post" action="process_payment.php" class="card" autocomplete="off" aria-labelledby="pay-h">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <h2 id="pay-h">Payment</h2>

      <label class="field" for="note">Order note <span class="field-hint">(optional)</span></label>
      <p style="margin:0 0 1.25rem"><input type="text" id="note" name="order_notes" maxlength="<?= MAX_NOTE_LENGTH ?>" placeholder="e.g. less ice, or no ice"></p>

      <p class="demo"><span aria-hidden="true">&#9432;</span> <span>Demo mode: no real payment will be charged. Please do not enter real card details.</span></p>

      <?php $payHints = ['Online Banking (Demo)' => 'Pay with your bank account', 'Credit / Debit Card (Demo)' => 'Visa or Mastercard', 'DuitNow QR (Demo)' => 'Scan with your banking app']; ?>
      <fieldset class="pay-options">
        <legend class="sr-only">Payment method</legend>
        <?php foreach (PAYMENT_METHODS as $i => $m): ?>
          <label class="pay-option">
            <input type="radio" name="payment_method" value="<?= e($m) ?>" <?= $i === 0 ? 'checked' : '' ?>>
            <span><span class="pay-name"><?= e($m) ?></span><span class="pay-sub"><?= e($payHints[$m] ?? '') ?></span></span>
          </label>
        <?php endforeach; ?>
      </fieldset>

      <div class="pickup"><span aria-hidden="true">&#128205;</span><div><strong>Pick-up location</strong><?= e(PICKUP_LOCATION) ?></div></div>

      <button type="submit" class="cat-btn cat-btn-wide" <?= $blocked ? 'disabled' : '' ?>>Pay Now &middot; <?= money($total) ?></button>
      <p class="secure">Simulated payment &middot; your cart is only cleared after a successful payment</p>
    </form>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
