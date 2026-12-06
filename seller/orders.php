<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_login(['seller', 'provider']);
$store = seller_store($user);
if (!$store) { flash('error', 'أنشئ متجرك أولاً.'); redirect('seller/index.php'); }

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $status = input('status', 'confirmed');
    $allowed = ['confirmed','preparing','ready','cancelled'];
    $order = fetch_one('SELECT * FROM orders WHERE id=? AND store_id=?', [$id, $store['id']]);
    if (!$order) flash('error', 'الطلب غير موجود.');
    elseif (!in_array($status, $allowed, true)) flash('error', 'حالة غير صحيحة.');
    elseif (!in_array($order['status'], ['pending','confirmed','preparing','ready'], true)) flash('error', 'لا يمكن تغيير الطلب في هذه المرحلة.');
    else { q('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?', [$status, $id]); flash('success', 'تم تحديث الطلب.'); }
    redirect('seller/orders.php' . (input('filter') ? '?status=' . urlencode((string)input('filter')) : ''));
}
$status = input('status', '');
$where = $status && in_array($status, ['pending','confirmed','preparing','ready','on_way','delivered','cancelled'], true) ? ' AND o.status=?' : '';
$params = $status && in_array($status, ['pending','confirmed','preparing','ready','on_way','delivered','cancelled'], true) ? [$store['id'], $status] : [$store['id']];
$orders = fetch_all("SELECT o.*, u.name AS customer, u.phone AS customer_phone, c.name AS courier FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN users c ON c.id=o.courier_id WHERE o.store_id=? $where ORDER BY o.created_at DESC LIMIT 100", $params);
$selected = int_input('order') ? fetch_one('SELECT o.*, u.name AS customer, u.phone AS customer_phone FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=? AND o.store_id=?', [int_input('order'), $store['id']]) : null;
dash_header('طلبات المتجر', 'مراجعة الطلبات وتجهيزها للتوصيل', 'seller', 'orders.php');
?>

<?php if ($selected): ?>
<div class="panel"><div class="panel-head"><h3><?= icon('receipt', 18) ?> طلب <span dir="ltr"><?= e($selected['order_no']) ?></span></h3><a class="btn btn-ghost btn-sm" href="<?= e(url('seller/orders.php')) ?>" style="margin-inline-start:auto">إغلاق</a></div><div class="panel-body">
  <div class="dash-2col"><div>
    <div class="summary-row"><span>العميل</span><strong><?= e($selected['customer'] ?? 'عميل') ?></strong></div>
    <div class="summary-row"><span>الجوال</span><strong dir="ltr"><?= e($selected['customer_phone'] ?? '') ?></strong></div>
    <div class="summary-row"><span>العنوان</span><strong><?= e($selected['city']) ?> — <?= e($selected['district']) ?> — <?= e($selected['address']) ?></strong></div>
    <div class="summary-row"><span>طريقة الدفع</span><strong><?= e($selected['payment_method'] === 'cod' ? 'عند الاستلام' : ($selected['payment_method'] === 'wallet' ? 'المحفظة' : 'إلكتروني')) ?></strong></div>
    <div class="summary-row"><span>ملاحظات</span><strong><?= e($selected['notes'] ?: '—') ?></strong></div>
    <div class="summary-row total"><span>الإجمالي</span><b><?= money($selected['total']) ?></b></div>
  </div><div>
    <form method="post"><div class="summary-note" style="margin-bottom:10px">الحالة الحالية: <?= order_badge($selected['status']) ?></div><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="filter" value="<?= e($status) ?>">
      <div class="form-group"><label class="form-label">تحديث إلى</label><select class="form-control" name="status"><?php foreach (['confirmed'=>'تم التأكيد','preparing'=>'قيد التجهيز','ready'=>'جاهز للتوصيل','cancelled'=>'إلغاء'] as $k=>$l): ?><option value="<?= e($k) ?>"<?= $selected['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <?php if (in_array($selected['status'], ['pending','confirmed','preparing'], true)): ?><button class="btn btn-accent btn-block" type="submit">حفظ الحالة</button><?php else: ?><div class="summary-note">تم تجاوز مرحلة التجهيز، لا يمكن التعديل.</div><?php endif; ?>
    </form>
  </div></div>
</div></div>
<?php endif; ?>

<div class="panel"><div class="panel-head"><h3><?= icon('receipt', 18) ?> الطلبات</h3><div style="margin-inline-start:auto"><?= dash_table_search('#storeOrders') ?></div></div>
<div class="panel-body" style="padding-bottom:8px"><div class="chips-row"><a class="chip-link<?= !$status ? ' active' : '' ?>" href="?">الكل</a><?php foreach (['pending'=>'جديدة','confirmed'=>'مؤكدة','preparing'=>'تجهيز','ready'=>'جاهزة','on_way'=>'في الطريق','delivered'=>'مكتملة','cancelled'=>'ملغية'] as $k=>$l): ?><a class="chip-link<?= $status === $k ? ' active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></div></div>
<div class="panel-body flush"><div class="table-wrap"><table class="table" id="storeOrders"><thead><tr><th>رقم الطلب</th><th>العميل</th><th>المندوب</th><th>النوع</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td><strong dir="ltr" style="font-size:11px"><?= e($o['order_no']) ?></strong><span><?= e(time_ago($o['created_at'])) ?></span></td><td><?= e($o['customer'] ?? 'عميل') ?></td><td><?= e($o['courier'] ?? '—') ?></td><td><?= e(['product'=>'منتجات','food'=>'مطاعم','delivery'=>'توصيل','service'=>'خدمة'][$o['type']] ?? $o['type']) ?></td><td><?= money($o['total']) ?></td><td><?= order_badge($o['status']) ?></td><td><a class="btn btn-outline btn-sm" href="<?= e(url('seller/orders.php?order=' . $o['id'] . '&status=' . $status)) ?>">تفاصيل</a></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$orders): ?><div class="table-empty">لا توجد طلبات.</div><?php endif; ?></div></div></div>
<?php dash_footer(); ?>

