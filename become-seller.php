<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'كن بائعاً أو مقدم خدمة — طلقة';

if (is_logged_in() && in_array(current_user()['role'], ['seller', 'provider'], true)) {
    redirect('seller/index.php');
}

$error = '';
$old = ['name' => current_user()['name'] ?? '', 'phone' => current_user()['phone'] ?? '', 'role' => 'seller', 'store' => '', 'city' => current_user()['city'] ?? 'صنعاء'];

if (is_post()) {
    check_csrf();
    $old['name'] = mb_substr((string)input('name', ''), 0, 120);
    $old['phone'] = preg_replace('/\s+/', '', (string)input('phone', ''));
    $old['role'] = (string)input('role', 'seller');
    $old['store'] = mb_substr((string)input('store', ''), 0, 140);
    $old['city'] = (string)input('city', 'صنعاء');
    $password = (string)($_POST['password'] ?? '');

    $user = current_user();
    if (mb_strlen($old['name']) < 3) $error = 'الاسم قصير جداً.';
    elseif (!preg_match('/^7\d{8}$/', $old['phone'])) $error = 'رقم الجوال غير صحيح.';
    elseif (!in_array($old['role'], ['seller', 'provider'], true)) $error = 'اختر نوع الحساب.';
    elseif (mb_strlen($old['store']) < 3) $error = 'اكتب اسم المتجر أو ماركة الخدمة.';
    elseif (!$user && mb_strlen($password) < 6) $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
    elseif (!$user && fetch_col('SELECT id FROM users WHERE phone = ?', [$old['phone']])) $error = 'رقم الجوال مسجّل مسبقاً، سجّل الدخول أولاً.';

    if (!$error) {
        db()->beginTransaction();
        try {
            if ($user) {
                $uid = (int)$user['id'];
                q('UPDATE users SET role=?, name=?, city=? WHERE id=?', [$old['role'], $old['name'], $old['city'], $uid]);
                // إعادة تعيين ذاكرة المستخدم حتى تظهر الصلاحية الجديدة فوراً
                $_SESSION['user_id'] = $uid;
            } else {
                q('INSERT INTO users (name, phone, role, city, password_hash, created_at) VALUES (?,?,?,?,?,NOW())', [
                    $old['name'], $old['phone'], $old['role'], $old['city'], password_hash($password, PASSWORD_DEFAULT),
                ]);
                $uid = (int)db()->lastInsertId();
            }
            $section = fetch_one("SELECT id FROM sections WHERE slug IN ('market','services','food') AND is_active=1 ORDER BY FIELD(slug,'market','services','food') LIMIT 1");
            if ($section) {
                q('INSERT INTO stores (owner_id, section_id, name, city, description, created_at) VALUES (?,?,?,?,?,NOW())', [
                    $uid, $section['id'], $old['store'], $old['city'], 'متجر جديد في طلقة — أضف منتجاتك وابدأ البيع.',
                ]);
            }
            db()->commit();
            $fresh = fetch_one('SELECT * FROM users WHERE id=?', [$uid]);
            if (!$user) login_user($fresh);
            flash('success', 'تم إنشاء متجرك بنجاح! أضف منتجاتك الآن.');
            redirect('seller/index.php');
        } catch (Throwable $e) {
            db()->rollBack();
            $error = 'تعذّر إنشاء المتجر، حاول مرة أخرى.';
        }
    }
}

include ROOT_PATH . '/includes/header.php';
?>

<div class="auth-page">
  <div class="become-grid">
    <aside class="auth-side">
      <div class="brand-mark" style="width:50px;height:50px;font-size:27px">ط</div>
      <h2>ابدأ البيع في دقائق</h2>
      <p>حوّل نشاطك إلى متجر إلكتروني داخل طلقة، أو قدّم خدماتك للعملاء في منطقتك.</p>
      <ul>
        <li><?= icon('check-circle', 17) ?> متجر مجاني بلا رسوم اشتراك إلزامية</li>
        <li><?= icon('check-circle', 17) ?> لوحة تحكم سهلة لإدارة المنتجات والطلبات</li>
        <li><?= icon('check-circle', 17) ?> عمولة واضحة على المبيعات فقط</li>
        <li><?= icon('check-circle', 17) ?> دعم فني وفريق مراجعة للإعلانات</li>
      </ul>
    </aside>

    <div class="auth-main">
      <h1>انضم كبائع أو مقدم خدمة</h1>
      <p class="sub">خطوة واحدة، ثم لوحة المتجر جاهزة</p>
      <?php if ($error): ?><div class="alert alert-error"><?= icon('alert', 17) ?> <?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group"><label class="form-label">الاسم <span class="req">*</span></label><input class="form-control" name="name" value="<?= e($old['name']) ?>" required></div>
          <div class="form-group"><label class="form-label">رقم الجوال <span class="req">*</span></label><input class="form-control" name="phone" dir="ltr" value="<?= e($old['phone']) ?>" required></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">اسم المتجر / الخدمة <span class="req">*</span></label><input class="form-control" name="store" value="<?= e($old['store']) ?>" placeholder="مثال: متجر الخليج للتسوق" required></div>
          <div class="form-group"><label class="form-label">المدينة</label><select class="form-control" name="city"><?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= $old['city'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group">
          <label class="form-label">نوع النشاط</label>
          <select class="form-control" name="role">
            <option value="seller"<?= $old['role'] === 'seller' ? ' selected' : '' ?>>صاحب متجر — أبيع منتجات</option>
            <option value="provider"<?= $old['role'] === 'provider' ? ' selected' : '' ?>>مقدم خدمة — أقدم خدمات</option>
          </select>
        </div>
        <?php if (!is_logged_in()): ?>
          <div class="form-group"><label class="form-label">كلمة المرور <span class="req">*</span></label><input class="form-control" type="password" name="password" placeholder="6 أحرف على الأقل" required></div>
        <?php else: ?>
          <div class="alert alert-info">سيتم تحويل حسابك الحالي إلى حساب <?= $old['role'] === 'provider' ? 'مقدم خدمة' : 'صاحب متجر' ?>.</div>
        <?php endif; ?>
        <button class="btn btn-accent btn-lg btn-block" type="submit"><?= icon('store', 18) ?> أنشئ متجرك الآن</button>
      </form>
      <div class="auth-alt">لديك متجر بالفعل؟ <a href="<?= e(url('login.php')) ?>">تسجيل الدخول للوحة المتجر</a></div>
    </div>
  </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
