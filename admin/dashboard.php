<?php
/**
 * Admin Dashboard (Member 5) - the first page after an administrator logs in.
 * Most important numbers first (today vs yesterday, this month), then the trend chart,
 * then the details (best sellers, latest orders). All data is live from the database.
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';
require __DIR__ . '/includes/admin_stats.php';

$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$monthFrom = date('Y-m-01');
$last30    = date('Y-m-d', strtotime('-29 days'));

$tToday = sales_totals($pdo, $today, $today);
$tYest  = sales_totals($pdo, $yesterday, $yesterday);
$tMonth = sales_totals($pdo, $monthFrom, $today);

$memberCount = (int)$pdo->query('SELECT COUNT(*) FROM member')->fetchColumn();
$newMembers  = (int)$pdo->query('SELECT COUNT(*) FROM member WHERE created_at >= CURDATE() - INTERVAL 6 DAY')->fetchColumn();
$bev = $pdo->query("SELECT COUNT(*) AS total, SUM(availability_status = 'available') AS on_menu FROM beverage")->fetch();

$trend   = sales_by_period($pdo, 'daily', $last30, $today);
$top     = top_beverages($pdo, $last30, $today, 5);
$byCat   = sales_by_category($pdo, $last30, $today);

$recent = $pdo->query(
    "SELECT o.order_id, o.order_number, o.order_date, o.total_amount, o.order_status, m.full_name
       FROM orders o JOIN member m ON m.member_id = o.member_id
      ORDER BY o.order_date DESC LIMIT 6"
)->fetchAll();

/** "+12% vs yesterday" helper. */
function change_text(float $now, float $before): string
{
    if ($before <= 0) {
        return $now > 0 ? '<span class="up">New</span> vs yesterday' : 'No sales yesterday';
    }
    $pct = ($now - $before) / $before * 100;
    $cls = $pct >= 0 ? 'up' : 'down';
    $arrow = $pct >= 0 ? '&#9650;' : '&#9660;';
    return '<span class="' . $cls . '">' . $arrow . ' ' . number_format(abs($pct), 0) . '%</span> vs yesterday';
}

$pageTitle  = 'Dashboard - LEAFORA Admin';
$heading    = 'Dashboard';
$activePage = 'dashboard';
$useCharts  = true;
require __DIR__ . '/includes/admin_header.php';
?>

<p class="muted" style="margin-bottom:1rem">Overview for <?= e(date('l, d F Y')) ?>. Sales count paid orders only.</p>

<section class="kpi-grid" aria-label="Key figures">
  <div class="kpi">
    <span class="kpi-label">Sales today</span>
    <div class="kpi-value"><?= rm($tToday['sales']) ?></div>
    <span class="kpi-sub"><?= change_text($tToday['sales'], $tYest['sales']) ?></span>
  </div>
  <div class="kpi">
    <span class="kpi-label">Orders today</span>
    <div class="kpi-value"><?= $tToday['orders'] ?></div>
    <span class="kpi-sub"><?= $tToday['drinks'] ?> drinks</span>
  </div>
  <div class="kpi">
    <span class="kpi-label">Sales this month</span>
    <div class="kpi-value"><?= rm($tMonth['sales']) ?></div>
    <span class="kpi-sub"><?= $tMonth['orders'] ?> orders &middot; avg <?= rm($tMonth['avg']) ?></span>
  </div>
  <div class="kpi">
    <span class="kpi-label">Registered members</span>
    <div class="kpi-value"><?= $memberCount ?></div>
    <span class="kpi-sub"><?= $newMembers ?> new in last 7 days</span>
  </div>
  <div class="kpi">
    <span class="kpi-label">Beverages on menu</span>
    <div class="kpi-value"><?= (int)$bev['on_menu'] ?> / <?= (int)$bev['total'] ?></div>
    <span class="kpi-sub">available / total</span>
  </div>
</section>

<div class="admin-grid">
  <section class="panel">
    <div class="panel-head">
      <h2>Daily sales, last 30 days</h2>
      <a href="transactions.php" class="muted">More periods &rarr;</a>
    </div>
    <div class="chart-box">
      <canvas aria-label="Bar chart of daily sales for the last 30 days" role="img"
              data-chart="<?= chart_attr('Sales', array_column($trend, 'label'), array_column($trend, 'sales')) ?>"></canvas>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Best sellers (30 days)</h2></div>
    <?php if (!$top): ?>
      <p class="empty">No sales yet.</p>
    <?php else: ?>
      <table class="admin-table">
        <thead><tr><th>Beverage</th><th class="num">Cups</th><th class="num">Sales</th></tr></thead>
        <tbody>
        <?php foreach ($top as $t): ?>
          <tr>
            <td><?= e($t['beverage_name']) ?><br><span class="muted"><?= e($t['category_name']) ?></span></td>
            <td class="num"><?= (int)$t['qty'] ?></td>
            <td class="num"><?= rm($t['sales']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</div>

<div class="admin-grid even">
  <section class="panel">
    <div class="panel-head"><h2>Sales by series (30 days)</h2></div>
    <div class="chart-box short">
      <canvas aria-label="Bar chart of sales by beverage series" role="img"
              data-chart="<?= chart_attr('Sales', array_column($byCat, 'category_name'), array_map('floatval', array_column($byCat, 'sales')), true, 'bar', true) ?>"></canvas>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2>Latest orders</h2>
      <a href="transactions.php#orders" class="muted">All orders &rarr;</a>
    </div>
    <?php if (!$recent): ?>
      <p class="empty">No orders yet.</p>
    <?php else: ?>
      <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Order</th><th>Member</th><th>Time</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $o): ?>
          <tr>
            <td><a class="receipt-link" href="order_view.php?id=<?= (int)$o['order_id'] ?>"><?= e($o['order_number']) ?></a></td>
            <td><?= e($o['full_name']) ?></td>
            <td><?= e(date('d M, g:i A', strtotime($o['order_date']))) ?></td>
            <td class="num"><?= rm($o['total_amount']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
