<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config.php';

$memberId = (int) $_SESSION['user_id'];
$profileErrors = [];
$profileSuccess = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $newName = trim($_POST['full_name'] ?? '');
    $newPhone = trim($_POST['phone_number'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($newName === '' || !preg_match('/^[A-Za-z ]+$/', $newName)) {
        $profileErrors['full_name'] = 'Full name may contain letters and spaces only.';
    }
    if ($newPhone === '' || !preg_match('/^[0-9+\- ]{7,15}$/', $newPhone)) {
        $profileErrors['phone_number'] = 'Please enter a valid phone number.';
    }
    if ($newPassword !== '') {
        $passwordPattern = '/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])[^\s]{6,8}$/';
        if (!preg_match($passwordPattern, $newPassword)) {
            $profileErrors['new_password'] = 'Password must be 6 to 8 characters with 1 uppercase letter, 1 number, 1 special character and no spaces.';
        }
    }

    if (empty($profileErrors)) {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'UPDATE Member SET full_name = ?, phone_number = ?, password_hash = ? WHERE member_id = ?'
            );
            $stmt->execute([$newName, $newPhone, $hash, $memberId]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE Member SET full_name = ?, phone_number = ? WHERE member_id = ?'
            );
            $stmt->execute([$newName, $newPhone, $memberId]);
        }
        $_SESSION['user_name'] = $newName;
        $profileSuccess = 'Profile updated successfully.';
    }
}

// Fetch current member info
$stmt = $pdo->prepare('SELECT full_name, email, phone_number FROM Member WHERE member_id = ?');
$stmt->execute([$memberId]);
$member = $stmt->fetch();

if (!$member) {
    header('Location: logout.php');
    exit;
}

// Fetch summary stats
$stmt = $pdo->prepare(
    'SELECT COUNT(DISTINCT o.order_id) AS total_orders,
            COALESCE(SUM(oi.quantity), 0) AS drinks_ordered,
            COALESCE(SUM(DISTINCT o.total_amount), 0) AS total_spent
     FROM orders o
     LEFT JOIN order_item oi ON o.order_id = oi.order_id
     WHERE o.member_id = ?'
);
$stmt->execute([$memberId]);
$stats = $stmt->fetch();

// Fetch transaction history with item-level price and subtotal (FR-RM-10)
$stmt = $pdo->prepare(
    'SELECT o.order_id, o.order_number, o.order_date, o.total_amount, o.order_status,
            b.beverage_name, oi.quantity, oi.unit_price, oi.subtotal
     FROM orders o
     LEFT JOIN order_item oi ON o.order_id = oi.order_id
     LEFT JOIN beverage b ON oi.beverage_id = b.beverage_id
     WHERE o.member_id = ?
     ORDER BY o.order_date DESC, oi.order_item_id ASC'
);
$stmt->execute([$memberId]);
$rows = $stmt->fetchAll();

$orders = [];
foreach ($rows as $row) {
    $oid = (int) $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'order_id'     => $oid,
            'order_number' => $row['order_number'],
            'order_date'   => $row['order_date'],
            'total_amount' => $row['total_amount'],
            'order_status' => $row['order_status'],
            'items'        => [],
        ];
    }
    if ($row['beverage_name'] !== null) {
        $orders[$oid]['items'][] = [
            'name'       => $row['beverage_name'],
            'quantity'   => (int) $row['quantity'],
            'unit_price' => (float) $row['unit_price'],
            'subtotal'   => (float) $row['subtotal'],
        ];
    }
}

$pageTitle = 'My Dashboard - LEAFORA';
include 'includes/header.php';
?>

