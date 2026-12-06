<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_login(['seller', 'provider']);
$store = seller_store($user);
if (!$store) { flash('error', 'أنشئ متجرك أولاً.'); redirect('seller/index.php'); }

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $p = fetch_one('SELECT * FROM products WHERE id=? AND store_id=?', [$id, $store['id']]);
    if (!$p) flash('error', 'المنتج غير موجود.');
    elseif ($action === 'toggle') { q('UPDATE products SET is_active=1-is_active WHERE id=?', [$id]); flash('success', 'تم تغيير حالة المنتج.'); }
    elseif ($action === 'feature') { q('UPDATE products SET is_featured=1-is_featured WHERE id=?', [$id]); flash('success', 'تم تحديث تمييز المنتج.'); }
    elseif ($action === 'delete') { q('DELETE FROM products WHERE id=?', [$id]); flash('success', 'تم حذف المنتج.'); }
    redirect('seller/products.php');
}

$products = fetch_all('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.store_id=? ORDER BY p.id DESC LIMIT 200', [$store['id']]);
dash_header('منتجاتي', 'إدارة منتجات ' . $store['name'], 'seller', 'products.php');
?>
<div class="panel"><div class="panel-head"><h3><?= icon('package', 18) ?> المنتجات <span class="chip chip-sm" style="margin-inline-start:auto"><?= count($products) ?></span></h3><div class="flex items-center gap-1"><div style="margin-inline-start:auto"><?= dash_table_search('#myProducts') ?></div><a class="btn btn-accent btn-sm" href="<?= e(url('seller/product-edit.php')) ?>"><?= icon('plus', 14) ?> منتج جديد</a></div></div>
<div class="panel-body flush"><div class="table-wrap"><table class="table" id="myProducts"><thead><tr><th>المنتج</th><th>التصنيف</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>
<?php foreach ($products as $p): ?><tr>
<td><div class="cell-main"><img src="<?= e(img_url($p['image'])) ?>" alt=""><div><strong><?= e(excerpt($p['name'], 28)) ?></strong><span><?= e($p['unit']) ?></span></div></div></td>
<td><?= e($p['category_name'] ?? '—') ?></td><td><strong style="color:var(--teal-700)"><?= money($p['price']) ?></strong></td><td><?= (int)$p['stock'] ?></td>
<td><span class="badge badge-<?= $p['is_active'] ? 'success' : 'danger' ?>"><?= $p['is_active'] ? 'ظاهر' : 'مخفي' ?></span> <?php if ($p['is_featured']): ?><span class="badge badge-info">مميز</span><?php endif; ?></td>
<td><div class="table-actions"><a class="btn btn-outline btn-sm" href="<?= e(url('seller/product-edit.php?id=' . $p['id'])) ?>"><?= icon('edit', 13) ?></a><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-soft btn-sm" type="submit" title="إظهار/إخفاء"><?= icon('eye', 13) ?></button></form><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="feature"><button class="btn btn-soft btn-sm" type="submit" title="تمييز"><?= icon('star', 13) ?></button></form><form method="post" data-confirm="حذف المنتج؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-ghost btn-sm" style="color:var(--rose)" type="submit"><?= icon('trash', 13) ?></button></form></div></td>
</tr><?php endforeach; ?>
</tbody></table><?php if (!$products): ?><div class="table-empty">لم تضف منتجات بعد. <a href="<?= e(url('seller/product-edit.php')) ?>">أضف أول منتج</a></div><?php endif; ?></div></div></div>
<?php dash_footer(); ?>

