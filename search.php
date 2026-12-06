<?php
require_once __DIR__ . '/includes/config.php';

$q = trim((string)input('q', ''));
$type = input('type', 'all');
if (!in_array($type, ['all', 'products', 'stores', 'ads'], true)) $type = 'all';
$city = input('city', '');
$sort = input('sort', 'newest');
$pageTitle = ($q !== '' ? 'نتائج البحث عن «' . $q . '»' : 'البحث') . ' — طلقة';

$products = $stores = $ads = [];
$counts = ['products' => 0, 'stores' => 0, 'ads' => 0];

if ($q !== '' || $city !== '') {
    $like = '%' . $q . '%';
    $cityWhere = $city !== '' ? ' AND s.city = ?' : '';
    $cityParam = $city !== '' ? [$city] : [];

    $counts['products'] = (int)fetch_col(
        "SELECT COUNT(*) FROM products p JOIN stores s ON s.id=p.store_id
         WHERE p.is_active=1 AND s.is_active=1 AND (p.name LIKE ? OR p.description LIKE ? OR s.name LIKE ?)$cityWhere",
        array_merge([$like, $like, $like], $cityParam)
    );
    $counts['stores'] = (int)fetch_col(
        "SELECT COUNT(*) FROM stores s WHERE s.is_active=1 AND (s.name LIKE ? OR s.description LIKE ?)$cityWhere",
        array_merge([$like, $like], $cityParam)
    );
    $counts['ads'] = (int)fetch_col(
        "SELECT COUNT(*) FROM ads a WHERE a.status='approved' AND (a.title LIKE ? OR a.description LIKE ?)" . ($city !== '' ? ' AND a.city = ?' : ''),
        array_merge([$like, $like], $cityParam)
    );

    if (in_array($type, ['all', 'products'], true) && $counts['products']) {
        $orderP = ['newest' => 'p.is_featured DESC, p.created_at DESC', 'price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC', 'popular' => 'p.rating DESC'][$sort] ?? 'p.created_at DESC';
        $products = fetch_all(
            "SELECT p.*, s.name AS store_name, s.city AS store_city FROM products p JOIN stores s ON s.id=p.store_id
             WHERE p.is_active=1 AND s.is_active=1 AND (p.name LIKE ? OR p.description LIKE ? OR s.name LIKE ?)$cityWhere
             ORDER BY $orderP LIMIT " . ($type === 'all' ? 8 : 32),
            array_merge([$like, $like, $like], $cityParam)
        );
    }
    if (in_array($type, ['all', 'stores'], true) && $counts['stores']) {
        $stores = fetch_all(
            "SELECT s.* FROM stores s WHERE s.is_active=1 AND (s.name LIKE ? OR s.description LIKE ?)$cityWhere
             ORDER BY s.is_verified DESC, s.rating DESC LIMIT " . ($type === 'all' ? 4 : 24),
            array_merge([$like, $like], $cityParam)
        );
    }
    if (in_array($type, ['all', 'ads'], true) && $counts['ads']) {
        $orderA = ['newest' => 'a.is_featured DESC, a.created_at DESC', 'price_asc' => 'a.price ASC', 'price_desc' => 'a.price DESC', 'popular' => 'a.views DESC'][$sort] ?? 'a.created_at DESC';
        $ads = fetch_all(
            "SELECT a.* FROM ads a WHERE a.status='approved' AND (a.title LIKE ? OR a.description LIKE ?)" . ($city !== '' ? ' AND a.city = ?' : '') . "
             ORDER BY $orderA LIMIT " . ($type === 'all' ? 4 : 32),
            array_merge([$like, $like], $cityParam)
        );
    }
}

