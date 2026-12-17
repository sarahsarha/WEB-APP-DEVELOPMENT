<?php
$pageTitle = 'Menu - LEAFORA';
include 'includes/header.php';

// Sample data only. Member 3 will replace this array with data from the database.
$seriesTabs = [
    'signature' => 'Signature Milk Tea Series',
    'botanical' => 'Botanical Tea Series',
    'fruit'     => 'Fresh Fruit Tea Series',
    'special'   => 'Special Creation Series',
];

$drinks = [
    ['id' => 1, 'name' => 'Classic Milk Tea',     'desc' => 'Rich black tea with creamy milk.',  'price' => 8.90,  'series' => 'signature', 'icon' => '&#129483;', 'available' => true],
    ['id' => 2, 'name' => 'Brown Sugar Milk Tea', 'desc' => 'Roasted brown sugar and fresh milk.', 'price' => 9.90,  'series' => 'signature', 'icon' => '&#129483;', 'available' => true],
    ['id' => 3, 'name' => 'Jasmine Green Tea',    'desc' => 'Light, floral and refreshing.',     'price' => 7.50,  'series' => 'botanical', 'icon' => '&#127861;', 'available' => true],
    ['id' => 4, 'name' => 'Osmanthus Oolong',     'desc' => 'Fragrant oolong with osmanthus.',   'price' => 8.50,  'series' => 'botanical', 'icon' => '&#127861;', 'available' => true],
    ['id' => 5, 'name' => 'Peach Fruit Tea',      'desc' => 'Fresh peach with green tea.',       'price' => 10.50, 'series' => 'fruit',     'icon' => '&#127825;', 'available' => true],
    ['id' => 6, 'name' => 'Passionfruit Tea',     'desc' => 'Tangy passionfruit and tea.',       'price' => 10.50, 'series' => 'fruit',     'icon' => '&#127825;', 'available' => true],
    ['id' => 7, 'name' => 'Lemon Honey Tea',      'desc' => 'Zesty lemon with honey.',           'price' => 9.50,  'series' => 'fruit',     'icon' => '&#127825;', 'available' => true],
    ['id' => 8, 'name' => 'Hari Raya Special',    'desc' => 'Seasonal special creation.',        'price' => 11.90, 'series' => 'special',   'icon' => '&#10024;',  'available' => false],
];
?>
<link rel="stylesheet" href="assets/css/menu.css">

<main>
  <div class="container">

    <div class="page-header animate-in">
      <h1>Our Menu</h1>
    </div>

    <div class="menu-toolbar animate-in">
      <div class="tabs">
        <button type="button" class="tab-btn active" data-series="all">All</button>
        <?php foreach ($seriesTabs as $key => $label): ?>
          <button type="button" class="tab-btn" data-series="<?php echo htmlspecialchars($key); ?>">
            <?php echo htmlspecialchars($label); ?>
          </button>
        <?php endforeach; ?>
      </div>

      <input type="search" id="searchBox" class="search-box"
             placeholder="Search beverages by name..." aria-label="Search beverages">
    </div>

    <div class="drink-grid" id="drinkGrid">
      <?php foreach ($drinks as $d): ?>
        <?php include 'includes/drink_card.php'; ?>
      <?php endforeach; ?>
    </div>

    <p class="empty-message" id="emptyMessage" hidden>No beverages found. Try another search.</p>

  </div>

  <!-- Customisation popup -->
  <div class="modal" id="customiseModal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <button type="button" class="modal-close" id="modalClose" aria-label="Close">&times;</button>

      <div class="modal-header">
        <span class="modal-icon" id="modalIcon"></span>
        <div>
          <h2 id="modalTitle"></h2>
          <p id="modalDesc"></p>
        </div>
      </div>

      <h4>Cup Size</h4>
      <div class="option-group" id="sizeGroup">
        <button type="button" class="option-btn" data-extra="0" data-default="true">Regular<small>Standard price</small></button>
        <button type="button" class="option-btn" data-extra="1.50">Large<small>+ RM 1.50</small></button>
      </div>

      <h4>Sugar Level</h4>
      <div class="option-group" id="sugarGroup">
        <button type="button" class="option-btn">0%</button>
        <button type="button" class="option-btn">25%</button>
        <button type="button" class="option-btn" data-default="true">50%</button>
        <button type="button" class="option-btn">75%</button>
        <button type="button" class="option-btn">100%</button>
      </div>

      <h4>Ice Level</h4>
      <div class="option-group" id="iceGroup">
        <button type="button" class="option-btn">No Ice</button>
        <button type="button" class="option-btn" data-default="true">Less Ice</button>
        <button type="button" class="option-btn">Normal Ice</button>
      </div>

      <div class="modal-footer">
        <div class="qty-control">
          <button type="button" id="qtyMinus" aria-label="Decrease quantity">&minus;</button>
          <span id="qtyValue">1</span>
          <button type="button" id="qtyPlus" aria-label="Increase quantity">+</button>
        </div>
        <div class="modal-price">
          <small>Price</small>
          <strong id="modalPrice">RM 0.00</strong>
        </div>
        <button type="button" class="btn btn-primary" id="addToCartBtn">Add to Cart</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"></div>
</main>

<script src="assets/js/menu.js"></script>

<?php include 'includes/footer.php'; ?>