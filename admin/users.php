<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['toggle']) && $id !== (int)$admin['id']) {
        q('UPDATE users SET status = IF(status = "active", "blocked", "active") WHERE id = ?', [$id]);
        flash('success', 'User status updated.');
    } elseif (isset($_POST['add_rider'])) {
        $email = strtolower(trim($_POST['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($_POST['password']) < 6) flash('danger', 'Valid email and 6+ char password required.');
        elseif (fetch_val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) flash('danger', 'Email already exists.');
        else { q('INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?, "rider")', [trim($_POST['name']), $email, trim($_POST['phone']), password_hash($_POST['password'], PASSWORD_DEFAULT)]);
               flash('success', 'Rider account created.'); }
    }
    redirect('admin/users.php?role=' . urlencode($_GET['role'] ?? ''));
}
$role = $_GET['role'] ?? '';
$users = fetch_all('SELECT u.*,
                      (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders,
                      (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id = u.id AND o.status <> "cancelled") AS spent,
                      (SELECT COUNT(*) FROM orders o WHERE o.rider_id = u.id AND o.status = "delivered") AS deliveries
                    FROM users u ' . (in_array($role, ['customer', 'rider', 'admin']) ? 'WHERE role = ? ' : '') . 'ORDER BY role, created_at DESC',
                   in_array($role, ['customer', 'rider', 'admin']) ? [$role] : []);
$pageTitle = 'Users & Riders';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="flex between wrap mb-2">
  <div class="tabs" style="margin:0"><?php foreach (['' => 'All', 'customer' => 'Customers', 'rider' => 'Riders', 'admin' => 'Admins'] as $k => $l): ?><a href="?role=<?= $k ?>" class="<?= $role === $k ? 'active' : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
  <button class="btn btn-primary" onclick="FH.openModal('ridermodal')">+ Add rider</button>
</div>
<div class="card" style="padding:0"><div class="table-wrap"><table class="table">
  <tr><th>User</th><th>Role</th><th>Phone</th><th>Activity</th><th>Joined</th><th>Status</th></tr>
  <?php foreach ($users as $x): ?>
    <tr><td class="flex"><span class="avatar" style="width:36px;height:36px;font-size:14px"><?= e(mb_substr($x['name'], 0, 1)) ?></span><div><b><?= e($x['name']) ?></b><div class="small muted"><?= e($x['email']) ?></div></div></td>
      <td><span class="badge <?= ['admin' => 'badge-cancelled', 'rider' => 'badge-out_for_delivery', 'customer' => 'badge-confirmed'][$x['role']] ?>"><?= ucfirst($x['role']) ?></span></td>
      <td class="small"><?= e($x['phone']) ?></td>
      <td class="small"><?= $x['role'] === 'rider' ? $x['deliveries'] . ' deliveries' : ($x['role'] === 'customer' ? $x['orders'] . ' orders · ' . money($x['spent']) : '—') ?></td>
      <td class="small"><?= date('d M Y', strtotime($x['created_at'])) ?></td>
      <td><?php if ($x['id'] != $admin['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="toggle" class="btn btn-sm <?= $x['status'] === 'active' ? 'btn-success' : 'btn-danger' ?>"><?= $x['status'] === 'active' ? 'Active' : 'Blocked' ?></button></form><?php else: ?><span class="muted small">You</span><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div></div>
<div class="modal" id="ridermodal"><form method="post" class="card"><?= csrf_field() ?><h3>🛵 Add new rider</h3>
  <div class="form-group"><label>Name</label><input class="input" name="name" required></div>
  <div class="grid g2" style="gap:12px"><div class="form-group"><label>Email</label><input class="input" type="email" name="email" required></div>
  <div class="form-group"><label>Phone</label><input class="input" name="phone" required></div></div>
  <div class="form-group"><label>Password</label><input class="input" type="password" name="password" required minlength="6"></div>
  <div class="flex"><button name="add_rider" class="btn btn-primary">Create rider</button><button type="button" class="btn btn-ghost" onclick="FH.closeModal('ridermodal')">Cancel</button></div></form></div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
