<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();
$id = int_input('order');
$order = fetch_one('SELECT * FROM orders WHERE id=? AND user_id=?', [$id, $user['id']]);
if (!$order) { redirect('orders.php'); }
$items = fetch_all('SELECT * FROM order_items WHERE order_id=?', [$id]);
$pageTitle = 'تم استلام طلبك — طلقة';
include ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="padding:55px 15px">
  <div class="empty-state" style="max-width:620px;margin:auto;border:1px solid var(--line-2)">
    <div class="empty-ic" style="width:84px;height:84px;background:#dcfce7;color:#15803d"><?= icon('check-circle', 42) ?></div>
    <h2 style="font-size:23px">تم استلام طلبك بنجاح!</h2>
    <p>رقم الطلب <strong style="color:var(--teal-700)" dir="ltr"><?= e($order['order_no']) ?></strong><br>سيتم تأكيده قريباً ويمكنك متابعة حالته من صفحة طلباتي.</p>
    <div class="chip chip-sm" style="margin:auto"><?= icon('clock', 14) ?> الحالة الحالية: <?= e(status_label($order['status'])) ?></div>
    <div class="btn-group mt-3" style="justify-content:center">
      <a class="btn btn-primary" href="<?= e(url('order.php?id=' . $order['id'])) ?>">تفاصيل الطلب</a>
      <a class="btn btn-outline" href="<?= e(url('orders.php')) ?>">كل طلباتي</a>
      <a class="btn btn-soft" href="<?= e(url('index.php')) ?>">متابعة التسوق</a>
    </div>
  </div>
  <?php if ($items): ?>
    <div class="surface surface-pad mt-3" style="max-width:620px;margin-inline:auto">
      <h3 style="font-size:15px;margin-bottom:8px">ملخص الطلب</h3>
      <?php foreach ($items as $item): ?>
        <div class="summary-row"><span><?= e($item['name']) ?> × <?= (int)$item['qty'] ?></span><strong><?= money($item['price'] * $item['qty']) ?></strong></div>
      <?php endforeach; ?>
      <div class="summary-row total"><span>الإجمالي</span><b><?= money($order['total']) ?></b></div>
    </div>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
