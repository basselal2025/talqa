<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

$stats = [
    'users' => (int)fetch_col('SELECT COUNT(*) FROM users'),
    'stores' => (int)fetch_col('SELECT COUNT(*) FROM stores WHERE is_active=1'),
    'products' => (int)fetch_col('SELECT COUNT(*) FROM products'),
    'orders_today' => (int)fetch_col('SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()'),
    'orders_all' => (int)fetch_col('SELECT COUNT(*) FROM orders'),
    'revenue' => (float)fetch_col("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status IN ('paid','unpaid') AND status NOT IN ('cancelled')"),
    'commission' => (float)fetch_col('SELECT COALESCE(SUM(commission),0) FROM orders WHERE status NOT IN (\'cancelled\')'),
    'pending_ads' => (int)fetch_col("SELECT COUNT(*) FROM ads WHERE status='pending'"),
    'open_reports' => (int)fetch_col("SELECT COUNT(*) FROM reports WHERE status='open'"),
    'wallets' => (float)fetch_col('SELECT COALESCE(SUM(wallet),0) FROM users'),
];

$rows = fetch_all('SELECT DATE(created_at) AS d, COUNT(*) AS c, COALESCE(SUM(total),0) AS s FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)');
$byDate = [];
foreach ($rows as $r) { $byDate[$r['d']] = $r; }
$dayNames = ['الأحد' => 'أحد', 'الاثنين' => 'إثن', 'الثلاثاء' => 'ثلا', 'الأربعاء' => 'أرب', 'الخميس' => 'خمي', 'الجمعة' => 'جمع', 'السبت' => 'سبت'];
$labels = [];
$values = [];
$revenueValues = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime('-' . $i . ' day'));
    $labels[] = $dayNames[date('l', strtotime($date))] ?? date('D', strtotime($date));
    $values[] = (int)($byDate[$date]['c'] ?? 0);
    $revenueValues[] = (float)($byDate[$date]['s'] ?? 0);
}

$recentOrders = fetch_all('SELECT o.*, u.name AS customer FROM orders o LEFT JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 6');
$pendingAds = fetch_all("SELECT a.*, s.name AS section_name FROM ads a JOIN sections s ON s.id=a.section_id WHERE a.status='pending' ORDER BY a.created_at DESC LIMIT 5");
$topStores = fetch_all('SELECT s.*, (SELECT COUNT(*) FROM orders o WHERE o.store_id=s.id) AS orders_count FROM stores s ORDER BY orders_count DESC, s.rating DESC LIMIT 5');

$chartData = ['labels' => $labels, 'values' => $values];
dash_header('نظرة عامة', 'ملخص ما يحدث في طلقة اليوم', 'admin', 'index.php', $chartData);
?>

<div class="stat-grid">
  <div class="stat-card"><div class="sic"><?= icon('users', 20) ?></div><div class="label">إجمالي المستخدمين</div><strong><?= number_format($stats['users']) ?></strong><span class="trend"><?= icon('trending', 12) ?> منصة نشطة</span></div>
  <div class="stat-card"><div class="sic"><?= icon('store', 20) ?></div><div class="label">متاجر نشطة</div><strong><?= number_format($stats['stores']) ?></strong><span class="trend"><?= icon('check-circle', 12) ?> <?= (int)fetch_col('SELECT COUNT(*) FROM stores WHERE is_verified=1') ?> موثّق</span></div>
  <div class="stat-card"><div class="sic"><?= icon('receipt', 20) ?></div><div class="label">طلبات اليوم</div><strong><?= number_format($stats['orders_today']) ?></strong><span class="trend"><?= icon('clock', 12) ?> من <?= number_format($stats['orders_all']) ?> طلب</span></div>
  <div class="stat-card"><div class="sic"><?= icon('chart', 20) ?></div><div class="label">قيمة الطلبات</div><strong style="font-size:18px"><?= money($stats['revenue']) ?></strong><span class="trend">عمولة طلقة: <?= money($stats['commission']) ?></span></div>
</div>

