<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();
$pageTitle = 'انشر إعلانك — طلقة';
$sections = fetch_all("SELECT * FROM sections WHERE is_active=1 AND type='ads' ORDER BY sort_order");
$old = ['section' => '', 'category' => 0, 'title' => '', 'price' => '', 'city' => $user['city'] ?? 'صنعاء', 'district' => '', 'phone' => $user['phone'], 'description' => ''];
$error = '';

if (is_post()) {
    check_csrf();
    $old['section'] = int_input('section');
    $old['category'] = int_input('category');
    $old['title'] = mb_substr((string)input('title', ''), 0, 180);
    $old['price'] = (string)input('price', '');
    $old['city'] = (string)input('city', '');
    $old['district'] = mb_substr((string)input('district', ''), 0, 80);
    $old['phone'] = (string)input('phone', '');
    $old['description'] = mb_substr((string)input('description', ''), 0, 5000);
    $section = fetch_one('SELECT * FROM sections WHERE id=? AND is_active=1 AND type=?', [$old['section'], 'ads']);
    if (!$section) $error = 'اختر قسماً صحيحاً للإعلان.';
    elseif (mb_strlen($old['title']) < 5) $error = 'عنوان الإعلان قصير جداً.';
    elseif (mb_strlen($old['description']) < 15) $error = 'اكتب وصفاً أوضح للإعلان (15 حرفاً على الأقل).';
    elseif (!preg_match('/^7\d{8}$/', preg_replace('/\s+/', '', $old['phone']))) $error = 'رقم الجوال غير صحيح.';

    if (!$error) {
        $image = upload_image($_FILES['image'] ?? [], 'ads');
        q("INSERT INTO ads (user_id, section_id, category_id, title, description, price, city, district, phone, whatsapp, image, status, created_at, expires_at)
          VALUES (?,?,?,?,?,?,?,?,?,?,'pending',NOW(),DATE_ADD(NOW(), INTERVAL 60 DAY))", [
            $user['id'], $old['section'], $old['category'] ?: null, $old['title'], $old['description'],
            max(0, (float)str_replace(',', '', $old['price'])), $old['city'], $old['district'], $old['phone'], $old['phone'], $image,
        ]);
        flash('success', 'تم إرسال إعلانك للمراجعة. سيظهر بعد اعتماد الإدارة.');
        redirect('advertise.php');
    }
}

$myAds = fetch_all('SELECT a.*, s.name AS section_name FROM ads a JOIN sections s ON s.id=a.section_id WHERE a.user_id=? ORDER BY a.created_at DESC LIMIT 20', [$user['id']]);
$cats = fetch_all('SELECT * FROM categories WHERE section_id=? AND is_active=1 ORDER BY sort_order', [$old['section']]);

include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">انشر إعلانك</span></nav>
    <h1><?= icon('megaphone', 26) ?> انشر إعلانك</h1>
    <p>مجاني وسريع — إعلانك يظهر بعد مراجعة الإدارة.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if ($error): ?><div class="alert alert-error"><?= icon('alert', 18) ?> <?= e($error) ?></div><?php endif; ?>
  <div class="cart-layout">
    <form method="post" enctype="multipart/form-data" class="surface surface-pad">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group"><label class="form-label">القسم <span class="req">*</span></label><select class="form-control" name="section" id="adSection" required onchange="this.form.submit()">
          <option value="">اختر القسم</option>
          <?php foreach ($sections as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $old['section'] === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
        </select><div class="form-hint">سيتم تحديث التصنيفات عند تغيير القسم</div></div>
        <div class="form-group"><label class="form-label">التصنيف</label><select class="form-control" name="category">
          <option value="">بدون تصنيف</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $old['category'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      </div>
      <div class="form-group"><label class="form-label">عنوان الإعلان <span class="req">*</span></label><input class="form-control" name="title" value="<?= e($old['title']) ?>" placeholder="مثال: تويوتا هيلوكس 2019 بحالة ممتازة" required></div>
      <div class="form-row-3">
        <div class="form-group"><label class="form-label">السعر (ر.ي)</label><input class="form-control" name="price" value="<?= e($old['price']) ?>" placeholder="0 للتفاوض"></div>
        <div class="form-group"><label class="form-label">المدينة</label><select class="form-control" name="city"><?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= $old['city'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label class="form-label">المنطقة</label><input class="form-control" name="district" value="<?= e($old['district']) ?>" placeholder="اختياري"></div>
      </div>
      <div class="form-group"><label class="form-label">رقم الجوال <span class="req">*</span></label><input class="form-control" name="phone" dir="ltr" value="<?= e($old['phone']) ?>" required></div>
      <div class="form-group"><label class="form-label">الوصف <span class="req">*</span></label><textarea class="form-control" name="description" rows="5" placeholder="اكتب تفاصيل الإعلان: الحالة، المواصفات، السبب..."><?= e($old['description']) ?></textarea></div>
      <div class="form-group">
        <label class="form-label">صورة الإعلان</label>
        <label class="file-drop" data-preview="#adPreview">
          <?= icon('image', 26) ?><div>اضغط لاختيار صورة (JPG, PNG, WEBP — بحد أقصى 4MB)</div>
          <input type="file" name="image" accept="image/*">
        </label>
        <div id="adPreview" class="mt-1"></div>
      </div>
      <button class="btn btn-accent btn-lg btn-block" type="submit"><?= icon('send', 18) ?> إرسال الإعلان للمراجعة</button>
    </form>

    <aside>
      <div class="summary">
        <h3><?= icon('shield', 19) ?> قبل النشر</h3>
        <ul style="display:grid;gap:9px;font-size:11.5px;color:var(--muted)">
          <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> استخدم صوراً واضحة للمنتج</li>
          <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> اكتب عنواناً ووصفاً دقيقين</li>
          <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> ضع سعراً واقعياً</li>
          <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> لا تنشر محتوى مخالفاً</li>
        </ul>
        <div class="summary-note">الإعلانات التجارية تخضع لمراجعة إضافية.</div>
      </div>

      <?php if ($myAds): ?>
        <div class="panel mt-3">
          <div class="panel-head"><h3>إعلاناتي</h3></div>
          <div class="panel-body" style="display:grid;gap:8px">
            <?php foreach ($myAds as $a): ?>
              <a class="flex items-center justify-between gap-1" href="<?= e(ad_url($a['id'])) ?>" style="padding:8px;border:1px solid var(--line-2);border-radius:9px;font-size:11.5px">
                <span><?= e(excerpt($a['title'], 30)) ?></span>
                <span class="badge badge-<?= status_class($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
