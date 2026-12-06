<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $store = fetch_one('SELECT * FROM stores WHERE id=?', [$id]);
    if (!$store) {
        flash('error', 'المتجر غير موجود.');
    } elseif ($action === 'toggle') {
        q('UPDATE stores SET is_active=1-is_active WHERE id=?', [$id]);
        flash('success', $store['is_active'] ? 'تم إيقاف المتجر وإخفاؤه من الموقع.' : 'تم تفعيل المتجر.');
    } elseif ($action === 'verify') {
        q('UPDATE stores SET is_verified=1-is_verified WHERE id=?', [$id]);
        flash('success', $store['is_verified'] ? 'تمت إزالة علامة التوثيق.' : 'تم توثيق المتجر.');
    } elseif ($action === 'plan') {
        $plan = input('plan', 'free');
        if (!in_array($plan, ['free', 'basic', 'pro'], true)) flash('error', 'الباقة غير صحيحة.');
        else { q('UPDATE stores SET plan=? WHERE id=?', [$plan, $id]); flash('success', 'تم تحديث باقة المتجر.'); }
    } elseif ($action === 'delete') {
        q('DELETE FROM subscriptions WHERE store_id=?', [$id]);
        q('DELETE FROM stores WHERE id=?', [$id]);
        flash('success', 'تم حذف المتجر ومنتجاته.');
    } elseif ($action === 'save') {
        $name = mb_substr((string)input('name', ''), 0, 140);
        $city = mb_substr((string)input('city', ''), 0, 80);
        $fee = max(0, float_input('delivery_fee'));
        if (mb_strlen($name) < 3) flash('error', 'اسم المتجر قصير جداً.');
        else {
            $logo = upload_image($_FILES['logo'] ?? [], 'stores');
            q('UPDATE stores SET name=?, city=?, district=?, phone=?, description=?, delivery_time=?, delivery_fee=?, logo=COALESCE(?,logo) WHERE id=?', [
                $name, $city, mb_substr((string)input('district', ''), 0, 80), mb_substr((string)input('phone', ''), 0, 30),
                mb_substr((string)input('description', ''), 0, 2000), mb_substr((string)input('delivery_time', ''), 0, 40),
                $fee, $logo, $id,
            ]);
            flash('success', 'تم حفظ بيانات المتجر.');
        }
    }
    redirect('admin/stores.php' . (input('back', '') ? '?' . input('back') : ''));
}

