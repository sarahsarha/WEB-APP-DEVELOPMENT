<?php
/**
 * Sales queries shared by dashboard.php, transactions.php and reports.php (Member 5).
 * Rule from Member 4: only PAID orders count as sales (order_status = 'paid').
 * Dates: $from and $to are 'Y-m-d' and BOTH days are included.
 */
declare(strict_types=1);

const PERIODS = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'];

/** SQL expression that turns order_date into the first day of its day/week/month. */
function period_sql(string $period): string
{
    return match ($period) {
        'weekly'  => "DATE(o.order_date - INTERVAL WEEKDAY(o.order_date) DAY)",   // Monday
        'monthly' => "DATE_FORMAT(o.order_date, '%Y-%m-01')",
        default   => "DATE(o.order_date)",
    };
}

/**
 * Sales grouped by day / week / month, with empty periods filled with 0 so the chart has no gaps.
 * Returns list of ['key','label','orders','drinks','sales'].
 */
function sales_by_period(PDO $pdo, string $period, string $from, string $to): array
{
    $period = isset(PERIODS[$period]) ? $period : 'daily';
    $key = period_sql($period);
    $st = $pdo->prepare(
        "SELECT $key AS k, COUNT(*) AS orders, SUM(o.total_amount) AS sales, COALESCE(SUM(q.qty), 0) AS drinks
           FROM orders o
           LEFT JOIN (SELECT order_id, SUM(quantity) AS qty FROM order_item GROUP BY order_id) q
                  ON q.order_id = o.order_id
          WHERE o.order_status = 'paid'
            AND o.order_date >= ? AND o.order_date < ? + INTERVAL 1 DAY
          GROUP BY k ORDER BY k"
    );
    $st->execute([$from, $to]);
    $found = [];
    foreach ($st->fetchAll() as $r) {
        $found[$r['k']] = $r;
    }

    // Walk every day/week/month in the range so missing periods show as 0.
    $cur = new DateTime($from);
    $end = new DateTime($to);
    if ($period === 'weekly')  { $cur->modify('monday this week'); }
    if ($period === 'monthly') { $cur->modify('first day of this month'); }
    $step = ['daily' => '+1 day', 'weekly' => '+1 week', 'monthly' => '+1 month'][$period];

    $rows = [];
    $guard = 0;
    while ($cur <= $end && $guard++ < 1000) {
        $k = $cur->format('Y-m-d');
        $label = match ($period) {
            'weekly'  => 'Wk ' . $cur->format('d M'),
            'monthly' => $cur->format('M Y'),
            default   => $cur->format('d M'),
        };
        $rows[] = [
            'key'    => $k,
            'label'  => $label,
            'orders' => (int)($found[$k]['orders'] ?? 0),
            'drinks' => (int)($found[$k]['drinks'] ?? 0),
            'sales'  => round((float)($found[$k]['sales'] ?? 0), 2),
        ];
        $cur->modify($step);
    }
    return $rows;
}

/** Totals for a date range: orders, drinks, sales, average order value, customers. */
function sales_totals(PDO $pdo, string $from, string $to): array
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) AS orders, COALESCE(SUM(o.total_amount), 0) AS sales,
                COUNT(DISTINCT o.member_id) AS customers,
                COALESCE((SELECT SUM(oi.quantity) FROM order_item oi JOIN orders o2 ON o2.order_id = oi.order_id
                           WHERE o2.order_status = 'paid' AND o2.order_date >= ? AND o2.order_date < ? + INTERVAL 1 DAY), 0) AS drinks
           FROM orders o
          WHERE o.order_status = 'paid' AND o.order_date >= ? AND o.order_date < ? + INTERVAL 1 DAY"
    );
    $st->execute([$from, $to, $from, $to]);
    $t = $st->fetch();
    $t['orders']    = (int)$t['orders'];
    $t['drinks']    = (int)$t['drinks'];
    $t['customers'] = (int)$t['customers'];
    $t['sales']     = (float)$t['sales'];
    $t['avg']       = $t['orders'] > 0 ? $t['sales'] / $t['orders'] : 0.0;
    return $t;
}

/** Best-selling beverages in a range (by cups sold). */
function top_beverages(PDO $pdo, string $from, string $to, int $limit = 10): array
{
    $st = $pdo->prepare(
        "SELECT b.beverage_name, c.category_name, SUM(oi.quantity) AS qty, SUM(oi.subtotal) AS sales
           FROM order_item oi
           JOIN orders o   ON o.order_id = oi.order_id
           JOIN beverage b ON b.beverage_id = oi.beverage_id
           JOIN category c ON c.category_id = b.category_id
          WHERE o.order_status = 'paid' AND o.order_date >= ? AND o.order_date < ? + INTERVAL 1 DAY
          GROUP BY b.beverage_id, b.beverage_name, c.category_name
          ORDER BY qty DESC, sales DESC
          LIMIT ?"
    );
    $st->bindValue(1, $from);
    $st->bindValue(2, $to);
    $st->bindValue(3, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

/** Sales per category (series) in a range. */
function sales_by_category(PDO $pdo, string $from, string $to): array
{
    $st = $pdo->prepare(
        "SELECT c.category_name, COALESCE(SUM(oi.quantity), 0) AS qty, COALESCE(SUM(oi.subtotal), 0) AS sales
           FROM category c
           LEFT JOIN beverage b ON b.category_id = c.category_id
           LEFT JOIN order_item oi ON oi.beverage_id = b.beverage_id
                 AND oi.order_id IN (SELECT order_id FROM orders
                                      WHERE order_status = 'paid' AND order_date >= ? AND order_date < ? + INTERVAL 1 DAY)
          GROUP BY c.category_id, c.category_name
          ORDER BY sales DESC"
    );
    $st->execute([$from, $to]);
    return $st->fetchAll();
}

/** Sales per payment method in a range. */
function sales_by_payment(PDO $pdo, string $from, string $to): array
{
    $st = $pdo->prepare(
        "SELECT p.payment_method, COUNT(*) AS orders, SUM(p.payment_amount) AS sales
           FROM payment p JOIN orders o ON o.order_id = p.order_id
          WHERE o.order_status = 'paid' AND p.payment_status = 'success'
            AND o.order_date >= ? AND o.order_date < ? + INTERVAL 1 DAY
          GROUP BY p.payment_method ORDER BY sales DESC"
    );
    $st->execute([$from, $to]);
    return $st->fetchAll();
}

/** JSON for <canvas data-chart="...">, safe to put inside an HTML attribute. */
function chart_attr(string $label, array $labels, array $values, bool $money = true, string $type = 'bar', bool $horizontal = false): string
{
    return e(json_encode([
        'label'      => $label,
        'labels'     => array_values($labels),
        'values'     => array_values($values),
        'money'      => $money,
        'type'       => $type,
        'horizontal' => $horizontal,
    ], JSON_UNESCAPED_UNICODE));
}

/** Default range for each period: last 14 days / last 12 weeks / last 12 months. */
function default_range(string $period): array
{
    $to = date('Y-m-d');
    $from = match ($period) {
        'weekly'  => date('Y-m-d', strtotime('monday this week -11 weeks')),
        'monthly' => date('Y-m-01', strtotime('first day of this month -11 months')),
        default   => date('Y-m-d', strtotime('-13 days')),
    };
    return [$from, $to];
}
