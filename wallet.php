<?php
require_once __DIR__ . '/includes/config.php';
$user = require_login();
$pageTitle = 'المحفظة — طلقة';
$supportPhone = setting('support_phone','');
$walletOwner = setting('wallet_owner_phone', $supportPhone);

$error = '';
if (is_post()) {
    check_csrf();
    $action = input('action', '');
    $amount = round(float_input('amount'), 2);
    $phone = preg_replace('/\s+/', '', (string)input('phone', ''));

    if ($amount <= 0 || $amount > 5000000) {
        $error = 'أدخل مبلغاً صحيحاً بين 1 و 5,000,000.';
    } elseif (!preg_match('/^7\d{8}$/', $phone)) {
        $error = 'أدخل رقم محفظة صحيح يبدأ بـ 7.';
    } elseif ($action === 'withdraw' && (float)$user['wallet'] < $amount) {
        $error = 'رصيدك غير كافٍ لإتمام السحب.';
    } elseif (in_array($action, ['deposit', 'withdraw'], true)) {
        $signed = $action === 'deposit' ? $amount : -$amount;
        $type = $action === 'deposit' ? 'deposit' : 'payout';
        db()->beginTransaction();
        try {
            q('UPDATE users SET wallet = wallet + ? WHERE id = ?', [$signed, $user['id']]);
            q('INSERT INTO transactions (user_id, type, amount, status, note, created_at) VALUES (?,?,?,?,?,NOW())', [
                $user['id'], $type, $signed, 'completed',
                ($action === 'deposit' ? 'شحن محفظة من ' : 'سحب إلى ') . $phone,
            ]);
            db()->commit();
            flash('success', $action === 'deposit' ? 'تم شحن محفظتك بنجاح.' : 'تم تحويل المبلغ إلى رقم المحفظة.');
        } catch (Throwable $e) {
            db()->rollBack();
            $error = 'تعذّر إتمام العملية، حاول مرة أخرى.';
        }
    }
}

$user = current_user();
$transactions = fetch_all('SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 30', [$user['id']]);
include ROOT_PATH . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">المحفظة</span></nav>
    <h1><?= icon('wallet', 26) ?> محفظتي</h1>
    <p>رصيدك ومعاملاتك في مكان واحد، بدون أي بيانات بطاقة محفوظة.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if ($error): ?><div class="alert alert-error"><?= icon('alert', 18) ?> <?= e($error) ?></div><?php endif; ?>

  <div class="wallet-hero">
    <div>
      <span class="wallet-label">الرصيد الحالي</span>
      <strong class="wallet-balance"><?= money($user['wallet']) ?></strong>
      <span class="wallet-sub">متاح للدفع في طلقة فوراً</span>
    </div>
    <div class="wallet-badges">
      <span class="chip chip-sm"><?= icon('shield', 13) ?> دفع آمن</span>
      <span class="chip chip-sm"><?= icon('zap', 13) ?> تحويل فوري</span>
      <span class="chip chip-sm"><?= icon('credit-card', 13) ?> لا نخزن بيانات البطاقة</span>
    </div>
  </div>

  <div class="cart-layout mt-3">
    <div>
      <div class="panel">
        <div class="panel-head"><h3><?= icon('receipt', 18) ?> كشف حسابك</h3><span class="chip chip-sm" style="margin-inline-start:auto"><?= count($transactions) ?> عملية</span></div>
        <div class="panel-body flush">
          <?php if (!$transactions): ?>
            <div class="table-empty">لا توجد معاملات بعد.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table" id="mainTable">
                <thead><tr><th>العملية</th><th>المبلغ</th><th>الحالة</th><th>التاريخ</th></tr></thead>
                <tbody>
                  <?php foreach ($transactions as $tx): ?>
                    <tr>
                      <td><strong><?= e([
                        'deposit' => 'شحن محفظة', 'payout' => 'سحب من المحفظة', 'refund' => 'خصم / استرداد',
                        'sale' => 'مبيعات', 'commission' => 'عمولة', 'delivery' => 'أجرة توصيل',
                        'subscription' => 'اشتراك',
                      ][$tx['type']] ?? $tx['type']) ?></strong><span style="display:block;font-size:10.5px;color:var(--muted)"><?= e(excerpt($tx['note'] ?? '', 60)) ?></span></td>
                      <td style="color:<?= (float)$tx['amount'] >= 0 ? 'var(--teal-700)' : 'var(--rose)' ?>;font-weight:800" dir="ltr"><?= number_format((float)$tx['amount'], 0) ?></td>
                      <td><span class="badge badge-<?= e(status_class($tx['status'])) ?>"><?= e(status_label($tx['status'])) ?></span></td>
                      <td><?= e(time_ago($tx['created_at'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <aside>
      <div class="surface surface-pad">
        <h3 style="font-size:15px;margin-bottom:6px"><?= icon('plus', 18) ?> شحن المحفظة</h3>
        <p class="text-muted" style="font-size:11.5px;margin-bottom:14px">أدخل رقم محفظتك الإلكترونية والمبلغ المراد تحويله.</p>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="deposit">
          <div class="form-group"><label class="form-label">رقم المحفظة</label><input class="form-control" name="phone" dir="ltr" placeholder="7XXXXXXXX" required></div>
          <div class="form-group"><label class="form-label">المبلغ (<?= e(money_currency()) ?>)</label><input class="form-control" type="number" name="amount" min="1" max="5000000" step="1" required></div>
          <button class="btn btn-accent btn-block" type="submit">شحن المحفظة</button>
        </form>
      </div>

      <div class="surface surface-pad mt-3">
        <h3 style="font-size:15px;margin-bottom:6px"><?= icon('send', 18) ?> سحب الرصيد</h3>
        <p class="text-muted" style="font-size:11.5px;margin-bottom:14px">حوّل رصيدك إلى محفظتك الإلكترونية.</p>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="withdraw">
          <div class="form-group"><label class="form-label">رقم المحفظة</label><input class="form-control" name="phone" dir="ltr" placeholder="7XXXXXXXX" required></div>
          <div class="form-group"><label class="form-label">المبلغ (<?= e(money_currency()) ?>)</label><input class="form-control" type="number" name="amount" min="1" max="<?= (int)$user['wallet'] ?>" step="1" required></div>
          <button class="btn btn-outline btn-block" type="submit">تأكيد السحب</button>
        </form>
      </div>

      <div class="surface surface-pad mt-3">
        <h3 style="font-size:15px;margin-bottom:6px"><?= icon('headset', 18) ?> محفظة المنصة والدعم</h3>
        <p class="text-muted" style="font-size:11.5px;margin-bottom:10px">لشحن رصيدك أو الاستفسار عن أي عملية، تواصل مع الإدارة عبر الرقم الموحّد:</p>
        <a class="btn btn-accent btn-block" href="tel:<?= e($supportPhone) ?>" dir="ltr"><?= icon('phone', 16) ?> <?= e($supportPhone) ?></a>
        <a class="btn btn-outline btn-block mt-1" href="https://wa.me/<?= e(preg_replace('/\D/', '', setting('support_whatsapp',''))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> واتساب الدعم</a>
        <div class="summary-note mt-2"><?= icon('wallet', 14) ?> رقم محفظة المنصة: <strong dir="ltr"><?= e($walletOwner) ?></strong></div>
      </div>

      <div class="summary-note mt-3"><?= icon('shield', 14) ?> لا يتم طلب أو تخزين بيانات البطاقات أو رموز الدفع الحساسة. كل عملية شحن أو سحب تُراجع من فريق طلقة قبل الاعتماد.</div>
    </aside>
  </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>

