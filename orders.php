<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
$pageTitle = 'My orders';
$orders = fetch_all('SELECT o.*, r.name AS rname, r.emoji, r.color,
                       (SELECT GROUP_CONCAT(CONCAT(qty, "× ", item_name) SEPARATOR ", ") FROM order_items WHERE order_id = o.id) AS summary
                     FROM orders o JOIN restaurants r ON r.id = o.restaurant_id
                     WHERE o.user_id = ? ORDER BY o.created_at DESC', [$u['id']]);
$active = array_filter($orders, fn($o) => !in_array($o['status'], ['delivered', 'cancelled']));
$spent  = array_sum(array_map(fn($o) => $o['status'] !== 'cancelled' ? $o['total'] : 0, $orders));
require __DIR__ . '/includes/header.php';
?>
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="section-head"><div><h2>📦 My orders</h2><p>Track active orders and view your history</p></div></div>
    <div class="grid g3 mb-3">
      <div class="stat"><div class="ic ic-orange">🧾</div><div><b><?= count($orders) ?></b><span>Total orders</span></div></div>
      <div class="stat"><div class="ic ic-blue">🛵</div><div><b><?= count($active) ?></b><span>Active right now</span></div></div>
      <div class="stat"><div class="ic ic-green">💰</div><div><b><?= money($spent) ?></b><span>Total spent</span></div></div>
    </div>
    <?php if (!$orders): ?>
      <div class="card empty"><div class="ic">📦</div><h3>No orders yet</h3><a class="btn btn-primary mt-2" href="<?= url('restaurants.php') ?>">Order now</a></div>
    <?php endif; ?>
    <div class="grid" style="gap:14px">
      <?php foreach ($orders as $o): ?>
        <a class="card flex wrap" href="<?= url('order.php?id=' . $o['id']) ?>" style="gap:18px;padding:18px 22px">
          <div class="dish-ic" style="width:60px;height:60px;font-size:32px;background:<?= e($o['color']) ?>22"><?= $o['emoji'] ?></div>
          <div style="flex:1;min-width:220px">
            <div class="flex"><b><?= e($o['rname']) ?></b><?= status_badge($o['status']) ?></div>
            <div class="small muted"><?= e($o['summary']) ?></div>
            <div class="small muted">#<?= e($o['order_no']) ?> · <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></div>
          </div>
          <div class="right"><b style="font-size:17px"><?= money($o['total']) ?></b><div class="small muted"><?= strtoupper($o['payment_method']) ?></div></div>
          <span class="btn btn-ghost btn-sm"><?= in_array($o['status'], ['delivered', 'cancelled']) ? 'View details' : 'Track order' ?> →</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
