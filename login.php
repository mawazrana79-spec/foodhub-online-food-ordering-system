<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect(home_for_role(current_user()['role']));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    // Simple brute-force protection: max 5 failed attempts per 10 minutes per session
    $_SESSION['fails'] = array_filter($_SESSION['fails'] ?? [], fn($t) => $t > time() - 600);
    if (count($_SESSION['fails']) >= 5) {
        $error = 'Too many failed attempts. Please wait 10 minutes.';
    } else {
        $user = fetch_one('SELECT * FROM users WHERE email = ?', [$email]);
        if ($user && password_verify($pass, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'Your account has been blocked. Contact support.';
            } else {
                login_user($user);
                $_SESSION['fails'] = [];
                flash('success', 'Welcome back, ' . $user['name'] . '! 👋');
                $next = $_SESSION['after_login'] ?? '';
                unset($_SESSION['after_login']);
                if ($next && $user['role'] === 'customer') { header('Location: ' . $next); exit; }
                redirect(home_for_role($user['role']));
            }
        } else {
            $_SESSION['fails'][] = time();
            $error = 'Incorrect email or password.';
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Welcome back! 👋</h2>
    <p>Login to order your favourite food, apply coupons and track your orders live.</p>
    <div class="emoji-bg">🍕</div>
  </div>
  <div class="auth-form">
    <div class="card">
      <h2 style="font-size:26px">Login</h2>
      <p class="muted mb-3">Enter your account details</p>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label>Email</label><input class="input" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com"></div>
        <div class="form-group"><label>Password</label><input class="input" type="password" name="password" required placeholder="••••••••"></div>
        <button class="btn btn-primary btn-block">Login</button>
      </form>
      <p class="center small mt-2">New to FoodHub? <a href="<?= url('register.php') ?>" style="color:var(--brand);font-weight:600">Create an account</a></p>
      <div class="demo-box">
        <b>Demo accounts</b><br>
        Admin: <code>admin@foodhub.com</code> / <code>admin123</code><br>
        Rider: <code>rider@foodhub.com</code> / <code>rider123</code><br>
        Customer: <code>ali@foodhub.com</code> / <code>customer123</code>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
