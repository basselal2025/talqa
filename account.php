<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();
$pageTitle = 'حسابي — طلقة';

if (is_post() && input('action') === 'profile') {
    check_csrf();
    $name = mb_substr((string)input('name', ''), 0, 120);
    $city = mb_substr((string)input('city', ''), 0, 80);
    $district = mb_substr((string)input('district', ''), 0, 80);
    $email = mb_substr((string)input('email', ''), 0, 160);
    if (mb_strlen($name) < 3) {
        flash('error', 'الاسم قصير جداً.');
    } else {
        q('UPDATE users SET name=?, city=?, district=?, email=? WHERE id=?', [$name, $city, $district, $email ?: null, $user['id']]);
        flash('success', 'تم تحديث بيانات الحساب.');
    }
    redirect('account.php');
}
if (is_post() && input('action') === 'password') {
    check_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $fresh = fetch_one('SELECT password_hash FROM users WHERE id=?', [$user['id']]);
    if (!password_verify($current, $fresh['password_hash'])) flash('error', 'كلمة المرور الحالية غير صحيحة.');
    elseif (mb_strlen($new) < 6) flash('error', 'كلمة المرور الجديدة قصيرة.');
    elseif ($new !== $confirm) flash('error', 'كلمتا المرور غير متطابقتين.');
    else {
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        flash('success', 'تم تغيير كلمة المرور.');
    }
    redirect('account.php');
}

$user = current_user();
$stats = [
    'orders' => (int)fetch_col('SELECT COUNT(*) FROM orders WHERE user_id=?', [$user['id']]),
    'active_orders' => (int)fetch_col("SELECT COUNT(*) FROM orders WHERE user_id=? AND status NOT IN ('delivered','cancelled')", [$user['id']]),
    'favorites' => (int)fetch_col('SELECT COUNT(*) FROM favorites WHERE user_id=?', [$user['id']]),
    'ads' => (int)fetch_col('SELECT COUNT(*) FROM ads WHERE user_id=?', [$user['id']]),
];
$recentOrders = fetch_all('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 5', [$user['id']]);
$recentTx = fetch_all('SELECT * FROM transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 6', [$user['id']]);

