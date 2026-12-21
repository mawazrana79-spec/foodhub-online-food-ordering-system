<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
$pageTitle = 'Dashboard';

$today = fetch_one('SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN status <> "cancelled" THEN total END),0) s FROM orders WHERE DATE(created_at) = CURDATE()');
$all   = fetch_one('SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN status <> "cancelled" THEN total END),0) s FROM orders');
$live  = fetch_val('SELECT COUNT(*) FROM orders WHERE status IN ("pending","confirmed","preparing","out_for_delivery")');
$cust  = fetch_val('SELECT COUNT(*) FROM users WHERE role = "customer"');
$avg   = $all['c'] ? $all['s'] / max(1, fetch_val('SELECT COUNT(*) FROM orders WHERE status <> "cancelled"')) : 0;

// Last 7 days revenue (from the v_daily_sales view)
$rows = fetch_all('SELECT day, orders, revenue FROM v_daily_sales WHERE day >= CURDATE() - INTERVAL 6 DAY');
$map = []; foreach ($rows as $r) $map[$r['day']] = $r;
$days = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[$d] = (float)($map[$d]['revenue'] ?? 0); }
$max = max(1, max($days));

$byStatus = fetch_all('SELECT status, COUNT(*) c FROM orders GROUP BY status');
$topItems = fetch_all('SELECT item_name, SUM(qty) q, SUM(qty*price) rev FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> "cancelled" GROUP BY item_name ORDER BY q DESC LIMIT 5');
$topQ = max(1, $topItems[0]['q'] ?? 1);
$recent = fetch_all('SELECT o.*, u.name AS cname, r.name AS rname, r.emoji FROM orders o JOIN users u ON u.id = o.user_id JOIN restaurants r ON r.id = o.restaurant_id ORDER BY o.created_at DESC LIMIT 7');

require __DIR__ . '/../includes/panel_header.php';
?>
<div class="grid g4 mb-3">
  <div class="stat"><div class="ic ic-orange">💰</div><div><b><?= money($today['s']) ?></b><span>Today's revenue (<?= $today['c'] ?> orders)</span></div></div>
  <div class="stat"><div class="ic ic-blue">🛵</div><div><b><?= $live ?></b><span>Live orders now</span></div></div>
  <div class="stat"><div class="ic ic-green">📈</div><div><b><?= money($all['s']) ?></b><span>Total revenue (<?= $all['c'] ?> orders)</span></div></div>
  <div class="stat"><div class="ic ic-purple">👥</div><div><b><?= $cust ?></b><span>Customers · Avg order <?= money($avg) ?></span></div></div>
</div>

<div class="grid" style="grid-template-columns:1.6fr 1fr">
  <div class="card">
    <div class="flex between"><h3 style="margin:0">Revenue — last 7 days</h3><a class="btn btn-ghost btn-sm" href="reports.php">Full report →</a></div>
    <div class="chart">
      <?php foreach ($days as $d => $v): ?>
        <div class="col"><div class="barv" data-v="<?= money($v) ?>" style="height:<?= max(2, round($v / $max * 100)) ?>%"></div><span class="lbl"><?= date('D d', strtotime($d)) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <h3>🔥 Top selling items</h3>
    <?php foreach ($topItems as $t): ?>
      <div class="hbar"><div class="t"><span><?= e($t['item_name']) ?></span><b><?= $t['q'] ?> sold</b></div><div class="track"><div class="fill" style="width:<?= round($t['q'] / $topQ * 100) ?>%"></div></div></div>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid mt-3" style="grid-template-columns:1.6fr 1fr;align-items:start">
  <div class="card">
    <div class="flex between mb-2"><h3 style="margin:0">Recent orders</h3><a class="btn btn-ghost btn-sm" href="orders.php">Manage orders →</a></div>
    <div class="table-wrap"><table class="table">
      <tr><th>Order</th><th>Customer</th><th>Restaurant</th><th>Total</th><th>Status</th></tr>
      <?php foreach ($recent as $o): ?>
        <tr><td><b>#<?= e($o['order_no']) ?></b><div class="small muted"><?= time_ago($o['created_at']) ?></div></td>
          <td><?= e($o['cname']) ?></td><td><?= $o['emoji'] ?> <?= e($o['rname']) ?></td><td><b><?= money($o['total']) ?></b></td><td><?= status_badge($o['status']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  </div>
  <div class="card">
    <h3>Orders by status</h3>
    <?php $tot = max(1, array_sum(array_column($byStatus, 'c'))); foreach ($byStatus as $s): ?>
      <div class="flex between" style="padding:8px 0;border-bottom:1px solid var(--line)"><?= status_badge($s['status']) ?><b><?= $s['c'] ?> <span class="muted small">(<?= round($s['c'] / $tot * 100) ?>%)</span></b></div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
