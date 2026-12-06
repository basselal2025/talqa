<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $order = fetch_one('SELECT * FROM orders WHERE id=?', [$id]);
    if (!$order) {
        flash('error', 'الطلب غير موجود.');
    } elseif ($action === 'status') {
        $allowed = ['pending','confirmed','preparing','ready','on_way','delivered','cancelled'];
        $status = input('status', '');
        if (!in_array($status, $allowed, true)) { flash('error', 'حالة غير صحيحة.'); }
        else {
            q('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?', [$status, $id]);
            if ($status === 'delivered' && $order['payment_status'] === 'unpaid') {
                q("UPDATE orders SET payment_status='paid' WHERE id=?", [$id]);
            }
            flash('success', 'تم تحديث حالة الطلب.');
        }
    } elseif ($action === 'courier') {
        $courierId = int_input('courier_id');
        $courier = $courierId ? fetch_one("SELECT id FROM users WHERE id=? AND role='courier'", [$courierId]) : null;
        if ($courierId && !$courier) { flash('error', 'اختر مندوباً صحيحاً.'); }
        else {
            q("UPDATE orders SET courier_id=?, status=IF(status IN ('pending','confirmed','preparing'),'ready',status), updated_at=NOW() WHERE id=?", [$courierId ?: null, $id]);
            flash('success', $courierId ? 'تم إسناد الطلب للمندوب.' : 'تم إلغاء إسناد المندوب.');
        }
    } elseif ($action === 'payment') {
        $payment = input('payment_status', 'unpaid');
        if (!in_array($payment, ['unpaid','paid','refunded'], true)) { flash('error', 'حالة دفع غير صحيحة.'); }
        else { q('UPDATE orders SET payment_status=? WHERE id=?', [$payment, $id]); flash('success', 'تم تحديث حالة الدفع.'); }
    }
    redirect('admin/orders.php' . (input('back') ? '?' . input('back') : ''));
}

