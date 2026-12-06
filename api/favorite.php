<?php
require_once dirname(__DIR__) . '/includes/config.php';
check_csrf();

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'login' => true, 'message' => 'سجّل الدخول أولاً'], 401);
}

$type = input('type', '');
$id = int_input('id');
if (!in_array($type, ['product', 'ad', 'store'], true) || $id <= 0) {
    json_response(['ok' => false, 'message' => 'عنصر غير صالح'], 422);
}

$table = ['product' => 'products', 'ad' => 'ads', 'store' => 'stores'][$type];
$exists = fetch_col("SELECT id FROM {$table} WHERE id = ?", [$id]);
if (!$exists) {
    json_response(['ok' => false, 'message' => 'العنصر غير موجود'], 404);
}

$fav = fetch_one('SELECT id FROM favorites WHERE user_id = ? AND item_type = ? AND item_id = ?', [$user['id'], $type, $id]);
if ($fav) {
    q('DELETE FROM favorites WHERE id = ?', [$fav['id']]);
    json_response(['ok' => true, 'active' => false, 'message' => 'أُزيل من المفضلة']);
}
q('INSERT INTO favorites (user_id, item_type, item_id) VALUES (?,?,?)', [$user['id'], $type, $id]);
json_response(['ok' => true, 'active' => true, 'message' => 'أُضيف إلى المفضلة']);
