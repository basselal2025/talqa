<?php
require_once __DIR__ . '/includes/config.php';

$activeNav = 'home';
$pageTitle = setting('site_name', APP_NAME) . ' — ' . setting('tagline', APP_TAGLINE);
$pageDesc = setting('footer_about', 'تسوّق، خدمات، إعلانات وتوصيل في منصة واحدة.');

$sections = get_sections(true);
$featured = fetch_all(
  "SELECT p.*, s.name AS store_name, s.city AS store_city
     FROM products p JOIN stores s ON s.id = p.store_id
     WHERE p.is_active = 1 AND s.is_active = 1
     ORDER BY p.is_featured DESC, p.rating DESC, p.id DESC LIMIT 8"
);
$latestAds = fetch_all(
  "SELECT a.* FROM ads a WHERE a.status = 'approved' ORDER BY a.is_featured DESC, a.created_at DESC LIMIT 4"
);
$nearStores = fetch_all(
  "SELECT s.*, sec.name AS section_name, sec.icon AS section_icon FROM stores s
     JOIN sections sec ON sec.id = s.section_id
     WHERE s.is_active = 1 AND sec.is_active = 1
     ORDER BY s.is_verified DESC, s.rating DESC LIMIT 4"
);
$counts = [
  'stores' => (int)fetch_col('SELECT COUNT(*) FROM stores WHERE is_active = 1'),
  'products' => (int)fetch_col('SELECT COUNT(*) FROM products WHERE is_active = 1'),
  'ads' => (int)fetch_col("SELECT COUNT(*) FROM ads WHERE status = 'approved'"),
  'users' => (int)fetch_col("SELECT COUNT(*) FROM users WHERE role = 'customer' AND is_active = 1"),
  'couriers' => (int)fetch_col("SELECT COUNT(*) FROM users WHERE role = 'courier' AND is_active = 1"),
];
$heroStore = $nearStores[0] ?? null;
$perKm = (float)setting('delivery_per_km', DEFAULT_DELIVERY_KM);

include ROOT_PATH . '/includes/header.php';
?>

<!-- ======================= HERO ======================= -->
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-content">
      <span class="hero-eyebrow"><span class="dot-live"></span> التطبيق اليمني لكل احتياجاتك</span>
      <h1>كل احتياجاتك<br>في <span class="accent">مكان واحد</span></h1>
      <p class="lead">تسوّق من المتاجر القريبة، اطلب خدمة أو مندوب توصيل، أو انشر إعلانك — كل ذلك بسرعة وسهولة وبأقل من دقيقة.</p>

      <form class="hero-search" action="<?= e(url('search.php')) ?>" method="get" role="search">
        <?= icon('search', 20) ?>
        <input type="search" name="q" data-search-suggest placeholder="ما الذي تبحث عنه اليوم؟" aria-label="ابحث في طلقة" autocomplete="off">
        <button class="btn btn-accent" type="submit">ابحث الآن</button>
      </form>
      <div class="hero-quick">
        <span>الأكثر بحثاً:</span>
        <a href="<?= e(url('search.php?q=صيدلية')) ?>">صيدلية</a>
        <a href="<?= e(url('search.php?q=مندي')) ?>">مندي</a>
        <a href="<?= e(url('search.php?q=آيفون')) ?>">آيفون</a>
        <a href="<?= e(url('search.php?q=شقة')) ?>">شقة للإيجار</a>
        <a href="<?= e(url('search.php?q=كهربائي')) ?>">كهربائي</a>
      </div>
    </div>

    <div class="hero-visual" aria-hidden="true">
      <div class="hero-phone">
        <div class="hero-phone-head">
          <div>
            <span>مرحباً بك في طلقة</span>
            <strong><?= $heroStore ? e($heroStore['name']) : 'اكتشف ما حولك' ?></strong>
          </div>
          <span class="chip chip-sm" style="color:#15803d"><?= $heroStore ? 'على طلقة' : 'مباشر' ?></span>
        </div>
        <div class="hero-phone-map hero-phone-store">
          <?= icon($heroStore['section_icon'] ?? 'store', 44) ?>
        </div>
        <?php if ($heroStore): ?>
          <div class="hero-phone-order">
            <span class="mini-ic"><?= icon('star', 18) ?></span>
            <div><strong><?= number_format((float)$heroStore['rating'], 1) ?> ★</strong><span><?= e($heroStore['section_name']) ?> · <?= e($heroStore['city']) ?></span></div>
            <span class="live"><?= (int)$heroStore['reviews_count'] ?> تقييم</span>
          </div>
        <?php endif; ?>
        <div class="hero-phone-order">
          <span class="mini-ic"><?= icon('bike', 18) ?></span>
          <div><strong><?= number_format($counts['couriers']) ?> مندوب مسجّل</strong><span>توصيل بـ <?= money($perKm) ?> لكل كم</span></div>
        </div>
        <a class="hero-phone-btn" href="<?= $heroStore ? e(store_url($heroStore['id'])) : e(url('categories.php')) ?>"><?= $heroStore ? 'تسوّق من المتجر' : 'تصفّح الأقسام' ?></a>
      </div>
      <div class="hero-float f1">
        <span class="fic"><?= icon('shield', 19) ?></span>
        <div><strong>دفع آمن</strong><span>عند الاستلام أو بالمحفظة</span></div>
      </div>
      <div class="hero-float f2">
        <span class="fic"><?= icon('download', 19) ?></span>
        <div><strong>ثبّت التطبيق</strong><span>من المتصفح مباشرة</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ======================= ماذا تريد أن تفعل؟ ======================= -->
