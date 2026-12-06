<?php
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role(current_user()));
}

$pageTitle = 'تسجيل الدخول — طلقة';
$phone = '';

if (is_post()) {
    check_csrf();
    $phone = input('phone', '');
    $password = (string)($_POST['password'] ?? '');
    $phoneNorm = strtr(trim($phone), [
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
    ]);
    $phoneNorm = preg_replace('/[\s\-\(\)]+/u', '', $phoneNorm);
    $phoneNorm = preg_replace('/^\+/', '', $phoneNorm);
    $phoneNorm = preg_replace('/^(00967|967)/', '', $phoneNorm);
    if (preg_match('/^07\d{8}$/', $phoneNorm)) {
        $phoneNorm = substr($phoneNorm, 1);
    }

    if ($phone === '' || $password === '') {
        flash('error', 'أدخل رقم الجوال وكلمة المرور.');
    } else {
        $user = fetch_one('SELECT * FROM users WHERE phone = ?', [$phoneNorm]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            flash('error', 'رقم الجوال أو كلمة المرور غير صحيحة.');
        } elseif (!$user['is_active']) {
            flash('error', 'هذا الحساب موقوف، تواصل مع الدعم.');
        } else {
            login_user($user);
            flash('success', 'مرحباً بعودتك، ' . $user['name'] . ' 👋');
            $target = $_SESSION['redirect_after_login'] ?? null;
            unset($_SESSION['redirect_after_login']);
            if ($target) {
                header('Location: ' . $target);
                exit;
            }
            if ($user['role'] === 'admin') {
                redirect('admin/index.php');
            } elseif (in_array($user['role'], ['seller', 'provider'], true)) {
                redirect('seller/index.php');
            } elseif ($user['role'] === 'courier') {
                redirect('courier/index.php');
            }
            redirect('index.php');
        }
    }
}

include ROOT_PATH . '/includes/header.php';
?>
<div class="auth-page">
  <div class="auth-grid">
    <aside class="auth-side">
      <div class="brand-mark" style="width:50px;height:50px;font-size:27px">ط</div>
      <h2>مرحباً بعودتك إلى طلقة</h2>
      <p>سجّل دخولك لمتابعة طلباتك، حفظ مفضلاتك، وإدارة متجرك أو توصيلاتك من مكان واحد.</p>
      <ul>
        <li><?= icon('check-circle', 17) ?> تابع طلباتك لحظة بلحظة</li>
        <li><?= icon('check-circle', 17) ?> احفظ منتجاتك وإعلاناتك المفضلة</li>
        <li><?= icon('check-circle', 17) ?> ادفع عند الاستلام أو بالمحفظة</li>
        <li><?= icon('check-circle', 17) ?> دعم سريع على مدار اليوم</li>
      </ul>
    </aside>

    <div class="auth-main">
      <h1>تسجيل الدخول</h1>
      <p class="sub">أدخل رقم جوالك وكلمة المرور للمتابعة</p>

      <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="phone">رقم الجوال</label>
          <input class="form-control" type="tel" id="phone" name="phone" placeholder="7XXXXXXXX" dir="ltr" value="<?= e($phone) ?>" required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label" for="password">كلمة المرور</label>
          <input class="form-control" type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button class="btn btn-accent btn-lg btn-block" type="submit"><?= icon('logout', 18) ?> دخول إلى طلقة</button>
      </form>

      <div class="auth-alt">ليس لديك حساب؟ <a href="<?= e(url('welcome.php')) ?>">اختر نوع حسابك وابدأ</a></div>

      <?php if (setting('demo_mode', '0') === '1'): ?>
        <div class="demo-accounts">
          <strong>حسابات تجريبية للتجربة (كلمة المرور: 123456)</strong><br>
          مدير: <span dir="ltr">777000000</span> &nbsp;·&nbsp; عميل: <span dir="ltr">777111111</span><br>
          صاحب متجر: <span dir="ltr">777222222</span> &nbsp;·&nbsp; مندوب: <span dir="ltr">777333333</span>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
