<?php
require_once __DIR__ . '/../includes/functions.php';
$rider = require_login('rider');
$panelArea = 'rider';
$rows = fetch_all('SELECT o.*, u.name AS cname, r.name AS rname, r.emoji FROM orders o JOIN users u ON u.id = o.user_id JOIN restaurants r ON r.id = o.restaurant_id
                   WHERE o.rider_id = ? AND o.status = "delivered" ORDER BY o.updated_at DESC', [$rider['id']]);
$earn = array_sum(array_map(fn($o) => 50 + 0.5 * $o['delivery_fee'], $rows)); // demo payout formula
$pageTitle = 'Delivery History';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="grid g3 mb-3">
  <div class="stat"><div class="ic ic-green">✅</div><div><b><?= count($rows) ?></b><span>Completed deliveries</span></div></div>
  <div class="stat"><div class="ic ic-orange">💰</div><div><b><?= money($earn) ?></b><span>Estimated earnings</span></div></div>
  <div class="stat"><div class="ic ic-blue">⭐</div><div><b>4.9</b><span>Rider rating</span></div></div>
</div>
<div class="card" style="padding:0"><div class="table-wrap"><table class="table">
  <tr><th>Order</th><th>Restaurant</th><th>Customer</th><th>Address</th><th>Amount</th><th>Delivered</th></tr>
  <?php foreach ($rows as $o): ?>
    <tr><td><b>#<?= e($o['order_no']) ?></b></td><td><?= $o['emoji'] ?> <?= e($o['rname']) ?></td><td><?= e($o['cname']) ?></td><td class="small"><?= e($o['delivery_address']) ?></td><td><b><?= money($o['total']) ?></b></td><td class="small"><?= date('d M, h:i A', strtotime($o['updated_at'])) ?></td></tr>
  <?php endforeach; ?>
</table></div></div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
