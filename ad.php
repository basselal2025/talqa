<?php
require_once __DIR__ . '/includes/config.php';

$id = int_input('id');
$ad = fetch_one(
    'SELECT a.*, u.name AS user_name, u.phone AS user_phone, sec.name AS section_name, sec.slug AS section_slug
     FROM ads a
     LEFT JOIN users u ON u.id = a.user_id
     JOIN sections sec ON sec.id = a.section_id
     WHERE a.id = ?',
    [$id]
);
$user = current_user();
$canView = $ad && ($ad['status'] === 'approved' || ($user && ($user['role'] === 'admin' || (int)$user['id'] === (int)$ad['user_id'])));
if (!$ad || !$canView) {
    http_response_code(404);
    $pageTitle = 'الإعلان غير متوفر — طلقة';
    include ROOT_PATH . '/includes/header.php';
    echo '<div class="container" style="padding:60px 20px"><div class="empty-state"><div class="empty-ic">' . icon('megaphone', 30) . '</div><h3>الإعلان غير متوفر</h3><p>قد يكون الإعلان محذوفاً أو بانتظار الموافقة.</p><a class="btn btn-primary" href="' . e(section_url('ads')) . '">تصفّح الإعلانات</a></div></div>';
    include ROOT_PATH . '/includes/footer.php';
    exit;
}

if (is_post() && input('action') === 'report') {
    check_csrf();
    if (!$user) {
        flash('error', 'سجّل الدخول للإبلاغ عن الإعلان.');
        redirect('login.php');
    }
    $reason = mb_substr((string)input('reason', 'أخرى'), 0, 120);
    $details = mb_substr((string)input('details', ''), 0, 500);
    q('INSERT INTO reports (user_id, item_type, item_id, reason, details, status, created_at) VALUES (?,?,?,?,?,?,NOW())',
        [$user['id'], 'ad', $id, $reason, $details, 'open']);
    flash('success', 'تم إرسال البلاغ، شكراً لمساعدتك في إبقاء طلقة آمناً.');
    redirect('ad.php?id=' . $id);
}

if ($ad['status'] === 'approved') {
    $seen = $_SESSION['ad_views'] ?? [];
    if (!in_array($id, $seen, true)) {
        q('UPDATE ads SET views = views + 1 WHERE id = ?', [$id]);
        $seen[] = $id;
        $_SESSION['ad_views'] = $seen;
        $ad['views']++;
    }
}

$related = fetch_all(
    "SELECT a.* FROM ads a WHERE a.status='approved' AND a.section_id=? AND a.id<>? ORDER BY a.is_featured DESC, a.created_at DESC LIMIT 4",
    [$ad['section_id'], $id]
);
$wa = preg_replace('/\D/', '', (string)($ad['whatsapp'] ?: $ad['phone']));
if ($wa && !str_starts_with($wa, '967')) $wa = '967' . ltrim($wa, '0');

$activeNav = $ad['section_slug'];
$pageTitle = $ad['title'] . ' — طلقة';
$pageDesc = excerpt($ad['description'], 160);
$themeSection = get_section_by_slug((string)$ad['section_slug']);
$isOwner = $user && (int)$user['id'] === (int)$ad['user_id'];

include ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="padding-top:16px">
  <nav class="breadcrumb" style="color:var(--muted)">
    <a href="<?= e(url('index.php')) ?>" style="color:var(--teal-700)">الرئيسية</a><span class="sep">/</span>
    <a href="<?= e(section_url($ad['section_slug'])) ?>" style="color:var(--teal-700)"><?= e($ad['section_name']) ?></a><span class="sep">/</span>
    <span class="current" style="color:var(--ink)"><?= e(excerpt($ad['title'], 40)) ?></span>
  </nav>

  <?php if ($ad['status'] !== 'approved'): ?>
    <div class="alert alert-<?= $ad['status'] === 'pending' ? 'warn' : 'error' ?>">
      <?= icon('info', 18) ?>
      <span>حالة الإعلان: <strong><?= e(status_label($ad['status'])) ?></strong>
      <?= $ad['status'] === 'pending' ? ' — الإعلان قيد المراجعة من الإدارة ولن يظهر للمستخدمين حتى يتم اعتماده.' : ' — لم يتم اعتماد الإعلان.' ?>
      <?= $ad['reject_reason'] ? ' السبب: ' . e($ad['reject_reason']) : '' ?></span>
    </div>
  <?php endif; ?>

  <div class="detail-grid">
    <div>
      <div class="gallery-main" style="aspect-ratio:4/3">
        <img src="<?= e(img_url($ad['image'])) ?>" alt="<?= e($ad['title']) ?>">
        <?php if ($ad['is_featured']): ?><span class="badge badge-feature" style="background:#08243f"><?= icon('zap', 12) ?> إعلان مميز</span><?php endif; ?>
      </div>
      <div class="detail-card mt-3">
        <h3 style="font-size:16px;margin-bottom:10px">تفاصيل الإعلان</h3>
        <p style="font-size:13.5px;line-height:2;color:var(--ink-2)"><?= nl2br(e($ad['description'])) ?></p>
        <div class="detail-facts" style="grid-template-columns:repeat(4,1fr)">
          <div class="fact"><?= icon('pin', 17) ?><div><strong>المدينة</strong><?= e($ad['city']) ?></div></div>
          <div class="fact"><?= icon('map', 17) ?><div><strong>المنطقة</strong><?= e($ad['district'] ?: 'غير محددة') ?></div></div>
          <div class="fact"><?= icon('calendar', 17) ?><div><strong>تاريخ النشر</strong><?= e(arabic_date($ad['created_at'])) ?></div></div>
          <div class="fact"><?= icon('eye', 17) ?><div><strong>المشاهدات</strong><?= number_format((int)$ad['views']) ?></div></div>
        </div>
      </div>

      <div class="surface surface-pad mt-3">
        <h3 style="font-size:15px;margin-bottom:10px"><?= icon('shield', 18) ?> نصائح أمان للمعاملات</h3>
        <ul style="display:grid;gap:7px;font-size:12px;color:var(--ink-2)">
          <li>• قابل البائع في مكان عام آمن وتأكد من المنتج قبل الدفع.</li>
          <li>• لا تحوّل أموالاً مسبقاً لشخص لا تعرفه.</li>
          <li>• تجنّب مشاركة بياناتك البنكية أو رموز التحقق مع أي طرف.</li>
          <li>• أبلغ عن أي إعلان مشبوه من زر الإبلاغ.</li>
        </ul>
      </div>
    </div>

    <aside class="detail-card" style="position:sticky;top:140px">
      <div class="detail-store-line">
        <span class="badge badge-brand"><?= icon($ad['section_slug'] === 'cars' ? 'car' : ($ad['section_slug'] === 'realestate' ? 'building' : 'tag'), 13) ?> <?= e($ad['section_name']) ?></span>
        <span style="margin-inline-start:auto"><?= e(time_ago($ad['created_at'])) ?></span>
      </div>
      <h1 style="font-size:24px"><?= e($ad['title']) ?></h1>
      <div class="detail-price-row">
        <span class="detail-price"><?= (float)$ad['price'] > 0 ? money($ad['price']) : 'قابل للتفاوض' ?></span>
      </div>
      <div class="detail-facts" style="grid-template-columns:1fr 1fr;margin-top:0">
        <div class="fact"><?= icon('pin', 17) ?><div><strong>الموقع</strong><?= e($ad['city']) ?></div></div>
        <div class="fact"><?= icon('user', 17) ?><div><strong>المعلن</strong><?= e($ad['user_name'] ?: 'مستخدم طلقة') ?></div></div>
      </div>

      <div class="btn-group mt-3" style="display:grid;grid-template-columns:1fr 1fr">
        <?php if ($ad['phone']): ?>
          <a class="btn btn-primary" href="tel:<?= e($ad['phone']) ?>"><?= icon('phone', 17) ?> اتصال</a>
        <?php endif; ?>
        <?php if ($wa): ?>
          <a class="btn btn-accent" href="https://wa.me/<?= e($wa) ?>?text=<?= e(urlencode('مرحباً، بخصوص إعلانك: ' . $ad['title'])) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 17) ?> واتساب</a>
        <?php endif; ?>
      </div>
      <button class="btn btn-outline btn-block mt-2" type="button" data-fav="ad" data-id="<?= (int)$ad['id'] ?>"><?= icon('heart', 17) ?> احفظ الإعلان</button>

      <div class="trust-row">
        <span><?= icon('shield', 15) ?> إعلان مُراجع</span>
        <span><?= icon('eye', 15) ?> <?= number_format((int)$ad['views']) ?> مشاهدة</span>
      </div>

      <details class="mt-3" style="border-top:1px solid var(--line-2);padding-top:12px">
        <summary style="font-size:12px;color:var(--muted);cursor:pointer"><?= icon('alert', 14) ?> الإبلاغ عن هذا الإعلان</summary>
        <form method="post" class="mt-2">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="report">
          <select class="form-control mb-2" name="reason" required>
            <option value="إعلان مشبوه أو احتيال">إعلان مشبوه أو احتيال</option>
            <option value="سعر غير واقعي">سعر غير واقعي</option>
            <option value="إعلان مكرر">إعلان مكرر</option>
            <option value="محتوى غير مناسب">محتوى غير مناسب</option>
            <option value="منتج مخالف">منتج مخالف</option>
            <option value="أخرى">أخرى</option>
          </select>
          <textarea class="form-control mb-2" name="details" rows="2" placeholder="تفاصيل إضافية (اختياري)"></textarea>
          <button class="btn btn-danger btn-sm btn-block" type="submit">إرسال البلاغ</button>
        </form>
      </details>
    </aside>
  </div>

  <?php if ($related): ?>
    <section class="section">
      <div class="section-head"><div><h2><?= icon('megaphone', 20) ?> إعلانات مشابهة</h2><p>المزيد في قسم <?= e($ad['section_name']) ?></p></div><a class="link-more" href="<?= e(section_url($ad['section_slug'])) ?>">عرض الكل <?= icon('arrow-left', 14) ?></a></div>
      <div class="grid grid-4"><?php foreach ($related as $rel): ?><?= render_ad_card($rel) ?><?php endforeach; ?></div>
    </section>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
