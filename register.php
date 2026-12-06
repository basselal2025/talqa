<?php
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role(current_user()));
}

$intents = [
    'customer' => [
        'role' => 'customer', 'title' => 'حساب مشتري', 'icon' => 'cart', 'color' => '#0d9488',
        'desc' => 'تسوّق، اطلب خدمات، واحفظ مفضلاتك.', 'store' => false,
    ],
    'advertiser' => [
        'role' => 'customer', 'title' => 'حساب معلن', 'icon' => 'megaphone', 'color' => '#db2777',
        'desc' => 'انشر إعلاناتك المبوبة وتواصل مع المشترين.', 'store' => false,
    ],
    'courier' => [
        'role' => 'courier', 'title' => 'حساب مندوب توصيل', 'icon' => 'bike', 'color' => '#4f46e5',
        'desc' => 'استلم الطلبات، تابع المسار على خرائط جوجل، وأربح أجر التوصيل.', 'store' => false,
    ],
    'seller' => [
        'role' => 'seller', 'title' => 'حساب تاجر / صاحب متجر', 'icon' => 'store', 'color' => '#0ea5e9',
        'desc' => 'افتح متجرك، أضف منتجاتك، واستقبل الطلبات.', 'store' => true,
    ],
    'restaurant' => [
        'role' => 'seller', 'title' => 'حساب مطعم / مقهى', 'icon' => 'utensils', 'color' => '#f97316',
        'desc' => 'سجّل مطعمك واستقبل طلبات الطعام مباشرة.', 'store' => true, 'section' => 'food',
    ],
    'provider' => [
        'role' => 'provider', 'title' => 'حساب مقدم خدمة', 'icon' => 'wrench', 'color' => '#ea580c',
        'desc' => 'اعرض خدماتك: صيانة، توصيل، تنظيف، أو خدمات منزلية.', 'store' => true, 'section' => 'services',
    ],
];
$intentKey = (string)input('intent', 'customer');
if (!isset($intents[$intentKey])) {
    $intentKey = 'customer';
}
$intent = $intents[$intentKey];

$old = [
    'name' => '',
    'phone' => '',
    'city' => setting('default_city', 'صنعاء'),
    'district' => '',
    'national_id' => '',
    'vehicle_no' => '',
    'vehicle_type' => 'motorcycle',
    'store_name' => '',
    'section_id' => 0,
    'category_id' => 0,
    'address' => '',
    'store_phone' => '',
];

$sections = fetch_all("SELECT * FROM sections WHERE is_active = 1 AND type IN ('products','stores','services') ORDER BY sort_order, id");
$fixedSection = null;
if (!empty($intent['section'])) {
    $fixedSection = get_section_by_slug($intent['section']);
}
$foodCategories = $fixedSection && $fixedSection['slug'] === 'food'
    ? fetch_all('SELECT * FROM categories WHERE section_id = ? AND is_active = 1 ORDER BY sort_order', [$fixedSection['id']])
    : [];
$vehicleTypes = ['motorcycle' => 'دراجة نارية', 'car' => 'سيارة', 'van' => 'فان / باص صغير', 'truck' => 'شاحنة صغيرة'];

