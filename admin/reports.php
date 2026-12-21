<?php
/**
 * Transaction report for a chosen period (FR-AD-08).
 *  - On screen
 *  - PDF: "Print / Save as PDF" button uses the browser's print to PDF (print layout in admin.css)
 *  - CSV: reports.php?export=csv&from=...&to=...  (opens in Excel)
 * Only PAID orders are counted.
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';
require __DIR__ . '/includes/admin_stats.php';

// Quick ranges
$presets = [
    'today'      => ['Today',      date('Y-m-d'), date('Y-m-d')],
    'this_week'  => ['This week',  date('Y-m-d', strtotime('monday this week')), date('Y-m-d')],
    'this_month' => ['This month', date('Y-m-01'), date('Y-m-d')],
    'last_month' => ['Last month', date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
    'last_30'    => ['Last 30 days', date('Y-m-d', strtotime('-29 days')), date('Y-m-d')],
];
$preset = $_GET['preset'] ?? '';
if (isset($presets[$preset])) {
    [, $from, $to] = $presets[$preset];
} else {
    $from = admin_date($_GET['from'] ?? null, date('Y-m-01'));
    $to   = admin_date($_GET['to'] ?? null, date('Y-m-d'));
}
if ($from > $to) { [$from, $to] = [$to, $from]; }
$days = (new DateTime($from))->diff(new DateTime($to))->days + 1;
if ($days > 731) { $from = date('Y-m-d', strtotime($to . ' -730 days')); $days = 731; }

// Group the chart sensibly for the length of the range (or as asked).
$period = isset(PERIODS[$_GET['period'] ?? '']) ? $_GET['period'] : ($days <= 31 ? 'daily' : ($days <= 120 ? 'weekly' : 'monthly'));

$totals    = sales_totals($pdo, $from, $to);
$series    = sales_by_period($pdo, $period, $from, $to);
$bevs      = top_beverages($pdo, $from, $to, 100);
$byCat     = sales_by_category($pdo, $from, $to);
$byPayment = sales_by_payment($pdo, $from, $to);

$st = $pdo->prepare(
    "SELECT o.order_number, o.order_date, m.full_name, p.payment_method, o.total_amount,
            (SELECT SUM(quantity) FROM order_item oi WHERE oi.order_id = o.order_id) AS qty
       FROM orders o JOIN member m ON m.member_id = o.member_id
       LEFT JOIN payment p ON p.order_id = o.order_id
      WHERE o.order_status = 'paid' AND o.order_date >= ? AND o.order_date < ? + INTERVAL 1 DAY
      ORDER BY o.order_date"
);
$st->execute([$from, $to]);
$orders = $st->fetchAll();

// ---------- CSV download ----------
if (($_GET['export'] ?? '') === 'csv') {
    $name = 'leafora-report-' . $from . '-to-' . $to . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                    // so Excel reads UTF-8 correctly
    // Stop Excel from running formulas typed into names/notes (CSV injection).
    $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    $row  = fn(array $r) => fputcsv($out, array_map($safe, $r));

    $row(['LEAFORA Transaction Report']);
    $row(['Period', $from . ' to ' . $to]);
    $row(['Generated', date('Y-m-d H:i')]);
    $row([]);
    $row(['Total sales (RM)', number_format($totals['sales'], 2, '.', '')]);
    $row(['Paid orders', $totals['orders']]);
    $row(['Drinks sold', $totals['drinks']]);
    $row(['Average order (RM)', number_format($totals['avg'], 2, '.', '')]);
    $row([]);
    $row([PERIODS[$period] . ' summary']);
    $row(['Period start', 'Orders', 'Drinks', 'Sales (RM)']);
    foreach ($series as $r) { $row([$r['key'], $r['orders'], $r['drinks'], number_format($r['sales'], 2, '.', '')]); }
    $row([]);
    $row(['Sales by beverage']);
    $row(['Beverage', 'Series', 'Cups', 'Sales (RM)']);
    foreach ($bevs as $b) { $row([$b['beverage_name'], $b['category_name'], $b['qty'], $b['sales']]); }
    $row([]);
    $row(['Orders']);
    $row(['Order no.', 'Date', 'Member', 'Drinks', 'Payment', 'Total (RM)']);
    foreach ($orders as $o) { $row([$o['order_number'], $o['order_date'], $o['full_name'], $o['qty'], $o['payment_method'], $o['total_amount']]); }
    fclose($out);
    exit;
}

$rangeText  = date('d M Y', strtotime($from)) . ($from !== $to ? ' to ' . date('d M Y', strtotime($to)) : '');
$pageTitle  = 'Report ' . $rangeText . ' - LEAFORA Admin';
$heading    = 'Transaction Report';
$activePage = 'reports';
$useCharts  = true;
require __DIR__ . '/includes/admin_header.php';
?>

<form class="filter-bar" method="get" action="reports.php">
  <label>From <input type="date" name="from" value="<?= e($from) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label>Chart by
    <select name="period">
      <?php foreach (PERIODS as $k => $v): ?><option value="<?= $k ?>" <?= $period === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select>
  </label>
  <button class="btn btn-primary btn-sm" type="submit">Show report</button>
  <div class="actions">
    <?php foreach ($presets as $k => [$label]): ?>
      <a class="btn btn-outline btn-sm" href="reports.php?preset=<?= $k ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
</form>

<div class="actions no-print" style="margin-bottom:1rem">
  <button type="button" class="btn btn-primary btn-sm" data-print>Print / Save as PDF</button>
  <a class="btn btn-outline btn-sm" href="reports.php?<?= e(http_build_query(['from' => $from, 'to' => $to, 'period' => $period, 'export' => 'csv'])) ?>">Download CSV (Excel)</a>
  <span class="muted">Tip: in the print window choose "Save as PDF" as the printer.</span>
</div>

<div class="report-head">
  <h1>LEAFORA &middot; Transaction Report</h1>
</div>
<p class="report-meta">Period: <strong><?= e($rangeText) ?></strong> (<?= $days ?> day<?= $days === 1 ? '' : 's' ?>) &middot;
  Paid orders only &middot; Generated <?= e(date('d M Y, g:i A')) ?> by <?= e($ADMIN['username']) ?></p>

<section class="kpi-grid">
  <div class="kpi"><span class="kpi-label">Total sales</span><div class="kpi-value"><?= rm($totals['sales']) ?></div></div>
  <div class="kpi"><span class="kpi-label">Paid orders</span><div class="kpi-value"><?= $totals['orders'] ?></div></div>
  <div class="kpi"><span class="kpi-label">Drinks sold</span><div class="kpi-value"><?= $totals['drinks'] ?></div></div>
  <div class="kpi"><span class="kpi-label">Average order</span><div class="kpi-value"><?= rm($totals['avg']) ?></div>
    <span class="kpi-sub"><?= $totals['customers'] ?> customer<?= $totals['customers'] === 1 ? '' : 's' ?></span></div>
</section>

<?php if ($totals['orders'] === 0): ?>
  <section class="panel"><p class="empty">No paid orders in this period. Choose other dates above.</p></section>
<?php else: ?>

<section class="panel">
  <div class="panel-head"><h2><?= PERIODS[$period] ?> sales (RM)</h2></div>
  <div class="chart-box">
    <canvas role="img" aria-label="<?= e(PERIODS[$period]) ?> sales chart"
            data-chart="<?= chart_attr('Sales', array_column($series, 'label'), array_column($series, 'sales'), true, count($series) > 20 ? 'line' : 'bar') ?>"></canvas>
  </div>
</section>

<div class="admin-grid even">
  <section class="panel">
    <div class="panel-head"><h2>Sales by series</h2></div>
    <table class="admin-table">
      <thead><tr><th>Series</th><th class="num">Cups</th><th class="num">Sales</th><th class="num">Share</th></tr></thead>
      <tbody>
      <?php $catTotal = array_sum(array_map('floatval', array_column($byCat, 'sales'))); ?>
      <?php foreach ($byCat as $c): ?>
        <tr><td><?= e($c['category_name']) ?></td><td class="num"><?= (int)$c['qty'] ?></td><td class="num"><?= rm($c['sales']) ?></td>
            <td class="num"><?= $catTotal > 0 ? number_format((float)$c['sales'] / $catTotal * 100, 1) : '0.0' ?>%</td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>By payment method</h2></div>
    <table class="admin-table">
      <thead><tr><th>Method</th><th class="num">Orders</th><th class="num">Amount</th></tr></thead>
      <tbody>
      <?php foreach ($byPayment as $p): ?>
        <tr><td><?= e($p['payment_method']) ?></td><td class="num"><?= (int)$p['orders'] ?></td><td class="num"><?= rm($p['sales']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>

<div class="admin-grid even">
  <section class="panel">
    <div class="panel-head"><h2>Sales by beverage</h2></div>
    <table class="admin-table">
      <thead><tr><th>#</th><th>Beverage</th><th class="num">Cups</th><th class="num">Sales</th></tr></thead>
      <tbody>
      <?php foreach ($bevs as $i => $b): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($b['beverage_name']) ?><br><span class="muted"><?= e($b['category_name']) ?></span></td>
            <td class="num"><?= (int)$b['qty'] ?></td><td class="num"><?= rm($b['sales']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="panel">
    <div class="panel-head"><h2><?= PERIODS[$period] ?> summary</h2></div>
    <table class="admin-table">
      <thead><tr><th><?= ['daily' => 'Day', 'weekly' => 'Week starting', 'monthly' => 'Month'][$period] ?></th><th class="num">Orders</th><th class="num">Drinks</th><th class="num">Sales</th></tr></thead>
      <tbody>
      <?php foreach ($series as $r): ?>
        <tr><td><?= e($period === 'monthly' ? $r['label'] : date('d M Y', strtotime($r['key']))) ?></td>
            <td class="num"><?= $r['orders'] ?></td><td class="num"><?= $r['drinks'] ?></td><td class="num"><?= rm($r['sales']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td class="num"><?= $totals['orders'] ?></td><td class="num"><?= $totals['drinks'] ?></td><td class="num"><?= rm($totals['sales']) ?></td></tr></tfoot>
    </table>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>All paid orders in this period</h2><span class="muted"><?= count($orders) ?> orders</span></div>
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th>Order no.</th><th>Date &amp; time</th><th>Member</th><th class="num">Drinks</th><th>Payment</th><th class="num">Total</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr><td><?= e($o['order_number']) ?></td><td><?= e(date('d M Y, g:i A', strtotime($o['order_date']))) ?></td>
            <td><?= e($o['full_name']) ?></td><td class="num"><?= (int)$o['qty'] ?></td>
            <td><?= e($o['payment_method'] ?? '-') ?></td><td class="num"><?= rm($o['total_amount']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="5">Total</td><td class="num"><?= rm($totals['sales']) ?></td></tr></tfoot>
    </table>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