<div class="container intent-wrap">
  <div class="intent-grid">
    <a class="intent-card" href="<?= e(url('categories.php')) ?>">
      <span class="intent-ic"><?= icon('cart', 23) ?></span>
      <div><strong>أريد شراء شيء</strong><span><?= $counts['products'] ?>+ منتج من متاجر قريبة</span></div>
      <span class="chev"><?= icon('chevron-left', 18) ?></span>
    </a>
    <a class="intent-card" href="<?= e(url('category.php?section=services')) ?>">
      <span class="intent-ic"><?= icon('wrench', 23) ?></span>
      <div><strong>أريد طلب خدمة</strong><span>فنيون ومقدمو خدمات موثوقون</span></div>
      <span class="chev"><?= icon('chevron-left', 18) ?></span>
    </a>
    <a class="intent-card" href="<?= e(url('advertise.php')) ?>">
      <span class="intent-ic"><?= icon('megaphone', 23) ?></span>
      <div><strong>أريد بيع أو إعلان</strong><span>انشر إعلانك مجاناً في دقائق</span></div>
      <span class="chev"><?= icon('chevron-left', 18) ?></span>
    </a>
  </div>
</div>

<!-- ======================= الأقسام ======================= -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2><?= icon('grid', 22) ?> الأقسام الرئيسية</h2>
        <p>كل ما تحتاجه في مكان واحد — اختر القسم وابدأ</p>
      </div>
      <a class="link-more" href="<?= e(url('categories.php')) ?>">كل التصنيفات <?= icon('arrow-left', 15) ?></a>
    </div>
    <?= render_section_cards($sections) ?>
  </div>
</section>

<!-- ======================= شريط الأرقام ======================= -->
<section class="section tight">
  <div class="container">
    <div class="stats-strip">
      <div class="stat-cell"><span class="sic"><?= icon('store', 20) ?></span>
        <div><strong><?= number_format($counts['stores']) ?>+</strong><span>متجر ومقدم خدمة</span></div>
      </div>
      <div class="stat-cell"><span class="sic" style="background:var(--blue-50);color:var(--blue)"><?= icon('package', 20) ?></span>
        <div><strong><?= number_format($counts['products']) ?>+</strong><span>منتج متاح للطلب</span></div>
      </div>
      <div class="stat-cell"><span class="sic" style="background:var(--amber-50);color:#b45309"><?= icon('megaphone', 20) ?></span>
        <div><strong><?= number_format($counts['ads']) ?>+</strong><span>إعلان مبوب</span></div>
      </div>
      <div class="stat-cell"><span class="sic" style="background:#f5f3ff;color:var(--violet)"><?= icon('users', 20) ?></span>
        <div><strong><?= number_format($counts['users']) ?>+</strong><span>عميل يثق بطلقة</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ======================= الأكثر طلباً ======================= -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2><?= icon('trending', 22) ?> الأكثر طلباً بالقرب منك</h2>
        <p>منتجات مختارة من متاجر موثوقة في <?= e(setting('default_city', 'صنعاء')) ?></p>
      </div>
      <a class="link-more" href="<?= e(url('search.php?sort=popular')) ?>">عرض الكل <?= icon('arrow-left', 15) ?></a>
    </div>
    <div class="grid grid-4">
      <?php foreach ($featured as $product): ?>
        <?= render_product_card($product) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================= توصيل ======================= -->
