<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'اطلب مندوباً — طلقة';
$user = require_login();
$error = '';
$estimate = null;
$form = [
    'service' => 'package', 'pickup' => '', 'dropoff' => '', 'phone' => $user['phone'] ?? '',
    'distance' => '', 'notes' => '', 'pickup_lat' => '', 'pickup_lng' => '', 'dropoff_lat' => '', 'dropoff_lng' => '',
];

$perKm = (float)setting('delivery_per_km', DEFAULT_DELIVERY_KM);
$baseFee = (float)setting('delivery_base', DEFAULT_DELIVERY_BASE);
$minFee = (float)setting('delivery_min_fee', DEFAULT_DELIVERY_MIN);

if (is_post()) {
    check_csrf();
    $form['service'] = (string)input('service', 'package');
    $form['pickup'] = mb_substr((string)input('pickup', ''), 0, 255);
    $form['dropoff'] = mb_substr((string)input('dropoff', ''), 0, 255);
    $form['phone'] = (string)input('phone', '');
    $form['distance'] = (string)input('distance', '');
    $form['notes'] = mb_substr((string)input('notes', ''), 0, 500);
    $form['pickup_lat'] = (string)input('pickup_lat', '');
    $form['pickup_lng'] = (string)input('pickup_lng', '');
    $form['dropoff_lat'] = (string)input('dropoff_lat', '');
    $form['dropoff_lng'] = (string)input('dropoff_lng', '');

    $pickupLat = (float)$form['pickup_lat'];
    $pickupLng = (float)$form['pickup_lng'];
    $dropLat = (float)$form['dropoff_lat'];
    $dropLng = (float)$form['dropoff_lng'];
    $hasCoords = $pickupLat && $pickupLng && $dropLat && $dropLng;

    if ($hasCoords) {
        $distance = haversine_km($pickupLat, $pickupLng, $dropLat, $dropLng);
    } elseif ($form['distance'] !== '') {
        $distance = max(0.5, min(100, (float)$form['distance']));
    } else {
        $distance = null;
    }
    $form['distance'] = $distance !== null ? (string)$distance : '';
    $estimate = $distance !== null ? delivery_fee_for($distance) : null;

    if (input('action') === 'submit') {
        if (mb_strlen($form['pickup']) < 5 || mb_strlen($form['dropoff']) < 5) {
            $error = 'أدخل موقع الاستلام والتسليم بالكامل.';
        } elseif (!preg_match('/^7\d{8}$/', preg_replace('/\s+/', '', $form['phone']))) {
            $error = 'أدخل رقم جوال صحيح.';
        } elseif ($distance === null) {
            $error = 'حدّد موقع الاستلام والتسليم على الخريطة، أو أدخل المسافة التقديرية.';
        }

        if (!$error) {
            $labels = ['package' => 'طرود ومشتريات', 'food' => 'توصيل طعام', 'documents' => 'وثائق ومفاتيح', 'purchase' => 'مشتريات من متجر'];
            $fee = delivery_fee_for($distance);
            q('INSERT INTO orders (order_no, user_id, type, status, subtotal, delivery_fee, total, payment_method, payment_status, address, city, district, phone, notes, pickup_address, dropoff_address, package_type, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng, distance_km, created_at, updated_at)
              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())', [
                order_no(), $user['id'], 'delivery', 'pending', 0, $fee, $fee, 'cod', 'unpaid',
                $form['dropoff'], $user['city'] ?? setting('default_city', 'صنعاء'), '', $form['phone'], $form['notes'],
                $form['pickup'], $form['dropoff'], $labels[$form['service']] ?? 'طرود',
                $pickupLat ?: null, $pickupLng ?: null, $dropLat ?: null, $dropLng ?: null, round($distance, 1),
            ]);
            $orderId = (int)db()->lastInsertId();
            q('INSERT INTO order_items (order_id, name, price, qty) VALUES (?,?,?,?)', [$orderId, 'طلب توصيل — ' . ($labels[$form['service']] ?? 'طرود'), $fee, 1]);
            flash('success', 'تم إرسال طلب التوصيل، سيصلك مندوب قريباً.');
            redirect('order.php?id=' . $orderId);
        }
    }
} else {
    $form['distance'] = '';
}

