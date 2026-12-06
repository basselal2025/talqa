<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();
$pageTitle = 'المفضلة — طلقة';

$type = input('type', 'all');
$allowed = ['all', 'product', 'ad', 'store'];
if (!in_array($type, $allowed, true)) $type = 'all';

$where = 'f.user_id = ?';
$params = [$user['id']];
if ($type !== 'all') { $where .= ' AND f.item_type = ?'; $params[] = $type; }
$favs = fetch_all("SELECT f.* FROM favorites f WHERE $where ORDER BY f.created_at DESC LIMIT 100", $params);

$products = $ads = $stores = [];
foreach ($favs as $fav) {
    if ($fav['item_type'] === 'product') $products[] = (int)$fav['item_id'];
    elseif ($fav['item_type'] === 'ad') $ads[] = (int)$fav['item_id'];
    elseif ($fav['item_type'] === 'store') $stores[] = (int)$fav['item_id'];
}
$productRows = $products ? fetch_all('SELECT p.*, s.name AS store_name FROM products p JOIN stores s ON s.id=p.store_id WHERE p.id IN (' . implode(',', array_fill(0,count($products),'?')) . ') AND p.is_active=1 AND s.is_active=1', $products) : [];
$adRows = $ads ? fetch_all("SELECT * FROM ads WHERE id IN (" . implode(',', array_fill(0,count($ads),'?')) . ") AND status='approved'", $ads) : [];
$storeRows = $stores ? fetch_all('SELECT * FROM stores WHERE id IN (' . implode(',', array_fill(0,count($stores),'?')) . ') AND is_active=1', $stores) : [];

include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">المفضلة</span></nav>
    <h1><?= icon('heart', 26) ?> المفضلة</h1>
    <p>كل ما حفظته للعودة إليه لاحقاً.</p>
  </div>
</section>
<div class="container" style="padding-top:22px">
  <div class="chips-row mb-3">
    <a class="chip-link<?= $type === 'all' ? ' active' : '' ?>" href="?">الكل</a>
    <a class="chip-link<?= $type === 'product' ? ' active' : '' ?>" href="?type=product">منتجات (<?= count($productRows) ?>)</a>
    <a class="chip-link<?= $type === 'ad' ? ' active' : '' ?>" href="?type=ad">إعلانات (<?= count($adRows) ?>)</a>
    <a class="chip-link<?= $type === 'store' ? ' active' : '' ?>" href="?type=store">متاجر (<?= count($storeRows) ?>)</a>
  </div>

  <?php if (!$productRows && !$adRows && !$storeRows): ?>
    <div class="empty-state"><div class="empty-ic"><?= icon('heart', 32) ?></div><h3>قائمة المفضلة فارغة</h3><p>احفظ المنتجات والمتاجر والإعلانات التي تعجبك.</p><a class="btn btn-primary" href="<?= e(url('categories.php')) ?>">اكتشف طلقة</a></div>
  <?php endif; ?>

  <?php if ($productRows && ($type === 'all' || $type === 'product')): ?>
    <div class="section-head"><div><h2><?= icon('package', 20) ?> المنتجات المحفوظة</h2></div></div>
    <div class="grid grid-4 mb-3"><?php foreach ($productRows as $p): ?><?= render_product_card($p) ?><?php endforeach; ?></div>
  <?php endif; ?>
  <?php if ($adRows && ($type === 'all' || $type === 'ad')): ?>
    <div class="section-head"><div><h2><?= icon('megaphone', 20) ?> الإعلانات المحفوظة</h2></div></div>
    <div class="grid grid-4 mb-3"><?php foreach ($adRows as $a): ?><?= render_ad_card($a) ?><?php endforeach; ?></div>
  <?php endif; ?>
  <?php if ($storeRows && ($type === 'all' || $type === 'store')): ?>
    <div class="section-head"><div><h2><?= icon('store', 20) ?> المتاجر المحفوظة</h2></div></div>
    <div class="grid grid-stores"><?php foreach ($storeRows as $s): ?><?= render_store_card($s) ?><?php endforeach; ?></div>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
