<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);
if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    if ($action === 'status') {
        $st = input('status', 'open');
        if (in_array($st, ['open','resolved','dismissed'], true)) { q('UPDATE reports SET status=? WHERE id=? AND item_type=?', [$st, $id, 'order']); flash('success', 'تم تحديث الشكوى.'); }
    } elseif ($action === 'delete') { q('DELETE FROM reports WHERE id=? AND item_type=?', [$id, 'order']); flash('success', 'تم حذف الشكوى.'); }
    redirect('admin/complaints.php');
}
$complaints = fetch_all("SELECT r.*, u.name AS user_name, o.order_no FROM reports r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN orders o ON o.id=r.item_id WHERE r.item_type='order' ORDER BY r.created_at DESC LIMIT 100");
$ordersForForm = fetch_all('SELECT id, order_no FROM orders ORDER BY id DESC LIMIT 100');
dash_header('الشكاوى', 'شكاوى الطلبات وخدمة العملاء', 'admin', 'complaints.php');
?>
<div class="dash-2col">
  <div class="panel"><div class="panel-head"><h3><?= icon('headset', 18) ?> شكاوى الطلبات</h3></div><div class="panel-body flush"><div class="table-wrap"><table class="table"><thead><tr><th>الطلب</th><th>العميل</th><th>السبب</th><th>التفاصيل</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
    <?php foreach ($complaints as $c): ?><tr><td><strong dir="ltr" style="font-size:11px"><?= e($c['order_no'] ?? '#'.$c['item_id']) ?></strong></td><td><?= e($c['user_name'] ?? 'زائر') ?></td><td><strong><?= e($c['reason']) ?></strong></td><td><?= e(excerpt($c['details'] ?? '', 48)) ?></td><td><?= order_badge($c['status']) ?></td><td><div class="table-actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="resolved"><button class="btn btn-soft btn-sm" type="submit">حل</button></form><form method="post" data-confirm="حذف الشكوى؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('trash', 13) ?></button></form></div></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$complaints): ?><div class="table-empty">لا توجد شكاوى مفتوحة.</div><?php endif; ?></div></div></div>
  <aside><div class="panel"><div class="panel-head"><h3><?= icon('info', 18) ?> ملاحظة</h3></div><div class="panel-body" style="font-size:12.5px;line-height:1.9;color:var(--muted)">تُخزّن شكاوى الطلبات في نفس سجل البلاغات مع تمييز <code>item_type = order</code>. يمكن للعميل الإبلاغ عن أي طلب من تفاصيل الطلب (سيضاف رابط الإبلاغ لاحقاً).<div class="summary-note mt-2"><?= icon('headset', 14) ?> فريق الدعم: <?= e(setting('support_phone','777000000')) ?></div></div></div></aside>
</div>
<?php dash_footer(); ?>
