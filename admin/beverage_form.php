<?php
/**
 * Add / edit a beverage (FR-AD-03): name, series, description, base price, availability,
 * product image, and cup sizes with their price adjustments (beverage_size table).
 * beverage_form.php        -> add new
 * beverage_form.php?id=3   -> edit beverage 3
 */
declare(strict_types=1);
require __DIR__ . '/includes/admin_init.php';

const IMG_DIR       = __DIR__ . '/../assets/img/beverages/';
const IMG_MAX_BYTES = 2 * 1024 * 1024;                                  // 2 MB
const IMG_TYPES     = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

$cats = $pdo->query('SELECT category_id, category_name FROM category ORDER BY category_id')->fetchAll();
$catIds = array_map('intval', array_column($cats, 'category_id'));

$id = (int)($_GET['id'] ?? $_POST['beverage_id'] ?? 0);
$bev = [
    'beverage_id' => 0, 'category_id' => $catIds[0] ?? 0, 'beverage_name' => '', 'description' => '',
    'base_price' => '', 'availability_status' => 'available', 'image' => '',
];
$sizes = [
    ['size_id' => 0, 'size_name' => 'Regular', 'additional_price' => '0.00'],
    ['size_id' => 0, 'size_name' => 'Large',   'additional_price' => '1.50'],
];

