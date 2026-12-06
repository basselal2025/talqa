<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_login(['courier']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $order = fetch_one('SELECT * FROM orders WHERE id=?', [$id]);
    if (!$order) { flash('error', 'الطلب غير موجود.'); }
    elseif ($action === 'accept') {
        if ($order['courier_id'] && (int)$order['courier_id'] !== (int)$user['id']) { flash('error', 'الطلب مسند لمندوب آخر.'); }
        elseif (!in_array($order['status'], ['pending','confirmed','preparing','ready'], true)) { flash('error', 'لا يمكن قبول هذا الطلب الآن.'); }
        else {
            q("UPDATE orders SET courier_id=?, status=CASE WHEN status IN ('pending','confirmed','preparing') THEN 'ready' ELSE status END, updated_at=NOW() WHERE id=?", [$user['id'], $id]);
            flash('success', 'تم قبول المهمة. توجّه للاستلام.');
        }
    } elseif ($action === 'status') {
        $status = input('status', '');
        if ((int)$order['courier_id'] !== (int)$user['id']) { flash('error', 'هذه المهمة ليست لك.'); }
        elseif (!in_array($status, ['on_way','delivered'], true)) { flash('error', 'حالة غير صحيحة.'); }
        elseif ($order['status'] === 'delivered') { flash('error', 'الطلب مسلّم بالفعل.'); }
        else {
            q('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?', [$status, $id]);
            if ($status === 'delivered' && $order['payment_status'] === 'unpaid') {
                q("UPDATE orders SET payment_status='paid' WHERE id=?", [$id]);
            }
            if ($status === 'delivered' && $order['payment_method'] === 'cod') {
                // سجّل أجر التوصيل للمندوب إذا لم يُسجّل
                $exists = fetch_col("SELECT id FROM transactions WHERE order_id=? AND user_id=? AND type='delivery'", [$id, $user['id']]);
                if (!$exists && (float)$order['delivery_fee'] > 0) {
                    q("INSERT INTO transactions (user_id, order_id, type, amount, status, note, created_at) VALUES (?,?,?,?, 'completed', ?, NOW())", [$user['id'], $id, 'delivery', (float)$order['delivery_fee'], 'أجرة توصيل طلب ' . $order['order_no']]);
                    q('UPDATE users SET wallet = wallet + ? WHERE id=?', [(float)$order['delivery_fee'], $user['id']]);
                }
            }
            flash('success', $status === 'delivered' ? 'تم تأكيد التسليم. أحسنت!' : 'تم تحديث الحالة: في الطريق.');
        }
    }
    redirect('courier/index.php');
}

$available = fetch_all("SELECT o.*, s.name AS store_name, u.name AS customer FROM orders o LEFT JOIN stores s ON s.id=o.store_id LEFT JOIN users u ON u.id=o.user_id WHERE (o.courier_id IS NULL OR o.courier_id=?) AND o.status IN ('pending','confirmed','preparing','ready') ORDER BY CASE WHEN o.courier_id=? THEN 0 ELSE 1 END, o.created_at DESC LIMIT 20", [$user['id'], $user['id']]);
$mine = fetch_all("SELECT o.*, s.name AS store_name, u.name AS customer FROM orders o LEFT JOIN stores s ON s.id=o.store_id LEFT JOIN users u ON u.id=o.user_id WHERE o.courier_id=? ORDER BY FIELD(o.status,'on_way','ready','confirmed','preparing','pending','delivered','cancelled'), o.created_at DESC LIMIT 30", [$user['id']]);
$stats = [
    'active' => (int)fetch_col("SELECT COUNT(*) FROM orders WHERE courier_id=? AND status IN ('ready','on_way')", [$user['id']]),
    'delivered' => (int)fetch_col("SELECT COUNT(*) FROM orders WHERE courier_id=? AND status='delivered'", [$user['id']]),
    'earnings' => (float)fetch_col("SELECT COALESCE(SUM(delivery_fee),0) FROM orders WHERE courier_id=? AND status='delivered'", [$user['id']]),
    'available' => count($available),
];
dash_header('مهماتي', 'استلم الطلبات ووصّلها بسرعة', 'courier', 'index.php');
?>

<div class="stat-grid">
  <div class="stat-card"><div class="sic"><?= icon('package', 20) ?></div><div class="label">مهام متاحة</div><strong><?= $stats['available'] ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('bike', 20) ?></div><div class="label">مهامي النشطة</div><strong><?= $stats['active'] ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('check-circle', 20) ?></div><div class="label">تم توصيلها</div><strong><?= $stats['delivered'] ?></strong></div>
  <div class="stat-card"><div class="sic"><?= icon('wallet', 20) ?></div><div class="label">أجور التوصيل</div><strong style="font-size:18px"><?= money($stats['earnings']) ?></strong></div>
</div>

