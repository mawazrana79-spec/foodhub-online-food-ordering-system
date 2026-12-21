<?php
require_once __DIR__ . '/includes/functions.php';

// Apply / remove coupon (normal form POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['remove_coupon'])) {
        unset($_SESSION['coupon']);
        flash('info', 'Coupon removed.');
    } else {
        $code = strtoupper(trim($_POST['coupon'] ?? ''));
        $d = cart_details();
        [$ok, $res] = validate_coupon($code, $d['subtotal']);
        if ($ok) { $_SESSION['coupon'] = $code; flash('success', "Coupon $code applied! You saved " . money($res['discount_amount']) . '.'); }
        else flash('danger', $res);
    }
    redirect('cart.php');
}

$pageTitle = 'Your cart';
$d = cart_details();
$coupons = fetch_all('SELECT * FROM coupons WHERE active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) ORDER BY min_order LIMIT 3');
require __DIR__ . '/includes/header.php';
?>
<script>document.body.dataset.reload = 'cart';</script>
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="section-head"><div><h2>🛒 Your cart</h2><p><?= cart_count() ?> item(s)</p></div></div>

    <?php if (!$d['items']): ?>
      <div class="card empty">
        <div class="ic">🛒</div><h3>Your cart is empty</h3>
        <p class="muted">Looks like you haven't added anything yet.</p>
        <a class="btn btn-primary mt-2" href="<?= url('restaurants.php') ?>">Browse restaurants</a>
      </div>
    <?php else: $r = $d['restaurant']; ?>
      <div class="grid" style="grid-template-columns:1.6fr 1fr;align-items:start">
        <div class="card">
          <div class="flex between mb-2">
            <div class="flex"><div class="dish-ic" style="width:54px;height:54px;font-size:30px;background:<?= e($r['color']) ?>22"><?= $r['emoji'] ?></div>
              <div><h3 style="margin:0"><?= e($r['name']) ?></h3><small class="muted">⏱ <?= e($r['delivery_time']) ?> min · <?= e($r['address']) ?></small></div></div>
            <button class="btn btn-danger btn-sm" onclick="if(confirm('Clear the whole cart?')) FH.cart('clear',0)">Clear cart</button>
          </div>
          <?php foreach ($d['items'] as $i): ?>
            <div class="cart-line">
              <div class="dish-ic" style="background:<?= e($r['color']) ?>1a"><?= $i['emoji'] ?></div>
              <div style="flex:1"><b><?= e($i['name']) ?></b><div class="muted small"><?= money($i['price']) ?> each</div></div>
              <div class="qty"><button onclick="FH.cart('dec',<?= $i['id'] ?>)">−</button><span><?= $i['qty'] ?></span><button onclick="FH.cart('inc',<?= $i['id'] ?>)">+</button></div>
              <b style="width:90px;text-align:right"><?= money($i['line_total']) ?></b>
              <button class="btn btn-light btn-sm" title="Remove" onclick="FH.cart('remove',<?= $i['id'] ?>)">🗑</button>
            </div>
          <?php endforeach; ?>
          <a class="btn btn-ghost mt-2" href="<?= url('restaurant.php?id=' . $r['id']) ?>">+ Add more items</a>
        </div>

        <div>
          <div class="card mb-2">
            <h3>🎟️ Apply coupon</h3>
            <?php if ($d['coupon']): ?>
              <form method="post" class="flex between alert alert-success" style="margin:0">
                <?= csrf_field() ?><span><b><?= e($d['coupon']['code']) ?></b> applied (−<?= money($d['discount']) ?>)</span>
                <button name="remove_coupon" class="btn btn-light btn-sm">Remove</button>
              </form>
            <?php else: ?>
              <form method="post" class="flex"><?= csrf_field() ?>
                <input class="input" name="coupon" placeholder="Enter coupon code" required style="text-transform:uppercase">
                <button class="btn btn-dark">Apply</button>
              </form>
              <div class="mt-2">
                <?php foreach ($coupons as $c): ?>
                  <div class="small muted">• <b style="color:var(--brand)"><?= e($c['code']) ?></b> — <?= e($c['description']) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="card">
            <h3>Bill details</h3>
            <div class="sum-row"><span>Subtotal</span><span><?= money($d['subtotal']) ?></span></div>
            <?php if ($d['discount']): ?><div class="sum-row" style="color:var(--green)"><span>Coupon discount</span><span>− <?= money($d['discount']) ?></span></div><?php endif; ?>
            <div class="sum-row"><span>GST (<?= TAX_RATE * 100 ?>%)</span><span><?= money($d['tax']) ?></span></div>
            <div class="sum-row"><span>Delivery fee</span><span><?= $d['delivery_fee'] ? money($d['delivery_fee']) : '<b style="color:var(--green)">FREE</b>' ?></span></div>
            <?php if ($d['delivery_fee']): ?><div class="small muted">Add <?= money(FREE_DELIVERY_ABOVE - $d['subtotal']) ?> more for free delivery</div><?php endif; ?>
            <div class="sum-row total"><span>Total</span><span><?= money($d['total']) ?></span></div>
            <?php if ($d['subtotal'] < $r['min_order']): ?>
              <div class="alert alert-warning mt-2">Minimum order is <?= money($r['min_order']) ?>. Add <?= money($r['min_order'] - $d['subtotal']) ?> more.</div>
              <button class="btn btn-primary btn-block mt-1" disabled>Proceed to checkout</button>
            <?php else: ?>
              <a class="btn btn-primary btn-block mt-2" href="<?= url('checkout.php') ?>">Proceed to checkout →</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
