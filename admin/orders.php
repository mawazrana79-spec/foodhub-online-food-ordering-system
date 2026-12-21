<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login('admin');

// Allowed transitions (simple state machine)
$next = [
    'pending'          => ['confirmed', 'cancelled'],
    'confirmed'        => ['preparing', 'cancelled'],
    'preparing'        => ['out_for_delivery'],
    'out_for_delivery' => ['delivered'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)$_POST['order_id'];
    $o = fetch_one('SELECT * FROM orders WHERE id = ?', [$id]);
    if ($o) {
        if (!empty($_POST['rider_id'])) {
            $rider = fetch_one('SELECT * FROM users WHERE id = ? AND role = "rider" AND status = "active"', [(int)$_POST['rider_id']]);
            if ($rider) { q('UPDATE orders SET rider_id = ? WHERE id = ?', [$rider['id'], $id]);
                q('INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,?,?,?)', [$id, $o['status'], 'Rider ' . $rider['name'] . ' assigned', $admin['id']]);
                flash('success', "Rider {$rider['name']} assigned to #{$o['order_no']}."); }
        }
        $status = $_POST['status'] ?? '';
        if ($status && in_array($status, $next[$o['status']] ?? [])) {
            if ($status === 'out_for_delivery' && !$o['rider_id'] && empty($_POST['rider_id'])) {
                flash('danger', 'Assign a rider before sending the order out for delivery.');
            } else {
                change_order_status($id, $status, $admin['id'], $status === 'cancelled' ? 'Cancelled by restaurant/admin' : 'Updated by admin');
                if ($status === 'cancelled' && $o['payment_status'] === 'paid') q('UPDATE orders SET payment_status = "refunded" WHERE id = ?', [$id]);
                flash('success', "Order #{$o['order_no']} → " . status_label($status));
            }
        }
    }
    redirect('admin/orders.php?' . http_build_query(['status' => $_GET['status'] ?? '', 'q' => $_GET['q'] ?? '']));
}

$filter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$where = []; $p = [];
if ($filter === 'live') $where[] = 'o.status IN ("pending","confirmed","preparing","out_for_delivery")';
elseif (isset(ORDER_STATUSES[$filter])) { $where[] = 'o.status = ?'; $p[] = $filter; }
if ($search !== '') { $where[] = '(o.order_no LIKE ? OR u.name LIKE ? OR o.phone LIKE ?)'; array_push($p, "%$search%", "%$search%", "%$search%"); }
$orders = fetch_all('SELECT o.*, u.name AS cname, r.name AS rname, r.emoji, rd.name AS rider_name,
                       (SELECT GROUP_CONCAT(CONCAT(qty,"× ",item_name) SEPARATOR ", ") FROM order_items WHERE order_id = o.id) AS summary
                     FROM orders o JOIN users u ON u.id = o.user_id JOIN restaurants r ON r.id = o.restaurant_id
                     LEFT JOIN users rd ON rd.id = o.rider_id ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') .
                    ' ORDER BY FIELD(o.status,"pending","confirmed","preparing","out_for_delivery","delivered","cancelled"), o.created_at DESC LIMIT 100', $p);
$riders = fetch_all('SELECT id, name FROM users WHERE role = "rider" AND status = "active"');
$counts = array_column(fetch_all('SELECT status, COUNT(*) c FROM orders GROUP BY status'), 'c', 'status');
$pageTitle = 'Orders';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="tabs">
  <a href="?status=" class="<?= $filter === '' ? 'active' : '' ?>">All (<?= array_sum($counts) ?>)</a>
  <a href="?status=live" class="<?= $filter === 'live' ? 'active' : '' ?>">🔴 Live</a>
  <?php foreach (ORDER_STATUSES as $k => [$l]): ?><a href="?status=<?= $k ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $l ?> (<?= $counts[$k] ?? 0 ?>)</a><?php endforeach; ?>
</div>
<form class="toolbar"><input type="hidden" name="status" value="<?= e($filter) ?>"><input class="input" name="q" value="<?= e($search) ?>" placeholder="Search order #, customer, phone"><button class="btn btn-dark">Search</button></form>

<div class="card" style="padding:0"><div class="table-wrap"><table class="table">
  <tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Rider</th><th style="width:260px">Action</th></tr>
  <?php foreach ($orders as $o): ?>
  <tr>
    <td><b>#<?= e($o['order_no']) ?></b><div class="small muted"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></div></td>
    <td><?= e($o['cname']) ?><div class="small muted"><?= e($o['phone']) ?></div></td>
    <td style="max-width:240px"><?= $o['emoji'] ?> <b class="small"><?= e($o['rname']) ?></b><div class="small muted"><?= e($o['summary']) ?></div></td>
    <td><b><?= money($o['total']) ?></b><div class="small muted"><?= strtoupper($o['payment_method']) ?> · <?= $o['payment_status'] ?></div></td>
    <td><?= status_badge($o['status']) ?></td>
    <td class="small"><?= $o['rider_name'] ? '🛵 ' . e($o['rider_name']) : '<span class="muted">—</span>' ?></td>
    <td>
      <?php if (isset($next[$o['status']])): ?>
      <form method="post" class="flex" style="gap:6px"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
        <?php if (!$o['rider_id'] && in_array($o['status'], ['confirmed', 'preparing'])): ?>
          <select name="rider_id" style="padding:7px;width:auto;font-size:12px"><option value="">Rider…</option><?php foreach ($riders as $rd): ?><option value="<?= $rd['id'] ?>"><?= e($rd['name']) ?></option><?php endforeach; ?></select>
        <?php endif; ?>
        <?php foreach ($next[$o['status']] as $ns): ?>
          <button name="status" value="<?= $ns ?>" class="btn btn-sm <?= $ns === 'cancelled' ? 'btn-danger' : 'btn-primary' ?>" <?= $ns === 'cancelled' ? 'data-confirm="Cancel this order?"' : '' ?>><?= $ns === 'cancelled' ? '✕' : status_label($ns) ?></button>
        <?php endforeach; ?>
      </form>
      <?php else: ?><a class="btn btn-light btn-sm" href="<?= url('order.php?id=' . $o['id']) ?>">View</a><?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="7" class="center muted" style="padding:40px">No orders found.</td></tr><?php endif; ?>
</table></div></div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
