<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        if (fetch_val('SELECT COUNT(*) FROM menu_items WHERE category_id = ?', [$id])) flash('danger', 'Cannot delete: this category still has menu items.');
        else { q('DELETE FROM categories WHERE id = ?', [$id]); flash('success', 'Category deleted.'); }
    } else {
        $name = trim($_POST['name'] ?? ''); $emoji = trim($_POST['emoji'] ?? '') ?: '🍽️'; $sort = (int)($_POST['sort_order'] ?? 0);
        try {
            if ($id) q('UPDATE categories SET name=?, emoji=?, sort_order=? WHERE id=?', [$name, $emoji, $sort, $id]);
            else q('INSERT INTO categories (name, emoji, sort_order) VALUES (?,?,?)', [$name, $emoji, $sort]);
            flash('success', 'Category saved.');
        } catch (PDOException $ex) { flash('danger', 'Category name must be unique.'); }
    }
    redirect('admin/categories.php');
}
$cats = fetch_all('SELECT c.*, (SELECT COUNT(*) FROM menu_items m WHERE m.category_id = c.id) AS items FROM categories c ORDER BY sort_order');
$pageTitle = 'Categories';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="grid" style="grid-template-columns:1.5fr 1fr;align-items:start">
  <div class="card" style="padding:0"><table class="table">
    <tr><th></th><th>Category</th><th>Order</th><th>Items</th><th>Actions</th></tr>
    <?php foreach ($cats as $c): ?>
      <tr><td class="ic-cell"><?= $c['emoji'] ?></td><td><b><?= e($c['name']) ?></b></td><td><?= $c['sort_order'] ?></td><td><?= $c['items'] ?></td>
        <td><form method="post" class="flex" style="gap:6px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
          <input class="input" name="name" value="<?= e($c['name']) ?>" style="padding:6px 10px;width:150px"><input class="input" name="emoji" value="<?= e($c['emoji']) ?>" style="padding:6px;width:52px"><input type="hidden" name="sort_order" value="<?= $c['sort_order'] ?>">
          <button class="btn btn-light btn-sm">Save</button><button name="delete" class="btn btn-danger btn-sm" data-confirm="Delete category?">🗑</button></form></td></tr>
    <?php endforeach; ?>
  </table></div>
  <form method="post" class="card"><?= csrf_field() ?><h3>+ New category</h3>
    <div class="form-group"><label>Name</label><input class="input" name="name" required></div>
    <div class="grid g2" style="gap:12px"><div class="form-group"><label>Emoji</label><input class="input" name="emoji" value="🍽️"></div>
      <div class="form-group"><label>Sort order</label><input class="input" type="number" name="sort_order" value="<?= count($cats) + 1 ?>"></div></div>
    <button class="btn btn-primary">Add category</button></form>
</div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
