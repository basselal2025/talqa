<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

$editId = int_input('edit');
$edit = $editId ? fetch_one('SELECT * FROM categories WHERE id=?', [$editId]) : null;
if (is_post()) {
    check_csrf();
    $action = input('action', 'save');
    $id = int_input('id');
    if ($action === 'toggle') { q('UPDATE categories SET is_active=1-is_active WHERE id=?', [$id]); flash('success', 'تم تحديث حالة التصنيف.'); }
    elseif ($action === 'delete') { q('DELETE FROM categories WHERE id=?', [$id]); flash('success', 'تم حذف التصنيف.'); }
    else {
        $name = mb_substr((string)input('name', ''), 0, 100);
        $slug = preg_replace('/[^a-z0-9-]+/', '', strtolower((string)input('slug', '')));
        $sectionId = int_input('section_id');
        $icon = mb_substr((string)input('icon', 'tag'), 0, 50);
        $sort = int_input('sort_order', 0);
        $active = int_input('is_active', 1) ? 1 : 0;
        if (!$slug) $slug = 'cat-' . time();
        if (mb_strlen($name) < 2 || !fetch_col('SELECT id FROM sections WHERE id=?', [$sectionId])) { flash('error', 'اسم التصنيف والقسم مطلوبان.'); redirect('admin/categories.php'); }
        if (fetch_col('SELECT id FROM categories WHERE slug=? AND id<>?', [$slug, $id])) { flash('error', 'المعرف مستخدم بالفعل.'); redirect('admin/categories.php' . ($id ? '?edit=' . $id : '')); }
        if ($id) { q('UPDATE categories SET section_id=?,name=?,slug=?,icon=?,sort_order=?,is_active=? WHERE id=?', [$sectionId,$name,$slug,$icon,$sort,$active,$id]); flash('success', 'تم تحديث التصنيف.'); }
        else { q('INSERT INTO categories (section_id,name,slug,icon,sort_order,is_active) VALUES (?,?,?,?,?,?)', [$sectionId,$name,$slug,$icon,$sort,$active]); flash('success', 'تمت إضافة التصنيف.'); }
    }
    redirect('admin/categories.php');
}
$sectionId = int_input('section');
$sections = get_sections(false);
$where = $sectionId ? 'c.section_id=?' : '1=1';
$params = $sectionId ? [$sectionId] : [];
$categories = fetch_all("SELECT c.*, s.name AS section_name FROM categories c JOIN sections s ON s.id=c.section_id WHERE $where ORDER BY s.sort_order, c.sort_order, c.id", $params);
$icons = ['tag','cart','utensils','stethoscope','car','building','wrench','home','grid','package','gift','zap','bike','store','phone','smartphone','laptop','coffee','map','shield'];
dash_header('التصنيفات', 'تنظيم تصنيفات الأقسام', 'admin', 'categories.php');
?>

<div class="dash-2col">
  <div class="panel">
    <div class="panel-head"><h3><?= icon('layers', 18) ?> التصنيفات <span class="chip chip-sm" style="margin-inline-start:auto"><?= count($categories) ?></span></h3></div>
    <div class="panel-body" style="padding-bottom:8px"><div class="chips-row"><a class="chip-link<?= !$sectionId ? ' active' : '' ?>" href="?">كل الأقسام</a><?php foreach ($sections as $s): ?><a class="chip-link<?= $sectionId === (int)$s['id'] ? ' active' : '' ?>" href="?section=<?= (int)$s['id'] ?>"><?= e($s['name']) ?></a><?php endforeach; ?></div></div>
    <div class="panel-body flush"><div class="table-wrap"><table class="table"><thead><tr><th>التصنيف</th><th>القسم</th><th>المعرف</th><th>الترتيب</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
      <?php foreach ($categories as $c): ?><tr>
        <td><div class="cell-main"><span class="avatar" style="width:30px;height:30px;font-size:13px"><?= e(category_emoji($c['name'])) ?></span><strong><?= e($c['name']) ?></strong></div></td>
        <td><?= e($c['section_name']) ?></td><td dir="ltr" style="font-size:10.5px"><?= e($c['slug']) ?></td><td><?= (int)$c['sort_order'] ?></td>
        <td><span class="badge badge-<?= $c['is_active'] ? 'success' : 'danger' ?>"><?= $c['is_active'] ? 'ظاهر' : 'مخفي' ?></span></td>
        <td><div class="table-actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/categories.php?edit=' . $c['id'] . '&section=' . $sectionId)) ?>"><?= icon('edit', 13) ?></a><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-soft btn-sm" type="submit"><?= icon('eye', 13) ?></button></form><form method="post" data-confirm="حذف التصنيف؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('trash', 13) ?></button></form></div></td>
      </tr><?php endforeach; ?>
    </tbody></table><?php if (!$categories): ?><div class="table-empty">لا توجد تصنيفات.</div><?php endif; ?></div></div>
  </div>
  <aside><div class="panel"><div class="panel-head"><h3><?= icon($edit ? 'edit' : 'plus', 18) ?> <?= $edit ? 'تعديل تصنيف' : 'تصنيف جديد' ?></h3><?php if ($edit): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/categories.php')) ?>" style="margin-inline-start:auto">إلغاء</a><?php endif; ?></div><div class="panel-body">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-group"><label class="form-label">الاسم</label><input class="form-control" name="name" value="<?= e($edit['name'] ?? '') ?>" required></div>
      <div class="form-group"><label class="form-label">المعرف</label><input class="form-control" name="slug" dir="ltr" value="<?= e($edit['slug'] ?? '') ?>" placeholder="مثال: electronics" required></div>
      <div class="form-row"><div class="form-group"><label class="form-label">القسم</label><select class="form-control" name="section_id"><?php foreach ($sections as $s): ?><option value="<?= (int)$s['id'] ?>"<?= (int)($edit['section_id'] ?? $sectionId) === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label class="form-label">الأيقونة</label><select class="form-control" name="icon"><?php foreach ($icons as $ic): ?><option value="<?= e($ic) ?>"<?= ($edit['icon'] ?? 'tag') === $ic ? ' selected' : '' ?>><?= e($ic) ?></option><?php endforeach; ?></select></div></div>
      <div class="form-group"><label class="form-label">الترتيب</label><input class="form-control" type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>"></div>
      <label class="switch-row"><input type="checkbox" name="is_active" value="1"<?= ($edit['is_active'] ?? 1) ? ' checked' : '' ?>> التصنيف ظاهر</label>
      <button class="btn btn-accent btn-block mt-2" type="submit"><?= icon('check', 15) ?> حفظ</button>
    </form>
  </div></div></aside>
</div>
<?php dash_footer(); ?>