if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM beverage WHERE beverage_id = ?');
    $st->execute([$id]);
    $found = $st->fetch();
    if (!$found) {
        admin_flash('error', 'Beverage not found.');
        admin_redirect('beverages.php');
    }
    $bev = $found;
    $st = $pdo->prepare('SELECT size_id, size_name, additional_price FROM beverage_size WHERE beverage_id = ? ORDER BY additional_price, size_id');
    $st->execute([$id]);
    $sizes = $st->fetchAll();
}
$existingSizeIds = array_map('intval', array_column($id > 0 ? $sizes : [], 'size_id'));

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_check_csrf();

    // ---------- Read + validate the fields ----------
    $bev['beverage_name']       = trim((string)($_POST['beverage_name'] ?? ''));
    $bev['description']         = trim((string)($_POST['description'] ?? ''));
    $bev['category_id']         = (int)($_POST['category_id'] ?? 0);
    $bev['base_price']          = trim((string)($_POST['base_price'] ?? ''));
    $bev['availability_status'] = ($_POST['availability_status'] ?? '') === 'unavailable' ? 'unavailable' : 'available';

    $len = mb_strlen($bev['beverage_name']);
    if ($len < 2 || $len > 100) {
        $errors['beverage_name'] = 'Name must be 2 to 100 characters.';
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM beverage WHERE LOWER(beverage_name) = LOWER(?) AND beverage_id <> ?');
        $st->execute([$bev['beverage_name'], $id]);
        if ((int)$st->fetchColumn() > 0) {
            $errors['beverage_name'] = 'Another beverage already has this name.';
        }
    }
    if (mb_strlen($bev['description']) > 255) {
        $errors['description'] = 'Description must be 255 characters or less.';
    }
    if (!in_array($bev['category_id'], $catIds, true)) {
        $errors['category_id'] = 'Choose a series.';
    }
    if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $bev['base_price']) || (float)$bev['base_price'] <= 0) {
        $errors['base_price'] = 'Enter a price above 0, e.g. 9.90';
    }

    // Cup sizes come in as parallel arrays: size_id[], size_name[], size_price[]
    $sizes = [];
    $postedIds = (array)($_POST['size_id'] ?? []);
    $postedNames = (array)($_POST['size_name'] ?? []);
    $postedPrices = (array)($_POST['size_price'] ?? []);
    $seen = [];
    foreach ($postedNames as $i => $name) {
        $name  = trim((string)$name);
        $price = trim((string)($postedPrices[$i] ?? ''));
        $sid   = (int)($postedIds[$i] ?? 0);
        if ($name === '' && $price === '') {
            continue;                                            // empty row (or an existing size being removed)
        }
        $sizes[] = ['size_id' => $sid, 'size_name' => $name, 'additional_price' => $price];
        if ($sid !== 0 && !in_array($sid, $existingSizeIds, true)) {
            $errors['sizes'] = 'Invalid cup size. Please reload the page.';
        } elseif (mb_strlen($name) < 1 || mb_strlen($name) > 30) {
            $errors['sizes'] = 'Each cup size needs a name (max 30 characters).';
        } elseif (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $price)) {
            $errors['sizes'] = 'Extra price for "' . $name . '" must be 0 or more, e.g. 1.50';
        } elseif (isset($seen[mb_strtolower($name)])) {
            $errors['sizes'] = 'Cup size "' . $name . '" is listed twice.';
        }
        $seen[mb_strtolower($name)] = true;
    }
    if (!$sizes) {
        $errors['sizes'] = 'Add at least one cup size (e.g. Regular +0.00).';
    }

    // Sizes that were removed: not allowed if they appear in past orders.
    $keptIds = array_filter(array_column($sizes, 'size_id'));
    $removed = array_values(array_diff($existingSizeIds, $keptIds));
    if ($removed && !isset($errors['sizes'])) {
        $in = implode(',', array_fill(0, count($removed), '?'));
        $st = $pdo->prepare("SELECT COUNT(*) FROM order_item WHERE size_id IN ($in)");
        $st->execute($removed);
        if ((int)$st->fetchColumn() > 0) {
            $errors['sizes'] = 'A cup size you removed is used in past orders, so it must stay. You can rename it or change its price instead.';
        }
    }

    // ---------- Image upload (optional) ----------
    $newImage = null;
    $file = $_FILES['image'] ?? null;
    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $errors['image'] = 'Upload failed. Try a smaller image (max 2 MB).';
        } elseif ($file['size'] > IMG_MAX_BYTES) {
            $errors['image'] = 'Image is larger than 2 MB.';
        } else {
            // Check the real content, not the file name or browser type.
            $info = @getimagesize($file['tmp_name']);
            if (!$info || !isset(IMG_TYPES[$info[2]])) {
                $errors['image'] = 'Only JPG, PNG or WEBP images are allowed.';
            } elseif (!is_dir(IMG_DIR) || !is_writable(IMG_DIR)) {
                $errors['image'] = 'The images folder (assets/img/beverages) is not writable on this server.';
            } elseif (!$errors) {
                // Safe file name that matches Member 3's beverage_image_url() rule.
                $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($bev['beverage_name'])), '-');
                $newImage = 'admin-' . substr($slug ?: 'drink', 0, 60) . '-' . bin2hex(random_bytes(4)) . '.' . IMG_TYPES[$info[2]];
                if (!move_uploaded_file($file['tmp_name'], IMG_DIR . $newImage)) {
                    $errors['image'] = 'Could not save the image.';
                    $newImage = null;
                }
            }
        }
    }

    // ---------- Save everything in one transaction ----------
    if (!$errors) {
        $oldImage = (string)$bev['image'];
        $image    = $newImage ?? ($oldImage !== '' ? $oldImage : null);
        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                $pdo->prepare('UPDATE beverage SET category_id = ?, beverage_name = ?, description = ?, base_price = ?,
                                      availability_status = ?, image = ? WHERE beverage_id = ?')
                    ->execute([$bev['category_id'], $bev['beverage_name'], $bev['description'] ?: null,
                               $bev['base_price'], $bev['availability_status'], $image, $id]);
            } else {
                $pdo->prepare('INSERT INTO beverage (category_id, beverage_name, description, base_price, availability_status, image)
                               VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$bev['category_id'], $bev['beverage_name'], $bev['description'] ?: null,
                               $bev['base_price'], $bev['availability_status'], $image]);
                $id = (int)$pdo->lastInsertId();
            }

            $upd = $pdo->prepare('UPDATE beverage_size SET size_name = ?, additional_price = ? WHERE size_id = ? AND beverage_id = ?');
            $ins = $pdo->prepare('INSERT INTO beverage_size (beverage_id, size_name, additional_price) VALUES (?, ?, ?)');
            foreach ($sizes as $s) {
                if ($s['size_id'] > 0) {
                    $upd->execute([$s['size_name'], $s['additional_price'], $s['size_id'], $id]);
                } else {
                    $ins->execute([$id, $s['size_name'], $s['additional_price']]);
                }
            }
            if ($removed) {
                $del = $pdo->prepare('DELETE FROM beverage_size WHERE size_id = ? AND beverage_id = ?');   // cart lines cascade
                foreach ($removed as $rid) { $del->execute([$rid, $id]); }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            if ($newImage) { @unlink(IMG_DIR . $newImage); }
            error_log('admin beverage save: ' . $ex->getMessage());
            $errors['form'] = 'Could not save the beverage. Please try again.';
        }

        if (!$errors) {
            // Replace an old admin-uploaded image that is no longer used.
            if ($newImage && str_starts_with($oldImage, 'admin-') && is_file(IMG_DIR . basename($oldImage))) {
                @unlink(IMG_DIR . basename($oldImage));
            }
            admin_flash('success', '"' . $bev['beverage_name'] . '" saved.');
            admin_redirect('beverages.php');
        }
    } elseif ($newImage) {
        @unlink(IMG_DIR . $newImage);      // form had errors: don't keep the uploaded file
    }
}

