<?php
require_once dirname(__DIR__) . '/includes/config.php';
check_csrf();

$action = input('action', 'add');
$productId = int_input('product_id');

if ($action === 'add') {
    $product = fetch_one('SELECT p.id, p.stock FROM products p JOIN stores s ON s.id = p.store_id WHERE p.id = ? AND p.is_active = 1 AND s.is_active = 1', [$productId]);
    if (!$product) {
        json_response(['ok' => false, 'message' => 'المنتج غير متوفر'], 404);
    }
    cart_add($productId, max(1, int_input('qty', 1)));
} elseif ($action === 'update') {
    cart_set($productId, int_input('qty', 1));
} elseif ($action === 'remove') {
    cart_remove($productId);
} elseif ($action === 'clear') {
    $_SESSION['cart'] = [];
}

$totals = cart_totals();
json_response([
    'ok' => true,
    'count' => cart_count(),
    'subtotal' => $totals['subtotal'],
    'total' => $totals['total'],
    'formatted' => money($totals['total']),
]);
