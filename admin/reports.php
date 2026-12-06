<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);
if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    if ($action === 'status') {
        $st = input('status', 'open');
        if (in_array($st, ['open','resolved','dismissed'], true)) { q('UPDATE reports SET status=? WHERE id=?', [$st, $id]); flash('success', 'تم تحديث البلاغ.'); }
    } elseif ($action === 'delete') { q('DELETE FROM reports WHERE id=?', [$id]); flash('success', 'تم حذف البلاغ.'); }
    redirect('admin/reports.php' . (input('filter') ? '?status=' . urlencode((string)input('filter')) : ''));
}
$status = input('status', '');
$where = $status && in_array($status, ['open','resolved','dismissed'], true) ? "WHERE r.status=?" : '';
$params = $status && in_array($status, ['open','resolved','dismissed'], true) ? [$status] : [];
$reports = fetch_all("SELECT r.*, u.name AS user_name FROM reports r LEFT JOIN users u ON u.id=r.user_id $where ORDER BY r.created_at DESC LIMIT 200", $params);
$counts = fetch_all('SELECT status, COUNT(*) c FROM reports GROUP BY status');
$countMap = []; foreach ($counts as $c) $countMap[$c['status']] = (int)$c['c'];
dash_header('البلاغات', 'مراجعة بلاغات المستخدمين على الإعلانات والمنتجات', 'admin', 'reports.php');
?>
<div class="panel"><div class="panel-head"><h3><?= icon('alert', 18) ?> البلاغات</h3><div style="margin-inline-start:auto"><?= dash_table_search('#reportsTable') ?></div></div>
<div class="panel-body" style="padding-bottom:8px"><div class="chips-row"><a class="chip-link<?= !$status ? ' active' : '' ?>" href="?">الكل</a><a class="chip-link<?= $status==='open' ? ' active' : '' ?>" href="?status=open">مفتوحة (<?= $countMap['open'] ?? 0 ?>)</a><a class="chip-link<?= $status==='resolved' ? ' active' : '' ?>" href="?status=resolved">تم الحل (<?= $countMap['resolved'] ?? 0 ?>)</a><a class="chip-link<?= $status==='dismissed' ? ' active' : '' ?>" href="?status=dismissed">مغلقة (<?= $countMap['dismissed'] ?? 0 ?>)</a></div></div>
<div class="panel-body flush"><div class="table-wrap"><table class="table" id="reportsTable"><thead><tr><th>النوع</th><th>العنصر</th><th>المبلّغ</th><th>السبب</th><th>التفاصيل</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
<?php foreach ($reports as $r): ?><tr><td><?= e(['ad'=>'إعلان','product'=>'منتج','store'=>'متجر','order'=>'طلب'][$r['item_type']] ?? $r['item_type']) ?></td><td>#<?= (int)$r['item_id'] ?></td><td><?= e($r['user_name'] ?? 'زائر') ?></td><td><strong><?= e($r['reason']) ?></strong></td><td><?= e(excerpt($r['details'] ?? '', 45)) ?></td><td><?= order_badge($r['status']) ?></td><td><div class="table-actions">
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="resolved"><input type="hidden" name="filter" value="<?= e($status) ?>"><button class="btn btn-soft btn-sm" type="submit">تم الحل</button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="dismissed"><input type="hidden" name="filter" value="<?= e($status) ?>"><button class="btn btn-outline btn-sm" type="submit">إغلاق</button></form>
<form method="post" data-confirm="حذف البلاغ؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="filter" value="<?= e($status) ?>"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('trash', 13) ?></button></form>
</div></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$reports): ?><div class="table-empty">لا توجد بلاغات.</div><?php endif; ?></div></div></div>
<?php dash_footer(); ?>
