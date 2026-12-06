<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_login(['seller', 'provider']);
$store = seller_store($user);

// إنشاء متجر تلقائي إذا لم يوجد (حالة حساب قديم)
if (!$store && is_post() && input('action') === 'create_store') {
    check_csrf();
    $name = mb_substr((string)input('store_name', ''), 0, 140);
    $sectionId = int_input('section_id');
    if (mb_strlen($name) < 3 || !fetch_col('SELECT id FROM sections WHERE id=? AND is_active=1', [$sectionId])) {
        flash('error', 'أدخل اسم المتجر واختر القسم.');
    } else {
        q('INSERT INTO stores (owner_id, section_id, name, city, description, created_at) VALUES (?,?,?,?,?,NOW())', [$user['id'], $sectionId, $name, $user['city'] ?? 'صنعاء', '']);
        flash('success', 'تم إنشاء المتجر.'); redirect('seller/index.php');
    }
}
if (!$store) {
    $sections = get_sections(true);
    dash_header('لوحة المتجر', 'أنشئ متجرك للبدء', 'seller', 'index.php');
    ?>
    <div class="panel" style="max-width:620px"><div class="panel-head"><h3><?= icon('store', 18) ?> أنشئ متجرك</h3></div><div class="panel-body">
      <p class="text-muted" style="margin-bottom:14px;font-size:12.5px">ليس لديك متجر بعد. أنشئه الآن وابدأ بإضافة المنتجات.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create_store">
        <div class="form-group"><label class="form-label">اسم المتجر</label><input class="form-control" name="store_name" required></div>
        <div class="form-group"><label class="form-label">القسم</label><select class="form-control" name="section_id"><?php foreach ($sections as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-accent" type="submit">إنشاء المتجر</button>
      </form>
    </div></div>
    <?php dash_footer(); exit;
}

$stats = [
    'products' => (int)fetch_col('SELECT COUNT(*) FROM products WHERE store_id=?', [$store['id']]),
    'active_products' => (int)fetch_col('SELECT COUNT(*) FROM products WHERE store_id=? AND is_active=1', [$store['id']]),
    'orders' => (int)fetch_col('SELECT COUNT(*) FROM orders WHERE store_id=?', [$store['id']]),
    'pending' => (int)fetch_col("SELECT COUNT(*) FROM orders WHERE store_id=? AND status IN ('pending','confirmed','preparing')", [$store['id']]),
    'revenue' => (float)fetch_col("SELECT COALESCE(SUM(total),0) FROM orders WHERE store_id=? AND status NOT IN ('cancelled')", [$store['id']]),
];
$rows = fetch_all('SELECT DATE(created_at) d, COUNT(*) c FROM orders WHERE store_id=? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)', [$store['id']]);
$by = []; foreach ($rows as $r) $by[$r['d']] = (int)$r['c'];
$labels = []; $values = []; $names = ['Sun'=>'أحد','Mon'=>'إثن','Tue'=>'ثلا','Wed'=>'أرب','Thu'=>'خمي','Fri'=>'جمع','Sat'=>'سبت'];
for ($i=6;$i>=0;$i--) { $d=date('Y-m-d', strtotime("-$i day")); $labels[]=$names[date('D', strtotime($d))] ?? date('D', strtotime($d)); $values[]=$by[$d] ?? 0; }
$recentOrders = fetch_all('SELECT o.*, u.name AS customer FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.store_id=? ORDER BY o.created_at DESC LIMIT 6', [$store['id']]);
$topProducts = fetch_all("SELECT p.*, (SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.product_id=p.id AND o.status NOT IN ('cancelled')) AS sold FROM products p WHERE p.store_id=? ORDER BY sold DESC, p.id DESC LIMIT 5", [$store['id']]);

dash_header($store['name'], 'نظرة عامة على أداء متجرك', 'seller', 'index.php', ['labels'=>$labels,'values'=>$values]);
?>

<div class="stat-grid">
  <div class="stat-card"><div class="sic"><?= icon('package', 20) ?></div><div class="label">المنتجات</div><strong><?= $stats['products'] ?></strong><span class="trend"><?= $stats['active_products'] ?> ظاهر للزبائن</span></div>
  <div class="stat-card"><div class="sic"><?= icon('receipt', 20) ?></div><div class="label">إجمالي الطلبات</div><strong><?= $stats['orders'] ?></strong><span class="trend"><?= $stats['pending'] ?> قيد المعالجة</span></div>
  <div class="stat-card"><div class="sic"><?= icon('clock', 20) ?></div><div class="label">طلبات تحتاج إجراء</div><strong><?= $stats['pending'] ?></strong><span class="trend">جهّزها بسرعة</span></div>
  <div class="stat-card"><div class="sic"><?= icon('chart', 20) ?></div><div class="label">قيمة المبيعات</div><strong style="font-size:18px"><?= money($stats['revenue']) ?></strong><span class="trend">قبل العمولات</span></div>
</div>

<div class="dash-2col">
  <div>
    <div class="panel"><div class="panel-head"><h3><?= icon('chart', 18) ?> الطلبات آخر 7 أيام</h3></div><div class="panel-body"><div class="chart-wrap"><canvas id="salesChart"></canvas></div></div></div>
    <div class="panel"><div class="panel-head"><h3><?= icon('receipt', 18) ?> أحدث الطلبات</h3><a class="btn btn-outline btn-sm" href="<?= e(url('seller/orders.php')) ?>">كل الطلبات</a></div><div class="panel-body flush"><div class="table-wrap"><table class="table"><thead><tr><th>الطلب</th><th>العميل</th><th>الحالة</th><th>الإجمالي</th><th></th></tr></thead><tbody>
      <?php foreach ($recentOrders as $o): ?><tr><td><strong dir="ltr" style="font-size:11px"><?= e($o['order_no']) ?></strong><span><?= e(time_ago($o['created_at'])) ?></span></td><td><?= e($o['customer'] ?? 'عميل') ?></td><td><?= order_badge($o['status']) ?></td><td><strong><?= money($o['total']) ?></strong></td><td><a class="btn btn-soft btn-sm" href="<?= e(url('seller/orders.php?order=' . $o['id'])) ?>">فتح</a></td></tr><?php endforeach; ?>
    </tbody></table><?php if (!$recentOrders): ?><div class="table-empty">لا توجد طلبات بعد.</div><?php endif; ?></div></div></div>
  </div>
  <aside>
    <div class="panel"><div class="panel-head"><h3><?= icon('store', 18) ?> متجرك</h3><a class="btn btn-outline btn-sm" href="<?= e(url('seller/settings.php')) ?>">تعديل</a></div><div class="panel-body" style="display:grid;gap:8px;font-size:12.5px">
      <div class="flex items-center gap-1"><img src="<?= e(img_url($store['logo'])) ?>" alt="" style="width:44px;height:44px;border-radius:10px;object-fit:cover"><div><strong><?= e($store['name']) ?></strong><div class="text-muted" style="font-size:10.5px"><?= e($store['city']) ?><?= $store['district'] ? ' · ' . e($store['district']) : '' ?></div></div></div>
      <div class="summary-row"><span>الحالة</span><span class="badge badge-<?= $store['is_active'] ? 'success' : 'danger' ?>"><?= $store['is_active'] ? 'نشط' : 'موقوف' ?></span></div>
      <div class="summary-row"><span>الباقة</span><span class="badge badge-brand"><?= e(strtoupper($store['plan'])) ?></span></div>
      <a class="btn btn-soft btn-block" href="<?= e(store_url($store['id'])) ?>" target="_blank" rel="noopener"><?= icon('eye', 15) ?> معاينة المتجر</a>
      <a class="btn btn-accent btn-block" href="<?= e(url('seller/product-edit.php')) ?>"><?= icon('plus', 15) ?> إضافة منتج</a>
    </div></div>
    <div class="panel"><div class="panel-head"><h3><?= icon('package', 18) ?> أكثر المنتجات مبيعاً</h3></div><div class="panel-body flush"><?php foreach ($topProducts as $p): ?><div class="flex items-center gap-1" style="padding:10px 14px;border-bottom:1px solid var(--line-2)"><img src="<?= e(img_url($p['image'])) ?>" style="width:34px;height:34px;border-radius:8px;object-fit:cover"><span style="flex:1;min-width:0"><strong style="font-size:11.5px;display:block"><?= e(excerpt($p['name'], 24)) ?></strong><span class="text-muted" style="font-size:10px"><?= money($p['price']) ?></span></span><strong style="font-size:11px;color:var(--teal-700)"><?= (int)$p['sold'] ?> بيع</strong></div><?php endforeach; ?><?php if (!$topProducts): ?><div class="table-empty">أضف منتجاتك أولاً.</div><?php endif; ?></div></div>
  </aside>
</div>
<?php dash_footer(); ?>

