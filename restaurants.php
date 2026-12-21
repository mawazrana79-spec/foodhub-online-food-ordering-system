<?php
$pageTitle = 'Restaurants';
require __DIR__ . '/includes/header.php';

$q    = trim($_GET['q'] ?? '');
$cat  = (int)($_GET['cat'] ?? 0);
$sort = $_GET['sort'] ?? 'featured';
$open = isset($_GET['open']);

$where = []; $params = [];
if ($q !== '') {
    // search restaurant name / cuisine OR any dish name
    $where[] = '(r.name LIKE ? OR r.cuisine LIKE ? OR EXISTS (SELECT 1 FROM menu_items m WHERE m.restaurant_id = r.id AND m.name LIKE ?))';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($cat) {
    $where[] = 'EXISTS (SELECT 1 FROM menu_items m WHERE m.restaurant_id = r.id AND m.category_id = ?)';
    $params[] = $cat;
}
if ($open) $where[] = 'r.is_open = 1';

$order = [
    'rating'   => 'r.rating DESC',
    'fee'      => 'r.delivery_fee ASC',
    'time'     => 'CAST(r.delivery_time AS UNSIGNED) ASC',
    'featured' => 'r.is_open DESC, r.featured DESC, r.rating DESC',
][$sort] ?? 'r.featured DESC';

$sql = 'SELECT r.* FROM restaurants r' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $order";
$restaurants = fetch_all($sql, $params);
$categories  = fetch_all('SELECT * FROM categories ORDER BY sort_order');
?>
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="section-head">
      <div>
        <h2><?= $q ? 'Results for “' . e($q) . '”' : 'All restaurants' ?></h2>
        <p><?= count($restaurants) ?> restaurant(s) delivering to you</p>
      </div>
    </div>

    <form class="toolbar">
      <input class="input" name="q" value="<?= e($q) ?>" placeholder="Search restaurant or dish..." style="min-width:260px">
      <select name="cat">
        <option value="0">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= $c['emoji'] . ' ' . e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort">
        <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Sort: Recommended</option>
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option>
        <option value="time" <?= $sort === 'time' ? 'selected' : '' ?>>Fastest delivery</option>
        <option value="fee" <?= $sort === 'fee' ? 'selected' : '' ?>>Lowest delivery fee</option>
      </select>
      <label class="flex" style="margin:0"><input type="checkbox" name="open" <?= $open ? 'checked' : '' ?>> Open now</label>
      <button class="btn btn-primary">Apply</button>
      <?php if ($q || $cat || $open): ?><a class="btn btn-ghost" href="<?= url('restaurants.php') ?>">Clear</a><?php endif; ?>
    </form>

    <div class="cat-row mb-3" style="grid-template-columns:repeat(10,1fr)">
      <?php foreach ($categories as $c): ?>
        <a class="cat <?= $cat == $c['id'] ? 'active' : '' ?>" href="<?= url('restaurants.php?cat=' . $c['id']) ?>"><span class="ic"><?= $c['emoji'] ?></span><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (!$restaurants): ?>
      <div class="card empty"><div class="ic">🍽️</div><h3>No restaurants found</h3><p class="muted">Try a different search or category.</p></div>
    <?php else: ?>
      <div class="grid g4">
        <?php foreach ($restaurants as $r) include __DIR__ . '/includes/restaurant_card.php'; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
