<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $courier = fetch_one("SELECT * FROM users WHERE id=? AND role='courier'", [$id]);
    if (!$courier) { flash('error', 'المندوب غير موجود.'); }
    elseif ($action === 'toggle') { q('UPDATE users SET is_active=1-is_active WHERE id=?', [$id]); flash('success', 'تم تحديث حالة المندوب.'); }
    elseif ($action === 'role') {
        q("UPDATE users SET role='customer' WHERE id=? AND role='courier'", [$id]);
        q('UPDATE orders SET courier_id=NULL WHERE courier_id=? AND status NOT IN (\'delivered\',\'cancelled\')', [$id]);
        flash('success', 'تم تحويل الحساب إلى عميل وإلغاء مهماته النشطة.');
    }
    redirect('admin/couriers.php');
}

$couriers = fetch_all("SELECT u.*,
    (SELECT COUNT(*) FROM orders o WHERE o.courier_id=u.id) AS assigned,
    (SELECT COUNT(*) FROM orders o WHERE o.courier_id=u.id AND o.status='delivered') AS delivered,
    (SELECT COUNT(*) FROM orders o WHERE o.courier_id=u.id AND o.status IN ('ready','on_way')) AS active_tasks,
    (SELECT COALESCE(SUM(o.delivery_fee),0) FROM orders o WHERE o.courier_id=u.id AND o.status='delivered') AS earnings
    FROM users u WHERE u.role='courier' ORDER BY u.is_active DESC, u.name");
$unassigned = fetch_all("SELECT o.*, s.name AS store_name FROM orders o LEFT JOIN stores s ON s.id=o.store_id WHERE o.courier_id IS NULL AND o.status IN ('ready','confirmed','preparing','pending') ORDER BY o.created_at DESC LIMIT 10");

dash_header('المندوبون', 'إدارة فريق التوصيل ومتابعة المهام', 'admin', 'couriers.php');
?>

<div class="stat-grid">
  <div class="stat-card"><div class="sic"><?= icon('bike', 20) ?></div><div class="label">إجمالي المندوبين</div><strong><?= count($couriers) ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('users', 20) ?></div><div class="label">مندوبون نشطون</div><strong><?= count(array_filter($couriers, fn($c) => (int)$c['is_active'] === 1)) ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('clock', 20) ?></div><div class="label">مهام نشطة</div><strong><?= array_sum(array_column($couriers, 'active_tasks')) ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('check-circle', 20) ?></div><div class="label">توصيلات مكتملة</div><strong><?= array_sum(array_column($couriers, 'delivered')) ?></strong></div>
</div>

<div class="panel">
  <div class="panel-head"><h3><?= icon('bike', 18) ?> فريق التوصيل</h3><div style="margin-inline-start:auto"><?= dash_table_search('#couriersTable') ?></div></div>
  <div class="panel-body flush"><div class="table-wrap"><table class="table" id="couriersTable"><thead><tr><th>المندوب</th><th>المدينة</th><th>المهام النشطة</th><th>المكتملة</th><th>الأرباح</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
    <?php foreach ($couriers as $c): ?><tr>
      <td><div class="cell-main"><span class="avatar" style="width:32px;height:32px;font-size:11px"><?= e(mb_substr($c['name'],0,1)) ?></span><div><strong><?= e($c['name']) ?></strong><span dir="ltr"><?= e($c['phone']) ?></span></div></div></td>
      <td><?= e($c['city'] ?? '—') ?></td><td><span class="badge badge-info"><?= (int)$c['active_tasks'] ?></span></td><td><?= (int)$c['delivered'] ?> / <?= (int)$c['assigned'] ?></td><td><?= money($c['earnings']) ?></td>
      <td><span class="badge badge-<?= $c['is_active'] ? 'success' : 'danger' ?>"><?= $c['is_active'] ? 'نشط' : 'موقوف' ?></span></td>
      <td><div class="table-actions">
        <form method="post" data-confirm="تغيير حالة المندوب؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-outline btn-sm" type="submit"><?= icon($c['is_active'] ? 'ban' : 'check-circle', 13) ?> <?= $c['is_active'] ? 'إيقاف' : 'تفعيل' ?></button></form>
        <form method="post" data-confirm="تحويل المندوب إلى عميل؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="role"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('user', 13) ?> تحويل</button></form>
      </div></td>
    </tr><?php endforeach; ?>
  </tbody></table><?php if (!$couriers): ?><div class="table-empty">لا يوجد مندوبون.</div><?php endif; ?></div></div>
</div>

<div class="panel">
  <div class="panel-head"><h3><?= icon('package', 18) ?> طلبات بلا مندوب</h3><a class="btn btn-outline btn-sm" href="<?= e(url('admin/orders.php')) ?>">إدارة الطلبات</a></div>
  <div class="panel-body flush"><div class="table-wrap"><table class="table"><thead><tr><th>الطلب</th><th>المتجر</th><th>العنوان</th><th>الحالة</th><th>التوصيل</th><th></th></tr></thead><tbody>
    <?php foreach ($unassigned as $o): ?><tr><td><strong dir="ltr" style="font-size:11px"><?= e($o['order_no']) ?></strong></td><td><?= e($o['store_name'] ?? '—') ?></td><td><?= e(excerpt($o['address'] ?? $o['dropoff_address'], 34)) ?></td><td><?= order_badge($o['status']) ?></td><td><?= money($o['delivery_fee']) ?></td><td><a class="btn btn-soft btn-sm" href="<?= e(url('admin/orders.php?order=' . $o['id'])) ?>">إسناد</a></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$unassigned): ?><div class="table-empty">كل الطلبات مسندة 👏</div><?php endif; ?></div></div>
</div>

<?php dash_footer(); ?>
