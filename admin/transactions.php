<?php
/**
 * Transaction records (FR-AD-06, FR-AD-07): sales grouped daily / weekly / monthly with Chart.js,
 * plus the list of every order in the chosen dates (filter by status or member).
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';
require __DIR__ . '/includes/admin_stats.php';

$period = isset(PERIODS[$_GET['period'] ?? '']) ? $_GET['period'] : 'daily';
[$defFrom, $defTo] = default_range($period);
$from = admin_date($_GET['from'] ?? null, $defFrom);
$to   = admin_date($_GET['to'] ?? null, $defTo);
if ($from > $to) { [$from, $to] = [$to, $from]; }
// Keep the chart readable: max ~2 years of days.
if ((new DateTime($from))->diff(new DateTime($to))->days > 731) {
    $from = date('Y-m-d', strtotime($to . ' -731 days'));
}

$status   = in_array($_GET['status'] ?? '', ['paid', 'pending', 'cancelled'], true) ? $_GET['status'] : '';
$memberId = (int)($_GET['member'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 20;

$series = sales_by_period($pdo, $period, $from, $to);
$totals = sales_totals($pdo, $from, $to);

// ---------- Orders list ----------
$where  = 'o.order_date >= ? AND o.order_date < ? + INTERVAL 1 DAY';
$params = [$from, $to];
if ($status !== '')  { $where .= ' AND o.order_status = ?'; $params[] = $status; }
if ($memberId > 0)   { $where .= ' AND o.member_id = ?';   $params[] = $memberId; }

$st = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
$st->execute($params);
$orderCount = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($orderCount / $perPage));
$page  = min($page, $pages);

$st = $pdo->prepare(
    "SELECT o.order_id, o.order_number, o.order_date, o.total_amount, o.order_status,
            m.full_name, p.payment_method,
            (SELECT SUM(quantity) FROM order_item oi WHERE oi.order_id = o.order_id) AS qty
       FROM orders o
       JOIN member m ON m.member_id = o.member_id
       LEFT JOIN payment p ON p.order_id = o.order_id
      WHERE $where
      ORDER BY o.order_date DESC
      LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
);
$st->execute($params);
$orders = $st->fetchAll();

$memberName = '';
if ($memberId > 0) {
    $st = $pdo->prepare('SELECT full_name FROM member WHERE member_id = ?');
    $st->execute([$memberId]);
    $memberName = (string)$st->fetchColumn();
}

/** Link that keeps the current filters and changes some of them. */
function tx_url(array $change): string
{
    $keep = array_intersect_key($_GET, ['period' => 1, 'from' => 1, 'to' => 1, 'status' => 1, 'member' => 1]);
    return 'transactions.php?' . http_build_query(array_merge($keep, $change));
}

$pageTitle  = 'Transactions - LEAFORA Admin';
$heading    = 'Transaction Records';
$activePage = 'transactions';
$useCharts  = true;
require __DIR__ . '/includes/admin_header.php';
?>

<form class="filter-bar" method="get" action="transactions.php">
  <div>
    <span class="muted" style="display:block;font-size:.78rem;font-weight:600;margin-bottom:.25rem">Group by</span>
    <div class="seg" role="group" aria-label="Group by">
      <?php foreach (PERIODS as $key => $label): ?>
        <a href="transactions.php?<?= e(http_build_query(['period' => $key] + ($memberId ? ['member' => $memberId] : []))) ?>"
           class="<?= $period === $key ? 'on' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <input type="hidden" name="period" value="<?= e($period) ?>">
  <label>From <input type="date" name="from" value="<?= e($from) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label>Order status
    <select name="status">
      <option value="">All</option>
      <?php foreach (['paid' => 'Paid', 'pending' => 'Pending', 'cancelled' => 'Cancelled'] as $k => $v): ?>
        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <?php if ($memberId): ?><input type="hidden" name="member" value="<?= $memberId ?>"><?php endif; ?>
  <button type="submit" class="btn btn-primary btn-sm">Apply</button>
  <a class="btn btn-outline btn-sm" href="reports.php?<?= e(http_build_query(['from' => $from, 'to' => $to, 'period' => $period])) ?>">Make report</a>
</form>

<?php if ($memberId): ?>
  <div class="alert alert-success">Showing orders of <strong><?= e($memberName ?: 'member #' . $memberId) ?></strong> only.
    <a class="receipt-link" href="<?= e(tx_url(['member' => null, 'page' => null])) ?>">Show everyone</a></div>