if (is_post()) {
    check_csrf();
    foreach (array_keys($old) as $key) {
        $value = input($key, $old[$key]);
        $old[$key] = is_string($value) ? $value : (string)$value;
    }
    $old['phone'] = strtr(trim($old['phone']), [
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
    ]);
    $old['phone'] = preg_replace('/[\s\-\(\)]+/u', '', $old['phone']);
    $old['phone'] = preg_replace('/^\+/', '', $old['phone']);
    $old['phone'] = preg_replace('/^(00967|967)/', '', $old['phone']);
    if (preg_match('/^07\d{8}$/', $old['phone'])) {
        $old['phone'] = substr($old['phone'], 1);
    }
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');
    $errors = [];

    if (mb_strlen($old['name']) < 3) {
        $errors[] = 'أدخل الاسم الكامل (3 أحرف على الأقل).';
    }
    if (!preg_match('/^7\d{8}$/', $old['phone'])) {
        $errors[] = 'رقم الجوال يجب أن يبدأ بـ 7 ويتكون من 9 أرقام.';
    }
    if (mb_strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
    }
    if ($password !== $confirm) {
        $errors[] = 'كلمتا المرور غير متطابقتين.';
    }
    if (fetch_col('SELECT id FROM users WHERE phone = ?', [$old['phone']])) {
        $errors[] = 'رقم الجوال مسجّل مسبقاً، جرّب تسجيل الدخول.';
    }

    if ($intentKey === 'courier') {
        if (!preg_match('/^[0-9]{6,20}$/', $old['national_id'])) {
            $errors[] = 'رقم البطاقة يجب أن يكون أرقاماً فقط (6 إلى 20 رقماً).';
        }
        if (mb_strlen($old['vehicle_no']) < 2) {
            $errors[] = 'أدخل رقم المركبة.';
        }
        if (!isset($vehicleTypes[$old['vehicle_type']])) {
            $errors[] = 'اختر نوع المركبة.';
        }
    }

    if ($intent['store']) {
        if (mb_strlen($old['store_name']) < 2) {
            $errors[] = 'أدخل اسم المتجر أو المطعم أو الخدمة.';
        }
        $sectionId = $fixedSection ? (int)$fixedSection['id'] : (int)$old['section_id'];
        $validSection = fetch_one('SELECT * FROM sections WHERE id = ? AND is_active = 1', [$sectionId]);
        if (!$validSection) {
            $errors[] = 'اختر القسم المناسب لنشاطك.';
        }
        if ($validSection && !in_array($validSection['type'], ['products', 'stores', 'services'], true)) {
            $errors[] = 'هذا القسم لا يستقبل متاجر أو خدمات.';
        }
        $old['section_id'] = $sectionId;
    }

    if ($errors) {
        foreach ($errors as $err) {
            flash('error', $err);
        }
    } else {
        $idImage = upload_image($_FILES['id_card_image'] ?? [], 'ids');
        $logo = $intent['store'] ? upload_image($_FILES['store_logo'] ?? [], 'stores') : null;

        db()->beginTransaction();
        try {
            q('INSERT INTO users (name, phone, role, city, district, national_id, id_card_name, vehicle_no, vehicle_type, id_card_image, intent, password_hash, profile_completed, created_at)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1,NOW())', [
                $old['name'],
                $old['phone'],
                $intent['role'],
                mb_substr($old['city'], 0, 80),
                mb_substr($old['district'], 0, 80),
                $intentKey === 'courier' ? $old['national_id'] : null,
                $intentKey === 'courier' ? $old['name'] : null,
                $intentKey === 'courier' ? mb_substr($old['vehicle_no'], 0, 30) : null,
                $intentKey === 'courier' ? $old['vehicle_type'] : null,
                $idImage,
                $intentKey,
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int)db()->lastInsertId();
            $storeId = 0;

            if ($intent['store']) {
                $sectionId = (int)$old['section_id'];
                $categoryId = (int)$old['category_id'] ?: null;
                if ($categoryId) {
                    $categoryOk = fetch_col('SELECT id FROM categories WHERE id = ? AND section_id = ?', [$categoryId, $sectionId]);
                    if (!$categoryOk) {
                        $categoryId = null;
                    }
                }
                $slug = 'store-' . $userId . '-' . strtolower(bin2hex(random_bytes(3)));
                q('INSERT INTO stores (owner_id, section_id, category_id, name, slug, description, logo, cover, city, district, address, phone, whatsapp, rating, reviews_count, is_verified, is_active, created_at)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,0,1,NOW())', [
                    $userId,
                    $sectionId,
                    $categoryId,
                    mb_substr($old['store_name'], 0, 140),
                    $slug,
                    mb_substr((string)input('store_description', ''), 0, 600),
                    $logo,
                    $logo,
                    mb_substr($old['city'], 0, 80),
                    mb_substr($old['district'], 0, 80),
                    mb_substr($old['address'], 0, 255),
                    $old['store_phone'] ?: $old['phone'],
                    $old['store_phone'] ?: $old['phone'],
                ]);
                $storeId = (int)db()->lastInsertId();
            }

            db()->commit();
            $user = fetch_one('SELECT * FROM users WHERE id = ?', [$userId]);
            login_user($user);
            flash('success', 'تم إنشاء حسابك بنجاح، أهلاً بك في طلقة 🎉');

            if ($intentKey === 'advertiser') {
                redirect('advertise.php');
            }
            if ($intentKey === 'courier') {
                redirect('courier/index.php');
            }
            if ($intent['store']) {
                if ($intentKey === 'restaurant') {
                    flash('success', 'مطعمك جاهز الآن. يمكنك إدارته من لوحة المتجر.');
                    redirect('store.php?id=' . $storeId);
                }
                redirect('seller/index.php?store=' . $storeId);
            }
            redirect('index.php');
        } catch (Throwable $e) {
            db()->rollBack();
            flash('error', 'تعذّر إنشاء الحساب، حاول مرة أخرى.');
        }
    }
}

$pageTitle = $intent['title'] . ' — طلقة';
$supportPhone = setting('support_phone','');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="theme-color" content="#08243f">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/icons/icon-192.png')) ?>">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1.2">
</head>
<body class="welcome-page" data-base="<?= e(BASE_URL) ?>" style="--teal: <?= e($intent['color']) ?>;--teal-600: <?= e($intent['color']) ?>;--section-color: <?= e($intent['color']) ?>">

<div class="welcome-shell">
  <header class="welcome-top">
    <a class="brand" href="<?= e(url('welcome.php')) ?>">
      <span class="brand-mark">ط</span>
      <span class="brand-text"><span class="brand-name"><?= e(setting('site_name', 'طلقة')) ?></span><span class="brand-tag">TALQA · <?= e(setting('tagline', 'كل احتياجاتك في مكان واحد')) ?></span></span>
    </a>
    <a class="btn btn-outline btn-sm" href="<?= e(url('welcome.php')) ?>"><?= icon('arrow-right', 15) ?> رجوع</a>
  </header>

  <div class="register-grid">
    <aside class="register-side" style="--role-color:<?= e($intent['color']) ?>">
      <span class="welcome-role-ic" style="background:color-mix(in srgb, <?= e($intent['color']) ?> 14%, #fff);color:<?= e($intent['color']) ?>"><?= icon($intent['icon'], 30) ?></span>
      <span class="hero-eyebrow" style="color:<?= e($intent['color']) ?>">خطوة واحدة وتبدأ</span>
      <h1><?= e($intent['title']) ?></h1>
      <p><?= e($intent['desc']) ?></p>
      <ul class="register-benefits">
        <li><?= icon('check-circle', 16) ?> بياناتك محفوظة بأمان</li>
        <li><?= icon('check-circle', 16) ?> لوحة تحكم خاصة بك</li>
        <li><?= icon('check-circle', 16) ?> دعم مباشر على <?= e($supportPhone) ?></li>
      </ul>
      <div class="register-switch">
        <span>ليس هذا نوعك؟</span>
        <a href="<?= e(url('welcome.php')) ?>">اختر نوعاً آخر</a>
      </div>
    </aside>

    <section class="card-lite register-card">
      <h2>إنشاء <?= e($intent['title']) ?></h2>
      <p class="text-muted">املأ البيانات التالية، وكل البيانات المطلوبة خاصة بنوع حسابك فقط.</p>

      <?php foreach (get_flashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" data-auto role="alert">
          <?= icon($flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'alert' : 'info'), 19) ?>
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endforeach; ?>

      <form method="post" enctype="multipart/form-data" action="<?= e(url('register.php?intent=' . $intentKey)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="intent" value="<?= e($intentKey) ?>">
        <?php if ($fixedSection): ?><input type="hidden" name="section_id" value="<?= (int)$fixedSection['id'] ?>"><?php endif; ?>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="name"><?= $intentKey === 'courier' ? 'الاسم كما في البطاقة' : 'الاسم الكامل' ?> <span class="req">*</span></label>
            <input class="form-control" type="text" id="name" name="name" value="<?= e($old['name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="phone">رقم الجوال <span class="req">*</span></label>
            <input class="form-control" type="tel" id="phone" name="phone" placeholder="7XXXXXXXX" dir="ltr" value="<?= e($old['phone']) ?>" required>
          </div>
        </div>

        <?php if ($intentKey === 'courier'): ?>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="national_id">رقم البطاقة الشخصية <span class="req">*</span></label>
              <input class="form-control" type="text" id="national_id" name="national_id" dir="ltr" inputmode="numeric" value="<?= e($old['national_id']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="vehicle_type">نوع المركبة <span class="req">*</span></label>
              <select class="form-control" id="vehicle_type" name="vehicle_type">
                <?php foreach ($vehicleTypes as $key => $label): ?>
                  <option value="<?= e($key) ?>"<?= $old['vehicle_type'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="vehicle_no">رقم المركبة <span class="req">*</span></label>
              <input class="form-control" type="text" id="vehicle_no" name="vehicle_no" dir="ltr" value="<?= e($old['vehicle_no']) ?>" placeholder="مثال: 1234 أ" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="id_card_image">صورة البطاقة (اختياري)</label>
              <input class="form-control" type="file" id="id_card_image" name="id_card_image" accept="image/*">
            </div>
          </div>
        <?php endif; ?>

        <?php if ($intent['store']): ?>
          <div class="divider"></div>
          <h3 class="register-subtitle"><?= icon('store', 18) ?> بيانات <?= $intentKey === 'restaurant' ? 'المطعم' : 'النشاط' ?></h3>
          <div class="form-group">
            <label class="form-label" for="store_name"><?= $intentKey === 'restaurant' ? 'اسم المطعم / المقهى' : 'اسم المتجر / الخدمة' ?> <span class="req">*</span></label>
            <input class="form-control" type="text" id="store_name" name="store_name" value="<?= e($old['store_name']) ?>" required>
          </div>
          <?php if (!$fixedSection): ?>
            <div class="form-group">
              <label class="form-label" for="section_id">القسم <span class="req">*</span></label>
              <select class="form-control" id="section_id" name="section_id" required>
                <option value="">اختر القسم</option>
                <?php foreach ($sections as $sec): ?>
                  <option value="<?= (int)$sec['id'] ?>"<?= (int)$old['section_id'] === (int)$sec['id'] ? ' selected' : '' ?>><?= e($sec['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php elseif ($foodCategories): ?>
            <div class="form-group">
              <label class="form-label" for="category_id">نوع النشاط</label>
              <select class="form-control" id="category_id" name="category_id">
                <?php foreach ($foodCategories as $cat): ?>
                  <option value="<?= (int)$cat['id'] ?>"<?= (int)$old['category_id'] === (int)$cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
          <div class="form-row">
            <div class="form-group"><label class="form-label" for="store_phone">هاتف النشاط</label><input class="form-control" type="tel" id="store_phone" name="store_phone" dir="ltr" value="<?= e($old['store_phone']) ?>" placeholder="اختياري"></div>
            <div class="form-group"><label class="form-label" for="store_logo">شعار النشاط (اختياري)</label><input class="form-control" type="file" id="store_logo" name="store_logo" accept="image/*"></div>
          </div>
          <div class="form-group"><label class="form-label" for="store_description">وصف مختصر</label><textarea class="form-control" id="store_description" name="store_description" rows="2" placeholder="اكتب نبذة عن نشاطك"></textarea></div>
        <?php endif; ?>

        <div class="divider"></div>
        <h3 class="register-subtitle"><?= icon('pin', 18) ?> الموقع وكلمة المرور</h3>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="city">المدينة</label>
            <select class="form-control" id="city" name="city">
              <?php foreach (settings_cities() as $city): ?>
                <option value="<?= e($city) ?>"<?= $old['city'] === $city ? ' selected' : '' ?>><?= e($city) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="district">المنطقة / الحي</label>
            <input class="form-control" type="text" id="district" name="district" value="<?= e($old['district']) ?>">
          </div>
        </div>
        <?php if ($intent['store']): ?>
          <div class="form-group"><label class="form-label" for="address">العنوان التفصيلي</label><input class="form-control" type="text" id="address" name="address" value="<?= e($old['address']) ?>" placeholder="الشارع، رقم المبنى، أقرب معلم"></div>
        <?php endif; ?>
        <div class="form-row">
          <div class="form-group"><label class="form-label" for="password">كلمة المرور <span class="req">*</span></label><input class="form-control" type="password" id="password" name="password" placeholder="6 أحرف على الأقل" required></div>
          <div class="form-group"><label class="form-label" for="password_confirm">تأكيد كلمة المرور <span class="req">*</span></label><input class="form-control" type="password" id="password_confirm" name="password_confirm" placeholder="أعد كتابة كلمة المرور" required></div>
        </div>

        <button class="btn btn-accent btn-lg btn-block" type="submit"><?= icon('check', 18) ?> إنشاء الحساب والمتابعة</button>
        <div class="auth-alt">لديك حساب بالفعل؟ <a href="<?= e(url('login.php')) ?>">تسجيل الدخول</a></div>
      </form>
    </section>
  </div>

  <footer class="welcome-footer">
    <span>© <?= date('Y') ?> <?= e(setting('site_name', 'طلقة')) ?> — جميع الحقوق محفوظة</span>
    <span><?= icon('phone', 14) ?> <a href="tel:<?= e($supportPhone) ?>" dir="ltr"><?= e($supportPhone) ?></a></span>
  </footer>
</div>

<script src="<?= e(asset('js/app.js')) ?>?v=1.2" defer></script>
</body>
</html>

