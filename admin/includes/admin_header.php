<?php
/**
 * Admin layout (top). Set $pageTitle and $activePage before including.
 * Uses Member 1's style.css for the font/colours, plus admin.css for the admin layout.
 */
$pageTitle  = $pageTitle ?? 'Admin - LEAFORA';
$activePage = $activePage ?? '';
$navItems = [
    'dashboard'    => ['dashboard.php',    'Dashboard'],
    'transactions' => ['transactions.php', 'Transactions'],
    'reports'      => ['reports.php',      'Reports'],
    'beverages'    => ['beverages.php',    'Beverages'],
    'categories'   => ['categories.php',   'Categories'],
    'members'      => ['members.php',      'Members'],
];
$flash = admin_take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-body">

<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <a href="dashboard.php" class="admin-brand">
      <img src="../assets/images/logo.png" alt="LEAFORA">
      <span>Admin</span>
    </a>
    <nav aria-label="Admin">
      <ul>
        <?php foreach ($navItems as $key => [$href, $label]): ?>
          <li><a href="<?= $href ?>" class="<?= $key === $activePage ? 'active' : '' ?>"
                 <?= $key === $activePage ? 'aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="admin-sidebar-foot">
      <a href="../index.php" target="_blank" rel="noopener">View shop &#8599;</a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button type="button" class="admin-menu-btn" id="adminMenuBtn" aria-label="Open menu" aria-controls="adminSidebar">&#9776;</button>
      <h1 class="admin-title"><?= e($heading ?? $pageTitle) ?></h1>
      <div class="admin-user">
        <span>Signed in as <strong><?= e($ADMIN['username']) ?></strong></span>
        <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
      </div>
    </header>

    <main class="admin-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash[0] === 'success' ? 'success' : 'error' ?>" role="status"><?= e($flash[1]) ?></div>
      <?php endif; ?>
