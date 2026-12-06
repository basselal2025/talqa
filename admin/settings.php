<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);
if (is_post()) {
    check_csrf();
    $keys = ['site_name','tagline','currency','commission','delivery_base','delivery_per_km','delivery_min_fee','support_phone','support_whatsapp','support_name','wallet_owner_phone','announcement','footer_about','default_city'];
    foreach ($keys as $k) {
        $v = mb_substr((string)input($k, ''), 0, $k === 'footer_about' || $k === 'announcement' ? 500 : 120);
        set_setting($k, $v);
    }
    foreach (['cod_enabled','wallet_enabled','epay_enabled','maintenance'] as $k) {
        set_setting($k, input($k, '0') === '1' ? '1' : '0');
    }
    flash('success', 'تم حفظ الإعدادات.');
    redirect('admin/settings.php');
}
dash_header('الإعدادات', 'ضبط المنصة والعمولة وطرق الدفع', 'admin', 'settings.php');
$s = settings_all();
$val = fn($k, $d='') => e($s[$k] ?? $d);
$chk = fn($k) => (($s[$k] ?? '0') === '1') ? ' checked' : '';
?>
<form method="post"><?= csrf_field() ?>
<div class="dash-2col">
  <div>
    <div class="panel"><div class="panel-head"><h3><?= icon('settings', 18) ?> الإعدادات العامة</h3></div><div class="panel-body">
      <div class="form-row"><div class="form-group"><label class="form-label">اسم المنصة</label><input class="form-control" name="site_name" value="<?= $val('site_name','طلقة') ?>"></div><div class="form-group"><label class="form-label">الشعار</label><input class="form-control" name="tagline" value="<?= $val('tagline','كل احتياجاتك في مكان واحد') ?>"></div></div>
      <div class="form-row"><div class="form-group"><label class="form-label">العملة</label><input class="form-control" name="currency" value="<?= $val('currency','ر.ي') ?>"></div><div class="form-group"><label class="form-label">المدينة الافتراضية</label><select class="form-control" name="default_city"><?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= ($s['default_city'] ?? 'صنعاء') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div></div>
      <div class="form-group"><label class="form-label">شريط الإعلان العلوي</label><input class="form-control" name="announcement" value="<?= $val('announcement') ?>" placeholder="يظهر أعلى الموقع"></div>
      <div class="form-group"><label class="form-label">وصف التذييل</label><textarea class="form-control" name="footer_about" rows="3"><?= e($s['footer_about'] ?? '') ?></textarea></div>
    </div></div>
    <div class="panel"><div class="panel-head"><h3><?= icon('phone', 18) ?> التواصل والمحافظ</h3></div><div class="panel-body">
      <div class="form-row"><div class="form-group"><label class="form-label">هاتف الدعم الموحّد</label><input class="form-control" name="support_phone" dir="ltr" value="<?= $val('support_phone','+967775432189') ?>"></div><div class="form-group"><label class="form-label">واتساب الدعم</label><input class="form-control" name="support_whatsapp" dir="ltr" value="<?= $val('support_whatsapp','967775432189') ?>"></div></div>
      <div class="form-row"><div class="form-group"><label class="form-label">اسم المسؤول / الإدارة</label><input class="form-control" name="support_name" value="<?= $val('support_name','إدارة طلقة') ?>"></div><div class="form-group"><label class="form-label">رقم محفظة المنصة</label><input class="form-control" name="wallet_owner_phone" dir="ltr" value="<?= $val('wallet_owner_phone','+967775432189') ?>"></div></div>
    </div></div>
  </div>
  <aside>
    <div class="panel"><div class="panel-head"><h3><?= icon('percent', 18) ?> العمولة والتوصيل</h3></div><div class="panel-body">
      <div class="form-group"><label class="form-label">عمولة المنصة (%)</label><input class="form-control" type="number" min="0" max="100" step="0.1" name="commission" value="<?= $val('commission','5') ?>"></div>
      <div class="form-row"><div class="form-group"><label class="form-label">رسوم التوصيل الأساسية (<?= e($s['currency'] ?? 'ر.ي') ?>)</label><input class="form-control" type="number" min="0" step="1" name="delivery_base" value="<?= $val('delivery_base','0') ?>"></div><div class="form-group"><label class="form-label">سعر الكيلومتر (<?= e($s['currency'] ?? 'ر.ي') ?>)</label><input class="form-control" type="number" min="0" step="1" name="delivery_per_km" value="<?= $val('delivery_per_km','100') ?>"></div></div>
      <div class="form-group"><label class="form-label">الحد الأدنى لأجرة التوصيل (<?= e($s['currency'] ?? 'ر.ي') ?>)</label><input class="form-control" type="number" min="0" step="1" name="delivery_min_fee" value="<?= $val('delivery_min_fee','100') ?>"></div>
      <div class="summary-note"><?= icon('map', 14) ?> تُحسب الأجرة تلقائياً من المسافة على الخريطة: الأساسية + (المسافة × سعر الكيلومتر).</div>
    </div></div>
    <div class="panel"><div class="panel-head"><h3><?= icon('credit-card', 18) ?> طرق الدفع والحالة</h3></div><div class="panel-body" style="display:grid;gap:10px">
      <label class="switch-row"><input type="checkbox" name="cod_enabled" value="1"<?= $chk('cod_enabled') ?>> تفعيل الدفع عند الاستلام</label>
      <label class="switch-row"><input type="checkbox" name="wallet_enabled" value="1"<?= $chk('wallet_enabled') ?>> تفعيل المحفظة</label>
      <label class="switch-row"><input type="checkbox" name="epay_enabled" value="1"<?= $chk('epay_enabled') ?>> تفعيل الدفع الإلكتروني (الجاهزية)</label>
      <label class="switch-row"><input type="checkbox" name="maintenance" value="1"<?= $chk('maintenance') ?>> وضع الصيانة (إعلامي)</label>
      <div class="summary-note" style="margin-top:4px"><?= icon('shield', 14) ?> لا يتم حفظ بيانات البطاقات في طلقة. الربط مع مزود دفع مرخص يتم عبر مفاتيح خارجية.</div>
    </div></div>
    <button class="btn btn-accent btn-lg btn-block" type="submit"><?= icon('check', 18) ?> حفظ الإعدادات</button>
  </aside>
</div>
</form>
<?php dash_footer(); ?>
