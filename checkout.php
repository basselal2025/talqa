<?php
require_once __DIR__ . '/includes/config.php';

$totals = cart_totals();
if (!$totals['items']) {
    flash('error', 'سلتك فارغة، أضف منتجات أولاً.');
    redirect('cart.php');
}
$user = current_user();
if (!$user) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    flash('error', 'سجّل الدخول لإتمام الطلب.');
    redirect('login.php');
}

$error = '';
if (is_post()) {
    check_csrf();
    $phone = preg_replace('/\s+/', '', (string)input('phone', ''));
    $city = (string)input('city', '');
    $district = mb_substr((string)input('district', ''), 0, 80);
    $address = mb_substr((string)input('address', ''), 0, 255);
    $notes = mb_substr((string)input('notes', ''), 0, 500);
    $payment = (string)input('payment_method', 'cod');

    if (!preg_match('/^7\d{8}$/', $phone)) $error = 'أدخل رقم جوال صحيح يبدأ بـ 7.';
    elseif (mb_strlen($address) < 5) $error = 'أدخل عنوان التوصيل بالكامل.';
    elseif (!in_array($payment, ['cod', 'wallet', 'epay'], true)) $error = 'اختر طريقة دفع صحيحة.';
    elseif ($payment === 'epay' && !setting('epay_enabled')) $error = 'الدفع الإلكتروني غير متاح حالياً.';
    elseif ($payment === 'wallet' && (float)$user['wallet'] < $totals['total']) $error = 'رصيد المحفظة غير كافٍ، اختر طريقة دفع أخرى.';

    if (!$error) {
        db()->beginTransaction();
        try {
            $commission = round($totals['subtotal'] * commission_rate() / 100, 2);
            $storeIds = array_unique(array_map(fn($item) => (int)$item['product']['store_id'], $totals['items']));
            $orderStoreId = count($storeIds) === 1 ? reset($storeIds) : null;
            q('INSERT INTO orders (order_no, user_id, store_id, type, status, subtotal, delivery_fee, commission, total, payment_method, payment_status, address, city, district, phone, notes, created_at, updated_at)
              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())', [
                order_no(), $user['id'], $orderStoreId, 'product', 'pending', $totals['subtotal'], $totals['delivery'], $commission, $totals['total'],
                $payment, $payment === 'wallet' ? 'paid' : 'unpaid', $address, $city, $district, $phone, $notes,
            ]);
            $orderId = (int)db()->lastInsertId();
            foreach ($totals['items'] as $item) {
                q('INSERT INTO order_items (order_id, product_id, name, price, qty) VALUES (?,?,?,?,?)', [
                    $orderId, $item['product']['id'], $item['product']['name'], $item['product']['price'], $item['qty'],
                ]);
                q('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?', [$item['qty'], $item['product']['id']]);
            }
            if ($payment === 'wallet') {
                q('UPDATE users SET wallet = wallet - ? WHERE id = ?', [$totals['total'], $user['id']]);
                q('INSERT INTO transactions (user_id, order_id, type, amount, status, note, created_at) VALUES (?,?,?,?,?,?,NOW())', [
                    $user['id'], $orderId, 'refund', -$totals['total'], 'completed', 'خصم من المحفظة لطلب رقم ' . $orderId,
                ]);
            }
            if ($payment === 'epay') {
                q('INSERT INTO transactions (user_id, order_id, type, amount, status, note, created_at) VALUES (?,?,?,?,?,?,NOW())', [
                    $user['id'], $orderId, 'deposit', $totals['total'], 'pending', 'دفع إلكتروني قيد التأكيد',
                ]);
            }
            db()->commit();
            $_SESSION['cart'] = [];
            flash('success', 'تم استلام طلبك بنجاح! سيتم تأكيده قريباً.');
            redirect('order-success.php?order=' . $orderId);
        } catch (Throwable $e) {
            db()->rollBack();
            $error = 'تعذّر إنشاء الطلب، حاول مرة أخرى.';
        }
    }
}

