<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();

$id = int_input('id');
$order = fetch_one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $user['id']]);
if (!$order) {
    flash('error', 'الطلب غير موجود.');
    redirect('orders.php');
}

if (is_post() && input('action') === 'cancel') {
    check_csrf();
    if (in_array($order['status'], ['pending', 'confirmed'], true)) {
        q("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND user_id = ?", [$id, $user['id']]);
        flash('success', 'تم إلغاء الطلب.');
    } else {
        flash('error', 'لا يمكن إلغاء الطلب في مرحلته الحالية.');
    }
    redirect('order.php?id=' . $id);
}

$items = fetch_all('SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$id]);
$store = $order['store_id'] ? fetch_one('SELECT * FROM stores WHERE id = ?', [$order['store_id']]) : null;
$courier = $order['courier_id'] ? fetch_one('SELECT id, name, phone FROM users WHERE id = ?', [$order['courier_id']]) : null;
$steps = order_steps();
$currentIndex = array_search($order['status'], array_keys($steps), true);
if ($order['status'] === 'cancelled') $currentIndex = -1;
if ($order['status'] === 'ready') $currentIndex = 3;

$pageTitle = 'تفاصيل الطلب ' . $order['order_no'] . ' — طلقة';
include ROOT_PATH . '/includes/header.php';
?>

<div class="container" style="padding-top:16px">
  <nav class="breadcrumb" style="color:var(--muted)">
    <a href="<?= e(url('index.php')) ?>" style="color:var(--teal-700)">الرئيسية</a>
    <span class="sep">/</span><a href="<?= e(url('orders.php')) ?>" style="color:var(--teal-700)">طلباتي</a>
    <span class="sep">/</span><span class="current" style="color:var(--ink)"><?= e($order['order_no']) ?></span>
  </nav>

  <div class="order-detail-head">
    <div>
      <h1>طلب رقم <span dir="ltr"><?= e($order['order_no']) ?></span></h1>
      <p class="text-muted" style="font-size:12.5px"><?= e(arabic_date($order['created_at'])) ?> · <?= e(time_ago($order['created_at'])) ?></p>
    </div>
    <?= order_badge($order['status']) ?>
  </div>

  <div class="dash-2col" style="grid-template-columns:1.4fr .8fr;align-items:start">
    <div>
      <div class="panel">
        <div class="panel-head"><h3><?= icon('clock', 18) ?> حالة الطلب</h3></div>
        <div class="panel-body">
          <?php if ($order['status'] === 'cancelled'): ?>
            <div class="alert alert-error"><?= icon('ban', 18) ?> تم إلغاء هذا الطلب.</div>
          <?php else: ?>
            <div class="timeline">
              <?php foreach ($steps as $key => $label): ?>
                <?php
                $idx = array_search($key, array_keys($steps), true);
                $class = $idx < $currentIndex ? 'done' : ($idx === $currentIndex ? 'current' : '');
                ?>
                <div class="tl-item <?= e($class) ?>">
                  <span class="tl-dot"><?= $idx < $currentIndex ? icon('check', 11) : ($idx + 1) ?></span>
                  <div class="tl-body"><strong><?= e($label) ?></strong>
                    <span><?= $idx < $currentIndex ? 'اكتملت' : ($idx === $currentIndex ? 'المرحلة الحالية' : 'بانتظار التنفيذ') ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><h3><?= icon('package', 18) ?> محتويات الطلب</h3>
          <span class="chip chip-sm" style="margin-inline-start:auto"><?= count($items) ?> عنصر</span>
        </div>
        <div class="panel-body flush">
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th>المجموع</th></tr></thead>
              <tbody>
                <?php foreach ($items as $item): ?>
                  <tr>
                    <td><div class="cell-main">
                      <?php if ($item['image']): ?><img src="<?= e(img_url($item['image'])) ?>" alt=""><?php endif; ?>
                      <div><strong><?= e($item['name']) ?></strong><span><?= e($order['type'] === 'delivery' ? 'خدمة توصيل' : 'منتج') ?></span></div>
                    </div></td>
                    <td><?= money($item['price']) ?></td>
                    <td><?= (int)$item['qty'] ?></td>
                    <td><strong><?= money($item['price'] * $item['qty']) ?></strong></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <?php if ($store || $courier || $order['type'] === 'delivery'): ?>
        <div class="panel">
          <div class="panel-head"><h3><?= icon('info', 18) ?> تفاصيل إضافية</h3></div>
          <div class="panel-body" style="display:grid;gap:8px;font-size:12.5px">
            <?php if ($store): ?>
              <div class="flex items-center gap-1"><strong>المتجر:</strong> <a href="<?= e(store_url($store['id'])) ?>" class="text-teal"><?= e($store['name']) ?></a></div>
              <?php if ($store['phone']): ?><a class="btn btn-outline btn-sm" style="width:max-content" href="tel:<?= e($store['phone']) ?>"><?= icon('phone', 14) ?> اتصال بالمتجر</a><?php endif; ?>
            <?php endif; ?>
            <?php if ($courier): ?>
              <div class="flex items-center gap-1"><strong>المندوب:</strong> <?= e($courier['name']) ?> <span class="badge badge-brand">موثّق</span></div>
              <?php if ($courier['phone']): ?><a class="btn btn-soft btn-sm" style="width:max-content" href="tel:<?= e($courier['phone']) ?>"><?= icon('bike', 14) ?> اتصال بالمندوب</a><?php endif; ?>
            <?php endif; ?>
            <?php if ($order['type'] === 'delivery'): ?>
              <div><strong>الاستلام:</strong> <?= e($order['pickup_address']) ?></div>
              <div><strong>التسليم:</strong> <?= e($order['dropoff_address']) ?></div>
              <div><strong>نوع الطرد:</strong> <?= e($order['package_type']) ?> <?= $order['distance_km'] ? '· المسافة: ' . e($order['distance_km']) . ' كم' : '' ?></div>
              <?php $routeUrl = order_maps_url($order); ?>
              <?php if ($routeUrl): ?>
                <div class="flex gap-1 mt-1" style="flex-wrap:wrap">
                  <a class="btn btn-accent btn-sm" href="<?= e($routeUrl) ?>" target="_blank" rel="noopener"><?= icon('map', 15) ?> مسار التوصيل على خرائط جوجل</a>
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ($order['notes']): ?><div><strong>ملاحظات:</strong> <?= e($order['notes']) ?></div><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <aside>
      <div class="summary" style="position:static">
        <h3><?= icon('receipt', 19) ?> ملخص المبلغ</h3>
        <div class="summary-row"><span>المجموع الفرعي</span><span><?= money($order['subtotal']) ?></span></div>
        <div class="summary-row"><span>رسوم التوصيل<?= (float)$order['distance_km'] > 0 ? ' (' . e($order['distance_km']) . ' كم × ' . money(setting('delivery_per_km', DEFAULT_DELIVERY_KM)) . ')' : '' ?></span><span><?= (float)$order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'مجاني' ?></span></div>
        <div class="summary-row total"><span>الإجمالي</span><b><?= money($order['total']) ?></b></div>
        <div class="divider"></div>
        <div class="summary-row"><span>طريقة الدفع</span><span><?= e($order['payment_method'] === 'cod' ? 'عند الاستلام' : ($order['payment_method'] === 'wallet' ? 'المحفظة' : 'إلكتروني')) ?></span></div>
        <div class="summary-row"><span>حالة الدفع</span><span><?= order_badge($order['payment_status']) ?></span></div>
        <div class="summary-row"><span>العنوان</span><span style="text-align:left;max-width:160px"><?= e($order['city']) ?> — <?= e($order['district']) ?></span></div>

        <?php if (in_array($order['status'], ['pending', 'confirmed'], true)): ?>
          <form method="post" class="mt-2" data-confirm="هل تريد إلغاء هذا الطلب؟">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <button class="btn btn-outline btn-block" type="submit" style="color:var(--rose);border-color:#fecaca"><?= icon('ban', 16) ?> إلغاء الطلب</button>
          </form>
        <?php endif; ?>
        <a class="btn btn-primary btn-block mt-2" href="<?= e(url('orders.php')) ?>">كل طلباتي</a>
      </div>
    </aside>
  </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
