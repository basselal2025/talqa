<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $ad = fetch_one('SELECT * FROM ads WHERE id=?', [$id]);
    if (!$ad) {
        flash('error', 'الإعلان غير موجود.');
    } elseif ($action === 'approve') {
        q("UPDATE ads SET status='approved', reject_reason=NULL, expires_at=DATE_ADD(NOW(), INTERVAL 60 DAY) WHERE id=?", [$id]);
        flash('success', 'تم اعتماد الإعلان ونشره.');
    } elseif ($action === 'reject') {
        $reason = mb_substr((string)input('reason', ''), 0, 255);
        if (mb_strlen($reason) < 3) flash('error', 'اكتب سبب الرفض ليظهر للمعلن.');
        else { q("UPDATE ads SET status='rejected', reject_reason=? WHERE id=?", [$reason, $id]); flash('success', 'تم رفض الإعلان.'); }
    } elseif ($action === 'feature') {
        q('UPDATE ads SET is_featured=1-is_featured WHERE id=?', [$id]);
        flash('success', $ad['is_featured'] ? 'تمت إزالة الإعلان من المميزة.' : 'تم تمييز الإعلان.');
    } elseif ($action === 'delete') {
        q('DELETE FROM ads WHERE id=?', [$id]);
        flash('success', 'تم حذف الإعلان.');
    }
    redirect('admin/ads.php' . (input('status') ? '?status=' . urlencode((string)input('status')) : ''));
}