<?php endif; ?>

<section class="kpi-grid" aria-label="Totals for the selected dates">
  <div class="kpi"><span class="kpi-label">Sales (paid)</span><div class="kpi-value"><?= rm($totals['sales']) ?></div>
    <span class="kpi-sub"><?= e(date('d M Y', strtotime($from))) ?> &ndash; <?= e(date('d M Y', strtotime($to))) ?></span></div>
  <div class="kpi"><span class="kpi-label">Paid orders</span><div class="kpi-value"><?= $totals['orders'] ?></div></div>
  <div class="kpi"><span class="kpi-label">Drinks sold</span><div class="kpi-value"><?= $totals['drinks'] ?></div></div>
  <div class="kpi"><span class="kpi-label">Average order</span><div class="kpi-value"><?= rm($totals['avg']) ?></div></div>
</section>

<div class="admin-grid">
  <section class="panel">
    <div class="panel-head"><h2><?= PERIODS[$period] ?> sales (RM)</h2><span class="muted">Paid orders, all members</span></div>
    <div class="chart-box">
      <canvas role="img" aria-label="<?= e(PERIODS[$period]) ?> sales chart"
              data-chart="<?= chart_attr('Sales', array_column($series, 'label'), array_column($series, 'sales'), true, count($series) > 20 ? 'line' : 'bar') ?>"></canvas>
    </div>
  </section>
  <section class="panel">
    <div class="panel-head"><h2><?= PERIODS[$period] ?> drinks sold</h2></div>
    <div class="chart-box">
      <canvas role="img" aria-label="<?= e(PERIODS[$period]) ?> drinks sold chart"
              data-chart="<?= chart_attr('Drinks', array_column($series, 'label'), array_column($series, 'drinks'), false, count($series) > 20 ? 'line' : 'bar') ?>"></canvas>
    </div>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2><?= PERIODS[$period] ?> summary table</h2></div>
  <div class="table-wrap" style="max-height:360px;overflow-y:auto">
    <table class="admin-table">
      <thead><tr><th><?= ['daily' => 'Day', 'weekly' => 'Week starting', 'monthly' => 'Month'][$period] ?></th>
        <th class="num">Orders</th><th class="num">Drinks</th><th class="num">Sales</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($series) as $r): ?>
        <tr><td><?= e($period === 'monthly' ? $r['label'] : date('D, d M Y', strtotime($r['key']))) ?></td>
            <td class="num"><?= $r['orders'] ?></td><td class="num"><?= $r['drinks'] ?></td><td class="num"><?= rm($r['sales']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td class="num"><?= $totals['orders'] ?></td><td class="num"><?= $totals['drinks'] ?></td><td class="num"><?= rm($totals['sales']) ?></td></tr></tfoot>
    </table>
  </div>
</section>

<section class="panel" id="orders">
  <div class="panel-head"><h2>Orders</h2><span class="muted"><?= $orderCount ?> order<?= $orderCount === 1 ? '' : 's' ?> in these dates</span></div>
  <?php if (!$orders): ?>
    <p class="empty">No orders in these dates.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Order no.</th><th>Date &amp; time</th><th>Member</th><th class="num">Drinks</th><th>Payment</th><th>Status</th><th class="num">Total</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><a class="receipt-link" href="order_view.php?id=<?= (int)$o['order_id'] ?>"><?= e($o['order_number']) ?></a></td>
          <td><?= e(date('d M Y, g:i A', strtotime($o['order_date']))) ?></td>
          <td><?= e($o['full_name']) ?></td>
          <td class="num"><?= (int)$o['qty'] ?></td>
          <td><?= e($o['payment_method'] ?? '-') ?></td>
          <td><span class="badge badge-<?= e($o['order_status']) ?>"><?= e(ucfirst($o['order_status'])) ?></span></td>
          <td class="num"><?= rm($o['total_amount']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="actions" style="margin-top:1rem" aria-label="Pages">
      <?php if ($page > 1): ?><a class="btn btn-outline btn-sm" href="<?= e(tx_url(['page' => $page - 1])) ?>#orders">&larr; Newer</a><?php endif; ?>
      <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a class="btn btn-outline btn-sm" href="<?= e(tx_url(['page' => $page + 1])) ?>#orders">Older &rarr;</a><?php endif; ?>
    </nav>
  <?php endif; ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