<div class="dash-2col">
  <div>
    <div class="panel"><div class="panel-head"><h3><?= icon('zap', 18) ?> مهام متاحة الآن</h3><span class="chip chip-sm" style="margin-inline-start:auto">الأقرب لك أولاً</span></div><div class="panel-body" style="display:grid;gap:10px">
      <?php foreach ($available as $o): $mineOwn = (int)$o['courier_id'] === (int)$user['id']; $route = order_maps_url($o); ?>
        <div class="surface" style="padding:14px;border:1px solid var(--line)">
          <div class="flex items-center justify-between gap-1" style="margin-bottom:8px"><strong dir="ltr" style="font-size:12px"><?= e($o['order_no']) ?></strong><?= order_badge($o['status']) ?></div>
          <div style="font-size:12px;color:var(--muted);display:grid;gap:4px">
            <div><?= icon('store', 14) ?> <?= e($o['store_name'] ?? 'طلب مباشر') ?> · <?= e(['product'=>'منتجات','food'=>'طعام','delivery'=>'توصيل','service'=>'خدمة'][$o['type']] ?? $o['type']) ?></div>
            <div><?= icon('pin', 14) ?> <?= e($o['pickup_address'] ?: ($o['city'] . ' - ' . $o['district'])) ?> ← <?= e($o['dropoff_address'] ?: $o['address']) ?></div>
            <div><?= icon('phone', 14) ?> <span dir="ltr"><?= e($o['phone']) ?></span> · أجر التوصيل: <strong style="color:var(--teal-700)"><?= money($o['delivery_fee']) ?></strong></div>
            <?php if ($o['distance_km']): ?><div><?= icon('map', 14) ?> المسافة: <strong><?= e($o['distance_km']) ?> كم</strong> — <?= money($o['delivery_fee']) ?> (<?= money(setting('delivery_per_km', DEFAULT_DELIVERY_KM)) ?>/كم)</div><?php endif; ?>
          </div>
          <div class="flex gap-1 mt-2" style="flex-wrap:wrap">
            <?php if ($route): ?><a class="btn btn-outline btn-sm" href="<?= e($route) ?>" target="_blank" rel="noopener"><?= icon('map', 14) ?> المسار على خرائط جوجل</a><?php endif; ?>
            <?php if (!$mineOwn): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="accept"><button class="btn btn-accent btn-sm" type="submit"><?= icon('check', 14) ?> قبول المهمة</button></form>
            <?php else: ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="on_way"><button class="btn btn-primary btn-sm" type="submit"><?= icon('bike', 14) ?> في الطريق</button></form>
              <form method="post" data-confirm="تأكيد تسليم الطلب؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="delivered"><button class="btn btn-soft btn-sm" type="submit"><?= icon('check-circle', 14) ?> تم التسليم</button></form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$available): ?><div class="empty-state" style="padding:30px"><div class="empty-ic"><?= icon('bike', 28) ?></div><h3>لا توجد مهام متاحة الآن</h3><p>ستظهر الطلبات الجديدة هنا فوراً.</p></div><?php endif; ?>
    </div></div>
  </div>

  <aside>
    <div class="panel"><div class="panel-head"><h3><?= icon('receipt', 18) ?> سجل مهامي</h3></div><div class="panel-body flush">
      <?php foreach ($mine as $o): $route = order_maps_url($o); ?><div style="padding:12px 14px;border-bottom:1px solid var(--line-2);font-size:12px"><div class="flex items-center justify-between gap-1"><strong dir="ltr" style="font-size:11px"><?= e($o['order_no']) ?></strong><?= order_badge($o['status']) ?></div><div class="text-muted" style="margin-top:4px"><?= e($o['store_name'] ?? 'طلب توصيل') ?> · <?= e($o['city']) ?></div><div style="margin-top:4px;color:var(--teal-700);font-weight:700"><?= money($o['delivery_fee']) ?><?= $o['distance_km'] ? ' · ' . e($o['distance_km']) . ' كم' : '' ?></div>
        <div class="flex gap-1 mt-1" style="flex-wrap:wrap">
          <?php if ($route): ?><a class="btn btn-outline btn-sm" href="<?= e($route) ?>" target="_blank" rel="noopener"><?= icon('map', 13) ?> المسار</a><?php endif; ?>
        <?php if (in_array($o['status'], ['ready','on_way'], true)): ?><?php if ($o['status'] === 'ready'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="on_way"><button class="btn btn-soft btn-sm" type="submit">في الطريق</button></form><?php endif; ?><form method="post" data-confirm="تأكيد التسليم؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="delivered"><button class="btn btn-accent btn-sm" type="submit">تم التسليم</button></form><?php endif; ?>
        </div>
      </div><?php endforeach; ?>
      <?php if (!$mine): ?><div class="table-empty">لا توجد مهام مسندة لك بعد.</div><?php endif; ?>
    </div></div>
  </aside>
</div>
<?php dash_footer(); ?>
