<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['save_profile'])) {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? ''); $address = trim($_POST['address'] ?? '');
        if (mb_strlen($name) < 3 || !preg_match('/^03\d{2}-?\d{7}$/', $phone)) flash('danger', 'Please enter a valid name and phone (03XX-XXXXXXX).');
        else { q('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?', [$name, $phone, $address, $u['id']]); flash('success', 'Profile updated.'); }
    }
    if (isset($_POST['change_password'])) {
        if (!password_verify($_POST['current'] ?? '', $u['password'])) flash('danger', 'Current password is wrong.');
        elseif (strlen($_POST['new'] ?? '') < 6) flash('danger', 'New password must be at least 6 characters.');
        else { q('UPDATE users SET password = ? WHERE id = ?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]); flash('success', 'Password changed successfully.'); }
    }
    redirect('profile.php');
}
$stats = fetch_one('SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN status <> "cancelled" THEN total END),0) s FROM orders WHERE user_id = ?', [$u['id']]);
$fav = fetch_one('SELECT r.name, r.emoji, COUNT(*) c FROM orders o JOIN restaurants r ON r.id = o.restaurant_id WHERE o.user_id = ? GROUP BY r.id ORDER BY c DESC LIMIT 1', [$u['id']]);
$pageTitle = 'My profile';
require __DIR__ . '/includes/header.php';
?>
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="section-head"><div><h2>👤 My profile</h2><p>Member since <?= date('M Y', strtotime($u['created_at'])) ?></p></div></div>
    <div class="grid g3 mb-3">
      <div class="stat"><div class="ic ic-orange">🧾</div><div><b><?= $stats['c'] ?></b><span>Orders placed</span></div></div>
      <div class="stat"><div class="ic ic-green">💰</div><div><b><?= money($stats['s']) ?></b><span>Total spent</span></div></div>
      <div class="stat"><div class="ic ic-purple"><?= $fav['emoji'] ?? '❤️' ?></div><div><b style="font-size:17px"><?= e($fav['name'] ?? '—') ?></b><span>Favourite restaurant</span></div></div>
    </div>
    <div class="grid g2" style="align-items:start">
      <form method="post" class="card"><?= csrf_field() ?>
        <h3>Personal information</h3>
        <div class="form-group"><label>Full name</label><input class="input" name="name" value="<?= e($u['name']) ?>"></div>
        <div class="form-group"><label>Email (cannot be changed)</label><input class="input" value="<?= e($u['email']) ?>" disabled></div>
        <div class="form-group"><label>Phone</label><input class="input" name="phone" value="<?= e($u['phone']) ?>"></div>
        <div class="form-group"><label>Default delivery address</label><textarea name="address"><?= e($u['address']) ?></textarea></div>
        <button name="save_profile" class="btn btn-primary">Save changes</button>
      </form>
      <form method="post" class="card"><?= csrf_field() ?>
        <h3>🔒 Change password</h3>
        <div class="form-group"><label>Current password</label><input class="input" type="password" name="current" required></div>
        <div class="form-group"><label>New password</label><input class="input" type="password" name="new" required minlength="6"></div>
        <button name="change_password" class="btn btn-dark">Update password</button>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
