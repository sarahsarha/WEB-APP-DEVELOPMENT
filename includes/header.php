<?php
// Start the session if not already started (shared with Member 2)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// $base is the path to the root folder. Pages in other folders
// (e.g. admin/) set $base = '../'; before including this header.
$base = $base ?? '';

// Each page can set its own title
$pageTitle = $pageTitle ?? 'LEAFORA - Sip into Calmness';

// Number of items in the cart (to be connected with Member 3)
$cartCount = 0;

// Check whether the user is logged in (to be connected with Member 2)
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
</head>
<body>

<header class="site-header">
  <nav class="navbar">
    <a href="<?php echo $base; ?>index.php" class="logo">
      <img src="<?php echo $base; ?>assets/images/logo.png" alt="LEAFORA Logo" class="logo-img">
    </a>

    <button class="nav-toggle" id="navToggle" aria-label="Toggle menu">&#9776;</button>

    <ul class="nav-links" id="navLinks">
      <li><a href="<?php echo $base; ?>index.php">Home</a></li>
      <li><a href="<?php echo $base; ?>menu.php">Menu</a></li>
      <li class="cart-link">
        <a href="<?php echo $base; ?>cart.php">Cart</a>
        <span class="cart-badge" id="cartBadge"><?php echo $cartCount; ?></span>
      </li>
      <?php if ($isLoggedIn): ?>
        <li><a href="<?php echo $base; ?>dashboard.php">Dashboard</a></li>
        <li><a href="<?php echo $base; ?>logout.php" class="btn btn-primary">Logout</a></li>
      <?php else: ?>
        <li><a href="<?php echo $base; ?>login.php">Login</a></li>
        <li><a href="<?php echo $base; ?>register.php" class="btn btn-primary">Register</a></li>
      <?php endif; ?>
    </ul>
  </nav>
</header>