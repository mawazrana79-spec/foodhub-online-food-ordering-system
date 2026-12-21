<?php
/**
 * Cart REST-style endpoint (POST, JSON response)
 * action = add | inc | dec | remove | clear
 */
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['ok' => false, 'message' => 'POST only']); exit; }
verify_csrf();

$action  = $_POST['action'] ?? '';
$id      = (int)($_POST['id'] ?? 0);
$replace = !empty($_POST['replace']);
$cart    = cart();
$msg     = 'Cart updated';

if ($action === 'clear') {
    $cart = ['restaurant_id' => null, 'items' => []];
} else {
    $item = fetch_one('SELECT m.*, r.is_open, r.name AS rname FROM menu_items m JOIN restaurants r ON r.id = m.restaurant_id WHERE m.id = ?', [$id]);
    if (!$item) { echo json_encode(['ok' => false, 'message' => 'Item not found']); exit; }

    if ($action === 'add') {
        if (!$item['is_available'] || !$item['is_open']) {
            echo json_encode(['ok' => false, 'message' => 'Sorry, this item is not available right now.']); exit;
        }
        // Cart can only contain items from ONE restaurant
        if ($cart['items'] && $cart['restaurant_id'] != $item['restaurant_id']) {
            if (!$replace) {
                echo json_encode(['ok' => false, 'confirm' => true,
                    'message' => 'Your cart has items from another restaurant. Clear it and add items from ' . $item['rname'] . '?']);
                exit;
            }
            $cart = ['restaurant_id' => null, 'items' => []];
            unset($_SESSION['coupon']);
        }
        $cart['restaurant_id'] = (int)$item['restaurant_id'];
        $cart['items'][$id] = min(20, ($cart['items'][$id] ?? 0) + 1);
        $msg = '✅ ' . $item['name'] . ' added to cart';
    } elseif ($action === 'inc' && isset($cart['items'][$id])) {
        $cart['items'][$id] = min(20, $cart['items'][$id] + 1);
    } elseif ($action === 'dec' && isset($cart['items'][$id])) {
        $cart['items'][$id]--;
        if ($cart['items'][$id] <= 0) unset($cart['items'][$id]);
    } elseif ($action === 'remove') {
        unset($cart['items'][$id]);
        $msg = 'Item removed';
    }
    if (!$cart['items']) { $cart['restaurant_id'] = null; unset($_SESSION['coupon']); }
}

$_SESSION['cart'] = $cart;
$d = cart_details();
echo json_encode([
    'ok' => true,
    'message' => $msg,
    'count' => cart_count(),
    'cart' => [
        'items' => array_map(fn($i) => ['id' => $i['id'], 'name' => $i['name'], 'price' => (int)$i['price'], 'qty' => $i['qty']], $d['items']),
        'subtotal' => $d['subtotal'],
        'total' => $d['total'],
    ],
]);
