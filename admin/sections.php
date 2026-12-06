<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

$editId = int_input('edit');
$edit = $editId ? fetch_one('SELECT * FROM sections WHERE id=?', [$editId]) : null;
if (is_post()) {
    check_csrf();
    $action = input('action', 'save');
    $id = int_input('id');
    if ($action === 'toggle') {
        q('UPDATE sections SET is_active=1-is_active WHERE id=?', [$id]);
        flash('success', 'تم تحديث حالة القسم.');
    } elseif ($action === 'delete') {
        $s = fetch_one('SELECT * FROM sections WHERE id=?', [$id]);
        if (!$s) { flash('error', 'القسم غير موجود.'); }
        elseif (fetch_col('SELECT COUNT(*) FROM stores WHERE section_id=?', [$id]) > 0 || fetch_col('SELECT COUNT(*) FROM ads WHERE section_id=?', [$id]) > 0) {
            flash('error', 'لا يمكن حذف قسم مرتبط بمتاجر أو إعلانات. عطّله بدلاً من ذلك.');
        } else { q('DELETE FROM sections WHERE id=?', [$id]); flash('success', 'تم حذف القسم.'); }
    } else {
        $name = mb_substr((string)input('name', ''), 0, 100);
        $slug = preg_replace('/[^a-z0-9-]+/', '', strtolower((string)input('slug', '')));
        $icon = mb_substr((string)input('icon', 'grid'), 0, 50);
        $color = mb_substr((string)input('color', '#0f766e'), 0, 20);
        $type = (string)input('type', 'products');
        $desc = mb_substr((string)input('description', ''), 0, 255);
        $sort = int_input('sort_order', 0);
        $active = int_input('is_active', 1) ? 1 : 0;
        if (!$slug) $slug = 'sec-' . time();
        if (mb_strlen($name) < 2) { flash('error', 'اسم القسم مطلوب.'); redirect('admin/sections.php'); }
        if (!in_array($type, ['products','ads','stores','services','delivery','wallet'], true)) $type = 'products';
        $exists = fetch_col('SELECT id FROM sections WHERE slug=? AND id<>?', [$slug, $id]);
        if ($exists) { flash('error', 'المعرف (slug) مستخدم بالفعل.'); redirect('admin/sections.php' . ($id ? '?edit='.$id : '')); }
        if ($id) {
            q('UPDATE sections SET slug=?, name=?, icon=?, color=?, description=?, type=?, sort_order=?, is_active=? WHERE id=?', [$slug,$name,$icon,$color,$desc,$type,$sort,$active,$id]);
            flash('success', 'تم تحديث القسم.');
        } else {
            q('INSERT INTO sections (slug,name,icon,color,description,type,sort_order,is_active,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())', [$slug,$name,$icon,$color,$desc,$type,$sort,$active]);
            flash('success', 'تمت إضافة القسم.');
        }
    }
    redirect('admin/sections.php');
}
$sections = fetch_all('SELECT s.*, (SELECT COUNT(*) FROM stores st WHERE st.section_id=s.id) AS stores_count, (SELECT COUNT(*) FROM ads a WHERE a.section_id=s.id) AS ads_count FROM sections s ORDER BY s.sort_order, s.id');
$icons = ['cart','utensils','stethoscope','car','building','wrench','megaphone','truck','wallet','home','grid','package','gift','zap','bike','store','phone','smartphone','laptop','coffee'];
$types = ['products'=>'منتجات','ads'=>'إعلانات','stores'=>'متاجر/خدمات','services'=>'خدمات','delivery'=>'توصيل','wallet'=>'محافظ'];
dash_header('الأقسام', 'تفعيل أو تعطيل أو إضافة أقسام المنصة دون تحديث التطبيق', 'admin', 'sections.php');
?>
<div class="dash-2col">
  <div class="panel">
    <div class="panel-head"><h3><?= icon('grid', 18) ?> أقسام المنصة</h3><span class="chip chip-sm" style="margin-inline-start:auto"><?= count($sections) ?> قسم</span></div>
    <div class="panel-body flush">
      <div class="table-wrap"><table class="table"><thead><tr><th>القسم</th><th>المعرف</th><th>النوع</th><th>محتوى</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
        <?php foreach ($sections as $s): ?>
          <tr>
            <td><div class="cell-main"><span class="tile-icon" style="width:34px;height:34px;border-radius:10px;background:<?= e($s['color']) ?>22;color:<?= e($s['color']) ?>"><?= section_icon($s['icon'], 18) ?></span><div><strong><?= e($s['name']) ?></strong><span><?= e(excerpt($s['description'] ?? '', 30)) ?></span></div></div></td>
            <td dir="ltr"><?= e($s['slug']) ?></td>
            <td><?= e($types[$s['type']] ?? $s['type']) ?></td>
            <td><?= (int)$s['stores_count'] ?> متجر · <?= (int)$s['ads_count'] ?> إعلان</td>
            <td><span class="badge badge-<?= $s['is_active'] ? 'success' : 'danger' ?>"><?= $s['is_active'] ? 'مفعّل' : 'معطّل' ?></span></td>
            <td><div class="table-actions">
              <a class="btn btn-outline btn-sm" href="<?= e(url('admin/sections.php?edit=' . $s['id'])) ?>"><?= icon('edit', 13) ?></a>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-soft btn-sm" type="submit"><?= icon($s['is_active'] ? 'ban' : 'check-circle', 13) ?> <?= $s['is_active'] ? 'تعطيل' : 'تفعيل' ?></button></form>
              <form method="post" data-confirm="حذف القسم نهائياً؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('trash', 13) ?></button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>

  <aside>
    <div class="panel">
      <div class="panel-head"><h3><?= icon($edit ? 'edit' : 'plus', 18) ?> <?= $edit ? 'تعديل قسم' : 'إضافة قسم جديد' ?></h3><?php if ($edit): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/sections.php')) ?>" style="margin-inline-start:auto">إلغاء</a><?php endif; ?></div>
      <div class="panel-body">
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
          <div class="form-group"><label class="form-label">اسم القسم <span class="req">*</span></label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
          <div class="form-group"><label class="form-label">المعرف (slug) <span class="req">*</span></label><input class="form-control" name="slug" dir="ltr" value="<?= e($edit['slug'] ?? '') ?>" placeholder="مثال: electronics" required></div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">الأيقونة</label><select class="form-control" name="icon"><?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>"<?= ($edit['icon'] ?? 'grid') === $ic ? ' selected' : '' ?>><?= e($ic) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="form-label">اللون</label><input class="form-control" type="color" name="color" value="<?= e($edit['color'] ?? '#0f766e') ?>" style="height:44px;padding:4px"></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">النوع</label><select class="form-control" name="type"><?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>"<?= ($edit['type'] ?? 'products') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="form-label">الترتيب</label><input class="form-control" type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>"></div>
          </div>
          <div class="form-group"><label class="form-label">الوصف</label><textarea class="form-control" name="description" rows="2"><?= e($edit['description'] ?? '') ?></textarea></div>
          <label class="switch-row"><input type="checkbox" name="is_active" value="1"<?= ($edit['is_active'] ?? 1) ? ' checked' : '' ?>> القسم مفعّل ومظاهر في التطبيق</label>
          <button class="btn btn-accent btn-block mt-2" type="submit"><?= icon('check', 15) ?> <?= $edit ? 'حفظ التغييرات' : 'إضافة القسم' ?></button>
        </form>
      </div>
    </div>
    <div class="summary-note"><?= icon('info', 14) ?> تعطيل القسم يخفيه من الصفحة الرئيسية والبحث فوراً بدون تحديث التطبيق.</div>
  </aside>
</div>
<?php dash_footer(); ?>
