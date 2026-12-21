<?php
/**
 * Registered members - READ ONLY (FR-AD-02). Admin can search and view, but not edit or delete.
 * Password hashes are never selected.
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';

$q    = trim((string)($_GET['q'] ?? ''));
$q    = mb_substr($q, 0, 60);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where  = '';
$params = [];
if ($q !== '') {
    $like   = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';
    $where  = "WHERE m.full_name LIKE ? ESCAPE '|' OR m.email LIKE ? ESCAPE '|' OR m.phone_number LIKE ? ESCAPE '|'";
    $params = [$like, $like, $like];
}

$st = $pdo->prepare("SELECT COUNT(*) FROM member m $where");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);

$st = $pdo->prepare(
    "SELECT m.member_id, m.full_name, m.email, m.phone_number, m.created_at,
            COUNT(o.order_id) AS orders, COALESCE(SUM(o.total_amount), 0) AS spent, MAX(o.order_date) AS last_order
       FROM member m
       LEFT JOIN orders o ON o.member_id = m.member_id AND o.order_status = 'paid'
       $where
      GROUP BY m.member_id, m.full_name, m.email, m.phone_number, m.created_at
      ORDER BY m.created_at DESC
      LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
);
$st->execute($params);
$members = $st->fetchAll();

$pageTitle  = 'Members - LEAFORA Admin';
$heading    = 'Registered Members';
$activePage = 'members';
require __DIR__ . '/includes/admin_header.php';
?>

<form class="filter-bar" method="get" action="members.php" role="search">
  <label>Search name, email or phone
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="60" placeholder="e.g. Aina or @gmail.com">
  </label>
  <button class="btn btn-primary btn-sm" type="submit">Search</button>
  <?php if ($q !== ''): ?><a href="members.php" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
  <span class="muted" style="margin-left:auto"><?= $total ?> member<?= $total === 1 ? '' : 's' ?> &middot; view only</span>
</form>

<section class="panel">
  <?php if (!$members): ?>
    <p class="empty"><?= $q !== '' ? 'No member matches your search.' : 'No members have registered yet.' ?></p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Full name</th><th>Email</th><th>Phone</th><th>Joined</th>
            <th class="num">Paid orders</th><th class="num">Total spent</th><th>Last order</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><?= (int)$m['member_id'] ?></td>
          <td><?= e($m['full_name']) ?></td>
          <td><?= e($m['email']) ?></td>
          <td><?= e($m['phone_number']) ?></td>
          <td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td>
          <td class="num"><?= (int)$m['orders'] ?></td>
          <td class="num"><?= rm($m['spent']) ?></td>
          <td><?= $m['last_order'] ? e(date('d M Y', strtotime($m['last_order']))) : '<span class="muted">-</span>' ?></td>
          <td><?php if ((int)$m['orders'] > 0): ?>
            <a class="receipt-link" href="transactions.php?member=<?= (int)$m['member_id'] ?>#orders">Orders</a>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="actions" style="margin-top:1rem" aria-label="Pages">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>"
           href="members.php?<?= e(http_build_query(['q' => $q, 'page' => $p])) ?>"><?= $p ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