$section = int_input('section');
$where = '1=1';
$params = [];
if ($section) { $where .= ' AND s.section_id=?'; $params[] = $section; }
$page = max(1, int_input('page', 1));
$perPage = 20;
$total = (int)fetch_col("SELECT COUNT(*) FROM stores s WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$stores = fetch_all("SELECT s.*, sec.name AS section_name, u.name AS owner_name,
                    (SELECT COUNT(*) FROM products p WHERE p.store_id=s.id) AS products_count
                    FROM stores s JOIN sections sec ON sec.id=s.section_id
                    LEFT JOIN users u ON u.id=s.owner_id WHERE $where ORDER BY s.id DESC LIMIT $perPage OFFSET $offset", $params);
$sections = get_sections(false);
$editing = int_input('edit') ? fetch_one('SELECT * FROM stores WHERE id=?', [int_input('edit')]) : null;

dash_header('المتاجر', 'مراجعة وإدارة المتاجر والبائعين', 'admin', 'stores.php');
?>

<?php if ($editing): ?>
<div class="panel">
  <div class="panel-head"><h3><?= icon('edit', 18) ?> تعديل: <?= e($editing['name']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/stores.php')) ?>" style="margin-inline-start:auto"><?= icon('x', 14) ?> إلغاء</a></div>
  <div class="panel-body">
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><input type="hidden" name="action" value="save">
      <input type="hidden" name="back" value="<?= e(http_build_query(array_filter(['section' => $section, 'page' => $page]))) ?>">
      <div class="form-row">
        <div class="form-group"><label class="form-label">اسم المتجر</label><input class="form-control" name="name" value="<?= e($editing['name']) ?>" required></div>
        <div class="form-group"><label class="form-label">المدينة</label><select class="form-control" name="city"><?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= $editing['city'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-row-3">
        <div class="form-group"><label class="form-label">المنطقة</label><input class="form-control" name="district" value="<?= e($editing['district'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">الجوال</label><input class="form-control" name="phone" dir="ltr" value="<?= e($editing['phone'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">رسوم التوصيل</label><input class="form-control" type="number" name="delivery_fee" min="0" value="<?= (float)$editing['delivery_fee'] ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">وقت التوصيل</label><input class="form-control" name="delivery_time" value="<?= e($editing['delivery_time'] ?? '') ?>" placeholder="مثال: 30–45 دقيقة"></div>
      <div class="form-group"><label class="form-label">الوصف</label><textarea class="form-control" name="description" rows="3"><?= e($editing['description'] ?? '') ?></textarea></div>
      <div class="form-group"><label class="form-label">الشعار (اختياري)</label><input class="form-control" type="file" name="logo" accept="image/*"></div>
      <button class="btn btn-primary" type="submit">حفظ التغييرات</button>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <h3><?= icon('store', 18) ?> المتاجر <span class="chip chip-sm"><?= $total ?></span></h3>
    <div class="flex items-center gap-1" style="margin-inline-start:auto">
      <select class="form-control" style="min-width:170px;padding:6px 10px;font-size:11px" onchange="if(this.value)location='?section='+this.value;else location='?';">
        <option value="">كل الأقسام</option>
        <?php foreach ($sections as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $section === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
      </select>
      <?= dash_table_search('#storesTable') ?>
    </div>
  </div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table class="table" id="storesTable">
        <thead><tr><th>المتجر</th><th>القسم</th><th>المالك</th><th>المنتجات</th><th>الباقة</th><th>الحالة</th><th>إجراءات</th></tr></thead>
        <tbody>
          <?php foreach ($stores as $s): ?>
            <tr>
              <td><div class="cell-main"><img src="<?= e(img_url($s['logo'])) ?>" alt=""><div><strong><?= e(excerpt($s['name'], 26)) ?></strong><span><?= e($s['city']) ?> · <?= (int)$s['products_count'] ?> منتج</span></div></div></td>
              <td><?= e($s['section_name']) ?></td>
              <td><?= e($s['owner_name'] ?? '—') ?></td>
              <td><?= (int)$s['products_count'] ?></td>
              <td><span class="badge badge-<?= $s['plan'] === 'pro' ? 'brand' : ($s['plan'] === 'basic' ? 'info' : 'muted') ?>"><?= e(strtoupper($s['plan'])) ?></span></td>
              <td><span class="badge badge-<?= $s['is_active'] ? 'success' : 'danger' ?>"><?= $s['is_active'] ? 'نشط' : 'موقوف' ?></span> <?php if ($s['is_verified']): ?><span class="badge badge-info">موثّق</span><?php endif; ?></td>
              <td><div class="table-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/stores.php?edit=' . $s['id'] . '&section=' . $section . '&page=' . $page)) ?>"><?= icon('edit', 13) ?></a>
                <a class="btn btn-soft btn-sm" href="<?= e(store_url($s['id'])) ?>" target="_blank" rel="noopener"><?= icon('eye', 13) ?></a>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="section" value="<?= (int)$section ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><button class="btn btn-ghost btn-sm" type="submit" title="<?= $s['is_active'] ? 'إيقاف' : 'تفعيل' ?>"><?= icon($s['is_active'] ? 'ban' : 'check-circle', 13) ?></button></form>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="verify"><input type="hidden" name="section" value="<?= (int)$section ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><button class="btn btn-ghost btn-sm" type="submit" title="توثيق"><?= icon('shield', 13) ?></button></form>
                <form method="post" data-confirm="حذف المتجر وكل منتجاته؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="section" value="<?= (int)$section ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit" title="حذف"><?= icon('trash', 13) ?></button></form>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (!$stores): ?><div class="table-empty">لا توجد متاجر مطابقة.</div><?php endif; ?>
    </div>
    <?= dash_pagination($page, $pages, $section ? ['section' => $section] : []) ?>
  </div>
</div>

<?php dash_footer(); ?>
