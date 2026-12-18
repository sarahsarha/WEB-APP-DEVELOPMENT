<?php
$pageTitle = 'LEAFORA - Sip into Calmness';
include 'includes/header.php';
?>

<main>

  <!-- Hero banner -->
  <section class="hero">
    <div class="container hero-inner">
      <div class="hero-text animate-in">
        <span class="hero-tag">Premium tea-based beverages</span>
        <h1>Sip into<br>Calmness</h1>
        <p>
          Order LEAFORA's handcrafted tea online and collect it fresh
          at our outlet in The Summer Shopping Mall, Kota Samarahan.
        </p>
        <div class="hero-buttons">
          <a href="menu.php" class="btn btn-primary">Order Now</a>
          <a href="menu.php" class="btn btn-outline">Browse Menu</a>
        </div>
      </div>
      <div class="hero-cups animate-in">
        <img src="assets/images/hero-drinks.png" alt="Leafora Signature Drinks Trio" class="hero-drinks-img">
      </div>
    </div>
  </section>

<!-- Beverage series -->
<section class="section">
  <div class="container">
    <h2 class="section-title animate-in">Our Beverage Series</h2>
    <p class="section-subtitle animate-in">Choose a series to start browsing.</p>

    <div class="series-grid">
      <article class="series-card animate-in">
        <div class="series-icon">
          <img src="assets/images/series-signature.png" alt="Signature Milk Tea">
        </div>
        <h3>Signature Milk Tea</h3>
        <p>Explore the signature milk tea range.</p>
        <a href="menu.php?series=signature" class="btn btn-outline">View Series</a>
      </article>

      <article class="series-card animate-in">
        <div class="series-icon">
          <img src="assets/images/series-botanical.png" alt="Botanical Tea">
        </div>
        <h3>Botanical Tea</h3>
        <p>Explore the botanical tea range.</p>
        <a href="menu.php?series=botanical" class="btn btn-outline">View Series</a>
      </article>

      <article class="series-card animate-in">
        <div class="series-icon">
          <img src="assets/images/series-fruit.png" alt="Fresh Fruit Tea">
        </div>
        <h3>Fresh Fruit Tea</h3>
        <p>Explore the fresh fruit tea range.</p>
        <a href="menu.php?series=fruit" class="btn btn-outline">View Series</a>
      </article>

      <article class="series-card animate-in">
        <div class="series-icon">
          <img src="assets/images/series-special.png" alt="Special Creation" class="scale-up">
        </div>
        <h3>Special Creation</h3>
        <p>Explore the special creation range.</p>
        <a href="menu.php?series=special" class="btn btn-outline">View Series</a>
      </article>
    </div>
  </div>
</section>

  <!-- How it works -->
  <section class="section">
    <div class="container">
      <h2 class="section-title animate-in">How It Works</h2>

      <div class="steps-grid">
        <div class="step-card animate-in">
          <span class="step-number">1</span>
          <div>
            <h3>Browse &amp; Customise</h3>
            <p>Pick a drink, cup size, sugar and ice level.</p>
          </div>
        </div>

        <div class="step-card animate-in">
          <span class="step-number">2</span>
          <div>
            <h3>Register &amp; Pay</h3>
            <p>Sign in as a member and check out with simulated payment.</p>
          </div>
        </div>

        <div class="step-card animate-in">
          <span class="step-number">3</span>
          <div>
            <h3>Collect Your Order</h3>
            <p>Receive an email and pick up at the outlet.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>

<?php include 'includes/footer.php'; ?>