$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
$extraScripts = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>';
$activeNav = 'delivery';
include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">التوصيل</span></nav>
    <h1><?= icon('bike', 26) ?> اطلب مندوباً</h1>
    <p>حدّد موقع الاستلام والتسليم على الخريطة، واعرف المسافة والسعر فوراً — <?= money($perKm) ?> لكل كيلومتر.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if ($error): ?><div class="alert alert-error"><?= icon('alert', 18) ?> <?= e($error) ?></div><?php endif; ?>
  <div class="cart-layout">
    <form method="post" class="surface surface-pad" id="deliveryForm">
      <?= csrf_field() ?>
      <h3 style="font-size:17px;margin-bottom:13px"><?= icon('package', 19) ?> نوع الخدمة</h3>
      <div class="radio-cards" style="grid-template-columns:1fr 1fr">
        <?php foreach (['package' => ['طرود ومشتريات', 'package', 'أرسل أي شيء'], 'food' => ['توصيل طعام', 'utensils', 'من مطعمك المفضل'], 'documents' => ['وثائق ومفاتيح', 'shield', 'بسرعة وأمان'], 'purchase' => ['مشتريات من متجر', 'cart', 'نشتري لك']] as $key => $s): ?>
          <label class="radio-card"><input type="radio" name="service" value="<?= e($key) ?>"<?= $form['service'] === $key ? ' checked' : '' ?>><span><?= icon($s[1], 19) ?><strong><?= e($s[0]) ?></strong><span><?= e($s[2]) ?></span></span></label>
        <?php endforeach; ?>
      </div>

      <div class="divider"></div>
      <h3 style="font-size:17px;margin-bottom:6px"><?= icon('pin', 19) ?> المواقع على الخريطة</h3>
      <p class="text-muted" style="font-size:12px;margin-bottom:12px">اضغط «تحديد الاستلام» ثم انقر على نقطة الاستلام، وكرّر لتحديد التسليم. المسافة تُحسب تلقائياً من الإحداثيات.</p>

      <div class="delivery-map-block"
           data-delivery-map
           data-base="<?= e((string)$baseFee) ?>"
           data-per-km="<?= e((string)$perKm) ?>"
           data-min-fee="<?= e((string)$minFee) ?>">
        <div class="map-toolbar">
          <button type="button" class="btn btn-soft btn-sm map-target active" data-map-target="pickup" data-active="1"><?= icon('pin', 15) ?> تحديد الاستلام</button>
          <button type="button" class="btn btn-soft btn-sm map-target" data-map-target="dropoff"><?= icon('flag', 15) ?> تحديد التسليم</button>
          <button type="button" class="btn btn-outline btn-sm" data-geo="pickup"><?= icon('pin', 15) ?> موقعي الحالي</button>
          <button type="button" class="btn btn-outline btn-sm" data-map-clear><?= icon('refresh', 15) ?> مسح</button>
        </div>
        <div class="delivery-map" data-map-canvas></div>
        <div class="map-fallback" hidden><?= icon('info', 15) ?> تعذّر تحميل الخريطة. يمكنك إدخال المسافة يدوياً بالأسفل.</div>
        <div class="map-hint" data-map-hint><?= icon('info', 14) ?> لم يتم تحديد أي نقطة بعد.</div>
      </div>

      <input type="hidden" name="pickup_lat" value="<?= e($form['pickup_lat']) ?>" data-coord="pickup_lat">
      <input type="hidden" name="pickup_lng" value="<?= e($form['pickup_lng']) ?>" data-coord="pickup_lng">
      <input type="hidden" name="dropoff_lat" value="<?= e($form['dropoff_lat']) ?>" data-coord="dropoff_lat">
      <input type="hidden" name="dropoff_lng" value="<?= e($form['dropoff_lng']) ?>" data-coord="dropoff_lng">

      <div class="form-row mt-2">
        <div class="form-group">
          <label class="form-label">موقع الاستلام <span class="req">*</span></label>
          <input class="form-control" name="pickup" value="<?= e($form['pickup']) ?>" placeholder="الحي، الشارع، أقرب معلم" required>
        </div>
        <div class="form-group">
          <label class="form-label">موقع التسليم <span class="req">*</span></label>
          <input class="form-control" name="dropoff" value="<?= e($form['dropoff']) ?>" placeholder="الحي، الشارع، رقم المبنى" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">رقم الجوال <span class="req">*</span></label><input class="form-control" name="phone" dir="ltr" value="<?= e($form['phone']) ?>" required></div>
        <div class="form-group">
          <label class="form-label">المسافة (كم) <span class="req">*</span></label>
          <input class="form-control" type="number" name="distance" id="deliveryDistance" min="0.5" max="100" step="0.1" value="<?= e($form['distance']) ?>" placeholder="تظهر تلقائياً بعد تحديد النقاط" required>
        </div>
      </div>
      <div class="form-group"><label class="form-label">ملاحظات للمندوب</label><textarea class="form-control" name="notes" rows="2" placeholder="مثال: الاتصال عند الوصول"><?= e($form['notes']) ?></textarea></div>

      <button class="btn btn-outline btn-block" type="submit" name="action" value="estimate"><?= icon('chart', 16) ?> احسب التكلفة التقديرية</button>
      <button class="btn btn-accent btn-lg btn-block mt-2" type="submit" name="action" value="submit" data-fee-submit><?= icon('check', 18) ?> تأكيد الطلب <?= $estimate ? '— ' . money($estimate) : '' ?></button>
    </form>

    <aside class="summary" style="position:sticky;top:16px">
      <h3><?= icon('chart', 19) ?> السعر التقديري</h3>
      <div class="summary-row"><span>رسوم أساسية</span><span data-fee-base><?= money($baseFee) ?></span></div>
      <div class="summary-row"><span>لكل كيلومتر</span><span data-fee-per-km><?= money($perKm) ?></span></div>
      <div class="summary-row"><span>المسافة</span><span data-fee-distance><?= $form['distance'] !== '' ? e($form['distance']) . ' كم' : '—' ?></span></div>
      <div class="summary-row total"><span>الإجمالي التقديري</span><b data-fee-total><?= money($estimate ?? $minFee) ?></b></div>
      <div class="summary-note"><?= icon('info', 14) ?> السعر = <?= money($perKm) ?> لكل كيلومتر، بحد أدنى <?= money($minFee) ?>. يتأكد السعر النهائي بعد قبول المندوب.</div>
      <div class="divider"></div>
      <h3 style="font-size:13px;margin-bottom:8px">لماذا طلقة؟</h3>
      <ul style="display:grid;gap:8px;font-size:11.5px;color:var(--muted)">
        <li class="flex gap-1 items-center"><?= icon('map', 15) ?> مسار مباشر على خرائط جوجل</li>
        <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> مندوبون موثّقون</li>
        <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> تتبّع لحظي للطلب</li>
        <li class="flex gap-1 items-center"><?= icon('check-circle', 15) ?> دفع عند الاستلام</li>
      </ul>
    </aside>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
