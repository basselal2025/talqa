<?php
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role(current_user()));
}

$pageTitle = 'مرحباً بك في طلقة';
$roles = [
    [
        'intent' => 'customer',
        'title' => 'مشتري',
        'desc' => 'أتصفّح وأشتري وأطلب خدمات',
        'icon' => 'cart',
        'color' => '#0d9488',
    ],
    [
        'intent' => 'courier',
        'title' => 'مندوب توصيل',
        'desc' => 'أستلم الطلبات وأوصّلها وأربح',
        'icon' => 'bike',
        'color' => '#4f46e5',
    ],
    [
        'intent' => 'seller',
        'title' => 'تاجر / صاحب متجر',
        'desc' => 'أفتح متجري وأبيع المنتجات',
        'icon' => 'store',
        'color' => '#0ea5e9',
    ],
    [
        'intent' => 'restaurant',
        'title' => 'مطعم / مقهى',
        'desc' => 'أستقبل طلبات الطعام من مطعمي',
        'icon' => 'utensils',
        'color' => '#f97316',
    ],
    [
        'intent' => 'provider',
        'title' => 'مقدم خدمة',
        'desc' => 'صيانة، توصيل، أو خدمات منزلية',
        'icon' => 'wrench',
        'color' => '#ea580c',
    ],
    [
        'intent' => 'advertiser',
        'title' => 'معلن',
        'desc' => 'أنشر إعلاناً مبوباً وأبيع بسرعة',
        'icon' => 'megaphone',
        'color' => '#db2777',
    ],
];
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
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="طلقة">
<link rel="apple-touch-icon" href="<?= e(asset('img/icons/icon-192.png')) ?>">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1.2">
</head>
<body class="welcome-page" data-base="<?= e(BASE_URL) ?>">

<div class="welcome-shell">
  <header class="welcome-top">
    <a class="brand" href="<?= e(url('welcome.php')) ?>">
      <span class="brand-mark">ط</span>
      <span class="brand-text">
        <span class="brand-name"><?= e(setting('site_name', 'طلقة')) ?></span>
        <span class="brand-tag">TALQA · <?= e(setting('tagline', 'كل احتياجاتك في مكان واحد')) ?></span>
      </span>
    </a>
    <?php if (trim((string)$supportPhone) !== ''): ?><a class="btn btn-outline btn-sm" href="https://wa.me/<?= e(preg_replace('/\D/', '', $supportPhone)) ?>" target="_blank" rel="noopener"><?= icon('headset', 16) ?> الدعم</a><?php endif; ?>
  </header>

  <?php $flashes = get_flashes(); if ($flashes): ?>
    <div class="container flash-wrap" style="padding-top:12px">
      <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" data-auto role="alert">
          <?= icon($flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'alert' : 'info'), 19) ?>
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="welcome-hero">
    <div class="welcome-copy">
      <span class="hero-eyebrow"><span class="dot-live"></span> منصة يمنية لكل الاحتياجات</span>
      <h1>أهلاً بك في <span class="accent">طلقة</span></h1>
      <p>سجّل دخولك للمتابعة، أو اختر نوع حسابك الجديد وابدأ في أقل من دقيقة. لا حاجة لتنزيل تطبيق — ثبّت طلقة من المتصفح مباشرة.</p>
      <div class="welcome-points">
        <span><?= icon('check-circle', 17) ?> تسوّق واطلب خدمات</span>
        <span><?= icon('check-circle', 17) ?> توصيل مع خرائط جوجل</span>
        <span><?= icon('check-circle', 17) ?> متجر أو مطعم خاص بك</span>
      </div>
    </div>

    <div class="welcome-login card-lite">
      <h2>تسجيل الدخول</h2>
      <p class="text-muted">لديك حساب بالفعل؟ أدخل رقم جوالك وكلمة المرور.</p>
      <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="phone">رقم الجوال</label>
          <input class="form-control" type="tel" id="phone" name="phone" placeholder="7XXXXXXXX" dir="ltr" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label" for="password">كلمة المرور</label>
          <input class="form-control" type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button class="btn btn-accent btn-lg btn-block" type="submit"><?= icon('logout', 18) ?> دخول إلى طلقة</button>
      </form>
      <?php if (trim((string)$supportPhone) !== ''): ?>
      <div class="welcome-support">
        <?= icon('phone', 15) ?> للدعم والمساعدة: <a href="tel:<?= e($supportPhone) ?>" dir="ltr"><?= e($supportPhone) ?></a>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="welcome-intents">
    <div class="section-head">
      <div>
        <h2><?= icon('sparkles', 22) ?> أنشئ حساباً جديداً</h2>
        <p>اختر نوعك أولاً — سنطلب منك البيانات المناسبة فقط.</p>
      </div>
    </div>
    <div class="welcome-role-grid">
      <?php foreach ($roles as $r): ?>
        <a class="welcome-role" href="<?= e(url('register.php?intent=' . $r['intent'])) ?>" style="--role-color:<?= e($r['color']) ?>">
          <span class="welcome-role-ic"><?= icon($r['icon'], 26) ?></span>
          <strong><?= e($r['title']) ?></strong>
          <span><?= e($r['desc']) ?></span>
          <em>ابدأ الآن <?= icon('arrow-left', 15) ?></em>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <footer class="welcome-footer">
    <span>© <?= date('Y') ?> <?= e(setting('site_name', 'طلقة')) ?> — جميع الحقوق محفوظة</span>
    <span><?= icon('phone', 14) ?> <a href="tel:<?= e($supportPhone) ?>" dir="ltr"><?= e($supportPhone) ?></a></span>
  </footer>
</div>

<script src="<?= e(asset('js/app.js')) ?>?v=1.2" defer></script>
</body>
</html>