$status = input('status', '');
$where = '1=1';
$params = [];
if (in_array($status, ['pending','confirmed','preparing','ready','on_way','delivered','cancelled'], true)) { $where .= ' AND o.status=?'; $params[] = $status; }
$page = max(1, int_input('page', 1));
$perPage = 20;
$total = (int)fetch_col("SELECT COUNT(*) FROM orders o WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$orders = fetch_all("SELECT o.*, u.name AS customer, s.name AS store_name FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN stores s ON s.id=o.store_id WHERE $where ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset", $params);
$selected = int_input('order') ? fetch_one('SELECT o.*, u.name AS customer, u.phone AS customer_phone, s.name AS store_name FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN stores s ON s.id=o.store_id WHERE o.id=?', [int_input('order')]) : null;
$couriers = fetch_all("SELECT id, name, phone FROM users WHERE role='courier' AND is_active=1 ORDER BY name");
$statusCounts = fetch_all('SELECT status, COUNT(*) c FROM orders GROUP BY status');
$countMap = [];
foreach ($statusCounts as $c) { $countMap[$c['status']] = (int)$c['c']; }
$items = $selected ? fetch_all('SELECT * FROM order_items WHERE order_id=?', [$selected['id']]) : [];

dash_header('الطلبات', 'متابعة وإدارة جميع طلبات المنصة', 'admin', 'orders.php');
?>

<?php if ($selected): ?>
<div class="panel">
  <div class="panel-head"><h3><?= icon('receipt', 18) ?> الطلب <span dir="ltr"><?= e($selected['order_no']) ?></span></h3><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/orders.php')) ?>" style="margin-inline-start:auto"><?= icon('x', 14) ?> إغلاق</a></div>
  <div class="panel-body">
    <div class="dash-2col">
      <div>
        <div class="stat-grid" style="grid-template-columns:repeat(3,1fr)">
          <div class="stat-card"><div class="label">الإجمالي</div><strong style="font-size:18px"><?= money($selected['total']) ?></strong></div>
          <div class="stat-card"><div class="label">العمولة</div><strong style="font-size:18px"><?= money($selected['commission']) ?></strong></div>
          <div class="stat-card"><div class="label">التوصيل</div><strong style="font-size:18px"><?= money($selected['delivery_fee']) ?></strong></div>
        </div>
        <div class="summary-row"><span>العميل</span><strong><?= e($selected['customer'] ?? 'زائر') ?> · <span dir="ltr"><?= e($selected['customer_phone'] ?? '') ?></span></strong></div>
        <div class="summary-row"><span>المتجر</span><strong><?= e($selected['store_name'] ?? '—') ?></strong></div>
        <div class="summary-row"><span>العنوان</span><span><?= e($selected['city']) ?> — <?= e($selected['district']) ?> — <?= e($selected['address']) ?></span></div>
        <?php if ($selected['type'] === 'delivery'): ?><div class="summary-row"><span>الاستلام</span><span><?= e($selected['pickup_address']) ?></span></div><div class="summary-row"><span>التسليم</span><span><?= e($selected['dropoff_address']) ?></span></div><?php endif; ?>
        <div class="summary-row"><span>ملاحظات</span><span><?= e($selected['notes'] ?: '—') ?></span></div>
        <div class="panel" style="margin-top:14px"><div class="panel-head"><h3>محتويات الطلب</h3></div><div class="panel-body flush"><div class="table-wrap"><table class="table"><thead><tr><th>العنصر</th><th>السعر</th><th>الكمية</th></tr></thead><tbody>
          <?php foreach ($items as $it): ?><tr><td><?= e($it['name']) ?></td><td><?= money($it['price']) ?></td><td><?= (int)$it['qty'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div></div>
      </div>
      <aside>
        <div class="surface surface-pad">
          <h3 style="font-size:14px;margin-bottom:10px">تحديث الحالة</h3>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="status">
            <input type="hidden" name="back" value="<?= e(http_build_query(array_filter(['status' => $status, 'page' => $page]))) ?>">
            <div class="form-group"><select class="form-control" name="status"><?php foreach (order_steps() + ['cancelled' => 'ملغي'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $selected['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-primary btn-block" type="submit"><?= icon('check', 15) ?> حفظ الحالة</button>
          </form>
          <div class="divider"></div>
          <h3 style="font-size:14px;margin-bottom:10px">إسناد مندوب</h3>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="courier">
            <input type="hidden" name="back" value="<?= e(http_build_query(array_filter(['status' => $status, 'page' => $page]))) ?>">
            <div class="form-group"><select class="form-control" name="courier_id"><option value="">بدون مندوب</option><?php foreach ($couriers as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$selected['courier_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?> — <span dir="ltr"><?= e($c['phone']) ?></span></option><?php endforeach; ?></select></div>
            <button class="btn btn-outline btn-block" type="submit"><?= icon('bike', 15) ?> حفظ الإسناد</button>
          </form>
          <div class="divider"></div>
          <h3 style="font-size:14px;margin-bottom:10px">حالة الدفع</h3>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="payment">
            <input type="hidden" name="back" value="<?= e(http_build_query(array_filter(['status' => $status, 'page' => $page]))) ?>">
            <div class="form-group"><select class="form-control" name="payment_status"><?php foreach (['unpaid' => 'غير مدفوع', 'paid' => 'مدفوع', 'refunded' => 'مسترد'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $selected['payment_status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-outline btn-block" type="submit">تحديث الدفع</button>
          </form>
        </div>
      </aside>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head"><h3><?= icon('receipt', 18) ?> الطلبات <span class="chip chip-sm"><?= $total ?></span></h3><div style="margin-inline-start:auto"><?= dash_table_search('#ordersTable') ?></div></div>
  <div class="panel-body" style="padding-bottom:8px"><div class="chips-row"><a class="chip-link<?= !$status ? ' active' : '' ?>" href="?">الكل</a><?php foreach (['pending'=>'انتظار','confirmed'=>'مؤكد','preparing'=>'تجهيز','ready'=>'جاهز','on_way'=>'في الطريق','delivered'=>'مسلّم','cancelled'=>'ملغي'] as $k => $l): ?><a class="chip-link<?= $status === $k ? ' active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?> (<?= $countMap[$k] ?? 0 ?>)</a><?php endforeach; ?></div></div>
  <div class="panel-body flush"><div class="table-wrap"><table class="table" id="ordersTable"><thead><tr><th>الطلب</th><th>العميل</th><th>المتجر</th><th>النوع</th><th>الإجمالي</th><th>الحالة</th><th>الدفع</th><th></th></tr></thead><tbody>
    <?php foreach ($orders as $o): ?><tr>
      <td><strong dir="ltr" style="font-size:11px"><?= e($o['order_no']) ?></strong><span><?= e(time_ago($o['created_at'])) ?></span></td>
      <td><?= e($o['customer'] ?? 'زائر') ?></td><td><?= e(excerpt($o['store_name'] ?? '—', 20)) ?></td>
      <td><?= e(['product'=>'منتجات','food'=>'مطاعم','delivery'=>'توصيل','service'=>'خدمة'][$o['type']] ?? $o['type']) ?></td>
      <td><strong><?= money($o['total']) ?></strong></td><td><?= order_badge($o['status']) ?></td><td><?= order_badge($o['payment_status']) ?></td>
      <td><a class="btn btn-outline btn-sm" href="<?= e(url('admin/orders.php?order=' . $o['id'] . '&status=' . $status . '&page=' . $page)) ?>">إدارة</a></td>
    </tr><?php endforeach; ?>
  </tbody></table><?php if (!$orders): ?><div class="table-empty">لا توجد طلبات مطابقة.</div><?php endif; ?></div>
  <?= dash_pagination($page, $pages, $status ? ['status' => $status] : []) ?></div>
</div>

<?php dash_footer(); ?>
