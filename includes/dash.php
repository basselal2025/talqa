<?php
/**
 * طلقة — قالب مشترك للوحات التحكم (إدارة / متجر / مندوب)
 */
declare(strict_types=1);

function dash_nav_items(string $panel): array
{
    if ($panel === 'admin') {
        return [
            'الرئيسية' => [
                ['index.php', 'chart', 'نظرة عامة'],
            ],
            'العمليات' => [
                ['orders.php', 'receipt', 'الطلبات'],
                ['ads.php', 'megaphone', 'الإعلانات'],
                ['reports.php', 'alert', 'البلاغات'],
                ['complaints.php', 'headset', 'الشكاوى'],
            ],
            'المحتوى' => [
                ['sections.php', 'grid', 'الأقسام'],
                ['categories.php', 'layers', 'التصنيفات'],
                ['stores.php', 'store', 'المتاجر'],
                ['products.php', 'package', 'المنتجات'],
            ],
            'الحسابات والمالية' => [
                ['users.php', 'users', 'المستخدمون'],
                ['couriers.php', 'bike', 'المندوبون'],
                ['wallets.php', 'wallet', 'المحافظ'],
                ['subscriptions.php', 'calendar', 'الاشتراكات'],
            ],
            'النظام' => [
                ['settings.php', 'settings', 'الإعدادات'],
            ],
        ];
    }
    if ($panel === 'seller') {
        return [
            'لوحة المتجر' => [
                ['index.php', 'chart', 'نظرة عامة'],
                ['products.php', 'package', 'منتجاتي'],
                ['orders.php', 'receipt', 'طلباتي'],
                ['settings.php', 'settings', 'إعدادات المتجر'],
            ],
        ];
    }
    return [
        'لوحة المندوب' => [
            ['index.php', 'bike', 'مهماتي'],
        ],
    ];
}

function dash_header(string $title, string $subtitle, string $panel, string $active = 'index.php', ?array $chartData = null): array
{
    $roles = $panel === 'admin' ? ['admin'] : ($panel === 'seller' ? ['seller', 'provider'] : ['courier']);
    $user = require_login($roles);
    $pageTitle = $title . ' — طلقة';
    $nav = dash_nav_items($panel);
    $sellerStores = $panel === 'seller' ? seller_stores($user) : [];
    $activeStoreId = (int)($_SESSION['seller_store_id'] ?? 0);
    $GLOBALS['dash_extra_scripts'] = '';
    if ($chartData !== null) {
        $json = json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $GLOBALS['dash_extra_scripts'] = '<script>window.talqaChartData=' . $json . ';</script>';
    }
    ?>
    <!doctype html>
    <html lang="ar" dir="rtl">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#071f32">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=1.1">
    </head>
    <body data-base="<?= e(BASE_URL) ?>">
    <div class="dash">
      <aside class="dash-side">
        <a class="dash-brand" href="<?= e(url('index.php')) ?>">
          <span class="brand-mark">ط</span>
          <span><strong>طلقة</strong><small><?= $panel === 'admin' ? 'لوحة إدارة النظام' : ($panel === 'seller' ? 'لوحة المتجر / مقدم الخدمة' : 'لوحة المندوب') ?></small></span>
        </a>
        <nav class="dash-nav" aria-label="قائمة اللوحة">
          <?php foreach ($nav as $label => $items): ?>
            <div class="dash-nav-label"><?= e($label) ?></div>
            <?php foreach ($items as [$file, $ico, $text]): ?>
              <a class="<?= $active === $file ? 'active' : '' ?>" href="<?= e(url($panel . '/' . $file)) ?>"><?= icon($ico, 17) ?><span><?= e($text) ?></span></a>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </nav>
        <div class="dash-side-foot">
          <a class="dash-nav" href="<?= e(url('index.php')) ?>" style="display:flex;padding:9px 11px;color:#a9bfd1;font-size:12.5px;text-decoration:none"><?= icon('external', 17) ?> العودة للموقع</a>
          <div class="dash-user">
            <span class="avatar"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
            <span><strong><?= e(excerpt($user['name'], 16)) ?></strong><span><?= e(user_role_label($user['role'])) ?></span></span>
          </div>
          <form method="post" action="<?= e(url('logout.php')) ?>" style="margin-top:6px"><?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-block" style="justify-content:flex-start;color:#fda4af" type="submit"><?= icon('logout', 15) ?> خروج</button></form>
        </div>
      </aside>

      <div class="dash-main">
        <header class="dash-top">
          <button class="dash-toggle" type="button" aria-label="القائمة"><?= icon('menu', 20) ?></button>
          <div>
            <h1><?= e($title) ?></h1>
            <span class="sub"><?= e($subtitle) ?></span>
          </div>
          <div class="dash-top-actions">
            <?php if (count($sellerStores) > 1): ?>
              <form method="get" style="margin:0">
                <select class="form-control" name="store" onchange="this.form.submit()" aria-label="تبديل المتجر" style="height:34px;font-size:11.5px;padding:4px 10px;max-width:200px">
                  <?php foreach ($sellerStores as $ss): ?>
                    <option value="<?= (int)$ss['id'] ?>"<?= $activeStoreId === (int)$ss['id'] ? ' selected' : '' ?>><?= e($ss['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            <?php endif; ?>
            <span class="chip chip-sm"><?= icon('shield', 13) ?> <?= e(user_role_label($user['role'])) ?></span>
            <a class="btn btn-light btn-sm" href="<?= e(url('account.php')) ?>"><?= icon('user', 15) ?> حسابي</a>
          </div>
        </header>

        <div class="container flash-wrap" style="max-width:none">
          <?php foreach (get_flashes() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" data-auto role="alert">
              <?= icon($flash['type'] === 'success' ? 'check-circle' : 'alert', 18) ?>
              <span><?= e($flash['message']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <main class="dash-content">
    <?php
    return $user;
}

function dash_footer(): void
{
    ?>
        </main>
      </div>
    </div>
    <script src="<?= e(asset('js/app.js')) ?>?v=1.1" defer></script>
    <?= $GLOBALS['dash_extra_scripts'] ?? '' ?>
    </body>
    </html>
    <?php
}

function dash_table_search(string $target = '#mainTable'): string
{
    return '<input class="form-control" type="search" data-table-search="' . e($target) . '" placeholder="بحث سريع في الجدول..." aria-label="بحث في الجدول" style="max-width:280px">';
}

function dash_pagination(int $page, int $pages, array $query = []): string
{
    return pagination($page, $pages, $query);
}