$status = input('status', '');
$where = '1=1';
$params = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) { $where .= ' AND a.status=?'; $params[] = $status; }
$page = max(1, int_input('page', 1));
$perPage = 20;
$total = (int)fetch_col("SELECT COUNT(*) FROM ads a WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$ads = fetch_all("SELECT a.*, s.name AS section_name, u.name AS user_name FROM ads a JOIN sections s ON s.id=a.section_id LEFT JOIN users u ON u.id=a.user_id WHERE $where ORDER BY a.created_at DESC LIMIT $perPage OFFSET $offset", $params);
$selected = int_input('ad') ? fetch_one('SELECT a.*, s.name AS section_name, u.name AS user_name FROM ads a JOIN sections s ON s.id=a.section_id LEFT JOIN users u ON u.id=a.user_id WHERE a.id=?', [int_input('ad')]) : null;
$counts = fetch_all('SELECT status, COUNT(*) c FROM ads GROUP BY status');
$countMap = [];
foreach ($counts as $c) { $countMap[$c['status']] = (int)$c['c']; }

dash_header('الإعلانات', 'مراجعة واعتماد الإعلانات المبوبة', 'admin', 'ads.php');
?>

<?php if ($selected): ?>
<div class="panel">
  <div class="panel-head"><h3><?= icon('eye', 18) ?> مراجعة الإعلان</h3><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/ads.php')) ?>" style="margin-inline-start:auto"><?= icon('x', 14) ?> إغلاق</a></div>
  <div class="panel-body">
    <div class="dash-2col">
      <div>
        <img src="<?= e(img_url($selected['image'])) ?>" alt="" style="width:100%;max-height:260px;object-fit:cover;border-radius:12px">
        <h2 style="font-size:20px;margin:14px 0 6px"><?= e($selected['title']) ?></h2>
        <div class="chip chip-sm" style="margin-inline-end:5px"><?= e($selected['section_name']) ?></div>
        <div class="chip chip-sm"><?= e($selected['city']) ?><?= $selected['district'] ? ' · ' . e($selected['district']) : '' ?></div>
        <p style="font-size:13px;line-height:1.9;margin-top:12px;color:var(--ink-2)"><?= nl2br(e($selected['description'])) ?></p>
        <div class="summary-row" style="max-width:300px"><span>السعر</span><strong><?= money($selected['price']) ?></strong></div>
        <div class="summary-row" style="max-width:300px"><span>الجوال</span><strong dir="ltr"><?= e($selected['phone']) ?></strong></div>
        <div class="summary-row" style="max-width:300px"><span>المعلن</span><strong><?= e($selected['user_name'] ?? '—') ?></strong></div>
      </div>
      <div>
        <div class="surface surface-pad">
          <h3 style="font-size:14px;margin-bottom:10px">إجراء المراجعة</h3>
          <div class="flex gap-1" style="flex-wrap:wrap">
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="btn btn-accent" type="submit"><?= icon('check', 15) ?> اعتماد ونشر</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="feature"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="btn btn-outline" type="submit"><?= icon('star', 15) ?> <?= $selected['is_featured'] ? 'إزالة التمييز' : 'تمييز' ?></button></form>
            <form method="post" data-confirm="حذف الإعلان نهائياً؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="btn btn-ghost" style="color:var(--rose)" type="submit"><?= icon('trash', 15) ?> حذف</button></form>
          </div>
          <div class="divider"></div>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="status" value="<?= e($status) ?>">
            <div class="form-group"><label class="form-label">سبب الرفض</label><textarea class="form-control" name="reason" rows="3" placeholder="مثال: الصورة غير واضحة أو الوصف مخالف"><?= e($selected['reject_reason'] ?? '') ?></textarea></div>
            <button class="btn btn-outline btn-block" style="color:var(--rose);border-color:#fecaca" type="submit"><?= icon('ban', 15) ?> رفض الإعلان</button>
          </form>
        </div>
        <div class="surface surface-pad mt-3">
          <div class="summary-row"><span>الحالة</span><?= order_badge($selected['status']) ?></div>
          <div class="summary-row"><span>المشاهدات</span><span><?= (int)$selected['views'] ?></span></div>
          <div class="summary-row"><span>تاريخ النشر</span><span><?= e(arabic_date($selected['created_at'])) ?></span></div>
          <div class="summary-row"><span>ينتهي</span><span><?= e(arabic_date($selected['expires_at'])) ?></span></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <h3><?= icon('megaphone', 18) ?> الإعلانات <span class="chip chip-sm"><?= $total ?></span></h3>
    <div class="flex items-center gap-1" style="margin-inline-start:auto"><?= dash_table_search('#adsTable') ?></div>
  </div>
  <div class="panel-body" style="padding-bottom:8px">
    <div class="chips-row">
      <a class="chip-link<?= !$status ? ' active' : '' ?>" href="?">الكل (<?= array_sum($countMap) ?>)</a>
      <a class="chip-link<?= $status === 'pending' ? ' active' : '' ?>" href="?status=pending">بانتظار المراجعة (<?= $countMap['pending'] ?? 0 ?>)</a>
      <a class="chip-link<?= $status === 'approved' ? ' active' : '' ?>" href="?status=approved">مقبولة (<?= $countMap['approved'] ?? 0 ?>)</a>
      <a class="chip-link<?= $status === 'rejected' ? ' active' : '' ?>" href="?status=rejected">مرفوضة (<?= $countMap['rejected'] ?? 0 ?>)</a>
    </div>
  </div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table class="table" id="adsTable">
        <thead><tr><th>الإعلان</th><th>القسم</th><th>المعلن</th><th>السعر</th><th>الحالة</th><th>التاريخ</th><th>إجراءات</th></tr></thead>
        <tbody>
          <?php foreach ($ads as $a): ?>
            <tr>
              <td><div class="cell-main"><img src="<?= e(img_url($a['image'])) ?>" alt=""><div><strong><?= e(excerpt($a['title'], 28)) ?></strong><span><?= e($a['city']) ?></span></div></div></td>
              <td><?= e($a['section_name']) ?></td>
              <td><?= e($a['user_name'] ?? '—') ?></td>
              <td><?= money($a['price']) ?></td>
              <td><?= order_badge($a['status']) ?></td>
              <td><?= e(time_ago($a['created_at'])) ?></td>
              <td><div class="table-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/ads.php?ad=' . $a['id'] . '&status=' . $status)) ?>"><?= icon('eye', 13) ?> مراجعة</a>
                <?php if ($a['status'] !== 'approved'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="btn btn-soft btn-sm" type="submit" title="اعتماد"><?= icon('check', 13) ?></button></form><?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (!$ads): ?><div class="table-empty">لا توجد إعلانات مطابقة.</div><?php endif; ?>
    </div>
    <?= dash_pagination($page, $pages, $status ? ['status' => $status] : []) ?>
  </div>
</div>

<?php dash_footer(); ?>
