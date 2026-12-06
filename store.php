<?php
require_once __DIR__ . '/includes/config.php';

$id = int_input('id');
$store = fetch_one(
    'SELECT s.*, sec.name AS section_name, sec.slug AS section_slug, sec.id AS section_id
     FROM stores s JOIN sections sec ON sec.id = s.section_id WHERE s.id = ?',
    [$id]
);
if (!$store || !(int)$store['is_active']) {
    http_response_code(404);
    $pageTitle = 'المتجر غير متوفر — طلقة';
    include ROOT_PATH . '/includes/header.php';
    echo '<div class="container" style="padding:60px 20px"><div class="empty-state"><div class="empty-ic">' . icon('store', 30) . '</div><h3>المتجر غير متوفر</h3><p>قد يكون المتجر مغلقاً أو غير معتمد حالياً.</p><a class="btn btn-primary" href="' . e(url('categories.php')) . '">تصفّح المتاجر</a></div></div>';
    include ROOT_PATH . '/includes/footer.php';
    exit;
}

$catFilter = int_input('cat');
$qFilter = trim((string)input('q', ''));
$sort = input('sort', 'newest');
$cats = fetch_all('SELECT * FROM categories WHERE section_id = ? AND is_active = 1 ORDER BY sort_order', [$store['section_id']]);

