<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$r = fetch_one('SELECT * FROM restaurants WHERE id = ?', [$id]);
if (!$r) { http_response_code(404); $pageTitle = 'Not found'; require __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="card empty"><div class="ic">😕</div><h3>Restaurant not found</h3></div></div>';
    require __DIR__ . '/includes/footer.php'; exit; }

$pageTitle = $r['name'];
$items = fetch_all('SELECT m.*, c.name AS cname, c.emoji AS cemoji FROM menu_items m
                    JOIN categories c ON c.id = m.category_id
                    WHERE m.restaurant_id = ? ORDER BY c.sort_order, m.is_popular DESC, m.name', [$id]);
$menu = [];
foreach ($items as $it) $menu[$it['cname']][] = $it;

$reviews = fetch_all('SELECT v.*, u.name FROM reviews v JOIN users u ON u.id = v.user_id
                      WHERE v.restaurant_id = ? ORDER BY v.created_at DESC LIMIT 6', [$id]);
$cartInfo = cart();
$inCart = $cartInfo['restaurant_id'] == $id ? $cartInfo['items'] : [];
$cd = $inCart ? cart_details() : null;

require __DIR__ . '/includes/header.php';
?>
<section class="r-hero" style="background:linear-gradient(120deg,<?= e($r['color']) ?>,<?= e($r['color']) ?>bb)">
  <div class="container">
    <div class="big-ic"><?= $r['emoji'] ?></div>
    <div>
      <div class="flex"><h1><?= e($r['name']) ?></h1><?= $r['is_open'] ? '<span class="badge badge-delivered">Open now</span>' : '<span class="badge badge-cancelled">Closed</span>' ?></div>
      <p><?= e($r['description']) ?></p>
      <div class="r-meta mt-1">
        <span>★ <?= e($r['rating']) ?> (<?= (int)$r['rating_count'] ?>+ ratings)</span>
        <span>🍴 <?= e($r['cuisine']) ?></span><span>⏱ <?= e($r['delivery_time']) ?> min</span>
        <span>🛵 <?= money($r['delivery_fee']) ?> delivery</span><span>🧾 Min order <?= money($r['min_order']) ?></span>
        <span>📍 <?= e($r['address']) ?></span>
      </div>
    </div>
  </div>
</section>

<div class="container menu-layout">
  <nav class="menu-nav">
    <b class="small muted" style="padding:0 14px 6px">MENU</b>
    <?php foreach ($menu as $cname => $list): ?>
      <a href="#cat-<?= md5($cname) ?>"><?= $list[0]['cemoji'] . ' ' . e($cname) ?> (<?= count($list) ?>)</a>
    <?php endforeach; ?>
    <a href="#reviews">⭐ Reviews</a>
  </nav>

  <div>
    <?php foreach ($menu as $cname => $list): ?>
      <div class="menu-sec" id="cat-<?= md5($cname) ?>">
        <h3><?= $list[0]['cemoji'] . ' ' . e($cname) ?></h3>
        <div class="grid" style="gap:12px">
          <?php foreach ($list as $m): ?>
            <div class="dish" style="<?= $m['is_available'] ? '' : 'opacity:.55' ?>">
              <div class="dish-ic" style="background:<?= e($r['color']) ?>1a"><?= $m['emoji'] ?></div>
              <div class="dish-info">
                <div class="flex"><h4><?= e($m['name']) ?></h4>
                  <?php if ($m['is_popular']): ?><span class="badge badge-soft">🔥 Popular</span><?php endif; ?>
                  <?php if ($m['is_veg']): ?><span class="badge badge-veg">Veg</span><?php endif; ?>
                </div>
                <p><?= e($m['description']) ?></p>
                <span class="price"><?= money($m['price']) ?></span>
              </div>
              <?php if (!$m['is_available']): ?><span class="badge badge-grey">Sold out</span>
              <?php elseif (!$r['is_open']): ?><span class="badge badge-grey">Closed</span>
              <?php else: ?><button class="btn btn-primary btn-sm" onclick="FH.cart('add',<?= $m['id'] ?>)">+ Add</button><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="menu-sec" id="reviews">
      <h3>⭐ Customer reviews</h3>
      <?php if (!$reviews): ?><p class="muted">No reviews yet. Be the first to order and review!</p><?php endif; ?>
      <div class="grid g2" style="gap:12px">
        <?php foreach ($reviews as $v): ?>
          <div class="card" style="padding:18px">
            <div class="flex between"><b><?= e($v['name']) ?></b><?= stars($v['rating']) ?></div>
            <p class="small mt-1"><?= e($v['comment']) ?></p>
            <small class="muted"><?= time_ago($v['created_at']) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <aside class="side-cart">
    <div class="card">
      <h3>🛒 Your order</h3>
      <div id="mini-cart">
        <?php if (!$cd || !$cd['items']): ?>
          <div class="empty" style="padding:30px 0"><div class="ic" style="font-size:54px">🛒</div><p class="muted">Your cart is empty</p></div>
        <?php else: foreach ($cd['items'] as $i): ?>
          <div class="cart-line"><div style="flex:1"><b style="font-size:14px"><?= e($i['name']) ?></b><div class="muted small"><?= money($i['price']) ?> × <?= $i['qty'] ?></div></div>
            <div class="qty"><button onclick="FH.cart('dec',<?= $i['id'] ?>)">−</button><span><?= $i['qty'] ?></span><button onclick="FH.cart('inc',<?= $i['id'] ?>)">+</button></div></div>
        <?php endforeach; ?>
          <div class="sum-row total"><span>Subtotal</span><span><?= money($cd['subtotal']) ?></span></div>
          <a class="btn btn-primary btn-block mt-2" href="<?= url('cart.php') ?>">Go to cart →</a>
        <?php endif; ?>
      </div>
    </div>
  </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
