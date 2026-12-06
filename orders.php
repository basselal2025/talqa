<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();
$pageTitle = 'طلباتي — طلقة';
$status = input('status', '');
$where = ['user_id = ?'];
$params = [$user['id']];
if (in_array($status, ['pending','confirmed','preparing','ready','on_way','delivered','cancelled'], true)) {
    $where[] = 'status = ?'; $params[] = $status;
}
$orders = fetch_all('SELECT * FROM orders WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 60', $params);
$counts = fetch_all('SELECT status, COUNT(*) AS cnt FROM orders WHERE user_id = ? GROUP BY status', [$user['id']]);
$countMap = [];
foreach ($counts as $c) { $countMap[$c['status']] = (int)$c['cnt']; }
include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">طلباتي</span></nav>
    <h1><?= icon('receipt', 26) ?> طلباتي</h1>
    <p>تابع جميع مشترياتك وطلبات التوصيل في مكان واحد.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <div class="chips-row mb-3">
    <a class="chip-link<?= !$status ? ' active' : '' ?>" href="?">الكل (<?= array_sum($countMap) ?>)</a>
    <?php foreach (['pending' => 'بانتظار التأكيد', 'confirmed' => 'مؤكدة', 'preparing' => 'قيد التجهيز', 'on_way' => 'في الطريق', 'delivered' => 'مكتملة', 'cancelled' => 'ملغية'] as $key => $label): ?>
      <a class="chip-link<?= $status === $key ? ' active' : '' ?>" href="?status=<?= e($key) ?>"><?= e($label) ?> (<?= $countMap[$key] ?? 0 ?>)</a>
    <?php endforeach; ?>
  </div>

  <?php if (!$orders): ?>
    <div class="empty-state"><div class="empty-ic"><?= icon('receipt', 32) ?></div><h3>لا توجد طلبات هنا</h3><p>عندما تطلب منتجات أو خدمات ستظهر هنا.</p><a class="btn btn-primary" href="<?= e(url('index.php')) ?>">ابدأ التسوق</a></div>
  <?php else: ?>
    <?php foreach ($orders as $o): ?>
      <?php
      $itemCount = (int)fetch_col('SELECT COUNT(*) FROM order_items WHERE order_id=?', [$o['id']]);
      $firstItems = fetch_all('SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY oi.id LIMIT 3', [$o['id']]);
      ?>
      <article class="order-card">
        <div class="order-top">
          <span class="order-no" dir="ltr"><?= e($o['order_no']) ?></span>
          <span class="order-date"><?= e(time_ago($o['created_at'])) ?> · <?= $itemCount ?> منتج</span>
          <span class="badge badge-<?= status_class($o['status']) ?>"><?= e(status_label($o['status'])) ?></span>
        </div>
        <div class="order-items">
          <?php foreach ($firstItems as $it): ?>
            <span class="order-item-mini">
              <?php if ($it['image']): ?><img src="<?= e(img_url($it['image'])) ?>" alt=""><?php endif; ?>
              <?= e(excerpt($it['name'], 22)) ?> × <?= (int)$it['qty'] ?>
            </span>
          <?php endforeach; ?>
          <span class="chip chip-sm"><?= e($o['type'] === 'delivery' ? 'طلب توصيل' : ($o['type'] === 'service' ? 'خدمة' : 'منتجات')) ?></span>
        </div>
        <div class="order-bottom">
          <span class="text-muted" style="font-size:11px"><?= e($o['city']) ?> · <?= e($o['payment_method'] === 'cod' ? 'الدفع عند الاستلام' : ($o['payment_method'] === 'wallet' ? 'المحفظة' : 'إلكتروني')) ?></span>
          <span class="total">الإجمالي <b><?= money($o['total']) ?></b></span>
          <a class="btn btn-outline btn-sm" href="<?= e(url('order.php?id=' . $o['id'])) ?>">تفاصيل <?= icon('chevron-left', 14) ?></a>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
