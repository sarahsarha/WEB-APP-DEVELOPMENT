<?php
/**
 * Beverage categories / series - Create, Read, Update, Delete (FR-AD-04).
 * e.g. Signature Milk Tea Series, Botanical Tea Series, Fresh Fruit Tea Series, Special Creation Series.
 * A category that still has beverages cannot be deleted (the database foreign key would refuse it anyway).
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';

$errors = [];
$form   = ['category_id' => 0, 'category_name' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM beverage WHERE category_id = ?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            admin_flash('error', 'This category still has beverages. Move or delete those beverages first.');
        } else {
            $st = $pdo->prepare('DELETE FROM category WHERE category_id = ?');
            $st->execute([$id]);
            admin_flash('success', $st->rowCount() ? 'Category deleted.' : 'Category not found.');
        }
        admin_redirect('categories.php');
    }

    if ($action === 'save') {
        $form = [
            'category_id'   => (int)($_POST['category_id'] ?? 0),
            'category_name' => trim((string)($_POST['category_name'] ?? '')),
            'description'   => trim((string)($_POST['description'] ?? '')),
        ];
        $len = mb_strlen($form['category_name']);
        if ($len < 2 || $len > 100) {
            $errors['category_name'] = 'Name must be 2 to 100 characters.';
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM category WHERE LOWER(category_name) = LOWER(?) AND category_id <> ?');
            $st->execute([$form['category_name'], $form['category_id']]);
            if ((int)$st->fetchColumn() > 0) {
                $errors['category_name'] = 'A category with this name already exists.';
            }
        }
        if (mb_strlen($form['description']) > 255) {
            $errors['description'] = 'Description must be 255 characters or less.';
        }

        if (!$errors) {
            if ($form['category_id'] > 0) {
                $pdo->prepare('UPDATE category SET category_name = ?, description = ? WHERE category_id = ?')
                    ->execute([$form['category_name'], $form['description'] ?: null, $form['category_id']]);
                admin_flash('success', 'Category updated.');
            } else {
                $pdo->prepare('INSERT INTO category (category_name, description) VALUES (?, ?)')
                    ->execute([$form['category_name'], $form['description'] ?: null]);
                admin_flash('success', 'Category added.');
            }
            admin_redirect('categories.php');
        }
    }
}

// Edit mode: ?edit=ID fills the form
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT category_id, category_name, description FROM category WHERE category_id = ?');
    $st->execute([(int)$_GET['edit']]);
    if ($row = $st->fetch()) {
        $form = ['category_id' => (int)$row['category_id'], 'category_name' => $row['category_name'], 'description' => (string)$row['description']];
    }
}

$cats = $pdo->query(
    "SELECT c.category_id, c.category_name, c.description,
            COUNT(b.beverage_id) AS drinks, SUM(b.availability_status = 'available') AS on_menu
       FROM category c LEFT JOIN beverage b ON b.category_id = c.category_id
      GROUP BY c.category_id, c.category_name, c.description
      ORDER BY c.category_id"
)->fetchAll();

$pageTitle  = 'Categories - LEAFORA Admin';
$heading    = 'Beverage Categories';
$activePage = 'categories';
require __DIR__ . '/includes/admin_header.php';
?>

<div class="admin-grid">
  <section class="panel">
    <div class="panel-head"><h2>All categories</h2><span class="muted"><?= count($cats) ?> series</span></div>
    <?php if (!$cats): ?>
      <p class="empty">No categories yet. Add the first one on the right.</p>
    <?php else: ?>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Name</th><th>Description</th><th class="num">Beverages</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): ?>
          <tr>
            <td><strong><?= e($c['category_name']) ?></strong></td>
            <td><?= e($c['description'] ?? '') ?></td>
            <td class="num">
              <a class="receipt-link" href="beverages.php?category=<?= (int)$c['category_id'] ?>"><?= (int)$c['drinks'] ?></a>
              <span class="muted">(<?= (int)$c['on_menu'] ?> on menu)</span>
            </td>
            <td>
              <div class="actions">
                <a href="categories.php?edit=<?= (int)$c['category_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                <form method="post" action="categories.php" data-confirm="Delete the category &quot;<?= e($c['category_name']) ?>&quot;?">
                  <?= admin_csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" <?= (int)$c['drinks'] > 0 ? 'disabled title="Has beverages"' : '' ?>>Delete</button>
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

  <section class="panel">
    <h2><?= $form['category_id'] ? 'Edit category' : 'Add category' ?></h2>
    <form method="post" action="categories.php" class="admin-form" novalidate>
      <?= admin_csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="category_id" value="<?= (int)$form['category_id'] ?>">
      <div class="form-group">
        <label for="category_name">Category name</label>
        <input type="text" id="category_name" name="category_name" maxlength="100" required
               value="<?= e($form['category_name']) ?>" placeholder="e.g. Botanical Tea Series">
        <?php if (isset($errors['category_name'])): ?><small class="form-error"><?= e($errors['category_name']) ?></small><?php endif; ?>
      </div>
      <div class="form-group">
        <label for="description">Short description (optional)</label>
        <textarea id="description" name="description" maxlength="255"><?= e($form['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?><small class="form-error"><?= e($errors['description']) ?></small><?php endif; ?>
      </div>
      <button type="submit" class="btn btn-primary btn-full"><?= $form['category_id'] ? 'Save changes' : 'Add category' ?></button>
      <?php if ($form['category_id']): ?>
        <a href="categories.php" class="btn btn-outline btn-full">Cancel</a>
      <?php endif; ?>
    </form>
  </section>
</div>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