<main class="section">
  <div class="container">
    <div class="dashboard-header animate-in">
      <div>
        <h1>My Dashboard</h1>
        <p class="section-subtitle">Manage your profile and view your orders.</p>
      </div>
      <a href="menu.php" class="btn btn-primary">Order Again</a>
    </div>

    <div class="stats-grid animate-in">
      <div class="stat-card">
        <span class="stat-label">Total Orders</span>
        <strong class="stat-value"><?php echo (int) $stats['total_orders']; ?></strong>
      </div>
      <div class="stat-card">
        <span class="stat-label">Drinks Ordered</span>
        <strong class="stat-value"><?php echo (int) $stats['drinks_ordered']; ?></strong>
      </div>
      <div class="stat-card">
        <span class="stat-label">Total Spent</span>
        <strong class="stat-value">RM <?php echo number_format((float) $stats['total_spent'], 2); ?></strong>
      </div>
    </div>

    <div class="dashboard-grid">
      <!-- Edit Profile -->
      <section class="panel animate-in">
        <h2>Edit Profile</h2>
        <?php if ($profileSuccess !== ''): ?>
          <div class="alert alert-success"><?php echo htmlspecialchars($profileSuccess, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="POST" action="dashboard.php" novalidate>
          <input type="hidden" name="update_profile" value="1">

          <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name"
                   value="<?php echo htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
            <?php if (isset($profileErrors['full_name'])): ?>
              <small class="form-error"><?php echo htmlspecialchars($profileErrors['full_name'], ENT_QUOTES, 'UTF-8'); ?></small>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="phone_number">Phone Number</label>
            <input type="tel" id="phone_number" name="phone_number"
                   value="<?php echo htmlspecialchars($member['phone_number'], ENT_QUOTES, 'UTF-8'); ?>" required>
            <?php if (isset($profileErrors['phone_number'])): ?>
              <small class="form-error"><?php echo htmlspecialchars($profileErrors['phone_number'], ENT_QUOTES, 'UTF-8'); ?></small>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="email">Email Address (cannot be changed)</label>
            <input type="email" id="email" value="<?php echo htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
          </div>

          <div class="form-group">
            <label for="new_password">New Password (leave blank to keep current)</label>
            <div class="password-wrap">
              <input type="password" id="new_password" name="new_password" placeholder="6–8 characters">
              <button type="button" class="toggle-password" aria-label="Show password" data-target="new_password">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </button>
            </div>
            <?php if (isset($profileErrors['new_password'])): ?>
              <small class="form-error"><?php echo htmlspecialchars($profileErrors['new_password'], ENT_QUOTES, 'UTF-8'); ?></small>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-primary btn-full">Save Changes</button>
        </form>
      </section>

      <!-- Transaction History -->
      <section class="panel animate-in">
        <h2>Transaction History</h2>
        <?php if (empty($orders)): ?>
          <p class="section-subtitle">You haven't placed any orders yet.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="history-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Time</th>
                  <th>Items</th>
                  <th>Qty</th>
                  <th>Price</th>
                  <th>Sub-total</th>
                  <th>Total</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $order): ?>
                  <tr>
                    <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                    <td><?php echo date('g:i A', strtotime($order['order_date'])); ?></td>
                    <td>
                      <?php if (empty($order['items'])): ?>
                        -
                      <?php else: ?>
                        <?php echo implode('<br>', array_map(fn($i) => htmlspecialchars($i['name'], ENT_QUOTES, 'UTF-8'), $order['items'])); ?>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (empty($order['items'])): ?>
                        0
                      <?php else: ?>
                        <?php echo implode('<br>', array_map(fn($i) => (string) $i['quantity'], $order['items'])); ?>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (empty($order['items'])): ?>
                        -
                      <?php else: ?>
                        <?php echo implode('<br>', array_map(fn($i) => 'RM ' . number_format($i['unit_price'], 2), $order['items'])); ?>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (empty($order['items'])): ?>
                        -
                      <?php else: ?>
                        <?php echo implode('<br>', array_map(fn($i) => 'RM ' . number_format($i['subtotal'], 2), $order['items'])); ?>
                      <?php endif; ?>
                    </td>
                    <td>RM <?php echo number_format((float) $order['total_amount'], 2); ?></td>
                    <td>
                      <a href="receipt.php?order_id=<?php echo (int) $order['order_id']; ?>" class="receipt-link">Receipt</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>

<?php include 'includes/footer.php'; ?>