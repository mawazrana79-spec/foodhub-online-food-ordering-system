<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
$id = (int)($_GET['id'] ?? 0);
$o = fetch_one('SELECT o.*, r.name AS rname, r.emoji, r.color, r.phone AS rphone, r.address AS raddress,
                       rd.name AS rider_name, rd.phone AS rider_phone
                FROM orders o JOIN restaurants r ON r.id = o.restaurant_id
                LEFT JOIN users rd ON rd.id = o.rider_id
                WHERE o.id = ? AND (o.user_id = ? OR ? = "admin")', [$id, $u['id'], $u['role']]);
if (!$o) { flash('danger', 'Order not found.'); redirect('orders.php'); }

// Customer actions: cancel (only while pending) or leave a review (after delivery)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['cancel']) && $o['status'] === 'pending' && $o['user_id'] == $u['id']) {
        change_order_status($id, 'cancelled', $u['id'], 'Cancelled by customer');
        if ($o['payment_status'] === 'paid') q('UPDATE orders SET payment_status = "refunded" WHERE id = ?', [$id]);
        flash('info', 'Your order has been cancelled.');
    }
    if (isset($_POST['rating']) && $o['status'] === 'delivered' && $o['user_id'] == $u['id']) {
        $rating = max(1, min(5, (int)$_POST['rating']));
        $exists = fetch_val('SELECT COUNT(*) FROM reviews WHERE order_id = ?', [$id]);
        if (!$exists) {
            q('INSERT INTO reviews (user_id, restaurant_id, order_id, rating, comment) VALUES (?,?,?,?,?)',
              [$u['id'], $o['restaurant_id'], $id, $rating, trim($_POST['comment'] ?? '')]);
            // recalculate restaurant rating (weighted with existing rating base)
            q('UPDATE restaurants SET rating = ROUND((rating * rating_count + ?) / (rating_count + 1), 1), rating_count = rating_count + 1 WHERE id = ?',
              [$rating, $o['restaurant_id']]);
            flash('success', 'Thanks for your review! ⭐');
        }
    }
    redirect('order.php?id=' . $id);
}

$items   = fetch_all('SELECT oi.*, m.emoji FROM order_items oi LEFT JOIN menu_items m ON m.id = oi.menu_item_id WHERE oi.order_id = ?', [$id]);
$history = fetch_all('SELECT h.*, u.name AS by_name FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = ? ORDER BY h.created_at, h.id', [$id]);
$review  = fetch_one('SELECT * FROM reviews WHERE order_id = ?', [$id]);