include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">حسابي</span></nav>
    <h1><?= icon('user', 26) ?> مرحباً، <?= e($user['name']) ?></h1>
    <p>إدارة حسابك، طلباتك، محفظتك وإعلاناتك من مكان واحد.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <div class="stat-grid" style="margin-bottom:18px">
    <div class="stat-card"><div class="sic"><?= icon('receipt', 20) ?></div><div class="label">إجمالي الطلبات</div><strong><?= $stats['orders'] ?></strong></div>
    <div class="stat-card"><div class="sic"><?= icon('truck', 20) ?></div><div class="label">طلبات نشطة</div><strong><?= $stats['active_orders'] ?></strong></div>
    <div class="stat-card"><div class="sic"><?= icon('heart', 20) ?></div><div class="label">المفضلة</div><strong><?= $stats['favorites'] ?></strong></div>
    <div class="stat-card"><div class="sic"><?= icon('wallet', 20) ?></div><div class="label">رصيد المحفظة</div><strong style="font-size:18px"><?= money($user['wallet']) ?></strong></div>
  </div>

  <div class="dash-2col">
    <div>
      <div class="panel">
        <div class="panel-head"><h3><?= icon('user', 18) ?> البيانات الشخصية</h3></div>
        <div class="panel-body">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="form-row">
              <div class="form-group"><label class="form-label">الاسم</label><input class="form-control" name="name" value="<?= e($user['name']) ?>" required></div>
              <div class="form-group"><label class="form-label">رقم الجوال</label><input class="form-control" value="<?= e($user['phone']) ?>" dir="ltr" disabled></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label class="form-label">البريد الإلكتروني</label><input class="form-control" type="email" name="email" value="<?= e($user['email'] ?? '') ?>"></div>
              <div class="form-group"><label class="form-label">المدينة</label><select class="form-control" name="city"><?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= ($user['city'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-group"><label class="form-label">الحي / المنطقة</label><input class="form-control" name="district" value="<?= e($user['district'] ?? '') ?>"></div>
            <button class="btn btn-primary" type="submit">حفظ التغييرات</button>
          </form>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><h3><?= icon('shield', 18) ?> تغيير كلمة المرور</h3></div>
        <div class="panel-body">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="form-group"><label class="form-label">كلمة المرور الحالية</label><input class="form-control" type="password" name="current_password" required></div>
            <div class="form-row">
              <div class="form-group"><label class="form-label">الجديدة</label><input class="form-control" type="password" name="new_password" required></div>
              <div class="form-group"><label class="form-label">تأكيد الجديدة</label><input class="form-control" type="password" name="confirm_password" required></div>
            </div>
            <button class="btn btn-outline" type="submit">تحديث كلمة المرور</button>
          </form>
        </div>
      </div>
    </div>

    <aside>
      <div class="panel">
        <div class="panel-head"><h3><?= icon('zap', 18) ?> وصول سريع</h3></div>
        <div class="panel-body" style="display:grid;gap:8px">
          <a class="btn btn-outline btn-block" href="<?= e(url('orders.php')) ?>" style="justify-content:flex-start"><?= icon('receipt', 17) ?> طلباتي</a>
          <a class="btn btn-outline btn-block" href="<?= e(url('favorites.php')) ?>" style="justify-content:flex-start"><?= icon('heart', 17) ?> المفضلة</a>
          <a class="btn btn-outline btn-block" href="<?= e(url('wallet.php')) ?>" style="justify-content:flex-start"><?= icon('wallet', 17) ?> المحفظة</a>
          <a class="btn btn-outline btn-block" href="<?= e(url('advertise.php')) ?>" style="justify-content:flex-start"><?= icon('megaphone', 17) ?> إعلاناتي / نشر إعلان</a>
          <?php if (in_array($user['role'], ['seller','provider'], true)): ?>
            <a class="btn btn-soft btn-block" href="<?= e(url('seller/index.php')) ?>" style="justify-content:flex-start"><?= icon('store', 17) ?> لوحة المتجر</a>
          <?php endif; ?>
          <?php if ($user['role'] === 'courier'): ?>
            <a class="btn btn-soft btn-block" href="<?= e(url('courier/index.php')) ?>" style="justify-content:flex-start"><?= icon('bike', 17) ?> لوحة المندوب</a>
          <?php endif; ?>
          <?php if ($user['role'] === 'admin'): ?>
            <a class="btn btn-soft btn-block" href="<?= e(url('admin/index.php')) ?>" style="justify-content:flex-start"><?= icon('chart', 17) ?> لوحة الإدارة</a>
          <?php endif; ?>
          <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-block" style="justify-content:flex-start;color:var(--rose);border-color:#fecaca" type="submit"><?= icon('logout', 17) ?> تسجيل الخروج</button></form>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><h3>آخر الطلبات</h3><a class="link-more" href="<?= e(url('orders.php')) ?>">الكل</a></div>
        <div class="panel-body" style="display:grid;gap:8px">
          <?php foreach ($recentOrders as $o): ?>
            <a href="<?= e(url('order.php?id=' . $o['id'])) ?>" class="flex items-center justify-between gap-1" style="padding:8px;border:1px solid var(--line-2);border-radius:10px">
              <div><strong style="font-size:12px" dir="ltr"><?= e($o['order_no']) ?></strong><div class="text-muted" style="font-size:10.5px"><?= e(time_ago($o['created_at'])) ?></div></div>
              <span class="badge badge-<?= status_class($o['status']) ?>"><?= e(status_label($o['status'])) ?></span>
            </a>
          <?php endforeach; ?>
          <?php if (!$recentOrders): ?><p class="text-muted" style="font-size:12px">لا توجد طلبات بعد.</p><?php endif; ?>
        </div>
      </div>
    </aside>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