$groups = group_cart_by_store($totals['items']);
$pageTitle = 'إتمام الطلب — طلقة';
include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('cart.php')) ?>">السلة</a><span class="sep">/</span><span class="current">إتمام الطلب</span></nav>
    <h1><?= icon('check-circle', 26) ?> إتمام الطلب</h1>
    <p>خطوة واحدة تفصلك عن وصول طلبك.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if ($error): ?><div class="alert alert-error"><?= icon('alert', 18) ?> <?= e($error) ?></div><?php endif; ?>

  <div class="checkout-steps">
    <span class="cstep active"><span class="n">1</span> السلة</span><span class="cstep-line"></span>
    <span class="cstep active"><span class="n">2</span> بيانات التوصيل</span><span class="cstep-line"></span>
    <span class="cstep"><span class="n">3</span> تم الطلب</span>
  </div>

  <div class="cart-layout">
    <form method="post" class="surface surface-pad" style="align-self:start">
      <?= csrf_field() ?>
      <h3 style="font-size:17px;margin-bottom:14px"><?= icon('pin', 19) ?> عنوان التوصيل</h3>
      <div class="form-row">
        <div class="form-group"><label class="form-label">الاسم الكامل</label><input class="form-control" value="<?= e($user['name']) ?>" readonly></div>
        <div class="form-group"><label class="form-label">رقم الجوال <span class="req">*</span></label><input class="form-control" type="tel" name="phone" dir="ltr" value="<?= e($user['phone']) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">المدينة</label><select class="form-control" name="city">
          <?php foreach (settings_cities() as $c): ?><option value="<?= e($c) ?>"<?= ($user['city'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">المنطقة / الحي</label><input class="form-control" name="district" value="<?= e($user['district'] ?? '') ?>" placeholder="مثال: حدة، شارع الستين"></div>
      </div>
      <div class="form-group"><label class="form-label">العنوان التفصيلي <span class="req">*</span></label><input class="form-control" name="address" placeholder="الشارع، رقم المبنى، أقرب معلم" required></div>
      <div class="form-group"><label class="form-label">ملاحظات (اختياري)</label><textarea class="form-control" name="notes" rows="2" placeholder="مثال: اترك الطلب عند الباب"></textarea></div>

      <div class="divider"></div>
      <h3 style="font-size:17px;margin-bottom:12px"><?= icon('credit-card', 19) ?> طريقة الدفع</h3>
      <div class="radio-cards">
        <label class="radio-card">
          <input type="radio" name="payment_method" value="cod" checked>
          <span><?= icon('package', 20) ?><strong>عند الاستلام</strong><span>ادفع نقداً للمندوب</span></span>
        </label>
        <label class="radio-card">
          <input type="radio" name="payment_method" value="wallet"<?= (float)$user['wallet'] < $totals['total'] ? ' disabled' : '' ?>>
          <span><?= icon('wallet', 20) ?><strong>المحفظة</strong><span>رصيدك: <?= money($user['wallet']) ?></span></span>
        </label>
        <label class="radio-card">
          <input type="radio" name="payment_method" value="epay"<?= !setting('epay_enabled') ? ' disabled' : '' ?>>
          <span><?= icon('phone', 20) ?><strong>محفظة إلكترونية</strong><span>عبر مزود مرخص</span></span>
        </label>
      </div>

      <button class="btn btn-accent btn-lg btn-block mt-3" type="submit"><?= icon('check', 18) ?> تأكيد الطلب — <?= money($totals['total']) ?></button>
      <div class="summary-note"><?= icon('shield', 14) ?> لا نخزن بيانات بطاقاتك أو معلومات الدفع الحساسة.</div>
    </form>

    <aside class="summary">
      <h3><?= icon('receipt', 20) ?> طلبك</h3>
      <?php foreach ($groups as $group): ?>
        <div class="mb-2">
          <strong style="font-size:11.5px"><?= e($group['store']['name']) ?></strong>
          <?php foreach ($group['items'] as $item): ?>
            <div class="summary-row muted" style="font-size:11.5px;padding:3px 0"><span><?= e(excerpt($item['product']['name'], 26)) ?> × <?= (int)$item['qty'] ?></span><span><?= money($item['line_total']) ?></span></div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <div class="summary-row"><span>المجموع الفرعي</span><span><?= money($totals['subtotal']) ?></span></div>
      <div class="summary-row"><span>التوصيل</span><span><?= $totals['delivery'] > 0 ? money($totals['delivery']) : 'مجاني' ?></span></div>
      <div class="summary-row total"><span>الإجمالي</span><b><?= money($totals['total']) ?></b></div>
    </aside>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
