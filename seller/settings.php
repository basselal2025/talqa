<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_login(['seller', 'provider']);
$store = seller_store($user);
if (!$store) { flash('error', 'أنشئ متجرك أولاً.'); redirect('seller/index.php'); }
$error = '';
if (is_post()) {
    check_csrf();
    $name = mb_substr((string)input('name', ''), 0, 140);
    if (mb_strlen($name) < 3) $error = 'اسم المتجر قصير جداً.';
    else {
        $logo = upload_image($_FILES['logo'] ?? [], 'stores');
        $cover = upload_image($_FILES['cover'] ?? [], 'stores');
        q('UPDATE stores SET name=?, description=?, city=?, district=?, address=?, phone=?, whatsapp=?, opens_at=?, closes_at=?, delivery_time=?, delivery_fee=?, logo=COALESCE(?,logo), cover=COALESCE(?,cover) WHERE id=?', [
            $name, mb_substr((string)input('description', ''), 0, 3000), (string)input('city', $store['city']), mb_substr((string)input('district', ''), 0, 80), mb_substr((string)input('address', ''), 0, 255),
            mb_substr((string)input('phone', ''), 0, 30), mb_substr((string)input('whatsapp', ''), 0, 30), input('opens_at') ?: null, input('closes_at') ?: null, mb_substr((string)input('delivery_time', ''), 0, 40), max(0, float_input('delivery_fee')), $logo, $cover, $store['id'],
        ]);
        flash('success', 'تم حفظ إعدادات المتجر.');
        redirect('seller/settings.php');
    }
}
$store = fetch_one('SELECT * FROM stores WHERE id=?', [$store['id']]);
dash_header('إعدادات المتجر', 'عدّل بيانات متجرك كما تظهر للزبائن', 'seller', 'settings.php');
?>
<div class="panel" style="max-width:980px"><div class="panel-head"><h3><?= icon('settings', 18) ?> بيانات المتجر</h3><a class="btn btn-soft btn-sm" href="<?= e(store_url($store['id'])) ?>" target="_blank" rel="noopener" style="margin-inline-start:auto"><?= icon('eye', 14) ?> معاينة</a></div><div class="panel-body">
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="form-row"><div class="form-group"><label class="form-label">اسم المتجر</label><input class="form-control" name="name" value="<?= e($store['name']) ?>" required></div><div class="form-group"><label class="form-label">المدينة</label><select class="form-control" name="city"><?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= $store['city'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div></div>
  <div class="form-row"><div class="form-group"><label class="form-label">المنطقة</label><input class="form-control" name="district" value="<?= e($store['district'] ?? '') ?>"></div><div class="form-group"><label class="form-label">العنوان</label><input class="form-control" name="address" value="<?= e($store['address'] ?? '') ?>"></div></div>
  <div class="form-row"><div class="form-group"><label class="form-label">رقم الجوال</label><input class="form-control" name="phone" dir="ltr" value="<?= e($store['phone'] ?? '') ?>"></div><div class="form-group"><label class="form-label">واتساب</label><input class="form-control" name="whatsapp" dir="ltr" value="<?= e($store['whatsapp'] ?? '') ?>"></div></div>
  <div class="form-row-3"><div class="form-group"><label class="form-label">يفتح الساعة</label><input class="form-control" type="time" name="opens_at" value="<?= e(substr((string)$store['opens_at'],0,5)) ?>"></div><div class="form-group"><label class="form-label">يغلق الساعة</label><input class="form-control" type="time" name="closes_at" value="<?= e(substr((string)$store['closes_at'],0,5)) ?>"></div><div class="form-group"><label class="form-label">رسوم التوصيل</label><input class="form-control" type="number" min="0" name="delivery_fee" value="<?= (float)$store['delivery_fee'] ?>"></div></div>
  <div class="form-group"><label class="form-label">وقت التوصيل المتوقع</label><input class="form-control" name="delivery_time" value="<?= e($store['delivery_time'] ?? '') ?>" placeholder="مثال: 30–45 دقيقة"></div>
  <div class="form-group"><label class="form-label">وصف المتجر</label><textarea class="form-control" name="description" rows="4"><?= e($store['description'] ?? '') ?></textarea></div>
  <div class="form-row"><div class="form-group"><label class="form-label">الشعار</label><input class="form-control" type="file" name="logo" accept="image/*"><?php if ($store['logo']): ?><img src="<?= e(img_url($store['logo'])) ?>" alt="" style="height:70px;border-radius:10px;margin-top:8px"><?php endif; ?></div><div class="form-group"><label class="form-label">صورة الغلاف</label><input class="form-control" type="file" name="cover" accept="image/*"><?php if ($store['cover']): ?><img src="<?= e(img_url($store['cover'])) ?>" alt="" style="height:70px;border-radius:10px;margin-top:8px"><?php endif; ?></div></div>
  <button class="btn btn-accent btn-lg" type="submit"><?= icon('check', 17) ?> حفظ إعدادات المتجر</button>
</form>
</div></div>
<?php dash_footer(); ?>

