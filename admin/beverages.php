<?php
/**
 * Beverage list (FR-AD-03, FR-AD-05): search/filter, switch availability on/off, delete.
 * Add / edit is in beverage_form.php.
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';

const UPLOAD_PREFIX = 'admin-';   // only images uploaded through the admin page are ever deleted from disk

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_check_csrf();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['beverage_id'] ?? 0);
    $back   = 'beverages.php' . (isset($_POST['back']) && is_string($_POST['back']) && preg_match('/^\?[\w=&%+.-]*$/', $_POST['back']) ? $_POST['back'] : '');

    $st = $pdo->prepare('SELECT beverage_id, beverage_name, availability_status, image FROM beverage WHERE beverage_id = ?');
    $st->execute([$id]);
    $bev = $st->fetch();
    if (!$bev) {
        admin_flash('error', 'Beverage not found.');
        admin_redirect($back);
    }

    if ($action === 'toggle') {
        $new = $bev['availability_status'] === 'available' ? 'unavailable' : 'available';
        $pdo->prepare('UPDATE beverage SET availability_status = ? WHERE beverage_id = ?')->execute([$new, $id]);
        admin_flash('success', '"' . $bev['beverage_name'] . '" is now ' . ($new === 'available' ? 'available on the menu.' : 'unavailable (hidden from ordering).'));
        admin_redirect($back);
    }

    if ($action === 'delete') {
        // Past orders keep a link to the beverage, so a sold beverage must stay (mark it unavailable instead).
        $st = $pdo->prepare('SELECT COUNT(*) FROM order_item WHERE beverage_id = ?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            admin_flash('error', '"' . $bev['beverage_name'] . '" already appears in past orders, so it cannot be deleted (the sales records need it). Mark it Unavailable instead.');
            admin_redirect($back);
        }
        $pdo->prepare('DELETE FROM beverage WHERE beverage_id = ?')->execute([$id]);   // sizes + cart items cascade
        $img = basename((string)$bev['image']);
        if (str_starts_with($img, UPLOAD_PREFIX)) {
            $path = __DIR__ . '/../assets/img/beverages/' . $img;
            if (is_file($path)) { @unlink($path); }
        }
        admin_flash('success', '"' . $bev['beverage_name'] . '" deleted.');
        admin_redirect($back);
    }
    admin_redirect($back);
}

// ---------- Filters ----------
$cats     = $pdo->query('SELECT category_id, category_name FROM category ORDER BY category_id')->fetchAll();
$category = (int)($_GET['category'] ?? 0);
$status   = in_array($_GET['status'] ?? '', ['available', 'unavailable'], true) ? $_GET['status'] : '';
$q        = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 50);

$sql = "SELECT b.beverage_id, b.beverage_name, b.description, b.base_price, b.availability_status, b.image,
               c.category_name,
               (SELECT GROUP_CONCAT(CONCAT(s.size_name, ' +', s.additional_price) ORDER BY s.additional_price SEPARATOR ', ')
                  FROM beverage_size s WHERE s.beverage_id = b.beverage_id) AS sizes
          FROM beverage b JOIN category c ON c.category_id = b.category_id WHERE 1=1";
$params = [];
if ($category > 0) { $sql .= ' AND b.category_id = ?'; $params[] = $category; }
if ($status !== '') { $sql .= ' AND b.availability_status = ?'; $params[] = $status; }
if ($q !== '') {
    $sql .= " AND b.beverage_name LIKE ? ESCAPE '|'";
    $params[] = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';
}
$sql .= ' ORDER BY b.category_id, b.beverage_name';
$st = $pdo->prepare($sql);
$st->execute($params);
$drinks = $st->fetchAll();

$backQuery = $_GET ? '?' . http_build_query(array_intersect_key($_GET, ['category' => 1, 'status' => 1, 'q' => 1])) : '';

$pageTitle  = 'Beverages - LEAFORA Admin';
$heading    = 'Beverages & Prices';
$activePage = 'beverages';
require __DIR__ . '/includes/admin_header.php';
?>

<form class="filter-bar" method="get" action="beverages.php">
  <label>Series
    <select name="category">
      <option value="0">All series</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['category_id'] ?>" <?= $category === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Status
    <select name="status">
      <option value="">Any</option>
      <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
      <option value="unavailable" <?= $status === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
    </select>
  </label>
  <label>Name
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="50" placeholder="Search beverage">
  </label>
  <button class="btn btn-primary btn-sm" type="submit">Filter</button>
  <a href="beverage_form.php" class="btn btn-primary btn-sm" style="margin-left:auto">+ Add beverage</a>
</form>

<section class="panel">
  <?php if (!$drinks): ?>
    <p class="empty">No beverages found. <a class="receipt-link" href="beverage_form.php">Add one</a>.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th></th><th>Beverage</th><th>Series</th><th class="num">Base price</th><th>Cup sizes (extra RM)</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($drinks as $d): $on = $d['availability_status'] === 'available'; ?>
        <tr>
          <td><img class="thumb" src="../<?= e(beverage_image_url($d['image'])) ?>" alt=""></td>
          <td><strong><?= e($d['beverage_name']) ?></strong><br><span class="muted"><?= e(mb_strimwidth((string)$d['description'], 0, 70, '...')) ?></span></td>
          <td><?= e($d['category_name']) ?></td>
          <td class="num"><?= rm($d['base_price']) ?></td>
          <td><?= e($d['sizes'] ?? '-') ?></td>
          <td><span class="badge <?= $on ? 'badge-on' : 'badge-off' ?>"><?= $on ? 'Available' : 'Unavailable' ?></span></td>
          <td>
            <div class="actions">
              <a href="beverage_form.php?id=<?= (int)$d['beverage_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
              <form method="post" action="beverages.php">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="beverage_id" value="<?= (int)$d['beverage_id'] ?>">
                <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?= $on ? 'Set unavailable' : 'Set available' ?></button>
              </form>
              <form method="post" action="beverages.php" data-confirm="Delete &quot;<?= e($d['beverage_name']) ?>&quot;? This cannot be undone.">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="beverage_id" value="<?= (int)$d['beverage_id'] ?>">
                <input type="hidden" name="back" value="<?= e($backQuery) ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
