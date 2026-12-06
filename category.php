<?php
require_once __DIR__ . '/includes/config.php';

$slug = (string)input('section', '');
$section = $slug ? get_section_by_slug($slug) : null;
if (!$section || !(int)$section['is_active']) {
    http_response_code(404);
    $pageTitle = 'القسم غير متوفر — طلقة';
    include ROOT_PATH . '/includes/header.php';
    echo '<div class="container" style="padding:60px 20px"><div class="empty-state"><div class="empty-ic">' . icon('alert', 32) . '</div><h3>هذا القسم غير متوفر حالياً</h3><p>قد يكون القسم متوقفاً مؤقتاً من الإدارة. جرّب قسماً آخر.</p><a class="btn btn-primary" href="' . e(url('categories.php')) . '">تصفّح الأقسام</a></div></div>';
    include ROOT_PATH . '/includes/footer.php';
    exit;
}

$activeNav = $section['slug'];
$pageTitle = $section['name'] . ' — ' . setting('site_name', 'طلقة');
$pageDesc = $section['description'] ?: $section['name'];

$categories = fetch_all('SELECT * FROM categories WHERE section_id = ? AND is_active = 1 ORDER BY sort_order', [$section['id']]);
$catFilter = int_input('cat');
$cityFilter = input('city', '');
$qFilter = trim((string)input('q', ''));
$minPrice = input('min', '');
$maxPrice = input('max', '');
$sort = input('sort', 'newest');
$page = max(1, int_input('page', 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;
$type = $section['type'];

$where = ['1=1'];
$params = [];
$from = '';
$select = '*';
$order = 'created_at DESC';
$countSql = '';

if ($type === 'ads') {
    $from = 'ads a';
    $select = 'a.*';
    $where[] = "a.status = 'approved'";
    $where[] = 'a.created_at >= (NOW() - INTERVAL 90 DAY)';
    $where[] = 'a.section_id = ?';
    $params[] = $section['id'];
    if ($catFilter) { $where[] = 'a.category_id = ?'; $params[] = $catFilter; }
    if ($cityFilter) { $where[] = 'a.city = ?'; $params[] = $cityFilter; }
    if ($minPrice !== '') { $where[] = 'a.price >= ?'; $params[] = (float)$minPrice; }
    if ($maxPrice !== '') { $where[] = 'a.price <= ?'; $params[] = (float)$maxPrice; }
    if ($qFilter !== '') { $where[] = '(a.title LIKE ? OR a.description LIKE ?)'; $params[] = "%$qFilter%"; $params[] = "%$qFilter%"; }
    $orderMap = ['newest' => 'a.is_featured DESC, a.created_at DESC', 'price_asc' => 'a.price ASC', 'price_desc' => 'a.price DESC', 'popular' => 'a.views DESC'];
    $order = $orderMap[$sort] ?? $orderMap['newest'];
    $countSql = 'SELECT COUNT(*) FROM ads a WHERE ' . implode(' AND ', $where);
} elseif ($type === 'stores' || $type === 'services') {
    $from = 'stores s';
    $select = 's.*, sec.name AS section_name';
    $where[] = 's.is_active = 1';
    $where[] = 's.section_id = ?';
    $params[] = $section['id'];
    if ($catFilter) { $where[] = 's.category_id = ?'; $params[] = $catFilter; }
    if ($cityFilter) { $where[] = 's.city = ?'; $params[] = $cityFilter; }
    if ($qFilter !== '') { $where[] = '(s.name LIKE ? OR s.description LIKE ?)'; $params[] = "%$qFilter%"; $params[] = "%$qFilter%"; }
    $orderMap = ['newest' => 's.is_verified DESC, s.rating DESC', 'price_asc' => 's.delivery_fee ASC', 'price_desc' => 's.delivery_fee DESC', 'popular' => 's.reviews_count DESC'];
    $order = $orderMap[$sort] ?? $orderMap['newest'];
    $join = ' JOIN sections sec ON sec.id = s.section_id';
    $countSql = 'SELECT COUNT(*) FROM stores s' . $join . ' WHERE ' . implode(' AND ', $where);
} else {
    $from = 'products p JOIN stores s ON s.id = p.store_id';
    $select = 'p.*, s.name AS store_name, s.city AS store_city, s.section_id';
    $where[] = 'p.is_active = 1';
    $where[] = 's.is_active = 1';
    $where[] = 's.section_id = ?';
    $params[] = $section['id'];
    if ($catFilter) { $where[] = 'p.category_id = ?'; $params[] = $catFilter; }
    if ($cityFilter) { $where[] = 's.city = ?'; $params[] = $cityFilter; }
    if ($minPrice !== '') { $where[] = 'p.price >= ?'; $params[] = (float)$minPrice; }
    if ($maxPrice !== '') { $where[] = 'p.price <= ?'; $params[] = (float)$maxPrice; }
    if ($qFilter !== '') { $where[] = '(p.name LIKE ? OR p.description LIKE ? OR s.name LIKE ?)'; $params[] = "%$qFilter%"; $params[] = "%$qFilter%"; $params[] = "%$qFilter%"; }
    $orderMap = ['newest' => 'p.is_featured DESC, p.created_at DESC', 'price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC', 'popular' => 'p.rating DESC'];
    $order = $orderMap[$sort] ?? $orderMap['newest'];
    $countSql = 'SELECT COUNT(*) FROM products p JOIN stores s ON s.id = p.store_id WHERE ' . implode(' AND ', $where);
}

$joinSql = $join ?? '';
$total = $type === 'delivery' || $type === 'wallet' ? 0 : (int)fetch_col($countSql, $params);
$pages = max(1, (int)ceil($total / $perPage));
$rows = [];
if ($type !== 'delivery' && $type !== 'wallet') {
    $rows = fetch_all(
        "SELECT $select FROM $from $joinSql WHERE " . implode(' AND ', $where) . " ORDER BY $order LIMIT $perPage OFFSET $offset",
        $params
    );
}

$extraProducts = [];
if (in_array($type, ['stores', 'services'], true) && $rows) {
    $storeIds = array_column($rows, 'id');
    $in = implode(',', array_fill(0, count($storeIds), '?'));
    $extraProducts = fetch_all("SELECT p.*, s.name AS store_name FROM products p JOIN stores s ON s.id=p.store_id WHERE p.store_id IN ($in) AND p.is_active=1 ORDER BY p.is_featured DESC, p.rating DESC LIMIT 8", $storeIds);
}
$extraServices = [];
if ($type === 'services' && $rows) {
    $storeIds = array_column($rows, 'id');
    $in = implode(',', array_fill(0, count($storeIds), '?'));
    $extraServices = fetch_all("SELECT sv.*, s.name AS store_name, s.city, s.phone, s.whatsapp FROM services sv JOIN stores s ON s.id=sv.store_id WHERE sv.store_id IN ($in) AND sv.is_active=1 ORDER BY sv.id LIMIT 8", $storeIds);
}

$queryBase = array_filter(['section' => $slug, 'cat' => $catFilter ?: null, 'city' => $cityFilter ?: null, 'q' => $qFilter ?: null, 'min' => $minPrice !== '' ? $minPrice : null, 'max' => $maxPrice !== '' ? $maxPrice : null, 'sort' => $sort]);

include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb">
      <a href="<?= e(url('index.php')) ?>">الرئيسية</a>
      <span class="sep">/</span>
      <a href="<?= e(url('categories.php')) ?>">الأقسام</a>
      <span class="sep">/</span>
      <span class="current"><?= e($section['name']) ?></span>
    </nav>
    <h1><?= icon($section['icon'], 26) ?> <?= e($section['name']) ?></h1>
    <p><?= e($section['description']) ?></p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if ($type === 'delivery'): ?>
    <div class="surface surface-pad mb-3" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
      <div class="empty-ic" style="margin:0"><?= icon('truck', 30) ?></div>
      <div style="flex:1;min-width:240px">
        <h2 style="font-size:20px;margin-bottom:4px">اطلب مندوباً لكل ما تحتاجه</h2>
        <p class="text-muted" style="font-size:13px">حدّد نقطة الاستلام والتسليم، اعرف السعر التقديري فوراً، وتابع المندوب على الخريطة حتى يصل.</p>
      </div>
      <a class="btn btn-accent btn-lg" href="<?= e(url('delivery.php')) ?>"><?= icon('bike', 18) ?> ابدأ الطلب</a>
    </div>
    <div class="info-grid">
      <div class="info-card"><div class="iic"><?= icon('package', 21) ?></div><h3>طرود ومشتريات</h3><p>أرسل أو استلم أي شيء داخل المدينة: وثائق، طرود، مفاتيح، مشتريات.</p></div>
      <div class="info-card"><div class="iic"><?= icon('utensils', 21) ?></div><h3>توصيل طعام</h3><p>اطلب من مطعمك المفضل وسيصلك ساخناً مع مندوب طلقة.</p></div>
      <div class="info-card"><div class="iic"><?= icon('shield', 21) ?></div><h3>مندوب موثّق</h3><p>جميع المندوبين يتم التحقق منهم، مع تتبّع وتقييم بعد كل توصيل.</p></div>
    </div>
  <?php elseif ($type === 'wallet'): ?>
    <div class="surface surface-pad text-center" style="padding:50px 20px">
      <div class="empty-ic" style="margin:auto auto 14px"><?= icon('wallet', 32) ?></div>
      <h2 style="font-size:22px">محفظة طلقة</h2>
      <p class="text-muted" style="max-width:480px;margin:6px auto 18px">تابع رصيدك، سجل معاملاتك، وادفع طلباتك إلكترونياً بأمان. الدفع الإلكتروني يتم عبر مزودي خدمة مرخصين.</p>
      <a class="btn btn-accent" href="<?= e(url('wallet.php')) ?>">فتح محفظتي</a>
    </div>
  <?php else: ?>
    <div class="toolbar">
      <form method="get" class="flex wrap items-center gap-1" style="flex:1">
        <input type="hidden" name="section" value="<?= e($section['slug']) ?>">
        <div class="input-icon" style="max-width:240px">
          <?= icon('search', 17) ?>
          <input class="input" type="search" name="q" placeholder="ابحث داخل <?= e($section['name']) ?>..." value="<?= e($qFilter) ?>">
        </div>
        <select class="select" name="cat" aria-label="التصنيف">
          <option value="">كل التصنيفات</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>"<?= $catFilter === (int)$cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select class="select" name="city" aria-label="المدينة">
          <option value="">كل المدن</option>
          <?php foreach (settings_cities() as $city): ?>
            <option value="<?= e($city) ?>"<?= $cityFilter === $city ? ' selected' : '' ?>><?= e($city) ?></option>
          <?php endforeach; ?>
        </select>
        <select class="select" name="sort" aria-label="الترتيب">
          <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>الأحدث</option>
          <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>الأعلى تقييماً</option>
          <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>السعر: الأقل أولاً</option>
          <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>السعر: الأعلى أولاً</option>
        </select>
        <button class="btn btn-primary btn-sm" type="submit"><?= icon('filter', 15) ?> تصفية</button>
        <?php if ($catFilter || $cityFilter || $qFilter || $minPrice !== '' || $maxPrice !== ''): ?>
          <a class="btn btn-ghost btn-sm" style="color:var(--muted);border-color:var(--line)" href="<?= e(section_url($section['slug'])) ?>">مسح</a>
        <?php endif; ?>
      </form>
    </div>

    <?php if ($categories): ?>
      <div class="chips-row mb-3">
        <a class="chip-link<?= !$catFilter ? ' active' : '' ?>" href="?section=<?= e($section['slug']) ?>">الكل</a>
        <?php foreach ($categories as $cat): ?>
          <a class="chip-link<?= $catFilter === (int)$cat['id'] ? ' active' : '' ?>" href="?section=<?= e($section['slug']) ?>&cat=<?= (int)$cat['id'] ?>"><?= e(category_emoji($cat['name'])) ?> <?= e($cat['name']) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="flex items-center justify-between mb-2 wrap gap-2">
      <p class="text-muted" style="font-size:12.5px"><?= number_format($total) ?> نتيجة<?= $qFilter ? ' عن «' . e($qFilter) . '»' : '' ?></p>
      <span class="chip chip-sm"><?= icon('shield', 13) ?> نتائج موثوقة من طلقة</span>
    </div>

    <?php if (!$rows): ?>
      <div class="empty-state">
        <div class="empty-ic"><?= icon('search', 30) ?></div>
        <h3>لا توجد نتائج مطابقة</h3>
        <p>جرّب تغيير كلمات البحث أو إزالة بعض الفلاتر.</p>
        <a class="btn btn-primary" href="<?= e(section_url($section['slug'])) ?>">عرض كل <?= e($section['name']) ?></a>
      </div>
    <?php else: ?>
      <?php if ($type === 'ads'): ?>
        <div class="grid grid-4">
          <?php foreach ($rows as $ad): ?><?= render_ad_card($ad) ?><?php endforeach; ?>
        </div>
      <?php elseif ($type === 'stores' || $type === 'services'): ?>
        <div class="grid grid-stores">
          <?php foreach ($rows as $store): ?><?= render_store_card($store) ?><?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="grid grid-4">
          <?php foreach ($rows as $product): ?><?= render_product_card($product) ?><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?= pagination($page, $pages, array_merge(['section' => $section['slug']], $queryBase)) ?>
    <?php endif; ?>

    <?php if ($extraProducts): ?>
      <div class="section-head mt-4">
        <div><h2><?= icon('trending', 21) ?> الأكثر طلباً في <?= e($section['name']) ?></h2></div>
      </div>
      <div class="grid grid-4">
        <?php foreach (array_slice($extraProducts, 0, 4) as $product): ?><?= render_product_card($product) ?><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($extraServices): ?>
      <div class="section-head mt-4">
        <div><h2><?= icon('wrench', 21) ?> خدمات متاحة للحجز</h2><p>اطلب الخدمة مباشرة من مقدمها</p></div>
      </div>
      <div class="grid grid-3">
        <?php foreach ($extraServices as $svc): ?>
          <div class="info-card">
            <div class="flex items-center gap-2 mb-2">
              <div class="iic" style="margin:0;width:38px;height:38px"><?= icon('wrench', 18) ?></div>
              <div><h3 style="margin:0"><?= e($svc['name']) ?></h3><span class="text-muted" style="font-size:10.5px"><?= e($svc['store_name']) ?></span></div>
            </div>
            <p><?= e(excerpt($svc['description'], 80)) ?></p>
            <div class="flex items-center justify-between mt-2">
              <strong class="price" style="font-size:14px"><?= money($svc['price']) ?></strong>
              <a class="btn btn-soft btn-sm" href="tel:<?= e($svc['phone']) ?>"><?= icon('phone', 14) ?> احجز</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
