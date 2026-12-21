<?php
require_once __DIR__ . '/../includes/functions.php';
$rider = require_login('rider');
$panelArea = 'rider';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)$_POST['order_id'];
    $o = fetch_one('SELECT * FROM orders WHERE id = ? AND rider_id = ?', [$id, $rider['id']]);
    if ($o && $_POST['action'] === 'pickup' && $o['status'] === 'preparing') {
        change_order_status($id, 'out_for_delivery', $rider['id'], 'Picked up by rider ' . $rider['name']);
        flash('success', "Order #{$o['order_no']} picked up. Drive safe! 🛵");
    } elseif ($o && $_POST['action'] === 'deliver' && $o['status'] === 'out_for_delivery') {
        change_order_status($id, 'delivered', $rider['id'], 'Delivered by rider ' . $rider['name']);
        flash('success', "Order #{$o['order_no']} delivered. Great job! 🎉");
    }
    redirect('rider/index.php');
}
$active = fetch_all('SELECT o.*, u.name AS cname, r.name AS rname, r.emoji, r.address AS raddress,
                       (SELECT GROUP_CONCAT(CONCAT(qty,"× ",item_name) SEPARATOR ", ") FROM order_items WHERE order_id = o.id) AS summary
                     FROM orders o JOIN users u ON u.id = o.user_id JOIN restaurants r ON r.id = o.restaurant_id
                     WHERE o.rider_id = ? AND o.status IN ("confirmed","preparing","out_for_delivery") ORDER BY o.created_at', [$rider['id']]);
$todayDone = fetch_one('SELECT COUNT(*) c, COALESCE(SUM(delivery_fee),0) f FROM orders WHERE rider_id = ? AND status = "delivered" AND DATE(updated_at) = CURDATE()', [$rider['id']]);
$total = fetch_val('SELECT COUNT(*) FROM orders WHERE rider_id = ? AND status = "delivered"', [$rider['id']]);
$cash = fetch_val('SELECT COALESCE(SUM(total),0) FROM orders WHERE rider_id = ? AND payment_method = "cod" AND status = "out_for_delivery"', [$rider['id']]);
$pageTitle = 'My Deliveries';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="grid g4 mb-3">
  <div class="stat"><div class="ic ic-orange">🛵</div><div><b><?= count($active) ?></b><span>Active deliveries</span></div></div>
  <div class="stat"><div class="ic ic-green">✅</div><div><b><?= $todayDone['c'] ?></b><span>Delivered today</span></div></div>
  <div class="stat"><div class="ic ic-blue">🏆</div><div><b><?= $total ?></b><span>Total deliveries</span></div></div>
  <div class="stat"><div class="ic ic-purple">💵</div><div><b><?= money($cash) ?></b><span>Cash to collect (COD)</span></div></div>
</div>
<?php if (!$active): ?><div class="card empty"><div class="ic">😴</div><h3>No active deliveries</h3><p class="muted">New orders assigned by admin will appear here.</p></div><?php endif; ?>
<div class="grid g2">
  <?php foreach ($active as $o): ?>
    <div class="card">
      <div class="flex between"><b>#<?= e($o['order_no']) ?></b><?= status_badge($o['status']) ?></div>
      <div class="mt-2" style="border-left:3px solid var(--brand);padding-left:14px">
        <div class="small muted">PICKUP</div><b><?= $o['emoji'] ?> <?= e($o['rname']) ?></b><div class="small"><?= e($o['raddress']) ?></div>
        <div class="small muted mt-2">DROP-OFF</div><b>👤 <?= e($o['cname']) ?> · <?= e($o['phone']) ?></b><div class="small"><?= e($o['delivery_address']) ?></div>
        <?php if ($o['notes']): ?><div class="small" style="color:var(--amber)">📝 <?= e($o['notes']) ?></div><?php endif; ?>
      </div>
      <div class="small muted mt-2"><?= e($o['summary']) ?></div>
      <div class="flex between mt-2">
        <div><b style="font-size:18px"><?= money($o['total']) ?></b> <span class="badge <?= $o['payment_method'] === 'cod' ? 'badge-pending' : 'badge-delivered' ?>"><?= $o['payment_method'] === 'cod' ? 'Collect cash' : 'Prepaid' ?></span></div>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <?php if ($o['status'] === 'preparing'): ?><button name="action" value="pickup" class="btn btn-primary">📦 Mark picked up</button>
          <?php elseif ($o['status'] === 'out_for_delivery'): ?><button name="action" value="deliver" class="btn btn-primary" data-confirm="Confirm delivery?">✅ Mark delivered</button>
          <?php else: ?><span class="muted small">Waiting for kitchen…</span><?php endif; ?>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