$flow = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'];
$pos  = array_search($o['status'], $flow);
$pageTitle = 'Order #' . $o['order_no'];
require __DIR__ . '/includes/header.php';
?>
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="flex between wrap mb-2">
      <div><h2>Order #<?= e($o['order_no']) ?></h2><p class="muted">Placed on <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></p></div>
      <div class="flex"><?= status_badge($o['status']) ?><a class="btn btn-ghost btn-sm" href="<?= url('orders.php') ?>">← All orders</a></div>
    </div>

    <div class="card mb-2">
      <?php if ($o['status'] === 'cancelled'): ?>
        <div class="empty" style="padding:24px"><div class="ic" style="font-size:60px">❌</div><h3>This order was cancelled</h3>
          <p class="muted"><?= $o['payment_status'] === 'refunded' ? 'Your payment has been refunded.' : 'No payment was charged.' ?></p></div>
      <?php else: ?>
        <div class="flex between wrap">
          <div><h3 style="margin:0"><?= ORDER_STATUSES[$o['status']][1] ?> <?= e(status_label($o['status'])) ?></h3>
            <p class="muted small"><?= [
              'pending' => 'Waiting for the restaurant to accept your order.',
              'confirmed' => 'Restaurant accepted your order.',
              'preparing' => 'Your food is being prepared in the kitchen.',
              'out_for_delivery' => 'Your rider is on the way!',
              'delivered' => 'Enjoy your meal! 😋'][$o['status']] ?></p></div>
          <?php if (!in_array($o['status'], ['delivered'])): ?><span class="badge badge-soft">🔄 Live tracking · auto refresh</span><?php endif; ?>
        </div>
        <div class="tracker">
          <div class="bar" style="width:<?= $pos * 22 ?>%"></div>
          <?php foreach ($flow as $k => $s): ?>
            <div class="step <?= $k <= $pos ? 'done' : '' ?> <?= $k === $pos && $s !== 'delivered' ? 'current' : '' ?>">
              <div class="dot"><?= ORDER_STATUSES[$s][1] ?></div><?= status_label($s) ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="grid" style="grid-template-columns:1.4fr 1fr;align-items:start">
      <div>
        <div class="card mb-2">
          <div class="flex mb-2"><span style="font-size:30px"><?= $o['emoji'] ?></span><div><h3 style="margin:0"><?= e($o['rname']) ?></h3><small class="muted"><?= e($o['raddress']) ?> · <?= e($o['rphone']) ?></small></div></div>
          <table class="table">
            <tr><th>Item</th><th>Qty</th><th class="right">Price</th></tr>
            <?php foreach ($items as $i): ?>
              <tr><td><?= $i['emoji'] ?? '🍽️' ?> <?= e($i['item_name']) ?></td><td><?= $i['qty'] ?></td><td class="right"><?= money($i['price'] * $i['qty']) ?></td></tr>
            <?php endforeach; ?>
          </table>
          <div style="max-width:320px;margin-left:auto" class="mt-2">
            <div class="sum-row"><span>Subtotal</span><span><?= money($o['subtotal']) ?></span></div>
            <?php if ($o['discount'] > 0): ?><div class="sum-row" style="color:var(--green)"><span>Discount <?= e($o['coupon_code']) ?></span><span>− <?= money($o['discount']) ?></span></div><?php endif; ?>
            <div class="sum-row"><span>GST</span><span><?= money($o['tax']) ?></span></div>
            <div class="sum-row"><span>Delivery</span><span><?= $o['delivery_fee'] > 0 ? money($o['delivery_fee']) : 'FREE' ?></span></div>
            <div class="sum-row total"><span>Total</span><span><?= money($o['total']) ?></span></div>
          </div>
        </div>

        <?php if ($o['status'] === 'delivered' && $o['user_id'] == $u['id']): ?>
          <div class="card">
            <h3>⭐ Rate your order</h3>
            <?php if ($review): ?>
              <p><?= stars($review['rating']) ?> <span class="muted small">You rated this order</span></p>
              <p class="small mt-1">“<?= e($review['comment']) ?>”</p>
            <?php else: ?>
              <form method="post"><?= csrf_field() ?>
                <div class="flex mb-2" id="star-pick">
                  <?php for ($i = 1; $i <= 5; $i++): ?>
                    <label style="font-size:32px;cursor:pointer;margin:0"><input type="radio" name="rating" value="<?= $i ?>" required style="display:none" onchange="pick(<?= $i ?>)"><span class="st" style="color:#e7e5e4">★</span></label>
                  <?php endfor; ?>
                </div>
                <textarea name="comment" placeholder="How was the food and delivery?"></textarea>
                <button class="btn btn-primary mt-2">Submit review</button>
              </form>
              <script>function pick(n){document.querySelectorAll('#star-pick .st').forEach((s,i)=>s.style.color=i<n?'#f59e0b':'#e7e5e4');}</script>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div>
        <div class="card mb-2">
          <h3>🚚 Delivery</h3>
          <p class="small"><b>Address:</b> <?= e($o['delivery_address']) ?></p>
          <p class="small"><b>Phone:</b> <?= e($o['phone']) ?></p>
          <?php if ($o['notes']): ?><p class="small"><b>Notes:</b> <?= e($o['notes']) ?></p><?php endif; ?>
          <p class="small"><b>Payment:</b> <?= strtoupper($o['payment_method']) ?> · <span class="badge <?= $o['payment_status'] === 'paid' ? 'badge-delivered' : 'badge-grey' ?>"><?= ucfirst($o['payment_status']) ?></span></p>
          <?php if ($o['rider_name']): ?>
            <div class="flex mt-2" style="background:var(--brand-soft);padding:12px;border-radius:12px">
              <span style="font-size:30px">🛵</span><div><b><?= e($o['rider_name']) ?></b><div class="small muted">Your rider · <?= e($o['rider_phone']) ?></div></div>
            </div>
          <?php endif; ?>
          <?php if ($o['status'] === 'pending' && $o['user_id'] == $u['id']): ?>
            <form method="post" class="mt-2"><?= csrf_field() ?><button name="cancel" class="btn btn-danger btn-block" data-confirm="Cancel this order?">Cancel order</button></form>
          <?php endif; ?>
        </div>
        <div class="card">
          <h3>🕒 Order timeline</h3>
          <ul class="timeline">
            <?php foreach ($history as $h): ?>
              <li><b><?= e(status_label($h['status'])) ?></b><?= $h['note'] ? ' — ' . e($h['note']) : '' ?><small><?= date('d M, h:i A', strtotime($h['created_at'])) ?></small></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
<?php if (!in_array($o['status'], ['delivered', 'cancelled'])): ?><script>FH.track(<?= $id ?>, <?= json_encode($o['status']) ?>);</script><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
