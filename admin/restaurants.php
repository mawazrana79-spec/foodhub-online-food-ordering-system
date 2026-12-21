<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        q('DELETE FROM restaurants WHERE id = ?', [$id]);
        flash('success', 'Restaurant deleted.');
    } elseif (isset($_POST['toggle'])) {
        q('UPDATE restaurants SET is_open = 1 - is_open WHERE id = ?', [$id]);
        flash('success', 'Restaurant status updated.');
    } else {
        $f = ['name', 'cuisine', 'description', 'address', 'phone', 'emoji', 'color', 'delivery_time', 'delivery_fee', 'min_order'];
        $v = array_map(fn($k) => trim($_POST[$k] ?? ''), $f);
        if (strlen($v[0]) < 2 || !is_numeric($v[8]) || !is_numeric($v[9])) {
            flash('danger', 'Please fill name, delivery fee and min order correctly.');
        } else {
            $featured = isset($_POST['featured']) ? 1 : 0;
            if ($id) { q('UPDATE restaurants SET ' . implode(',', array_map(fn($k) => "$k = ?", $f)) . ', featured = ? WHERE id = ?', [...$v, $featured, $id]); flash('success', 'Restaurant updated.'); }
            else     { q('INSERT INTO restaurants (' . implode(',', $f) . ', featured) VALUES (' . rtrim(str_repeat('?,', count($f)), ',') . ', ?)', [...$v, $featured]); flash('success', 'Restaurant added.'); }
        }
    }
    redirect('admin/restaurants.php');
}
$rows = fetch_all('SELECT p.*, r.* FROM restaurants r JOIN v_restaurant_performance p ON p.id = r.id ORDER BY r.id');
$edit = isset($_GET['edit']) ? fetch_one('SELECT * FROM restaurants WHERE id = ?', [(int)$_GET['edit']]) : null;
$pageTitle = 'Restaurants';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="flex between mb-2"><p class="muted"><?= count($rows) ?> restaurants on the platform</p><button class="btn btn-primary" onclick="FH.openModal('rmodal')">+ Add restaurant</button></div>
<div class="card" style="padding:0"><div class="table-wrap"><table class="table">
  <tr><th></th><th>Restaurant</th><th>Rating</th><th>Delivery</th><th>Orders</th><th>Revenue</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td class="ic-cell"><?= $r['emoji'] ?></td>
    <td><b><?= e($r['name']) ?></b> <?= $r['featured'] ? '<span class="badge badge-soft">Featured</span>' : '' ?><div class="small muted"><?= e($r['cuisine']) ?></div></td>
    <td>★ <?= $r['rating'] ?></td>
    <td class="small"><?= e($r['delivery_time']) ?> min<br><?= money($r['delivery_fee']) ?></td>
    <td><?= $r['orders'] ?></td><td><b><?= money($r['revenue']) ?></b></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="toggle" class="btn btn-sm <?= $r['is_open'] ? 'btn-success' : 'btn-danger' ?>"><?= $r['is_open'] ? '● Open' : '● Closed' ?></button></form></td>
    <td class="flex" style="gap:6px"><a class="btn btn-light btn-sm" href="?edit=<?= $r['id'] ?>">Edit</a><a class="btn btn-light btn-sm" href="menu.php?restaurant=<?= $r['id'] ?>">Menu</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button name="delete" class="btn btn-danger btn-sm" data-confirm="Delete this restaurant and all its menu items?">🗑</button></form></td>
  </tr>
  <?php endforeach; ?>
</table></div></div>

<div class="modal <?= $edit ? 'show' : '' ?>" id="rmodal"><form method="post" class="card"><?= csrf_field() ?>
  <h3><?= $edit ? 'Edit restaurant' : 'Add restaurant' ?></h3><input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
  <div class="grid g2" style="gap:12px">
    <div class="form-group"><label>Name</label><input class="input" name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
    <div class="form-group"><label>Cuisine</label><input class="input" name="cuisine" required value="<?= e($edit['cuisine'] ?? '') ?>" placeholder="Pakistani · Biryani"></div>
  </div>
  <div class="form-group"><label>Description</label><textarea name="description"><?= e($edit['description'] ?? '') ?></textarea></div>
  <div class="grid g2" style="gap:12px">
    <div class="form-group"><label>Address</label><input class="input" name="address" value="<?= e($edit['address'] ?? '') ?>"></div>
    <div class="form-group"><label>Phone</label><input class="input" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
    <div class="form-group"><label>Emoji icon</label><input class="input" name="emoji" value="<?= e($edit['emoji'] ?? '🍽️') ?>"></div>
    <div class="form-group"><label>Brand colour</label><input class="input" type="color" name="color" value="<?= e($edit['color'] ?? '#ff5a1f') ?>" style="height:46px"></div>
    <div class="form-group"><label>Delivery time (min)</label><input class="input" name="delivery_time" value="<?= e($edit['delivery_time'] ?? '30-40') ?>"></div>
    <div class="form-group"><label>Delivery fee</label><input class="input" type="number" name="delivery_fee" value="<?= e($edit['delivery_fee'] ?? 100) ?>"></div>
    <div class="form-group"><label>Minimum order</label><input class="input" type="number" name="min_order" value="<?= e($edit['min_order'] ?? 300) ?>"></div>
    <label class="flex"><input type="checkbox" name="featured" <?= !empty($edit['featured']) ? 'checked' : '' ?>> Featured on home page</label>
  </div>
  <div class="flex mt-2"><button class="btn btn-primary">Save</button><a class="btn btn-ghost" href="restaurants.php">Cancel</a></div>
</form></div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
