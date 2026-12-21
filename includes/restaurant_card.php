<a class="r-card" href="<?= url('restaurant.php?id=' . $r['id']) ?>">
  <div class="r-cover" style="background:linear-gradient(135deg,<?= e($r['color']) ?>22,<?= e($r['color']) ?>55)">
    <?= $r['emoji'] ?>
    <?php if ($r['featured']): ?><span class="tag">⭐ Featured</span><?php endif; ?>
    <?php if (!$r['is_open']): ?><div class="closed">Currently Closed</div><?php endif; ?>
  </div>
  <div class="r-body">
    <div class="flex between"><h3><?= e($r['name']) ?></h3><span class="rating-chip">★ <?= e($r['rating']) ?></span></div>
    <div class="muted small"><?= e($r['cuisine']) ?></div>
    <div class="r-meta"><span>⏱ <?= e($r['delivery_time']) ?> min</span><span>🛵 <?= money($r['delivery_fee']) ?></span><span>Min <?= money($r['min_order']) ?></span></div>
  </div>
</a>
