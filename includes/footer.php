</main>
<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a class="logo light" href="<?= url('index.php') ?>"><span class="logo-mark">🍔</span>Food<b>Hub</b></a>
      <p>Hot, fresh food from your favourite restaurants, delivered to your door with live order tracking.</p>
    </div>
    <div>
      <h4>Explore</h4>
      <a href="<?= url('restaurants.php') ?>">All Restaurants</a>
      <a href="<?= url('restaurants.php?sort=rating') ?>">Top Rated</a>
      <a href="<?= url('cart.php') ?>">Your Cart</a>
    </div>
    <div>
      <h4>Account</h4>
      <a href="<?= url('login.php') ?>">Login</a>
      <a href="<?= url('register.php') ?>">Create account</a>
      <a href="<?= url('orders.php') ?>">Track order</a>
    </div>
    <div>
      <h4>Contact</h4>
      <p>📍 Lahore, Pakistan<br>📞 0300-1234567<br>✉️ support@foodhub.pk</p>
    </div>
  </div>
  <div class="container copy">© <?= date('Y') ?> FoodHub · Online Food Ordering &amp; Delivery System · Web Technologies Project</div>
</footer>
<div id="toast" class="toast"></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
