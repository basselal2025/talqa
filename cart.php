<?php
require_once __DIR__ . '/includes/config.php';

$action = input('action', '');
if (is_post()) {
    check_csrf();
    $productId = int_input('product_id');
    $qty = max(0, min(99, int_input('qty', 1)));
    $redirectTo = input('redirect', '');

    if ($action === 'add') {
        $product = fetch_one('SELECT p.id FROM products p JOIN stores s ON s.id=p.store_id WHERE p.id=? AND p.is_active=1 AND s.is_active=1', [$productId]);
        if ($product) {
            cart_add($productId, max(1, $qty));
            flash('success', 'تمت إضافة المنتج إلى السلة.');
        } else {
            flash('error', 'المنتج غير متوفر حالياً.');
        }
    } elseif ($action === 'update') {
        cart_set($productId, $qty);
        flash('success', 'تم تحديث السلة.');
    } elseif ($action === 'remove') {
        cart_remove($productId);
        flash('success', 'تم حذف المنتج من السلة.');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('success', 'تم تفريغ السلة.');
    }

    if ($redirectTo && str_starts_with($redirectTo, '/')) {
        header('Location: ' . $redirectTo);
        exit;
    }
    redirect('cart.php');
}

$totals = cart_totals();
$groups = group_cart_by_store($totals['items']);
$pageTitle = 'سلة التسوق — طلقة';
include ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container page-hero-inner">
    <nav class="breadcrumb"><a href="<?= e(url('index.php')) ?>">الرئيسية</a><span class="sep">/</span><span class="current">سلة التسوق</span></nav>
    <h1><?= icon('cart', 26) ?> سلة التسوق</h1>
    <p>راجع مشترياتك ثم أكمل الطلب بسهولة.</p>
  </div>
</section>

<div class="container" style="padding-top:22px">
  <?php if (!$totals['items']): ?>
    <div class="empty-state">
      <div class="empty-ic"><?= icon('cart', 34) ?></div>
      <h3>سلتك فارغة حالياً</h3>
      <p>ابدأ التسوق وأضف منتجاتك المفضلة إلى السلة.</p>
      <a class="btn btn-accent btn-lg" href="<?= e(url('categories.php')) ?>">تصفح المنتجات</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <div>
        <div class="flex items-center justify-between mb-2">
          <span class="text-muted" style="font-size:12.5px"><?= count($totals['items']) ?> منتج من <?= count($groups) ?> متجر</span>
          <form method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-ghost btn-sm" style="color:var(--muted)" type="submit" data-confirm="هل تريد تفريغ السلة؟"><?= icon('trash', 15) ?> تفريغ السلة</button></form>
        </div>

        <?php foreach ($groups as $group): ?>
          <div class="surface mb-2" style="overflow:hidden">
            <div class="panel-head" style="background:#fbfdff">
              <div class="flex items-center gap-1">
                <?= icon('store', 18) ?>
                <strong style="font-size:13.5px"><?= e($group['store']['name']) ?></strong>
                <span class="text-muted" style="font-size:11px">· <?= e($group['store']['city']) ?></span>
              </div>
              <span class="chip chip-sm" style="margin-inline-start:auto"><?= icon('truck', 13) ?> <?= (float)$group['store']['delivery_fee'] > 0 ? money($group['store']['delivery_fee']) : 'توصيل مجاني' ?></span>
            </div>
            <div style="padding:12px;display:grid;gap:10px">
              <?php foreach ($group['items'] as $item): $p = $item['product']; ?>
                <div class="cart-item" style="border:0;padding:0;box-shadow:none">
                  <a class="cart-thumb" href="<?= e(product_url($p['id'])) ?>"><img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>"></a>
                  <div class="cart-info">
                    <h3><a href="<?= e(product_url($p['id'])) ?>"><?= e($p['name']) ?></a></h3>
                    <div class="store-name"><?= e($p['store_name']) ?> · <?= e($p['unit']) ?></div>
                    <div class="price"><?= money($p['price']) ?></div>
                  </div>
                  <form method="post" action="<?= e(url('cart.php')) ?>" class="flex items-center gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <div class="qty" data-autosubmit>
                      <button type="button" class="qty-minus"><?= icon('minus', 15) ?></button>
                      <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="99">
                      <button type="button" class="qty-plus"><?= icon('plus', 15) ?></button>
                    </div>
                  </form>
                  <div style="min-width:88px;text-align:left;font-weight:800;color:var(--teal-700)"><?= money($item['line_total']) ?></div>
                  <form method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button class="cart-remove" type="submit" aria-label="حذف"><?= icon('trash', 18) ?></button></form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <aside class="summary">
        <h3><?= icon('receipt', 20) ?> ملخص الطلب</h3>
        <div class="summary-row"><span>المجموع الفرعي</span><span><?= money($totals['subtotal']) ?></span></div>
        <div class="summary-row"><span>رسوم التوصيل</span><span><?= $totals['delivery'] > 0 ? money($totals['delivery']) : 'مجاني' ?></span></div>
        <div class="summary-row muted"><span>العمولة</span><span>مشمولة في سعر الخدمة</span></div>
        <div class="summary-row total"><span>الإجمالي</span><b><?= money($totals['total']) ?></b></div>
        <a class="btn btn-accent btn-lg btn-block" href="<?= e(url('checkout.php')) ?>">إتمام الطلب <?= icon('arrow-left', 18) ?></a>
        <a class="btn btn-outline btn-block" href="<?= e(url('categories.php')) ?>">متابعة التسوق</a>
        <div class="summary-note"><?= icon('shield', 14) ?> الدفع آمن — عند الاستلام أو بالمحفظة</div>
      </aside>
    </div>
  <?php endif; ?>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
