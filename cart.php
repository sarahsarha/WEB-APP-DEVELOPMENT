<?php
$pageTitle = 'Shopping Cart - LEAFORA';
$extraCss  = ['assets/css/catalogue.css'];
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';

// Public users are sent to registration; members go on to Member 4's checkout page.
$checkoutUrl = is_member() ? 'checkout.php' : 'register.php?next=checkout';
?>
<main class="cat">
<h1>Shopping Cart</h1>
<p id="cart-status" class="status" role="status"></p>

<section id="cart-list" class="cart-list" aria-live="polite"></section>

<section id="cart-summary" class="cart-summary" hidden>
  <div class="cart-total"><span>Total</span><strong id="cart-total">RM 0.00</strong></div>
  <a id="checkout-btn" class="cat-btn cat-btn-wide" href="<?= e($checkoutUrl) ?>">Checkout</a>
  <?php if (!is_member()): ?>
    <p class="note">You need an account to check out. We will keep your cart when you register and log in.</p>
  <?php endif; ?>
</section>

<div id="toast" class="toast" role="status"></div>
</main>

<script src="assets/js/cart-api.js"></script>
<script src="assets/js/cart.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
