<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
$rid = (int)($_GET['restaurant'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) { q('DELETE FROM menu_items WHERE id = ?', [$id]); flash('success', 'Item deleted.'); }
    elseif (isset($_POST['toggle'])) { q('UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?', [$id]); flash('success', 'Availability updated.'); }
    else {
        $data = [(int)$_POST['restaurant_id'], (int)$_POST['category_id'], trim($_POST['name']), trim($_POST['description']),
                 (float)$_POST['price'], trim($_POST['emoji']) ?: '🍽️', isset($_POST['is_veg']) ? 1 : 0, isset($_POST['is_popular']) ? 1 : 0];
        if (strlen($data[2]) < 2 || $data[4] <= 0) flash('danger', 'Name and a valid price are required.');
        elseif ($id) { q('UPDATE menu_items SET restaurant_id=?, category_id=?, name=?, description=?, price=?, emoji=?, is_veg=?, is_popular=? WHERE id=?', [...$data, $id]); flash('success', 'Menu item updated.'); }
        else { q('INSERT INTO menu_items (restaurant_id, category_id, name, description, price, emoji, is_veg, is_popular) VALUES (?,?,?,?,?,?,?,?)', $data); flash('success', 'Menu item added.'); }
    }
    redirect('admin/menu.php' . ($rid ? "?restaurant=$rid" : ''));
}
$restaurants = fetch_all('SELECT id, name, emoji FROM restaurants ORDER BY name');
$categories  = fetch_all('SELECT * FROM categories ORDER BY sort_order');
$items = fetch_all('SELECT m.*, r.name AS rname, c.name AS cname,
                      (SELECT COALESCE(SUM(qty),0) FROM order_items WHERE menu_item_id = m.id) AS sold
                    FROM menu_items m JOIN restaurants r ON r.id = m.restaurant_id JOIN categories c ON c.id = m.category_id ' .
                   ($rid ? 'WHERE m.restaurant_id = ? ' : '') . 'ORDER BY r.name, c.sort_order, m.name', $rid ? [$rid] : []);
$edit = isset($_GET['edit']) ? fetch_one('SELECT * FROM menu_items WHERE id = ?', [(int)$_GET['edit']]) : null;
$pageTitle = 'Menu Items';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="flex between mb-2 wrap">
  <form class="toolbar" style="margin:0"><select name="restaurant" onchange="this.form.submit()"><option value="0">All restaurants</option>
    <?php foreach ($restaurants as $r): ?><option value="<?= $r['id'] ?>" <?= $rid == $r['id'] ? 'selected' : '' ?>><?= $r['emoji'] . ' ' . e($r['name']) ?></option><?php endforeach; ?></select>
    <span class="muted small"><?= count($items) ?> items</span></form>
  <button class="btn btn-primary" onclick="FH.openModal('mmodal')">+ Add menu item</button>
</div>
<div class="card" style="padding:0"><div class="table-wrap"><table class="table">
  <tr><th></th><th>Item</th><th>Restaurant</th><th>Category</th><th>Price</th><th>Sold</th><th>Available</th><th>Actions</th></tr>
  <?php foreach ($items as $m): ?>
  <tr>
    <td class="ic-cell"><?= $m['emoji'] ?></td>
    <td><b><?= e($m['name']) ?></b> <?= $m['is_popular'] ? '<span class="badge badge-soft">Popular</span>' : '' ?> <?= $m['is_veg'] ? '<span class="badge badge-veg">Veg</span>' : '' ?><div class="small muted" style="max-width:280px"><?= e($m['description']) ?></div></td>
    <td class="small"><?= e($m['rname']) ?></td><td class="small"><?= e($m['cname']) ?></td>
    <td><b><?= money($m['price']) ?></b></td><td><?= $m['sold'] ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button name="toggle" class="btn btn-sm <?= $m['is_available'] ? 'btn-success' : 'btn-danger' ?>"><?= $m['is_available'] ? 'In stock' : 'Sold out' ?></button></form></td>
    <td class="flex" style="gap:6px"><a class="btn btn-light btn-sm" href="?edit=<?= $m['id'] ?>&restaurant=<?= $rid ?>">Edit</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button name="delete" class="btn btn-danger btn-sm" data-confirm="Delete this item?">🗑</button></form></td>
  </tr>
  <?php endforeach; ?>
</table></div></div>

<div class="modal <?= $edit ? 'show' : '' ?>" id="mmodal"><form method="post" class="card"><?= csrf_field() ?>
  <h3><?= $edit ? 'Edit menu item' : 'Add menu item' ?></h3><input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
  <div class="grid g2" style="gap:12px">
    <div class="form-group"><label>Restaurant</label><select name="restaurant_id"><?php foreach ($restaurants as $r): ?><option value="<?= $r['id'] ?>" <?= ($edit['restaurant_id'] ?? $rid) == $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Category</label><select name="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Item name</label><input class="input" name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
    <div class="form-group"><label>Price (Rs.)</label><input class="input" type="number" name="price" required min="1" value="<?= e($edit['price'] ?? '') ?>"></div>
  </div>
  <div class="form-group"><label>Description</label><input class="input" name="description" value="<?= e($edit['description'] ?? '') ?>"></div>
  <div class="grid g3" style="gap:12px;align-items:center">
    <div class="form-group"><label>Emoji</label><input class="input" name="emoji" value="<?= e($edit['emoji'] ?? '🍽️') ?>"></div>
    <label class="flex"><input type="checkbox" name="is_veg" <?= !empty($edit['is_veg']) ? 'checked' : '' ?>> Vegetarian</label>
    <label class="flex"><input type="checkbox" name="is_popular" <?= !empty($edit['is_popular']) ? 'checked' : '' ?>> Popular</label>
  </div>
  <div class="flex mt-2"><button class="btn btn-primary">Save</button><a class="btn btn-ghost" href="menu.php?restaurant=<?= $rid ?>">Cancel</a></div>
</form></div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
