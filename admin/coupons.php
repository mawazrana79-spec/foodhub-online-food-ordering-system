<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['toggle'])) { q('UPDATE coupons SET active = 1 - active WHERE id = ?', [$id]); flash('success', 'Coupon updated.'); }
    elseif (isset($_POST['delete'])) { q('DELETE FROM coupons WHERE id = ?', [$id]); flash('success', 'Coupon deleted.'); }
    else {
        $code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $_POST['code'] ?? ''));
        $type = $_POST['type'] === 'flat' ? 'flat' : 'percent';
        $val  = (float)$_POST['value'];
        if (strlen($code) < 4 || $val <= 0 || ($type === 'percent' && $val > 90)) flash('danger', 'Enter a valid code (4+ chars) and value (percent max 90).');
        else try {
            q('INSERT INTO coupons (code, description, type, value, min_order, max_discount, usage_limit, expires_at) VALUES (?,?,?,?,?,?,?,?)',
              [$code, trim($_POST['description']), $type, $val, (float)$_POST['min_order'], (float)$_POST['max_discount'], (int)$_POST['usage_limit'], $_POST['expires_at'] ?: null]);
            flash('success', "Coupon $code created.");
        } catch (PDOException $ex) { flash('danger', 'Coupon code already exists.'); }
    }
    redirect('admin/coupons.php');
}
$coupons = fetch_all('SELECT * FROM coupons ORDER BY active DESC, id DESC');
$pageTitle = 'Coupons';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="grid" style="grid-template-columns:1.7fr 1fr;align-items:start">
  <div class="card" style="padding:0"><div class="table-wrap"><table class="table">
    <tr><th>Code</th><th>Discount</th><th>Min order</th><th>Used</th><th>Expires</th><th>Status</th><th></th></tr>
    <?php foreach ($coupons as $c): $expired = $c['expires_at'] && $c['expires_at'] < date('Y-m-d'); ?>
      <tr><td><b style="color:var(--brand)"><?= e($c['code']) ?></b><div class="small muted"><?= e($c['description']) ?></div></td>
        <td><?= $c['type'] === 'percent' ? (float)$c['value'] . '%' : money($c['value']) ?><?= $c['max_discount'] > 0 ? '<div class="small muted">max ' . money($c['max_discount']) . '</div>' : '' ?></td>
        <td><?= money($c['min_order']) ?></td><td><?= $c['used_count'] ?><?= $c['usage_limit'] ? ' / ' . $c['usage_limit'] : '' ?></td>
        <td class="small"><?= $c['expires_at'] ? date('d M Y', strtotime($c['expires_at'])) : '—' ?> <?= $expired ? '<span class="badge badge-cancelled">Expired</span>' : '' ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button name="toggle" class="btn btn-sm <?= $c['active'] ? 'btn-success' : 'btn-danger' ?>"><?= $c['active'] ? 'Active' : 'Inactive' ?></button></form></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button name="delete" class="btn btn-light btn-sm" data-confirm="Delete coupon?">🗑</button></form></td></tr>
    <?php endforeach; ?>
  </table></div></div>
  <form method="post" class="card"><?= csrf_field() ?><h3>🎟️ Create coupon</h3>
    <div class="grid g2" style="gap:12px">
      <div class="form-group"><label>Code</label><input class="input" name="code" required placeholder="EID30" style="text-transform:uppercase"></div>
      <div class="form-group"><label>Type</label><select name="type"><option value="percent">Percent %</option><option value="flat">Flat Rs.</option></select></div>
      <div class="form-group"><label>Value</label><input class="input" type="number" name="value" required></div>
      <div class="form-group"><label>Min order</label><input class="input" type="number" name="min_order" value="0"></div>
      <div class="form-group"><label>Max discount</label><input class="input" type="number" name="max_discount" value="0"></div>
      <div class="form-group"><label>Usage limit (0 = ∞)</label><input class="input" type="number" name="usage_limit" value="0"></div>
    </div>
    <div class="form-group"><label>Description</label><input class="input" name="description"></div>
    <div class="form-group"><label>Expiry date</label><input class="input" type="date" name="expires_at"></div>
    <button class="btn btn-primary btn-block">Create coupon</button></form>
</div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