<section class="section tight">
  <div class="container">
    <div class="delivery-banner">
      <div>
        <h3>اطلب مندوباً — أرسل واستلم أي شيء</h3>
        <p>وثائق، طرود، مشتريات أو طلبات مطاعم. حدّد موقع الاستلام والتسليم، وسيصلك مندوب طلقة بسرعة وأمان.</p>
        <div class="delivery-steps">
          <span class="delivery-step"><span class="num">1</span> حدّد الموقع</span>
          <span class="delivery-step"><span class="num">2</span> اعرف السعر</span>
          <span class="delivery-step"><span class="num">3</span> تابع المندوب</span>
          <span class="delivery-step"><span class="num">4</span> استلم وقيّم</span>
        </div>
        <a class="btn btn-accent btn-lg mt-3" href="<?= e(url('delivery.php')) ?>"><?= icon('bike', 19) ?> اطلب مندوباً الآن</a>
      </div>
      <div class="delivery-visual">
        <div class="delivery-map-card">
          <div class="delivery-map">
            <span class="courier-dot"><?= icon('bike', 19) ?></span>
            <span class="line"></span>
            <span class="end"></span>
          </div>
          <div class="delivery-courier">
            <span class="avatar"><?= icon('map', 18) ?></span>
            <div><strong>مسار على خرائط جوجل</strong><span><?= number_format($counts['couriers']) ?> مندوب مسجّل في طلقة</span></div>
            <span class="eta"><?= money($perKm) ?>/كم</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ======================= متاجر قريبة ======================= -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2><?= icon('store', 22) ?> متاجر قريبة منك</h2>
        <p>تسوّق من المحلات والمطاعم والصيدليات القريبة</p>
      </div>
      <a class="link-more" href="<?= e(url('search.php?type=stores')) ?>">كل المتاجر <?= icon('arrow-left', 15) ?></a>
    </div>
    <div class="grid grid-4">
      <?php foreach ($nearStores as $store): ?>
        <?= render_store_card($store) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======================= أحدث الإعلانات ======================= -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2><?= icon('megaphone', 22) ?> أحدث الإعلانات</h2>
        <p>سيارات، عقارات، هواتف وأثاث من الأفراد والمحلات</p>
      </div>
      <a class="link-more" href="<?= e(section_url('ads')) ?>">كل الإعلانات <?= icon('arrow-left', 15) ?></a>
    </div>
    <div class="grid grid-4">
      <?php foreach ($latestAds as $ad): ?>
        <?= render_ad_card($ad) ?>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-3">
      <a class="btn btn-outline" href="<?= e(url('advertise.php')) ?>"><?= icon('plus', 17) ?> أضف إعلانك مجاناً</a>
    </div>
  </div>
</section>

<!-- ======================= تطبيق ======================= -->
<section class="section tight">
  <div class="container">
    <div class="app-promo">
      <div style="flex:1">
        <span class="hero-eyebrow" style="margin-bottom:12px"><?= icon('download', 14) ?> تطبيق ويب قابل للتثبيت</span>
        <h3>ثبّت طلقة على جوالك الآن</h3>
        <p>أضف طلقة إلى الشاشة الرئيسية واستخدمها كتطبيق كامل — بدون متجر تطبيقات. يعمل على أندرويد وiPhone، ويحتفظ بجلستك وتفضيلاتك.</p>
        <div class="store-buttons">
          <button type="button" class="store-btn" data-install-app style="border:0;cursor:pointer"><span style="font-size:22px"><?= icon('download', 22) ?></span><span><small>من المتصفح</small><strong>ثبّت طلقة</strong></span></button>
          <a class="store-btn" href="<?= e(url('welcome.php')) ?>"><span style="font-size:22px"><?= icon('user', 22) ?></span><span><small>لأول مرة</small><strong>أنشئ حسابك</strong></span></a>
        </div>
        <p class="text-muted" style="font-size:11px;margin-top:10px">على iPhone: زر المشاركة <?= icon('share', 13) ?> ثم «إضافة إلى الشاشة الرئيسية».</p>
      </div>
      <div style="display:flex;gap:10px;align-items:center;flex:none">
        <div style="background:#fff;padding:8px;border-radius:14px;width:112px;height:112px;display:grid;place-items:center;color:var(--navy);font-size:11px;text-align:center;line-height:1.6">
          <div>
            <div style="font-size:28px;font-weight:900">ط</div>
            طلقة<br>على شاشتك
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include ROOT_PATH . '/includes/footer.php'; ?>