$where = ['p.store_id = ?', 'p.is_active = 1'];
$params = [$id];
if ($catFilter) { $where[] = 'p.category_id = ?'; $params[] = $catFilter; }
if ($qFilter !== '') { $where[] = 'p.name LIKE ?'; $params[] = "%$qFilter%"; }
$orderMap = ['newest' => 'p.is_featured DESC, p.created_at DESC', 'price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC', 'popular' => 'p.rating DESC'];
$order = $orderMap[$sort] ?? $orderMap['newest'];
$products = fetch_all('SELECT p.*, s.name AS store_name FROM products p JOIN stores s ON s.id=p.store_id WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT 48", $params);
$services = fetch_all('SELECT * FROM services WHERE store_id = ? AND is_active = 1 ORDER BY id', [$id]);
$totalProducts = (int)fetch_col('SELECT COUNT(*) FROM products WHERE store_id = ? AND is_active = 1', [$id]);

$activeNav = $store['section_slug'];
$pageTitle = $store['name'] . ' — طلقة';
$pageDesc = $store['description'] ?? '';
$themeSection = get_section_by_slug((string)$store['section_slug']);
$isOpen = store_is_open($store);
$wa = preg_replace('/\D/', '', (string)($store['whatsapp'] ?: $store['phone']));
if ($wa && !str_starts_with($wa, '967')) $wa = '967' . ltrim($wa, '0');

include ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="padding-top:16px">
  <nav class="breadcrumb" style="color:var(--muted)">
    <a href="<?= e(url('index.php')) ?>" style="color:var(--teal-700)">الرئيسية</a><span class="sep">/</span>
    <a href="<?= e(section_url($store['section_slug'])) ?>" style="color:var(--teal-700)"><?= e($store['section_name']) ?></a><span class="sep">/</span>
    <span class="current" style="color:var(--ink)"><?= e($store['name']) ?></span>
  </nav>

  <div class="store-hero">
    <img src="<?= e(img_url($store['cover'] ?: $store['logo'])) ?>" alt="<?= e($store['name']) ?>">
    <div class="store-hero-inner">
      <div class="store-hero-logo"><img src="<?= e(img_url($store['logo'])) ?>" alt="<?= e($store['name']) ?>"></div>
      <div style="flex:1;min-width:210px">
        <h1><?= e($store['name']) ?> <?php if ($store['is_verified']): ?><span class="verified" style="color:#5eead4"><?= icon('check-circle', 20) ?></span><?php endif; ?></h1>
        <div class="meta">
          <span><?= stars((float)$store['rating']) ?> <?= number_format((float)$store['rating'], 1) ?> (<?= (int)$store['reviews_count'] ?>)</span>
          <span><?= icon('pin', 14) ?> <?= e($store['city']) ?> · <?= e($store['district']) ?></span>
          <span class="<?= $isOpen ? 'open-now' : 'closed-now' ?>" style="color:<?= $isOpen ? '#5eead4' : '#fda4af' ?>"><?= $isOpen ? 'مفتوح الآن' : 'مغلق حالياً' ?></span>
          <?php if ($store['delivery_time']): ?><span><?= icon('clock', 14) ?> <?= e($store['delivery_time']) ?></span><?php endif; ?>
          <span><?= icon('truck', 14) ?> التوصيل <?= (float)$store['delivery_fee'] > 0 ? money($store['delivery_fee']) : 'مجاني' ?></span>
        </div>
      </div>
      <div class="store-hero-actions">
        <?php if ($wa): ?>
          <a class="btn btn-accent" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 17) ?> تواصل</a>
        <?php endif; ?>
        <?php if ($store['phone']): ?>
          <a class="btn btn-ghost" href="tel:<?= e($store['phone']) ?>"><?= icon('phone', 17) ?> اتصال</a>
        <?php endif; ?>
        <button class="btn btn-ghost fav-btn-store" type="button" data-fav="store" data-id="<?= (int)$store['id'] ?>" style="padding:10px 13px"><?= icon('heart', 18) ?></button>
      </div>
    </div>
  </div>

  <div class="grid grid-4 mb-3" style="gap:10px">
    <div class="stat-cell" style="border:1px solid var(--line-2);border-radius:12px"><span class="sic"><?= icon('package', 19) ?></span><div><strong><?= $totalProducts ?></strong><span>منتج متاح</span></div></div>
    <div class="stat-cell" style="border:1px solid var(--line-2);border-radius:12px"><span class="sic" style="background:var(--blue-50);color:var(--blue)"><?= icon('clock', 19) ?></span><div><strong><?= e($store['delivery_time'] ?: 'حسب الطلب') ?></strong><span>مدة التوصيل</span></div></div>
    <div class="stat-cell" style="border:1px solid var(--line-2);border-radius:12px"><span class="sic" style="background:var(--amber-50);color:#b45309"><?= icon('star', 19) ?></span><div><strong><?= number_format((float)$store['rating'], 1) ?> ★</strong><span>تقييم العملاء</span></div></div>
    <div class="stat-cell" style="border:1px solid var(--line-2);border-radius:12px"><span class="sic" style="background:#f5f3ff;color:var(--violet)"><?= icon('shield', 19) ?></span><div><strong><?= $store['is_verified'] ? 'موثّق' : 'جديد' ?></strong><span>حالة المتجر</span></div></div>
  </div>

  <div class="toolbar">
    <form method="get" class="flex wrap items-center gap-1" style="flex:1">
      <input type="hidden" name="id" value="<?= (int)$store['id'] ?>">
      <div class="input-icon" style="max-width:240px">
        <?= icon('search', 17) ?>
        <input class="input" type="search" name="q" placeholder="ابحث في المتجر..." value="<?= e($qFilter) ?>">
      </div>
      <select class="select" name="cat">
        <option value="">كل التصنيفات</option>
        <?php foreach ($cats as $cat): ?><option value="<?= (int)$cat['id'] ?>"<?= $catFilter === (int)$cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
      </select>
      <select class="select" name="sort">
        <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>الأحدث</option>
        <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>الأعلى تقييماً</option>
        <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>الأقل سعراً</option>
        <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>الأعلى سعراً</option>
      </select>
      <button class="btn btn-primary btn-sm" type="submit"><?= icon('filter', 15) ?> تصفية</button>
    </form>
  </div>

  <div class="section-head" style="margin-bottom:12px">
    <div><h2 style="font-size:19px"><?= icon('package', 20) ?> منتجات المتجر</h2><p><?= count($products) ?> منتج معروض</p></div>
    <a class="link-more" href="<?= e(url('cart.php')) ?>"><?= icon('cart', 16) ?> السلة</a>
  </div>

  <?php if ($products): ?>
    <div class="grid grid-4"><?php foreach ($products as $p): ?><?= render_product_card($p) ?><?php endforeach; ?></div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-ic"><?= icon('package', 28) ?></div><h3>لا توجد منتجات مطابقة</h3><p>جرّب تغيير البحث أو التصنيف.</p><a class="btn btn-primary" href="<?= e(store_url($store['id'])) ?>">عرض كل المنتجات</a></div>
  <?php endif; ?>

  <?php if ($services): ?>
    <div class="section-head mt-4"><div><h2 style="font-size:19px"><?= icon('wrench', 20) ?> الخدمات المتاحة</h2><p>يمكنك حجز الخدمة والتواصل مباشرة</p></div></div>
    <div class="grid grid-3">
      <?php foreach ($services as $svc): ?>
        <div class="info-card">
          <div class="iic"><?= icon('wrench', 21) ?></div>
          <h3><?= e($svc['name']) ?></h3>
          <p><?= e($svc['description']) ?></p>
          <div class="flex items-center justify-between mt-2">
            <div><strong class="price" style="font-size:14px"><?= money($svc['price']) ?></strong><div class="text-muted" style="font-size:10.5px"><?= e($svc['duration'] ?: 'حسب الخدمة') ?></div></div>
            <?php if ($store['phone']): ?><a class="btn btn-soft btn-sm" href="tel:<?= e($store['phone']) ?>">احجز الآن</a><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="grid grid-2 mt-4">
    <div class="surface surface-pad">
      <h3 style="font-size:15px;margin-bottom:8px"><?= icon('info', 18) ?> عن المتجر</h3>
      <p style="font-size:12.5px;color:var(--ink-2);line-height:1.9"><?= e($store['description'] ?: 'لا يوجد وصف لهذا المتجر.') ?></p>
      <div class="mt-2" style="display:grid;gap:6px;font-size:12px;color:var(--muted)">
        <span><?= icon('pin', 15) ?> <?= e($store['city']) ?> — <?= e($store['district']) ?> — <?= e($store['address']) ?></span>
        <?php if ($store['opens_at']): ?><span><?= icon('clock', 15) ?> من <?= e(substr($store['opens_at'], 0, 5)) ?> إلى <?= e(substr($store['closes_at'], 0, 5)) ?></span><?php endif; ?>
        <span><?= icon('truck', 15) ?> رسوم التوصيل: <?= (float)$store['delivery_fee'] > 0 ? money($store['delivery_fee']) : 'مجاني' ?></span>
      </div>
    </div>
    <div class="accordion">
      <div class="acc-item open">
        <button class="acc-head" type="button">سياسة التوصيل <?= icon('chevron-down', 18) ?></button>
        <div class="acc-body">يتم تجهيز الطلب وتوصيله خلال المدة التقديرية <?= e($store['delivery_time'] ?: 'المعلنة') ?>. يمكنك متابعة حالة الطلب من صفحة «طلباتي».</div>
      </div>
      <div class="acc-item">
        <button class="acc-head" type="button">الاستبدال والاسترجاع <?= icon('chevron-down', 18) ?></button>
        <div class="acc-body">يحق للعميل طلب الاستبدال أو الاسترجاع خلال 24 ساعة حسب حالة المنتج وسياسة المتجر، عبر التواصل مع الدعم.</div>
      </div>
      <div class="acc-item">
        <button class="acc-head" type="button">طرق الدفع <?= icon('chevron-down', 18) ?></button>
        <div class="acc-body">الدفع عند الاستلام، أو الدفع الإلكتروني عبر المحافظ ومزودي الخدمة المرخصين داخل طلقة.</div>
      </div>
    </div>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
