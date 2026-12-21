<?php
require_once __DIR__ . '/../includes/functions.php';
require_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    q('DELETE FROM reviews WHERE id = ?', [(int)$_POST['id']]);
    flash('success', 'Review removed.');
    redirect('admin/reviews.php');
}
$reviews = fetch_all('SELECT v.*, u.name AS uname, r.name AS rname, r.emoji, o.order_no FROM reviews v
                      JOIN users u ON u.id = v.user_id JOIN restaurants r ON r.id = v.restaurant_id JOIN orders o ON o.id = v.order_id
                      ORDER BY v.created_at DESC');
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$dist = array_count_values(array_column($reviews, 'rating'));
$pageTitle = 'Reviews';
require __DIR__ . '/../includes/panel_header.php';
?>
<div class="grid" style="grid-template-columns:1fr 2.5fr;align-items:start">
  <div class="card center">
    <div style="font-size:52px;font-weight:800"><?= number_format($avg, 1) ?></div><?= stars($avg) ?><p class="muted small"><?= count($reviews) ?> reviews</p>
    <div class="mt-2" style="text-align:left"><?php for ($i = 5; $i >= 1; $i--): $c = $dist[$i] ?? 0; ?>
      <div class="hbar"><div class="t"><span><?= $i ?> ★</span><b><?= $c ?></b></div><div class="track"><div class="fill" style="width:<?= $reviews ? round($c / count($reviews) * 100) : 0 ?>%"></div></div></div><?php endfor; ?></div>
  </div>
  <div class="grid g2" style="gap:14px">
    <?php foreach ($reviews as $v): ?>
      <div class="card" style="padding:18px">
        <div class="flex between"><b><?= e($v['uname']) ?></b><?= stars($v['rating']) ?></div>
        <div class="small muted"><?= $v['emoji'] ?> <?= e($v['rname']) ?> · #<?= e($v['order_no']) ?> · <?= time_ago($v['created_at']) ?></div>
        <p class="small mt-1">“<?= e($v['comment']) ?>”</p>
        <form method="post" class="mt-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['id'] ?>"><button class="btn btn-light btn-sm" data-confirm="Remove this review?">Remove</button></form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/panel_footer.php'; ?>
