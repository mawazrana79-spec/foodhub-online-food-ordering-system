<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (mb_strlen($name) < 3) $errors['name'] = 'Name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    elseif (fetch_val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) $errors['email'] = 'This email is already registered.';
    if (!preg_match('/^03\d{2}-?\d{7}$/', $phone)) $errors['phone'] = 'Phone format: 03XX-XXXXXXX';
    if (strlen($pass) < 6) $errors['password'] = 'Password must be at least 6 characters.';
    if ($pass !== ($_POST['confirm'] ?? '')) $errors['confirm'] = 'Passwords do not match.';

    if (!$errors) {
        q('INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?, "customer")',
          [$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
        login_user(fetch_one('SELECT * FROM users WHERE id = ?', [db()->lastInsertId()]));
        flash('success', '🎉 Account created! Use code WELCOME20 for 20% off your first order.');
        redirect('index.php');
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
function err($k, $errors) { return isset($errors[$k]) ? '<div class="error-text">' . e($errors[$k]) . '</div>' : ''; }
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Join FoodHub 🍔</h2>
    <p>Create a free account and get <b>20% off</b> your first order with code <b>WELCOME20</b>.</p>
    <div class="emoji-bg">🍔</div>
  </div>
  <div class="auth-form">
    <div class="card">
      <h2 style="font-size:26px">Create account</h2>
      <p class="muted mb-3">It only takes a minute</p>
      <form method="post" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label>Full name</label><input class="input" name="name" required data-min="3" value="<?= e($_POST['name'] ?? '') ?>"><?= err('name', $errors) ?></div>
        <div class="form-group"><label>Email</label><input class="input" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"><?= err('email', $errors) ?></div>
        <div class="form-group"><label>Phone</label><input class="input" name="phone" required data-phone="1" placeholder="03XX-XXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>"><?= err('phone', $errors) ?></div>
        <div class="grid g2" style="gap:12px">
          <div class="form-group"><label>Password</label><input class="input" type="password" name="password" id="pw" required data-min="6"><?= err('password', $errors) ?></div>
          <div class="form-group"><label>Confirm</label><input class="input" type="password" name="confirm" required data-match="#pw"><?= err('confirm', $errors) ?></div>
        </div>
        <button class="btn btn-primary btn-block">Create account</button>
      </form>
      <p class="center small mt-2">Already have an account? <a href="<?= url('login.php') ?>" style="color:var(--brand);font-weight:600">Login</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