// Always show 2 empty rows for new sizes.
$sizes[] = ['size_id' => 0, 'size_name' => '', 'additional_price' => ''];
$sizes[] = ['size_id' => 0, 'size_name' => '', 'additional_price' => ''];

$isEdit     = (int)$bev['beverage_id'] > 0;
$pageTitle  = ($isEdit ? 'Edit' : 'Add') . ' Beverage - LEAFORA Admin';
$heading    = $isEdit ? 'Edit beverage' : 'Add beverage';
$activePage = 'beverages';
require __DIR__ . '/includes/admin_header.php';

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<small class="form-error">' . e($errors[$key]) . '</small>' : '';
}
?>

<p style="margin-bottom:1rem"><a href="beverages.php" class="receipt-link">&larr; Back to beverages</a></p>

<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php if (!$cats): ?>
  <div class="alert alert-error">Add a category first, on the <a href="categories.php">Categories</a> page.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="admin-form" novalidate
      action="beverage_form.php<?= $isEdit ? '?id=' . (int)$bev['beverage_id'] : '' ?>">
  <?= admin_csrf_field() ?>
  <input type="hidden" name="beverage_id" value="<?= (int)$bev['beverage_id'] ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= IMG_MAX_BYTES ?>">

  <div class="admin-grid">
    <section class="panel">
      <h2>Details</h2>
      <div class="form-group">
        <label for="beverage_name">Beverage name</label>
        <input type="text" id="beverage_name" name="beverage_name" maxlength="100" required value="<?= e($bev['beverage_name']) ?>">
        <?= field_error($errors, 'beverage_name') ?>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="category_id">Series</label>
          <select id="category_id" name="category_id" required>
            <?php foreach ($cats as $c): ?>
              <option value="<?= (int)$c['category_id'] ?>" <?= (int)$bev['category_id'] === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'category_id') ?>
        </div>
        <div class="form-group">
          <label for="base_price">Base price (RM)</label>
          <input type="number" id="base_price" name="base_price" min="0.01" max="9999.99" step="0.01" required value="<?= e((string)$bev['base_price']) ?>">
          <?= field_error($errors, 'base_price') ?>
        </div>
      </div>
      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="255"><?= e((string)$bev['description']) ?></textarea>
        <span class="hint">Max 255 characters. Shown on the menu.</span>
        <?= field_error($errors, 'description') ?>
      </div>

      <h2 style="margin-top:1.4rem">Cup sizes</h2>
      <p class="hint" style="margin-bottom:.6rem">Price of a cup = base price + extra. Leave a new row empty to skip it. Clear a row's name and extra to remove that size.</p>
      <table class="admin-table size-table">
        <thead><tr><th>Size name</th><th>Extra price (RM)</th></tr></thead>
        <tbody>
        <?php foreach ($sizes as $s): ?>
          <tr>
            <td><input type="hidden" name="size_id[]" value="<?= (int)$s['size_id'] ?>">
                <input type="text" name="size_name[]" maxlength="30" value="<?= e((string)$s['size_name']) ?>" placeholder="e.g. Large" aria-label="Size name"></td>
            <td><input type="number" name="size_price[]" min="0" max="99.99" step="0.01" value="<?= e((string)$s['additional_price']) ?>" placeholder="0.00" aria-label="Extra price"></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?= field_error($errors, 'sizes') ?>
    </section>

    <section class="panel">
      <h2>Image &amp; status</h2>
      <img class="img-preview" id="imgPreview" src="../<?= e(beverage_image_url($bev['image'])) ?>" alt="Current image">
      <div class="form-group">
        <label for="image"><?= $isEdit ? 'Replace image (optional)' : 'Image (optional)' ?></label>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
        <span class="hint">JPG, PNG or WEBP, max 2 MB. Square photos look best.</span>
        <?= field_error($errors, 'image') ?>
      </div>
      <div class="form-group">
        <label for="availability_status">Availability</label>
        <select id="availability_status" name="availability_status">
          <option value="available" <?= $bev['availability_status'] === 'available' ? 'selected' : '' ?>>Available - customers can order</option>
          <option value="unavailable" <?= $bev['availability_status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable - shown but cannot be ordered</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-full" <?= $cats ? '' : 'disabled' ?>><?= $isEdit ? 'Save changes' : 'Add beverage' ?></button>
    </section>
  </div>
</form>

<script>
  // Show the chosen image before saving
  document.getElementById('image').addEventListener('change', function () {
    var f = this.files && this.files[0];
    if (f) { document.getElementById('imgPreview').src = URL.createObjectURL(f); }
  });
</script>

<?php require __DIR__ . '/includes/admin_footer.php'; ?>
