<?php
$pageTitle = 'Order food online';
require __DIR__ . '/includes/header.php';

$categories = fetch_all('SELECT * FROM categories ORDER BY sort_order LIMIT 8');
$featured   = fetch_all('SELECT * FROM restaurants WHERE featured = 1 ORDER BY rating DESC LIMIT 6');
$popular    = fetch_all('SELECT m.*, r.name AS rname, r.color, r.is_open FROM menu_items m
                         JOIN restaurants r ON r.id = m.restaurant_id
                         WHERE m.is_popular = 1 AND m.is_available = 1
                         ORDER BY (SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi WHERE oi.menu_item_id = m.id) DESC LIMIT 6');
$stats = [
  'restaurants' => fetch_val('SELECT COUNT(*) FROM restaurants'),
  'dishes'      => fetch_val('SELECT COUNT(*) FROM menu_items'),
  'orders'      => fetch_val('SELECT COUNT(*) FROM orders WHERE status = "delivered"'),
];
?>
<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="eyebrow">🔥 Free delivery on orders above <?= money(FREE_DELIVERY_ABOVE) ?></span>
      <h1>Craving something?<br><span>We deliver it hot.</span></h1>
      <p class="lead">Order from the best restaurants in your city, pay the way you like and track your rider live, from the kitchen to your door.</p>
      <form class="search-box" action="<?= url('restaurants.php') ?>">
        <input name="q" placeholder="Search biryani, pizza, burgers, restaurants...">
        <button class="btn btn-primary">Search</button>
      </form>
      <div class="hero-stats">
        <div><b><?= $stats['restaurants'] ?>+</b><span>Restaurants</span></div>
        <div><b><?= $stats['dishes'] ?>+</b><span>Dishes</span></div>
        <div><b><?= $stats['orders'] ?>+</b><span>Orders delivered</span></div>
        <div><b>30 min</b><span>Avg. delivery</span></div>
      </div>
    </div>
    <div class="hero-art">
      <div class="plate">🍔</div>
      <div class="float-card fc1"><span class="ic">🛵</span><div>Rider on the way<small>Arriving in 8 min</small></div></div>
      <div class="float-card fc2"><span class="ic">⭐</span><div>4.8 Rating<small>From 2,000+ foodies</small></div></div>
      <div class="float-card fc3"><span class="ic">🍕</span><div>Pizza Piazza<small>Order #FH26043 confirmed</small></div></div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:20px">
  <div class="container">
    <div class="section-head"><div><h2>What's on your mind?</h2><p>Browse by category</p></div></div>
    <div class="cat-row">
      <?php foreach ($categories as $c): ?>
        <a class="cat" href="<?= url('restaurants.php?cat=' . $c['id']) ?>"><span class="ic"><?= $c['emoji'] ?></span><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:10px">
  <div class="container">
    <div class="section-head">
      <div><h2>Featured restaurants</h2><p>Top rated places loved by our customers</p></div>
      <a class="btn btn-ghost" href="<?= url('restaurants.php') ?>">View all →</a>
    </div>
    <div class="grid g3">
      <?php foreach ($featured as $r) include __DIR__ . '/includes/restaurant_card.php'; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:10px">
  <div class="container">
    <div class="section-head"><div><h2>Most ordered dishes</h2><p>What everyone is eating right now</p></div></div>
    <div class="grid g3">
      <?php foreach ($popular as $m): ?>
        <div class="dish">
          <div class="dish-ic" style="background:<?= e($m['color']) ?>1a"><?= $m['emoji'] ?></div>
          <div class="dish-info">
            <h4><?= e($m['name']) ?></h4>
            <p><?= e($m['rname']) ?></p>
            <div class="flex between"><span class="price"><?= money($m['price']) ?></span>
              <?php if ($m['is_open']): ?><button class="btn btn-primary btn-sm" onclick="FH.cart('add',<?= $m['id'] ?>)">+ Add</button>
              <?php else: ?><span class="badge badge-grey">Closed</span><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid g4">
      <div class="card center"><div style="font-size:44px">🔍</div><h3 class="mt-1">1. Choose</h3><p class="muted small">Pick a restaurant and browse its full menu.</p></div>
      <div class="card center"><div style="font-size:44px">🛒</div><h3 class="mt-1">2. Order</h3><p class="muted small">Add to cart, apply coupons and checkout securely.</p></div>
      <div class="card center"><div style="font-size:44px">👨‍🍳</div><h3 class="mt-1">3. Prepare</h3><p class="muted small">The restaurant confirms and starts cooking.</p></div>
      <div class="card center"><div style="font-size:44px">🛵</div><h3 class="mt-1">4. Track &amp; Enjoy</h3><p class="muted small">Track your rider live until it reaches you.</p></div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