<div class="dash-2col">
  <div>
    <div class="panel">
      <div class="panel-head"><h3><?= icon('chart', 18) ?> الطلبات خلال آخر 7 أيام</h3><span class="chip chip-sm" style="margin-inline-start:auto">تحديث مباشر</span></div>
      <div class="panel-body">
        <div class="chart-wrap"><canvas id="salesChart"></canvas></div>
        <div class="legend mt-2"><span><i style="background:#0d9488"></i> عدد الطلبات</span><span><i style="background:#6366f1"></i> إجمالي المبيعات: <?= money(array_sum($revenueValues)) ?></span></div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h3><?= icon('receipt', 18) ?> أحدث الطلبات</h3><a class="btn btn-outline btn-sm" href="<?= e(url('admin/orders.php')) ?>">كل الطلبات</a></div>
      <div class="panel-body flush">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>رقم الطلب</th><th>العميل</th><th>النوع</th><th>الحالة</th><th>الإجمالي</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recentOrders as $o): ?>
                <tr>
                  <td><strong dir="ltr" style="font-size:11px"><?= e($o['order_no']) ?></strong><span><?= e(time_ago($o['created_at'])) ?></span></td>
                  <td><?= e($o['customer'] ?? 'زائر') ?></td>
                  <td><?= e(['product' => 'منتجات', 'food' => 'مطاعم', 'delivery' => 'توصيل', 'service' => 'خدمة'][$o['type']] ?? $o['type']) ?></td>
                  <td><?= order_badge($o['status']) ?></td>
                  <td><strong><?= money($o['total']) ?></strong></td>
                  <td><a class="btn btn-soft btn-sm" href="<?= e(url('admin/orders.php?order=' . $o['id'])) ?>">إدارة</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <aside>
    <div class="panel">
      <div class="panel-head"><h3><?= icon('megaphone', 18) ?> إعلانات تحت المراجعة</h3><a class="btn btn-outline btn-sm" href="<?= e(url('admin/ads.php')) ?>">مراجعة</a></div>
      <div class="panel-body" style="display:grid;gap:8px">
        <?php foreach ($pendingAds as $a): ?>
          <a href="<?= e(url('admin/ads.php?ad=' . $a['id'])) ?>" class="flex items-center justify-between gap-1" style="padding:9px;border:1px solid var(--line-2);border-radius:10px">
            <span><strong style="font-size:11.5px"><?= e(excerpt($a['title'], 32)) ?></strong><span class="text-muted" style="display:block;font-size:10px"><?= e($a['section_name']) ?> · <?= e(time_ago($a['created_at'])) ?></span></span>
            <span class="badge badge-warn">جديد</span>
          </a>
        <?php endforeach; ?>
        <?php if (!$pendingAds): ?><p class="text-muted" style="font-size:12px">لا توجد إعلانات معلّقة 👏</p><?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h3><?= icon('alert', 18) ?> تنبيهات تحتاج انتباهك</h3></div>
      <div class="panel-body" style="display:grid;gap:9px;font-size:12px">
        <a class="flex items-center justify-between" href="<?= e(url('admin/ads.php')) ?>"><span><?= icon('megaphone', 15) ?> إعلانات معلّقة</span><strong class="badge badge-warn"><?= $stats['pending_ads'] ?></strong></a>
        <a class="flex items-center justify-between" href="<?= e(url('admin/reports.php')) ?>"><span><?= icon('flag', 15) ?> بلاغات مفتوحة</span><strong class="badge badge-danger"><?= $stats['open_reports'] ?></strong></a>
        <a class="flex items-center justify-between" href="<?= e(url('admin/wallets.php')) ?>"><span><?= icon('wallet', 15) ?> محافظ المستخدمين</span><strong class="badge badge-brand"><?= money($stats['wallets']) ?></strong></a>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h3><?= icon('trending', 18) ?> أكثر المتاجر طلباً</h3></div>
      <div class="panel-body flush">
        <?php foreach ($topStores as $i => $s): ?>
          <div class="flex items-center gap-1" style="padding:10px 14px;border-bottom:1px solid var(--line-2)">
            <span class="avatar" style="width:28px;height:28px;font-size:11px"><?= $i + 1 ?></span>
            <span style="flex:1;min-width:0"><strong style="font-size:11.5px;display:block"><?= e(excerpt($s['name'], 26)) ?></strong><span class="text-muted" style="font-size:10px"><?= e($s['city']) ?></span></span>
            <strong style="font-size:11px;color:var(--teal-700)"><?= (int)$s['orders_count'] ?> طلب</strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </aside>
</div>

<?php dash_footer(); ?>
