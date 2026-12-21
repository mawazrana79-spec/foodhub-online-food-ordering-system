<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
$d = cart_details();
if (!$d['items']) { flash('warning', 'Your cart is empty.'); redirect('cart.php'); }
$r = $d['restaurant'];
if ($d['subtotal'] < $r['min_order']) { flash('warning', 'Minimum order not reached.'); redirect('cart.php'); }
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $address = trim($_POST['address'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $notes   = trim($_POST['notes'] ?? '');
    $method  = $_POST['payment_method'] ?? 'cod';

    if (strlen($address) < 8) $errors['address'] = 'Please enter your complete delivery address.';
    if (!preg_match('/^03\d{2}-?\d{7}$/', $phone)) $errors['phone'] = 'Phone format: 03XX-XXXXXXX';
    if (!in_array($method, ['cod', 'card', 'easypaisa', 'jazzcash'])) $errors['payment'] = 'Choose a payment method.';
    if ($method === 'card') {
        $card = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
        if (strlen($card) !== 16) $errors['card'] = 'Enter a valid 16 digit card number (demo).';
    }
    if (!$r['is_open']) $errors['general'] = 'Sorry, this restaurant just closed.';

    if (!$errors) {
        $pdo = db();
        try {
            // Everything is saved inside ONE transaction (all or nothing)
            $pdo->beginTransaction();
            $orderNo = 'FH' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            q('INSERT INTO orders (order_no,user_id,restaurant_id,subtotal,delivery_fee,discount,tax,total,coupon_code,payment_method,payment_status,delivery_address,phone,notes)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
              [$orderNo, $u['id'], $r['id'], $d['subtotal'], $d['delivery_fee'], $d['discount'], $d['tax'], $d['total'],
               $d['coupon']['code'] ?? null, $method, $method === 'cod' ? 'unpaid' : 'paid', $address, $phone, $notes ?: null]);
            $orderId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO order_items (order_id, menu_item_id, item_name, price, qty) VALUES (?,?,?,?,?)');
            foreach ($d['items'] as $i) $ins->execute([$orderId, $i['id'], $i['name'], $i['price'], $i['qty']]);

            q('INSERT INTO order_status_history (order_id, status, note, changed_by) VALUES (?, "pending", "Order placed by customer", ?)', [$orderId, $u['id']]);
            if ($d['coupon']) q('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [$d['coupon']['id']]);
            if (!$u['address']) q('UPDATE users SET address = ?, phone = ? WHERE id = ?', [$address, $phone, $u['id']]);

            $pdo->commit();
            unset($_SESSION['cart'], $_SESSION['coupon']);
            flash('success', '🎉 Order placed successfully! Your order number is ' . $orderNo);
            redirect('order.php?id=' . $orderId);
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errors['general'] = 'Could not place order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<section class="section" style="padding-top:24px">
  <div class="container">
    <div class="section-head"><div><h2>Checkout</h2><p>Almost there! Confirm your details.</p></div></div>
    <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= e($errors['general']) ?></div><?php endif; ?>
    <form method="post" data-validate class="grid" style="grid-template-columns:1.5fr 1fr;align-items:start">
      <?= csrf_field() ?>
      <div>
        <div class="card mb-2">
          <h3>📍 Delivery details</h3>
          <div class="form-group"><label>Full address</label>
            <textarea name="address" required placeholder="House #, street, area"><?= e($_POST['address'] ?? $u['address']) ?></textarea>
            <?php if (isset($errors['address'])): ?><div class="error-text"><?= $errors['address'] ?></div><?php endif; ?></div>
          <div class="grid g2" style="gap:14px">
            <div class="form-group"><label>Phone number</label>
              <input class="input" name="phone" required data-phone="1" value="<?= e($_POST['phone'] ?? $u['phone']) ?>" placeholder="03XX-XXXXXXX">
              <?php if (isset($errors['phone'])): ?><div class="error-text"><?= $errors['phone'] ?></div><?php endif; ?></div>
            <div class="form-group"><label>City</label><input class="input" value="<?= e($u['city'] ?: 'Lahore') ?>" disabled></div>
          </div>
          <div class="form-group"><label>Instructions for restaurant / rider (optional)</label>
            <input class="input" name="notes" value="<?= e($_POST['notes'] ?? '') ?>" placeholder="e.g. less spicy, ring the bell twice"></div>
        </div>

        <div class="card">
          <h3>💳 Payment method</h3>
          <?php $pm = $_POST['payment_method'] ?? 'cod'; ?>
          <label class="pay-opt"><input type="radio" name="payment_method" value="cod" <?= $pm === 'cod' ? 'checked' : '' ?> onchange="cardBox()"> 💵 Cash on Delivery</label>
          <label class="pay-opt"><input type="radio" name="payment_method" value="card" <?= $pm === 'card' ? 'checked' : '' ?> onchange="cardBox()"> 💳 Debit / Credit Card <span class="badge badge-grey">Demo</span></label>
          <label class="pay-opt"><input type="radio" name="payment_method" value="easypaisa" <?= $pm === 'easypaisa' ? 'checked' : '' ?> onchange="cardBox()"> 📱 Easypaisa <span class="badge badge-grey">Demo</span></label>
          <label class="pay-opt"><input type="radio" name="payment_method" value="jazzcash" <?= $pm === 'jazzcash' ? 'checked' : '' ?> onchange="cardBox()"> 📲 JazzCash <span class="badge badge-grey">Demo</span></label>
          <div id="card-box" style="display:none" class="mt-2">
            <div class="grid" style="grid-template-columns:2fr 1fr 1fr;gap:10px">
              <input class="input" name="card_number" placeholder="4242 4242 4242 4242" maxlength="19">
              <input class="input" placeholder="MM/YY" maxlength="5"><input class="input" placeholder="CVC" maxlength="3">
            </div>
            <?php if (isset($errors['card'])): ?><div class="error-text"><?= $errors['card'] ?></div><?php endif; ?>
            <p class="small muted mt-1">🔒 Demo payment only — no real money is charged.</p>
          </div>
        </div>
      </div>

      <div class="card" style="position:sticky;top:90px">
        <h3>Order summary</h3>
        <div class="flex mb-2"><span style="font-size:28px"><?= $r['emoji'] ?></span><b><?= e($r['name']) ?></b></div>
        <?php foreach ($d['items'] as $i): ?>
          <div class="sum-row"><span><?= $i['qty'] ?> × <?= e($i['name']) ?></span><span><?= money($i['line_total']) ?></span></div>
        <?php endforeach; ?>
        <hr style="border:0;border-top:1px solid var(--line);margin:10px 0">
        <div class="sum-row"><span>Subtotal</span><span><?= money($d['subtotal']) ?></span></div>
        <?php if ($d['discount']): ?><div class="sum-row" style="color:var(--green)"><span>Discount (<?= e($d['coupon']['code']) ?>)</span><span>− <?= money($d['discount']) ?></span></div><?php endif; ?>
        <div class="sum-row"><span>GST</span><span><?= money($d['tax']) ?></span></div>
        <div class="sum-row"><span>Delivery</span><span><?= $d['delivery_fee'] ? money($d['delivery_fee']) : 'FREE' ?></span></div>
        <div class="sum-row total"><span>Total</span><span><?= money($d['total']) ?></span></div>
        <button class="btn btn-primary btn-block mt-2">Place order · <?= money($d['total']) ?></button>
        <p class="small muted center mt-1">By placing the order you agree to our terms.</p>
      </div>
    </form>
  </div>
</section>
<script>
function cardBox(){ document.getElementById('card-box').style.display = document.querySelector('[name=payment_method]:checked').value === 'card' ? 'block' : 'none'; }
cardBox();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
