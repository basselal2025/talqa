<?php
require_once __DIR__ . '/includes/config.php';
$activeNav = 'categories';
$pageTitle = 'كل الأقسام والتصنيفات — طلقة';
$pageDesc = 'استعرض جميع أقسام طلقة: التسوق، المطاعم، الصحة، السيارات، العقارات، الخدمات، الإعلانات والتوصيل.';

$sections = get_sections(true);
$allCats = fetch_all('SELECT c.*, s.slug AS section_slug FROM categories c JOIN sections s ON s.id = c.section_id WHERE c.is_active = 1 AND s.is_active = 1 ORDER BY c.sort_order');
$catsBySection = [];
foreach ($allCats as $cat) {
    $catsBySection[$cat['section_id']][] = $cat;
}

include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">الأقسام</span></nav>
    <h1>كل الأقسام والتصنيفات</h1>
    <p>كل ما تحتاجه في طلقة — تصفّح الأقسام واختر ما تبحث عنه.</p>
    <form class="hero-search mt-3" action="<?= e(url('search.php')) ?>" method="get" style="max-width:560px">
      <?= icon('search', 19) ?>
      <input type="search" name="q" placeholder="ابحث عن أي شيء..." aria-label="بحث" autocomplete="off">
      <button class="btn btn-accent" type="submit">بحث</button>
    </form>
  </div>
</section>

<div class="container" style="padding-top:26px">
  <?= render_section_cards($sections) ?>

  <div class="section-head mt-4">
    <div><h2><?= icon('layers', 22) ?> التصنيفات حسب القسم</h2><p>اختر القسم ثم التصنيف الذي تريده</p></div>
  </div>

  <div class="grid grid-2" style="gap:16px">
    <?php foreach ($sections as $section): ?>
      <div class="surface surface-pad">
        <div class="flex items-center gap-2 mb-2">
          <span class="tile-icon" style="width:42px;height:42px;border-radius:12px;background:color-mix(in srgb, <?= e($section['color']) ?> 12%, #fff);color:<?= e($section['color']) ?>;margin:0"><?= icon($section['icon'], 21) ?></span>
          <div style="flex:1">
            <h3 style="font-size:15px"><a href="<?= e(section_url($section['slug'])) ?>"><?= e($section['name']) ?></a></h3>
            <span class="text-muted" style="font-size:11px"><?= e($section['description']) ?></span>
          </div>
          <a class="link-more" href="<?= e(section_url($section['slug'])) ?>">فتح <?= icon('chevron-left', 14) ?></a>
        </div>
        <?php if (!empty($catsBySection[$section['id']])): ?>
          <div class="chips-row">
            <?php foreach ($catsBySection[$section['id']] as $cat): ?>
              <a class="chip-link" href="<?= e(url('category.php?section=' . $section['slug'] . '&cat=' . $cat['id'])) ?>"><?= e(category_emoji($cat['name'])) ?> <?= e($cat['name']) ?></a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <a class="btn btn-soft btn-sm" href="<?= e(section_url($section['slug'])) ?>">اكتشف القسم</a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="surface surface-pad mt-4 flex items-center gap-3 wrap">
    <div class="empty-ic" style="margin:0;width:56px;height:56px"><?= icon('sparkles', 25) ?></div>
    <div style="flex:1;min-width:220px">
      <h3 style="font-size:16px">لم تجد ما تبحث عنه؟</h3>
      <p class="text-muted" style="font-size:12px">أخبرنا ما تحتاجه وسنعمل على إضافته إلى طلقة.</p>
    </div>
    <a class="btn btn-primary" href="https://wa.me/<?= e(preg_replace('/\D/', '', setting('support_whatsapp', '967777000000'))) ?>" target="_blank" rel="noopener"><?= icon('headset', 17) ?> تواصل معنا</a>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
