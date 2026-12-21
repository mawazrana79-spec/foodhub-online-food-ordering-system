<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-13 days'));
$to   = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-13 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to = date('Y-m-d');
$range = [$from . ' 00:00:00', $to . ' 23:59:59'];

$orders = fetch_all('SELECT o.order_no, o.created_at, u.name AS customer, r.name AS restaurant, o.subtotal, o.discount, o.tax, o.delivery_fee, o.total, o.payment_method, o.status
                     FROM orders o JOIN users u ON u.id = o.user_id JOIN restaurants r ON r.id = o.restaurant_id
                     WHERE o.created_at BETWEEN ? AND ? ORDER BY o.created_at DESC', $range);

// CSV export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="foodhub_sales_' . $from . '_to_' . $to . '.csv"');
    $f = fopen('php://output', 'w');
    fputcsv($f, ['Order #', 'Date', 'Customer', 'Restaurant', 'Subtotal', 'Discount', 'Tax', 'Delivery', 'Total', 'Payment', 'Status']);
    foreach ($orders as $o) fputcsv($f, array_values($o));
    exit;
}

$valid = array_filter($orders, fn($o) => $o['status'] !== 'cancelled');
$revenue = array_sum(array_column($valid, 'total'));
$discounts = array_sum(array_column($valid, 'discount'));
$cancelRate = $orders ? round((count($orders) - count($valid)) / count($orders) * 100, 1) : 0;

$daily = fetch_all('SELECT day, orders, revenue FROM v_daily_sales WHERE day BETWEEN ? AND ? ORDER BY day', [$from, $to]);
$max = max(1, ...array_map(fn($d) => (float)$d['revenue'], $daily ?: [['revenue' => 1]]));
$byRest = fetch_all('SELECT r.name, r.emoji, COUNT(o.id) c, SUM(o.total) s FROM orders o JOIN restaurants r ON r.id = o.restaurant_id
                     WHERE o.status <> "cancelled" AND o.created_at BETWEEN ? AND ? GROUP BY r.id ORDER BY s DESC', $range);
$byPay = fetch_all('SELECT payment_method, COUNT(*) c, SUM(total) s FROM orders WHERE status <> "cancelled" AND created_at BETWEEN ? AND ? GROUP BY payment_method ORDER BY s DESC', $range);
$restMax = max(1, $byRest[0]['s'] ?? 1);
$pageTitle = 'Sales Reports';
require __DIR__ . '/../includes/panel_header.php';
?>
<form class="toolbar">
  <label style="margin:0">From</label><input class="input" type="date" name="from" value="<?= e($from) ?>">
  <label style="margin:0">To</label><input class="input" type="date" name="to" value="<?= e($to) ?>">
  <button class="btn btn-dark">Filter</button>
  <a class="btn btn-primary" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=1">⬇ Export CSV</a>
</form>
<div class="grid g4 mb-3">
  <div class="stat"><div class="ic ic-green">💰</div><div><b><?= money($revenue) ?></b><span>Net revenue</span></div></div>
  <div class="stat"><div class="ic ic-orange">🧾</div><div><b><?= count($valid) ?></b><span>Completed / active orders</span></div></div>
  <div class="stat"><div class="ic ic-purple">🎟️</div><div><b><?= money($discounts) ?></b><span>Discounts given</span></div></div>
  <div class="stat"><div class="ic ic-red">❌</div><div><b><?= $cancelRate ?>%</b><span>Cancellation rate</span></div></div>
</div>
<div class="card mb-3"><h3>Daily revenue</h3>
  <div class="chart" style="height:240px"><?php foreach ($daily as $d): ?>
    <div class="col"><div class="barv" data-v="<?= money($d['revenue']) ?> · <?= $d['orders'] ?> orders" style="height:<?= max(2, round($d['revenue'] / $max * 100)) ?>%"></div><span class="lbl"><?= date('d/m', strtotime($d['day'])) ?></span></div>
  <?php endforeach; ?></div></div>
<div class="grid g2 mb-3" style="align-items:start">
  <div class="card"><h3>Revenue by restaurant</h3><?php foreach ($byRest as $r): ?>
    <div class="hbar"><div class="t"><span><?= $r['emoji'] ?> <?= e($r['name']) ?> (<?= $r['c'] ?>)</span><b><?= money($r['s']) ?></b></div><div class="track"><div class="fill" style="width:<?= round($r['s'] / $restMax * 100) ?>%"></div></div></div><?php endforeach; ?></div>
  <div class="card"><h3>Payment methods</h3><table class="table"><tr><th>Method</th><th>Orders</th><th class="right">Amount</th></tr>
    <?php foreach ($byPay as $p): ?><tr><td><?= strtoupper($p['payment_method']) ?></td><td><?= $p['c'] ?></td><td class="right"><b><?= money($p['s']) ?></b></td></tr><?php endforeach; ?></table></div>
</div>
<div class="card" style="padding:0"><div class="table-wrap"><table class="table">
  <tr><th>Order</th><th>Date</th><th>Customer</th><th>Restaurant</th><th>Total</th><th>Payment</th><th>Status</th></tr>
  <?php foreach (array_slice($orders, 0, 25) as $o): ?>
    <tr><td><b>#<?= e($o['order_no']) ?></b></td><td class="small"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></td><td><?= e($o['customer']) ?></td><td class="small"><?= e($o['restaurant']) ?></td><td><b><?= money($o['total']) ?></b></td><td class="small"><?= strtoupper($o['payment_method']) ?></td><td><?= status_badge($o['status']) ?></td></tr>
  <?php endforeach; ?>
</table></div></div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
