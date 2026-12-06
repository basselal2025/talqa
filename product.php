<?php
require_once __DIR__ . '/includes/config.php';

$id = int_input('id');
$product = fetch_one(
    'SELECT p.*, s.name AS store_name, s.id AS store_id, s.city AS store_city, s.district AS store_district,
            s.phone AS store_phone, s.whatsapp AS store_whatsapp, s.logo AS store_logo, s.rating AS store_rating,
            s.is_verified, s.delivery_time, s.delivery_fee, s.section_id, sec.slug AS section_slug, sec.name AS section_name
     FROM products p
     JOIN stores s ON s.id = p.store_id
     JOIN sections sec ON sec.id = s.section_id
     WHERE p.id = ?',
    [$id]
);
if (!$product || (!(int)$product['is_active']) || !(int)fetch_col('SELECT is_active FROM stores WHERE id = ?', [$product['store_id']])) {
    http_response_code(404);
    $pageTitle = 'المنتج غير متوفر — طلقة';
    include ROOT_PATH . '/includes/header.php';
    echo '<div class="container" style="padding:60px 20px"><div class="empty-state"><div class="empty-ic">' . icon('package', 30) . '</div><h3>المنتج غير متوفر</h3><p>قد يكون المنتج محذوفاً أو غير متاح حالياً.</p><a class="btn btn-primary" href="' . e(url('index.php')) . '">العودة للرئيسية</a></div></div>';
    include ROOT_PATH . '/includes/footer.php';
    exit;
}

$user = current_user();

if (is_post() && input('action') === 'review') {
    check_csrf();
    if (!$user) {
        flash('error', 'سجّل الدخول لإضافة تقييم.');
        redirect('login.php');
    }
    $rating = max(1, min(5, int_input('rating', 5)));
    $comment = mb_substr((string)input('comment', ''), 0, 500);
    q('INSERT INTO reviews (user_id, item_type, item_id, rating, comment, created_at) VALUES (?,?,?,?,?,NOW())',
        [$user['id'], 'product', $id, $rating, $comment]);
    $agg = fetch_one('SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE item_type = ? AND item_id = ?', ['product', $id]);
    q('UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?', [round((float)$agg['avg_rating'], 1), (int)$agg['cnt'], $id]);
    flash('success', 'شكراً لك، تم إضافة تقييمك.');
    redirect('product.php?id=' . $id);
}

$reviews = fetch_all(
    'SELECT r.*, u.name AS user_name FROM reviews r JOIN users u ON u.id = r.user_id
     WHERE r.item_type = ? AND r.item_id = ? ORDER BY r.created_at DESC LIMIT 8',
    ['product', $id]
);
$related = fetch_all(
    'SELECT p.*, s.name AS store_name FROM products p JOIN stores s ON s.id = p.store_id
     WHERE p.is_active = 1 AND s.is_active = 1 AND p.id <> ? AND (p.store_id = ? OR p.category_id = ?)
     ORDER BY p.store_id = ? DESC, p.rating DESC LIMIT 4',
    [$id, $product['store_id'], $product['category_id'], $product['store_id']]
);
$storeProducts = (int)fetch_col('SELECT COUNT(*) FROM products WHERE store_id = ? AND is_active = 1', [$product['store_id']]);

$activeNav = $product['section_slug'];
$pageTitle = $product['name'] . ' — ' . $product['store_name'] . ' | طلقة';
$pageDesc = excerpt($product['description'], 160);
$themeSection = get_section_by_slug((string)$product['section_slug']);
$discount = discount_percent($product['price'], $product['old_price']);
$wa = preg_replace('/\D/', '', (string)($product['store_whatsapp'] ?: $product['store_phone']));
if ($wa && !str_starts_with($wa, '967')) $wa = '967' . ltrim($wa, '0');
$inStock = (int)$product['stock'] > 0;

include ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="padding-top:16px">
  <nav class="breadcrumb" style="color:var(--muted)">
    <a href="<?= e(url('index.php')) ?>" style="color:var(--teal-700)">الرئيسية</a><span class="sep">/</span>
    <a href="<?= e(section_url($product['section_slug'])) ?>" style="color:var(--teal-700)"><?= e($product['section_name']) ?></a><span class="sep">/</span>
    <a href="<?= e(store_url($product['store_id'])) ?>" style="color:var(--teal-700)"><?= e($product['store_name']) ?></a><span class="sep">/</span>
    <span class="current" style="color:var(--ink)"><?= e($product['name']) ?></span>
  </nav>

  <div class="detail-grid">
    <div>
      <div class="gallery-main">
        <img src="<?= e(img_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
        <?php if ($discount): ?><span class="badge badge-sale" style="font-size:12px;padding:6px 10px">خصم <?= $discount ?>%</span><?php endif; ?>
      </div>
      <div class="gallery-thumbs">
        <button type="button" class="active" data-src="<?= e(img_url($product['image'])) ?>"><img src="<?= e(img_url($product['image'])) ?>" alt=""></button>
        <?php foreach ($related as $rel): ?>
          <button type="button" data-src="<?= e(img_url($rel['image'])) ?>"><img src="<?= e(img_url($rel['image'])) ?>" alt="<?= e($rel['name']) ?>"></button>
        <?php endforeach; ?>
      </div>

      <div class="detail-card mt-3">
        <div class="detail-desc" style="margin-top:0">
          <h3>وصف المنتج</h3>
          <p><?= nl2br(e($product['description'] ?: 'لا يوجد وصف إضافي لهذا المنتج.')) ?></p>
        </div>
        <div class="detail-facts">
          <div class="fact"><?= icon('package', 18) ?><div><strong>التوفر</strong><?= $inStock ? 'متوفر (' . (int)$product['stock'] . ')' : 'غير متوفر حالياً' ?></div></div>
          <div class="fact"><?= icon('truck', 18) ?><div><strong>التوصيل</strong><?= e($product['delivery_time'] ?: 'حسب المتجر') ?></div></div>
          <div class="fact"><?= icon('shield', 18) ?><div><strong>الضمان</strong>حسب سياسة المتجر</div></div>
        </div>
      </div>

      <div class="surface surface-pad mt-3">
        <div class="section-head" style="margin-bottom:12px">
          <div><h2 style="font-size:17px"><?= icon('star', 19) ?> التقييمات (<?= (int)$product['reviews_count'] ?>)</h2></div>
          <div><?= stars((float)$product['rating']) ?> <strong style="font-size:12px"><?= number_format((float)$product['rating'], 1) ?></strong></div>
        </div>
        <?php if ($reviews): ?>
          <?php foreach ($reviews as $rev): ?>
            <div style="border-top:1px solid var(--line-2);padding:11px 0">
              <div class="flex items-center gap-1 mb-1">
                <span class="avatar" style="width:28px;height:28px;font-size:10px"><?= e(mb_substr($rev['user_name'], 0, 1)) ?></span>
                <strong style="font-size:12px"><?= e($rev['user_name']) ?></strong>
                <span class="text-muted" style="font-size:10px;margin-inline-start:auto"><?= e(time_ago($rev['created_at'])) ?></span>
              </div>
              <div><?= stars((float)$rev['rating']) ?></div>
              <?php if ($rev['comment']): ?><p style="font-size:12px;color:var(--ink-2);margin-top:3px"><?= e($rev['comment']) ?></p><?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted" style="font-size:12px">لا توجد تقييمات بعد. كن أول من يقيّم هذا المنتج.</p>
        <?php endif; ?>

        <?php if ($user): ?>
          <form method="post" class="mt-2" style="background:#f8fbfd;border:1px solid var(--line-2);border-radius:12px;padding:13px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="review">
            <label class="form-label">أضف تقييمك</label>
            <div class="flex items-center gap-1 mb-2" style="font-size:22px;color:#f59e0b">
              <select class="select" name="rating" style="height:36px">
                <option value="5">★★★★★ ممتاز</option>
                <option value="4">★★★★ جيد جداً</option>
                <option value="3">★★★ جيد</option>
                <option value="2">★★ ضعيف</option>
                <option value="1">★ سيئ</option>
              </select>
            </div>
            <textarea class="form-control" name="comment" rows="2" placeholder="شاركنا تجربتك مع المنتج..." maxlength="500"></textarea>
            <button class="btn btn-primary btn-sm mt-2" type="submit">إرسال التقييم</button>
          </form>
        <?php else: ?>
          <a class="btn btn-soft btn-sm mt-2" href="<?= e(url('login.php')) ?>">سجّل الدخول لتقييم المنتج</a>
        <?php endif; ?>
      </div>
    </div>

    <aside class="detail-card" style="position:sticky;top:140px">
      <div class="detail-store-line">
        <span><?= icon('store', 15) ?> متوفر لدى</span>
        <a href="<?= e(store_url($product['store_id'])) ?>"><?= e($product['store_name']) ?></a>
        <?php if ($product['is_verified']): ?><span class="verified"><?= icon('check-circle', 15) ?></span><?php endif; ?>
      </div>
      <h1><?= e($product['name']) ?></h1>
      <div class="detail-meta">
        <?= stars((float)$product['rating']) ?>
        <strong><?= number_format((float)$product['rating'], 1) ?></strong>
        <span>(<?= (int)$product['reviews_count'] ?> تقييم)</span>
        <span class="dot"></span>
        <span><?= icon('pin', 13) ?> <?= e($product['store_city']) ?></span>
        <span class="dot"></span>
        <span><?= $inStock ? 'متوفر' : 'نفد المخزون' ?></span>
      </div>

      <div class="detail-price-row">
        <span class="detail-price"><?= money($product['price']) ?></span>
        <?php if ($product['old_price'] && (float)$product['old_price'] > (float)$product['price']): ?>
          <del class="detail-old"><?= money($product['old_price'], false) ?></del>
          <span class="detail-save">توفّر <?= money((float)$product['old_price'] - (float)$product['price']) ?></span>
        <?php endif; ?>
        <span style="margin-inline-start:auto;font-size:11.5px;color:var(--muted)">السعر شامل <?= e($product['unit']) ?></span>
      </div>

      <form action="<?= e(url('cart.php')) ?>" method="post" class="add-cart-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
        <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
        <label class="form-label">الكمية</label>
        <div class="buy-row">
          <div class="qty">
            <button type="button" class="qty-minus" aria-label="تقليل"><?= icon('minus', 17) ?></button>
            <input type="number" name="qty" value="1" min="1" max="<?= max(1, (int)$product['stock']) ?>" aria-label="الكمية">
            <button type="button" class="qty-plus" aria-label="زيادة"><?= icon('plus', 17) ?></button>
          </div>
          <button class="btn btn-accent btn-lg" type="submit" <?= $inStock ? '' : 'disabled' ?>><?= icon('cart', 19) ?> <?= $inStock ? 'أضف إلى السلة' : 'غير متوفر' ?></button>
          <button class="btn btn-outline btn-lg fav-btn-detail" type="button" data-fav="product" data-id="<?= (int)$product['id'] ?>" style="flex:none;width:52px;padding:0" aria-label="المفضلة"><?= icon('heart', 20) ?></button>
        </div>
      </form>

      <div class="btn-group" style="margin-top:2px">
        <a class="btn btn-primary" style="flex:1" href="<?= e(url('cart.php')) ?>"><?= icon('cart', 17) ?> اذهب للسلة</a>
        <?php if ($wa): ?>
          <a class="btn btn-outline" style="flex:1;color:#15803d;border-color:#bbf7d0" href="https://wa.me/<?= e($wa) ?>?text=<?= e(urlencode('مرحباً، استفسر عن: ' . $product['name'])) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 17) ?> واتساب</a>
        <?php endif; ?>
      </div>

      <div class="trust-row">
        <span><?= icon('shield', 15) ?> شراء آمن</span>
        <span><?= icon('truck', 15) ?> توصيل سريع</span>
        <span><?= icon('refresh', 15) ?> إمكانية الاسترجاع</span>
      </div>

      <div class="seller-box">
        <img src="<?= e(img_url($product['store_logo'])) ?>" alt="<?= e($product['store_name']) ?>">
        <div>
          <strong><?= e($product['store_name']) ?> <?= $product['is_verified'] ? '✓' : '' ?></strong>
          <span><?= $storeProducts ?> منتج · <?= number_format((float)$product['store_rating'], 1) ?> ★ · <?= e($product['store_city']) ?></span>
        </div>
        <a class="btn btn-soft btn-sm" href="<?= e(store_url($product['store_id'])) ?>">المتجر</a>
      </div>
    </aside>
  </div>

  <?php if ($related): ?>
    <section class="section">
      <div class="section-head"><div><h2><?= icon('sparkles', 21) ?> قد يعجبك أيضاً</h2><p>منتجات مشابهة من نفس المتجر</p></div></div>
      <div class="grid grid-4"><?php foreach ($related as $rel): ?><?= render_product_card($rel) ?><?php endforeach; ?></div>
    </section>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
