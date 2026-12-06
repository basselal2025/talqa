<?php
$pageTitle = $pageTitle ?? (setting('site_name', APP_NAME) . ' — ' . setting('tagline', APP_TAGLINE));
$pageDesc = $pageDesc ?? setting('footer_about', '');
$bodyClass = $bodyClass ?? '';
$activeNav = $activeNav ?? '';
$user = current_user();
$navSections = get_sections(true);
$cartCount = cart_count();
$currentCity = $user['city'] ?? setting('default_city', 'صنعاء');
$base = BASE_URL;

$themeSection = $themeSection ?? null;
if (!$themeSection && !empty($section) && is_array($section)) {
    $themeSection = $section;
} elseif (!$themeSection && !empty($_GET['section'])) {
    $themeSection = get_section_by_slug((string)$_GET['section']);
} elseif (!$themeSection && $activeNav && !in_array($activeNav, ['home', 'categories', 'account'], true)) {
    $themeSection = get_section_by_slug((string)$activeNav);
}
$themeStyle = section_theme_style($themeSection);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e(excerpt($pageDesc, 160)) ?>">
<meta name="theme-color" content="#08243f">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e(excerpt($pageDesc, 160)) ?>">
<meta property="og:type" content="website">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="طلقة">
<link rel="apple-touch-icon" href="<?= e(asset('img/icons/icon-192.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1.2">
<?= $extraHead ?? '' ?>
</head>
<body class="<?= e($bodyClass) ?>" data-base="<?= e($base) ?>"<?= $themeSection ? ' data-theme="' . e($themeSection['slug'] ?? '') . '"' : '' ?><?= $themeStyle ? ' style="' . e($themeStyle) . '"' : '' ?>>

<!-- ======================= الهيدر (سطح المكتب) ======================= -->
<header class="site-header">
  <div class="topbar">
    <div class="container topbar-inner">
      <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="طلقة - الصفحة الرئيسية">
        <span class="brand-mark">ط</span>
        <span class="brand-text">
          <span class="brand-name"><?= e(setting('site_name', APP_NAME)) ?></span>
          <span class="brand-tag">TALQA · <?= e(setting('tagline', APP_TAGLINE)) ?></span>
        </span>
      </a>

      <a class="location-pill" href="<?= e(url('account.php')) ?>" title="تغيير المدينة">
        <?= icon('pin', 17) ?>
        <span>التوصيل إلى<br><strong><?= e($currentCity) ?></strong></span>
        <?= icon('chevron-down', 14) ?>
      </a>

      <form class="header-search" action="<?= e(url('search.php')) ?>" method="get" role="search">
        <?= icon('search', 19) ?>
        <input type="search" name="q" data-search-suggest placeholder="ابحث عن منتج، متجر، خدمة أو إعلان..." aria-label="بحث" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
        <button type="submit">بحث</button>
      </form>

      <div class="header-actions">
        <a class="header-action" href="<?= e(url('favorites.php')) ?>">
          <?= icon('heart', 21) ?>
          <span><small>المحفوظات</small><strong>المفضلة</strong></span>
        </a>
        <a class="header-action" href="<?= e(url('orders.php')) ?>">
          <?= icon('receipt', 21) ?>
          <span><small>تابع مشترياتك</small><strong>طلباتي</strong></span>
        </a>
        <a class="header-action" href="<?= e(url('cart.php')) ?>" aria-label="سلة التسوق">
          <?= icon('cart', 22) ?>
          <span class="cart-count" style="<?= $cartCount > 0 ? '' : 'display:none' ?>"><?= $cartCount ?></span>
          <span><small>سلة التسوق</small><strong>السلة</strong></span>
        </a>
        <?php if ($user): ?>
          <a class="header-action" href="<?= e(url($user['role'] === 'admin' ? 'admin/index.php' : (in_array($user['role'], ['seller', 'provider'], true) ? 'seller/index.php' : ($user['role'] === 'courier' ? 'courier/index.php' : 'account.php')))) ?>">
            <span class="avatar" style="width:34px;height:34px;font-size:12px"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
            <span><small><?= e(user_role_label($user['role'])) ?></small><strong><?= e(mb_substr($user['name'], 0, 14)) ?></strong></span>
          </a>
        <?php else: ?>
          <a class="btn btn-light btn-sm" href="<?= e(url('login.php')) ?>" style="margin-inline-start:4px">دخول</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <nav class="main-nav" aria-label="التنقل الرئيسي">
    <div class="container main-nav-inner">
      <a class="nav-link<?= $activeNav === 'home' ? ' active' : '' ?>" href="<?= e(url('index.php')) ?>"><?= icon('home', 17) ?> الرئيسية</a>
      <?php foreach ($navSections as $nav): ?>
        <a class="nav-link<?= $activeNav === $nav['slug'] ? ' active' : '' ?>" href="<?= e(section_url($nav['slug'])) ?>"><?= icon($nav['icon'], 16) ?> <?= e($nav['name']) ?></a>
      <?php endforeach; ?>
      <span class="nav-sep"></span>
      <a class="nav-link" href="<?= e(url('advertise.php')) ?>"><?= icon('megaphone', 16) ?> انشر إعلانك</a>
      <span class="nav-offer"><?= icon('truck', 16) ?> توصيل سريع داخل <?= e($currentCity) ?> — ابدأ الآن</span>
    </div>
  </nav>
</header>

<!-- ======================= الهيدر (الجوال) ======================= -->
<header class="mobile-header">
  <div class="mobile-top">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark">ط</span>
      <span class="brand-text"><span class="brand-name"><?= e(setting('site_name', APP_NAME)) ?></span></span>
    </a>
    <div class="mobile-top-actions">
      <a class="m-icon-btn" href="<?= e(url('account.php')) ?>" aria-label="حسابي"><?= icon('pin', 20) ?></a>
      <a class="m-icon-btn" href="<?= e(url('favorites.php')) ?>" aria-label="المفضلة"><?= icon('heart', 20) ?></a>
      <a class="m-icon-btn" href="<?= e(url('cart.php')) ?>" aria-label="السلة">
        <?= icon('cart', 21) ?>
        <span class="cart-count" style="top:0;inset-inline-start:22px;<?= $cartCount > 0 ? '' : 'display:none' ?>"><?= $cartCount ?></span>
      </a>
      <a class="m-icon-btn" href="<?= e(url(!$user ? 'login.php' : ($user['role'] === 'admin' ? 'admin/index.php' : (in_array($user['role'], ['seller', 'provider'], true) ? 'seller/index.php' : ($user['role'] === 'courier' ? 'courier/index.php' : 'account.php'))))) ?>" aria-label="حسابي"><?= icon('user', 20) ?></a>
    </div>
  </div>
  <div class="mobile-search">
    <form action="<?= e(url('search.php')) ?>" method="get" role="search">
      <?= icon('search', 18) ?>
      <input type="search" name="q" placeholder="ابحث عن منتج أو خدمة..." value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
      <button type="submit">بحث</button>
    </form>
  </div>
</header>

<?php if (setting('announcement')): ?>
<div class="announce"><?= icon('gift', 15) ?> <?= e(setting('announcement')) ?></div>
<?php endif; ?>

<div class="container flash-wrap">
  <?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" data-auto role="alert">
      <?= icon($flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'alert' : 'info'), 19) ?>
      <span><?= e($flash['message']) ?></span>
    </div>
  <?php endforeach; ?>
</div>

<main>
