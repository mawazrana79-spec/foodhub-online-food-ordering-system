<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------------- Output helpers ---------------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function money($n): string { return CURRENCY . number_format((float)$n, 0); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

function time_ago(string $dt): string
{
    $d = time() - strtotime($dt);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' hr ago';
    return floor($d / 86400) . ' days ago';
}

/* ---------------- Flash messages ---------------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function show_flash(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $out .= '<div class="alert alert-' . e($t) . '">' . e($m) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------------- CSRF protection ---------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function verify_csrf(): void
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        die('Invalid or expired form token. Please go back and try again.');
    }
}

/* ---------------- Authentication ---------------- */
function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid'])
            ? fetch_one('SELECT * FROM users WHERE id = ? AND status = "active"', [$_SESSION['uid']])
            : null;
    }
    return $u;
}
function is_logged_in(): bool { return current_user() !== null; }

function require_login(?string $role = null): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Please login to continue.');
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    if ($role && $u['role'] !== $role) {
        http_response_code(403);
        die('<h2 style="font-family:sans-serif">403 - Access denied</h2>');
    }
    return $u;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
    q('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);
}

function home_for_role(string $role): string
{
    return ['admin' => 'admin/index.php', 'rider' => 'rider/index.php'][$role] ?? 'index.php';
}

/* ---------------- Cart (stored in session) ----------------
   $_SESSION['cart'] = ['restaurant_id' => int, 'items' => [menu_item_id => qty]]          */
function cart(): array { return $_SESSION['cart'] ?? ['restaurant_id' => null, 'items' => []]; }
function cart_count(): int { return array_sum(cart()['items']); }

function cart_details(?string $coupon = null): array
{
    $c = cart();
    $res = ['items' => [], 'restaurant' => null, 'subtotal' => 0, 'delivery_fee' => 0,
            'discount' => 0, 'tax' => 0, 'total' => 0, 'coupon' => null, 'coupon_error' => null];
    if (!$c['items']) return $res;

    $ids = array_map('intval', array_keys($c['items']));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $rows = fetch_all("SELECT * FROM menu_items WHERE id IN ($in) AND is_available = 1", $ids);
    foreach ($rows as $r) {
        $qty = $c['items'][$r['id']];
        $r['qty'] = $qty;
        $r['line_total'] = $qty * $r['price'];
        $res['items'][] = $r;
        $res['subtotal'] += $r['line_total'];
    }
    $res['restaurant'] = fetch_one('SELECT * FROM restaurants WHERE id = ?', [$c['restaurant_id']]);
    if ($res['restaurant']) {
        $res['delivery_fee'] = $res['subtotal'] >= FREE_DELIVERY_ABOVE ? 0 : (float)$res['restaurant']['delivery_fee'];
    }

    $coupon = $coupon ?? ($_SESSION['coupon'] ?? null);
    if ($coupon) {
        [$ok, $data] = validate_coupon($coupon, $res['subtotal']);
        if ($ok) { $res['coupon'] = $data; $res['discount'] = $data['discount_amount']; }
        else     { $res['coupon_error'] = $data; unset($_SESSION['coupon']); }
    }
    $res['tax']   = round(($res['subtotal'] - $res['discount']) * TAX_RATE);
    $res['total'] = max(0, $res['subtotal'] - $res['discount'] + $res['tax'] + $res['delivery_fee']);
    return $res;
}

/** Returns [true, couponRow+discount_amount] or [false, errorMessage] */
function validate_coupon(string $code, float $subtotal): array
{
    $c = fetch_one('SELECT * FROM coupons WHERE code = ? AND active = 1', [strtoupper(trim($code))]);
    if (!$c) return [false, 'Invalid coupon code.'];
    if ($c['expires_at'] && strtotime($c['expires_at']) < time()) return [false, 'This coupon has expired.'];
    if ($c['usage_limit'] && $c['used_count'] >= $c['usage_limit']) return [false, 'Coupon usage limit reached.'];
    if ($subtotal < $c['min_order']) return [false, 'Minimum order for this coupon is ' . money($c['min_order']) . '.'];
    $d = $c['type'] === 'percent' ? $subtotal * $c['value'] / 100 : $c['value'];
    if ($c['max_discount'] > 0) $d = min($d, $c['max_discount']);
    $c['discount_amount'] = round(min($d, $subtotal));
    return [true, $c];
}

/* ---------------- Order helpers ---------------- */
const ORDER_STATUSES = [
    'pending'          => ['Order Placed',      '🧾'],
    'confirmed'        => ['Confirmed',         '✅'],
    'preparing'        => ['Preparing',         '👨‍🍳'],
    'out_for_delivery' => ['Out for Delivery',  '🛵'],
    'delivered'        => ['Delivered',         '🎉'],
    'cancelled'        => ['Cancelled',         '❌'],
];
function status_label(string $s): string { return ORDER_STATUSES[$s][0] ?? ucfirst($s); }
function status_badge(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(status_label($s)) . '</span>';
}

function change_order_status(int $orderId, string $status, int $byUser, string $note = ''): void
{
    q('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $orderId]);
    q('INSERT INTO order_status_history (order_id, status, note, changed_by) VALUES (?,?,?,?)',
      [$orderId, $status, $note, $byUser]);
    if ($status === 'delivered') {
        q('UPDATE orders SET payment_status = "paid" WHERE id = ?', [$orderId]);
    }
}

function stars(float $r): string
{
    $full = (int)round($r);
    return '<span class="stars">' . str_repeat('★', $full) . '<span class="dim">' . str_repeat('★', 5 - $full) . '</span></span>';
}
