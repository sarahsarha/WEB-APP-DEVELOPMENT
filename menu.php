<?php
$pageTitle = 'Our Menu - LEAFORA';
$extraCss  = ['assets/css/catalogue.css'];
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';
?>
<main class="cat">
<div class="menu-head">
  <h1>Our Menu</h1>
  <label class="search">
    <span class="sr-only">Search beverages by name</span>
    <input type="search" id="search" maxlength="50" placeholder="Search beverages by name..." autocomplete="off">
  </label>
</div>

<div id="category-tabs" class="tabs" role="tablist" aria-label="Beverage series"></div>

<p id="menu-status" class="status" role="status"></p>
<noscript><p class="status">Please turn on JavaScript to browse the menu.</p></noscript>
<section id="menu-grid" class="grid" aria-live="polite"></section>

<!-- Customisation panel (SRS Figure 8) -->
<dialog id="customise" aria-labelledby="c-name">
  <form method="dialog" class="c-close"><button aria-label="Close">&times;</button></form>
  <div class="c-body">
    <img id="c-img" alt="">
    <div>
      <h2 id="c-name"></h2>
      <p id="c-series" class="muted"></p>
      <span class="badge-ok">Available</span>
    </div>
  </div>

  <fieldset><legend>Cup Size</legend><div id="c-sizes" class="choices sizes"></div></fieldset>
  <fieldset><legend>Sugar Level</legend><div id="c-sugar" class="choices"></div></fieldset>
  <fieldset><legend>Ice Level</legend><div id="c-ice" class="choices"></div></fieldset>

  <div class="c-footer">
    <div class="stepper" aria-label="Quantity">
      <button type="button" id="c-minus" aria-label="Decrease quantity">&minus;</button>
      <output id="c-qty">1</output>
      <button type="button" id="c-plus" aria-label="Increase quantity">+</button>
    </div>
    <div class="c-price"><span class="muted">Price</span><strong id="c-total"></strong></div>
    <button type="button" id="c-add" class="cat-btn">Add to Cart</button>
  </div>
  <p id="c-error" class="error" role="alert"></p>
</dialog>

<div id="toast" class="toast" role="status"></div>
</main>

<script src="assets/js/cart-api.js"></script>
<script src="assets/js/menu.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>