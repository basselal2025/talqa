<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);
if (is_post()) {
    check_csrf();
    $action = input('action', '');
    if ($action === 'adjust') {
        $uid = int_input('user_id'); $amount = round(float_input('amount'), 2); $kind = input('kind', 'deposit');
        $user = fetch_one('SELECT * FROM users WHERE id=?', [$uid]);
        if (!$user) flash('error', 'المستخدم غير موجود.');
        elseif ($amount <= 0) flash('error', 'أدخل مبلغاً صحيحاً.');
        else {
            $signed = $kind === 'payout' ? -$amount : $amount;
            $type = $kind === 'payout' ? 'payout' : ($kind === 'refund' ? 'refund' : 'deposit');
            if ($kind === 'payout' && (float)$user['wallet'] < $amount) { flash('error', 'رصيد المستخدم لا يكفي.'); redirect('admin/wallets.php'); }
            db()->beginTransaction();
            try {
                q('UPDATE users SET wallet = wallet + ? WHERE id=?', [$signed, $uid]);
                q('INSERT INTO transactions (user_id, type, amount, status, note, created_at) VALUES (?,?,?,?,?,NOW())', [$uid, $type, $signed, 'completed', mb_substr((string)input('note','تسوية إدارية'),0,255)]);
                db()->commit(); flash('success', 'تم تحديث المحفظة.');
            } catch (Throwable $e) { db()->rollBack(); flash('error', 'تعذّر تنفيذ العملية.'); }
        }
    }
    redirect('admin/wallets.php');
}
$users = fetch_all("SELECT id, name, phone, role, wallet FROM users ORDER BY wallet DESC, id DESC LIMIT 50");
$txs = fetch_all("SELECT t.*, u.name AS user_name FROM transactions t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.created_at DESC LIMIT 60");
$totals = ['wallets' => (float)fetch_col('SELECT COALESCE(SUM(wallet),0) FROM users'), 'completed' => (float)fetch_col("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='completed' AND amount>0"), 'payouts' => (float)fetch_col("SELECT COALESCE(SUM(ABS(amount)),0) FROM transactions WHERE status='completed' AND amount<0")];
dash_header('المحافظ والمعاملات', 'رصيد المستخدمين والتسويات المالية', 'admin', 'wallets.php');
?>
<div class="stat-grid">
  <div class="stat-card"><div class="sic"><?= icon('wallet', 20) ?></div><div class="label">إجمالي أرصدة المحافظ</div><strong style="font-size:18px"><?= money($totals['wallets']) ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('trending', 20) ?></div><div class="label">إجمالي الشحن/المبيعات</div><strong style="font-size:18px"><?= money($totals['completed']) ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('send', 20) ?></div><div class="label">إجمالي السحوبات/الخصومات</div><strong style="font-size:18px"><?= money($totals['payouts']) ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('shield', 20) ?></div><div class="label">المعاملات</div><strong><?= (int)fetch_col('SELECT COUNT(*) FROM transactions') ?></strong></div>
</div>
<div class="dash-2col">
  <div class="panel"><div class="panel-head"><h3><?= icon('receipt', 18) ?> أحدث المعاملات</h3><div style="margin-inline-start:auto"><?= dash_table_search('#txTable') ?></div></div><div class="panel-body flush"><div class="table-wrap"><table class="table" id="txTable"><thead><tr><th>المستخدم</th><th>النوع</th><th>المبلغ</th><th>الحالة</th><th>ملاحظة</th><th>التاريخ</th></tr></thead><tbody>
    <?php foreach ($txs as $t): ?><tr><td><?= e($t['user_name'] ?? 'النظام') ?></td><td><?= e(['deposit'=>'شحن','payout'=>'سحب','refund'=>'استرداد','sale'=>'بيع','commission'=>'عمولة','delivery'=>'توصيل','subscription'=>'اشتراك'][$t['type']] ?? $t['type']) ?></td><td style="font-weight:800;color:<?= (float)$t['amount'] >= 0 ? 'var(--teal-700)' : 'var(--rose)' ?>" dir="ltr"><?= number_format((float)$t['amount'],0) ?></td><td><span class="badge badge-<?= e(status_class($t['status'])) ?>"><?= e(status_label($t['status'])) ?></span></td><td><?= e(excerpt($t['note'] ?? '', 40)) ?></td><td><?= e(time_ago($t['created_at'])) ?></td></tr><?php endforeach; ?>
  </tbody></table><?php if (!$txs): ?><div class="table-empty">لا توجد معاملات.</div><?php endif; ?></div></div></div>
  <aside><div class="panel"><div class="panel-head"><h3><?= icon('plus', 18) ?> تسوية يدوية</h3></div><div class="panel-body"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="adjust">
    <div class="form-group"><label class="form-label">المستخدم</label><select class="form-control" name="user_id"><?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['name']) ?> — <span dir="ltr"><?= e($u['phone']) ?></span> (<?= money($u['wallet']) ?>)</option><?php endforeach; ?></select></div>
    <div class="form-group"><label class="form-label">العملية</label><select class="form-control" name="kind"><option value="deposit">إضافة رصيد (شحن)</option><option value="refund">استرداد</option><option value="payout">خصم / سحب</option></select></div>
    <div class="form-group"><label class="form-label">المبلغ</label><input class="form-control" type="number" name="amount" min="1" step="1" required></div>
    <div class="form-group"><label class="form-label">ملاحظة</label><input class="form-control" name="note" placeholder="سبب العملية"></div>
    <button class="btn btn-accent btn-block" type="submit">تنفيذ</button>
  </form></div></div>
  <div class="summary-note"><?= icon('info', 14) ?> هذه التسويات داخل النظام فقط. لا يتم الاتصال بأي مزود دفع خارجي من هذا النموذج التجريبي.</div></aside>
</div>
<?php dash_footer(); ?>
