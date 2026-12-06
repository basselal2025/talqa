<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);
$editId = int_input('edit');
$edit = $editId ? fetch_one('SELECT * FROM subscriptions WHERE id=?', [$editId]) : null;
if (is_post()) {
    check_csrf();
    $action = input('action', 'save');
    $id = int_input('id');
    if ($action === 'delete') { q('DELETE FROM subscriptions WHERE id=?', [$id]); flash('success', 'تم حذف الاشتراك.'); }
    elseif ($action === 'cancel') { q("UPDATE subscriptions SET status='cancelled' WHERE id=?", [$id]); flash('success', 'تم إلغاء الاشتراك.'); }
    else {
        $storeId = int_input('store_id'); $plan = input('plan','basic'); $price = max(0, float_input('price'));
        $starts = (string)input('starts_at', date('Y-m-d')); $ends = (string)input('ends_at', date('Y-m-d', strtotime('+30 days')));
        $status = (string)input('status', 'active');
        if (!fetch_col('SELECT id FROM stores WHERE id=?', [$storeId])) flash('error', 'المتجر غير موجود.');
        elseif (!in_array($plan, ['free','basic','pro'], true) || !in_array($status, ['active','expired','cancelled'], true)) flash('error', 'بيانات غير صحيحة.');
        else {
            if ($id) q('UPDATE subscriptions SET store_id=?,plan=?,price=?,starts_at=?,ends_at=?,status=? WHERE id=?', [$storeId,$plan,$price,$starts,$ends,$status,$id]);
            else q('INSERT INTO subscriptions (store_id,plan,price,starts_at,ends_at,status,created_at) VALUES (?,?,?,?,?,?,NOW())', [$storeId,$plan,$price,$starts,$ends,$status]);
            q('UPDATE stores SET plan=? WHERE id=?', [$plan, $storeId]);
            flash('success', $id ? 'تم تحديث الاشتراك.' : 'تمت إضافة الاشتراك.');
        }
    }
    redirect('admin/subscriptions.php');
}
$subs = fetch_all('SELECT sub.*, s.name AS store_name FROM subscriptions sub JOIN stores s ON s.id=sub.store_id ORDER BY sub.created_at DESC LIMIT 100');
$stores = fetch_all('SELECT id, name FROM stores ORDER BY name');
dash_header('الاشتراكات', 'باقات المتاجر والاشتراكات', 'admin', 'subscriptions.php');
?>
<div class="dash-2col">
  <div class="panel"><div class="panel-head"><h3><?= icon('calendar', 18) ?> الاشتراكات</h3></div><div class="panel-body flush"><div class="table-wrap"><table class="table"><thead><tr><th>المتجر</th><th>الباقة</th><th>السعر</th><th>من</th><th>إلى</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
    <?php foreach ($subs as $s): ?><tr><td><?= e($s['store_name']) ?></td><td><span class="badge badge-<?= $s['plan'] === 'pro' ? 'brand' : ($s['plan'] === 'basic' ? 'info' : 'muted') ?>"><?= e(strtoupper($s['plan'])) ?></span></td><td><?= money($s['price']) ?></td><td><?= e($s['starts_at']) ?></td><td><?= e($s['ends_at']) ?></td><td><?= order_badge($s['status']) ?></td><td><div class="table-actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/subscriptions.php?edit=' . $s['id'])) ?>"><?= icon('edit', 13) ?></a><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-soft btn-sm" type="submit">إلغاء</button></form><form method="post" data-confirm="حذف الاشتراك؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('trash', 13) ?></button></form></div></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$subs): ?><div class="table-empty">لا توجد اشتراكات.</div><?php endif; ?></div></div></div>
  <aside><div class="panel"><div class="panel-head"><h3><?= icon($edit ? 'edit' : 'plus', 18) ?> <?= $edit ? 'تعديل اشتراك' : 'اشتراك جديد' ?></h3><?php if ($edit): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/subscriptions.php')) ?>" style="margin-inline-start:auto">إلغاء</a><?php endif; ?></div><div class="panel-body">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-group"><label class="form-label">المتجر</label><select class="form-control" name="store_id"><?php foreach ($stores as $s): ?><option value="<?= (int)$s['id'] ?>"<?= (int)($edit['store_id'] ?? 0) === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-row"><div class="form-group"><label class="form-label">الباقة</label><select class="form-control" name="plan"><?php foreach (['free'=>'مجانية','basic'=>'أساسية','pro'=>'احترافية'] as $k=>$l): ?><option value="<?= e($k) ?>"<?= ($edit['plan'] ?? 'basic') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div><div class="form-group"><label class="form-label">السعر</label><input class="form-control" type="number" name="price" min="0" value="<?= (float)($edit['price'] ?? 5000) ?>"></div></div>
      <div class="form-row"><div class="form-group"><label class="form-label">من</label><input class="form-control" type="date" name="starts_at" value="<?= e($edit['starts_at'] ?? date('Y-m-d')) ?>"></div><div class="form-group"><label class="form-label">إلى</label><input class="form-control" type="date" name="ends_at" value="<?= e($edit['ends_at'] ?? date('Y-m-d', strtotime('+30 days'))) ?>"></div></div>
      <div class="form-group"><label class="form-label">الحالة</label><select class="form-control" name="status"><?php foreach (['active'=>'نشط','expired'=>'منتهي','cancelled'=>'ملغي'] as $k=>$l): ?><option value="<?= e($k) ?>"<?= ($edit['status'] ?? 'active') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-accent btn-block" type="submit"><?= icon('check', 15) ?> حفظ</button>
    </form></div></div></aside>
</div>
<?php dash_footer(); ?>