$activeNav = '';
include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">البحث</span></nav>
    <h1>ابحث في طلقة</h1>
    <form class="hero-search mt-2" action="<?= e(url('search.php')) ?>" method="get" role="search" style="max-width:660px">
      <?= icon('search', 20) ?>
      <input type="search" name="q" data-search-suggest placeholder="ابحث عن منتج، متجر، خدمة أو إعلان..." value="<?= e($q) ?>" autocomplete="off" autofocus>
      <select class="select" name="city" style="border:0;height:auto;background-color:transparent">
        <option value="">كل المدن</option>
        <?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= $city === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-accent" type="submit">بحث</button>
    </form>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if ($q === '' && $city === ''): ?>
    <div class="empty-state">
      <div class="empty-ic"><?= icon('search', 32) ?></div>
      <h3>ما الذي تبحث عنه اليوم؟</h3>
      <p>اكتب اسم منتج، متجر، خدمة أو إعلان — وستظهر لك أفضل النتائج.</p>
      <div class="chips-row" style="justify-content:center">
        <a class="chip-link" href="?q=صيدلية">صيدلية</a>
        <a class="chip-link" href="?q=مندي">مندي</a>
        <a class="chip-link" href="?q=آيفون">آيفون</a>
        <a class="chip-link" href="?q=شقة">شقة</a>
        <a class="chip-link" href="?q=مكيف">مكيف</a>
        <a class="chip-link" href="?q=سيارة">سيارة</a>
      </div>
    </div>
  <?php else: ?>
    <div class="flex items-center justify-between wrap gap-2 mb-3">
      <p style="font-size:13px" class="text-muted">نتائج «<strong style="color:var(--ink)"><?= e($q ?: 'كل المدن') ?></strong>» — <?= number_format(array_sum($counts)) ?> نتيجة</p>
      <form method="get" class="flex items-center gap-1">
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <?php if ($city): ?><input type="hidden" name="city" value="<?= e($city) ?>"><?php endif; ?>
        <select class="select" name="sort" onchange="this.form.submit()" aria-label="ترتيب النتائج">
          <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>الأحدث</option>
          <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>الأعلى تقييماً</option>
          <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>السعر: الأقل</option>
          <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>السعر: الأعلى</option>
        </select>
      </form>
    </div>

    <div class="chips-row mb-3">
      <?php foreach (['all' => 'الكل', 'products' => 'منتجات', 'stores' => 'متاجر', 'ads' => 'إعلانات'] as $key => $label): ?>
        <a class="chip-link<?= $type === $key ? ' active' : '' ?>" href="?<?= e(http_build_query(array_filter(['q' => $q, 'city' => $city, 'sort' => $sort, 'type' => $key === 'all' ? null : $key]))) ?>">
          <?= e($label) ?> <?= $key !== 'all' ? '(' . number_format($counts[$key]) . ')' : '' ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (!$products && !$stores && !$ads): ?>
      <div class="empty-state">
        <div class="empty-ic"><?= icon('alert', 30) ?></div>
        <h3>لا توجد نتائج مطابقة</h3>
        <p>جرّب كلمات بحث أخرى أو غيّر المدينة. يمكنك أيضاً تصفح الأقسام.</p>
        <a class="btn btn-primary" href="<?= e(url('categories.php')) ?>">تصفح الأقسام</a>
      </div>
    <?php endif; ?>

    <?php if ($products): ?>
      <div class="section-head"><div><h2><?= icon('package', 20) ?> منتجات (<?= number_format($counts['products']) ?>)</h2></div><a class="link-more" href="?<?= e(http_build_query(['q' => $q, 'city' => $city, 'sort' => $sort, 'type' => 'products'])) ?>">عرض الكل <?= icon('arrow-left', 14) ?></a></div>
      <div class="grid grid-4"><?php foreach ($products as $p): ?><?= render_product_card($p) ?><?php endforeach; ?></div>
    <?php endif; ?>

    <?php if ($stores): ?>
      <div class="section-head mt-3"><div><h2><?= icon('store', 20) ?> متاجر ومقدمو خدمات (<?= number_format($counts['stores']) ?>)</h2></div><a class="link-more" href="?<?= e(http_build_query(['q' => $q, 'city' => $city, 'sort' => $sort, 'type' => 'stores'])) ?>">عرض الكل <?= icon('arrow-left', 14) ?></a></div>
      <div class="grid grid-stores"><?php foreach ($stores as $s): ?><?= render_store_card($s) ?><?php endforeach; ?></div>
    <?php endif; ?>

    <?php if ($ads): ?>
      <div class="section-head mt-3"><div><h2><?= icon('megaphone', 20) ?> إعلانات (<?= number_format($counts['ads']) ?>)</h2></div><a class="link-more" href="?<?= e(http_build_query(['q' => $q, 'city' => $city, 'sort' => $sort, 'type' => 'ads'])) ?>">عرض الكل <?= icon('arrow-left', 14) ?></a></div>
      <div class="grid grid-4"><?php foreach ($ads as $a): ?><?= render_ad_card($a) ?><?php endforeach; ?></div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
