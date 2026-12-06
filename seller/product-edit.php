<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_login(['seller', 'provider']);
$store = seller_store($user);
if (!$store) { flash('error', 'أنشئ متجرك أولاً.'); redirect('seller/index.php'); }

$id = int_input('id');
$product = $id ? fetch_one('SELECT * FROM products WHERE id=? AND store_id=?', [$id, $store['id']]) : null;
if ($id && !$product) { flash('error', 'المنتج غير موجود.'); redirect('seller/products.php'); }

$error = '';
$old = [
    'name' => $product['name'] ?? '', 'description' => $product['description'] ?? '', 'price' => $product['price'] ?? '',
    'old_price' => $product['old_price'] ?? '', 'unit' => $product['unit'] ?? 'قطعة', 'stock' => $product['stock'] ?? 10,
    'category_id' => $product['category_id'] ?? 0, 'is_active' => $product['is_active'] ?? 1, 'is_featured' => $product['is_featured'] ?? 0,
];
if (is_post()) {
    check_csrf();
    foreach ($old as $k => $v) $old[$k] = input($k, (string)$v);
    $old['price'] = float_input('price'); $old['old_price'] = float_input('old_price'); $old['stock'] = int_input('stock');
    $old['category_id'] = int_input('category_id'); $old['is_active'] = int_input('is_active', 1) ? 1 : 0; $old['is_featured'] = int_input('is_featured', 0) ? 1 : 0;
    $old['name'] = mb_substr((string)$old['name'], 0, 160);
    $old['description'] = mb_substr((string)$old['description'], 0, 5000);
    $old['unit'] = mb_substr((string)$old['unit'], 0, 30);
    if (mb_strlen($old['name']) < 3) $error = 'اسم المنتج قصير جداً.';
    elseif ($old['price'] <= 0) $error = 'أدخل سعراً صحيحاً.';
    if (!$error) {
        $image = upload_image($_FILES['image'] ?? [], 'products');
        $oldPrice = ($old['old_price'] > $old['price']) ? $old['old_price'] : null;
        if ($product) {
            q('UPDATE products SET category_id=?, name=?, description=?, price=?, old_price=?, unit=?, stock=?, is_active=?, is_featured=?, image=COALESCE(?,image) WHERE id=?', [
                $old['category_id'] ?: null, $old['name'], $old['description'], $old['price'], $oldPrice, $old['unit'], max(0,(int)$old['stock']), $old['is_active'], $old['is_featured'], $image, $product['id'],
            ]);
            flash('success', 'تم تحديث المنتج.');
        } else {
            q('INSERT INTO products (store_id, category_id, name, description, price, old_price, image, unit, stock, rating, reviews_count, is_active, is_featured, created_at) VALUES (?,?,?,?,?,?,?,?,?,4.5,0,?,?,NOW())', [
                $store['id'], $old['category_id'] ?: null, $old['name'], $old['description'], $old['price'], $oldPrice, $image, $old['unit'], max(0,(int)$old['stock']), $old['is_active'], $old['is_featured'],
            ]);
            flash('success', 'تمت إضافة المنتج.');
        }
        redirect('seller/products.php');
    }
}
$categories = fetch_all('SELECT id, name FROM categories WHERE section_id=? AND is_active=1 ORDER BY sort_order, name', [$store['section_id']]);
if (!$categories) $categories = fetch_all('SELECT id, name FROM categories WHERE is_active=1 ORDER BY name LIMIT 50');
dash_header($product ? 'تعديل منتج' : 'إضافة منتج', $store['name'], 'seller', 'products.php');
?>
<div class="panel" style="max-width:980px"><div class="panel-head"><h3><?= icon($product ? 'edit' : 'plus', 18) ?> <?= $product ? 'تعديل: ' . e($product['name']) : 'منتج / خدمة جديدة' ?></h3><a class="btn btn-ghost btn-sm" href="<?= e(url('seller/products.php')) ?>" style="margin-inline-start:auto">عودة</a></div>
<div class="panel-body">
<?php if ($error): ?><div class="alert alert-error"><?= icon('alert', 17) ?> <?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="form-row"><div class="form-group"><label class="form-label">اسم المنتج / الخدمة <span class="req">*</span></label><input class="form-control" name="name" value="<?= e($old['name']) ?>" required></div><div class="form-group"><label class="form-label">التصنيف</label><select class="form-control" name="category_id"><option value="">بدون تصنيف</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$old['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div></div>
  <div class="form-row-3"><div class="form-group"><label class="form-label">السعر (<?= e(money_currency()) ?>) <span class="req">*</span></label><input class="form-control" type="number" min="1" step="1" name="price" value="<?= e((string)$old['price']) ?>" required></div><div class="form-group"><label class="form-label">السعر قبل الخصم</label><input class="form-control" type="number" min="0" step="1" name="old_price" value="<?= e((string)$old['old_price']) ?>"></div><div class="form-group"><label class="form-label">المخزون</label><input class="form-control" type="number" min="0" name="stock" value="<?= e((string)$old['stock']) ?>"></div></div>
  <div class="form-group"><label class="form-label">الوحدة</label><input class="form-control" name="unit" value="<?= e($old['unit']) ?>" placeholder="قطعة / وجبة / جلسة / ساعة"></div>
  <div class="form-group"><label class="form-label">الوصف</label><textarea class="form-control" name="description" rows="4"><?= e($old['description']) ?></textarea></div>
  <div class="form-group"><label class="form-label">الصورة</label><input class="form-control" type="file" name="image" accept="image/*"><?php if (!empty($product['image'])): ?><div class="mt-1"><img src="<?= e(img_url($product['image'])) ?>" alt="" style="height:90px;border-radius:10px"></div><?php endif; ?></div>
  <div class="flex gap-2" style="flex-wrap:wrap;margin:10px 0"><label class="switch-row"><input type="checkbox" name="is_active" value="1"<?= $old['is_active'] ? ' checked' : '' ?>> ظاهر للزبائن</label><label class="switch-row"><input type="checkbox" name="is_featured" value="1"<?= $old['is_featured'] ? ' checked' : '' ?>> منتج مميز</label></div>
  <button class="btn btn-accent btn-lg" type="submit"><?= icon('check', 17) ?> حفظ المنتج</button>
</form>
</div></div>
<?php dash_footer(); ?>

