<?php
// Reusable drink card component (Member 1)
// Expects a $d array: id, name, desc, price, series, icon, available
?>
<article class="drink-card animate-in<?php echo $d['available'] ? '' : ' unavailable'; ?>"
         data-series="<?php echo htmlspecialchars($d['series']); ?>"
         data-name="<?php echo htmlspecialchars(strtolower($d['name'])); ?>">

  <div class="drink-image">
    <span class="drink-icon"><?php echo $d['icon']; ?></span>
    <?php if (!$d['available']): ?>
      <span class="badge-unavailable">Unavailable</span>
    <?php endif; ?>
  </div>

  <div class="drink-info">
    <h3><?php echo htmlspecialchars($d['name']); ?></h3>
    <p><?php echo htmlspecialchars($d['desc']); ?></p>

    <div class="drink-bottom">
      <span class="drink-price">RM <?php echo number_format($d['price'], 2); ?></span>

      <?php if ($d['available']): ?>
        <button type="button" class="btn btn-primary btn-small customise-btn"
                data-id="<?php echo (int) $d['id']; ?>"
                data-name="<?php echo htmlspecialchars($d['name']); ?>"
                data-desc="<?php echo htmlspecialchars($d['desc']); ?>"
                data-price="<?php echo number_format($d['price'], 2, '.', ''); ?>"
                data-icon="<?php echo $d['icon']; ?>">Customise</button>
      <?php else: ?>
        <button type="button" class="btn btn-small btn-disabled" disabled>Unavailable</button>
      <?php endif; ?>
    </div>
  </div>
</article>