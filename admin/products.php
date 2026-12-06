<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $product = fetch_one('SELECT * FROM products WHERE id=?', [$id]);
    if (!$product) {
        flash('error', 'المنتج غير موجود.');
    } elseif ($action === 'toggle') {
        q('UPDATE products SET is_active=1-is_active WHERE id=?', [$id]);
        flash('success', $product['is_active'] ? 'تم إخفاء المنتج.' : 'تم إظهار المنتج.');
    } elseif ($action === 'feature') {
        q('UPDATE products SET is_featured=1-is_featured WHERE id=?', [$id]);
        flash('success', $product['is_featured'] ? 'تمت إزالة المنتج من المميزة.' : 'تم تمييز المنتج.');
    } elseif ($action === 'delete') {
        q('DELETE FROM products WHERE id=?', [$id]);
        flash('success', 'تم حذف المنتج.');
    } elseif ($action === 'save') {
        $name = mb_substr((string)input('name', ''), 0, 160);
        $price = max(0, float_input('price'));
        if (mb_strlen($name) < 3) flash('error', 'اسم المنتج قصير جداً.');
        else {
            $image = upload_image($_FILES['image'] ?? [], 'products');
            q('UPDATE products SET name=?, description=?, price=?, old_price=?, stock=?, unit=?, category_id=?, image=COALESCE(?,image) WHERE id=?', [
                $name, mb_substr((string)input('description', ''), 0, 4000), $price,
                (float_input('old_price') > $price ? float_input('old_price') : null),
                max(0, int_input('stock')), mb_substr((string)input('unit', 'قطعة'), 0, 30),
                int_input('category_id') ?: null, $image, $id,
            ]);
            flash('success', 'تم حفظ بيانات المنتج.');
        }
    }
    redirect('admin/products.php' . (input('back', '') ? '?' . input('back') : ''));
}

$storeId = int_input('store');
$where = '1=1';
$params = [];
if ($storeId) { $where .= ' AND p.store_id=?'; $params[] = $storeId; }
$page = max(1, int_input('page', 1));
$perPage = 20;
$total = (int)fetch_col("SELECT COUNT(*) FROM products p WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$products = fetch_all("SELECT p.*, s.name AS store_name, c.name AS category_name FROM products p JOIN stores s ON s.id=p.store_id LEFT JOIN categories c ON c.id=p.category_id WHERE $where ORDER BY p.id DESC LIMIT $perPage OFFSET $offset", $params);
$stores = fetch_all('SELECT id, name FROM stores ORDER BY name');
$categories = fetch_all('SELECT id, name, section_id FROM categories ORDER BY name');
$editing = int_input('edit') ? fetch_one('SELECT * FROM products WHERE id=?', [int_input('edit')]) : null;

dash_header('المنتجات', 'إدارة المنتجات المعروضة في المتاجر', 'admin', 'products.php');
?>

<?php if ($editing): ?>
<div class="panel">
  <div class="panel-head"><h3><?= icon('edit', 18) ?> تعديل: <?= e($editing['name']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/products.php')) ?>" style="margin-inline-start:auto"><?= icon('x', 14) ?> إلغاء</a></div>
  <div class="panel-body">
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><input type="hidden" name="action" value="save">
      <input type="hidden" name="back" value="<?= e(http_build_query(array_filter(['store' => $storeId, 'page' => $page]))) ?>">
      <div class="form-row">
        <div class="form-group"><label class="form-label">الاسم</label><input class="form-control" name="name" value="<?= e($editing['name']) ?>" required></div>
        <div class="form-group"><label class="form-label">التصنيف</label><select class="form-control" name="category_id"><option value="">بدون</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$editing['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-row-3">
        <div class="form-group"><label class="form-label">السعر</label><input class="form-control" type="number" name="price" min="0" step="1" value="<?= (float)$editing['price'] ?>" required></div>
        <div class="form-group"><label class="form-label">السعر قبل الخصم</label><input class="form-control" type="number" name="old_price" min="0" step="1" value="<?= (float)$editing['old_price'] ?>"></div>
        <div class="form-group"><label class="form-label">المخزون</label><input class="form-control" type="number" name="stock" min="0" value="<?= (int)$editing['stock'] ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">الوحدة</label><input class="form-control" name="unit" value="<?= e($editing['unit']) ?>"></div>
      <div class="form-group"><label class="form-label">الوصف</label><textarea class="form-control" name="description" rows="3"><?= e($editing['description'] ?? '') ?></textarea></div>
      <div class="form-group"><label class="form-label">الصورة (اختياري)</label><input class="form-control" type="file" name="image" accept="image/*"></div>
      <button class="btn btn-primary" type="submit">حفظ التغييرات</button>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <h3><?= icon('package', 18) ?> المنتجات <span class="chip chip-sm"><?= $total ?></span></h3>
    <div class="flex items-center gap-1" style="margin-inline-start:auto">
      <select class="form-control" style="min-width:170px;padding:6px 10px;font-size:11px" onchange="if(this.value)location='?store='+this.value;else location='?';">
        <option value="">كل المتاجر</option>
        <?php foreach ($stores as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $storeId === (int)$s['id'] ? ' selected' : '' ?>><?= e(excerpt($s['name'], 26)) ?></option><?php endforeach; ?>
      </select>
      <?= dash_table_search('#productsTable') ?>
    </div>
  </div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table class="table" id="productsTable">
        <thead><tr><th>المنتج</th><th>المتجر</th><th>التصنيف</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th>إجراءات</th></tr></thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><div class="cell-main"><img src="<?= e(img_url($p['image'])) ?>" alt=""><div><strong><?= e(excerpt($p['name'], 26)) ?></strong><span><?= e($p['unit']) ?></span></div></div></td>
              <td><?= e(excerpt($p['store_name'], 22)) ?></td>
              <td><?= e($p['category_name'] ?? '—') ?></td>
              <td><strong style="color:var(--teal-700)"><?= money($p['price']) ?></strong></td>
              <td><?= (int)$p['stock'] ?></td>
              <td><span class="badge badge-<?= $p['is_active'] ? 'success' : 'danger' ?>"><?= $p['is_active'] ? 'ظاهر' : 'مخفي' ?></span> <?php if ($p['is_featured']): ?><span class="badge badge-info">مميز</span><?php endif; ?></td>
              <td><div class="table-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/products.php?edit=' . $p['id'] . '&store=' . $storeId . '&page=' . $page)) ?>"><?= icon('edit', 13) ?></a>
                <a class="btn btn-soft btn-sm" href="<?= e(product_url($p['id'])) ?>" target="_blank" rel="noopener"><?= icon('eye', 13) ?></a>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="store" value="<?= (int)$storeId ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><button class="btn btn-ghost btn-sm" type="submit" title="إظهار/إخفاء"><?= icon('eye', 13) ?></button></form>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="feature"><input type="hidden" name="store" value="<?= (int)$storeId ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><button class="btn btn-ghost btn-sm" type="submit" title="تمييز"><?= icon('star', 13) ?></button></form>
                <form method="post" data-confirm="حذف المنتج نهائياً؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="store" value="<?= (int)$storeId ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit" title="حذف"><?= icon('trash', 13) ?></button></form>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (!$products): ?><div class="table-empty">لا توجد منتجات مطابقة.</div><?php endif; ?>
    </div>
    <?= dash_pagination($page, $pages, $storeId ? ['store' => $storeId] : []) ?>
  </div>
</div>

<?php dash_footer(); ?>
