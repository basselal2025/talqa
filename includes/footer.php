</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col brand-col">
        <a class="brand" href="<?= e(url('index.php')) ?>">
          <span class="brand-mark">ط</span>
          <span class="brand-text">
            <span class="brand-name"><?= e(setting('site_name', APP_NAME)) ?></span>
            <span class="brand-tag">TALQA</span>
          </span>
        </a>
        <p class="footer-about"><?= e(setting('footer_about', 'كل احتياجاتك في مكان واحد: تسوّق، خدمات، إعلانات وتوصيل.')) ?></p>
        <?php $supportPhone = trim((string)setting('support_phone', '')); $supportWhatsapp = trim((string)setting('support_whatsapp', '')); ?>
        <div class="socials">
          <?php if ($supportPhone !== ''): ?><a href="tel:<?= e($supportPhone) ?>" aria-label="اتصل بنا"><?= icon('phone', 18) ?></a><?php endif; ?>
          <?php if ($supportWhatsapp !== ''): ?><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $supportWhatsapp)) ?>" target="_blank" rel="noopener" aria-label="واتساب"><?= icon('whatsapp', 18) ?></a><?php endif; ?>
          <a href="<?= e(url('welcome.php')) ?>" aria-label="طلقة"><?= icon('sparkles', 18) ?></a>
        </div>
      </div>

      <div class="footer-col">
        <h4>الأقسام</h4>
        <ul>
          <?php foreach (array_slice($navSections, 0, 6) as $fs): ?>
            <li><a href="<?= e(section_url($fs['slug'])) ?>"><?= e($fs['name']) ?></a></li>
          <?php endforeach; ?>
          <li><a href="<?= e(url('categories.php')) ?>">جميع التصنيفات</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>روابط سريعة</h4>
        <ul>
          <li><a href="<?= e(url('advertise.php')) ?>">انشر إعلانك</a></li>
          <li><a href="<?= e(url('delivery.php')) ?>">اطلب مندوباً</a></li>
          <li><a href="<?= e(url('become-seller.php')) ?>">كن بائعاً في طلقة</a></li>
          <li><a href="<?= e(url('orders.php')) ?>">تتبّع طلبك</a></li>
          <li><a href="<?= e(url('favorites.php')) ?>">المفضلة</a></li>
          <li><a href="<?= e(url('account.php')) ?>">حسابي</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>تواصل معنا</h4>
        <ul class="footer-contact">
          <?php if ($supportPhone !== ''): ?><li><?= icon('phone', 16) ?><span dir="ltr"><a href="tel:<?= e($supportPhone) ?>"><?= e($supportPhone) ?></a></span></li><?php endif; ?>
          <?php if ($supportWhatsapp !== ''): ?><li><?= icon('whatsapp', 16) ?><span dir="ltr"><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $supportWhatsapp)) ?>" target="_blank" rel="noopener">واتساب الدعم</a></span></li><?php endif; ?>
          <li><?= icon('pin', 16) ?><span><?= e(setting('default_city', '')) ?></span></li>
        </ul>
        <a class="btn btn-accent btn-sm mt-1" href="<?= e(url('delivery.php')) ?>"><?= icon('truck', 16) ?> اطلب توصيل الآن</a>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© <?= date('Y') ?> <?= e(setting('site_name', APP_NAME)) ?> — جميع الحقوق محفوظة. صُنع بحب في اليمن 🇾🇪</span>
      <div class="payment-marks">
        <span>الدفع عند الاستلام</span>
        <span>المحافظ الإلكترونية</span>
        <button type="button" class="link-more" data-install-app style="background:none;border:0;font:inherit;color:inherit;cursor:pointer;padding:0"><?= icon('download', 13) ?> تثبيت تطبيق طلقة</button>
      </div>
    </div>
  </div>
</footer>

<!-- ======================= القائمة السفلية ======================= -->
<nav class="bottom-nav" aria-label="التنقل السريع">
  <div class="bottom-nav-inner">
    <?php $self = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
    <a class="bnav-item<?= $self === 'index.php' ? ' active' : '' ?>" href="<?= e(url('index.php')) ?>"><?= icon('home', 21) ?><span>الرئيسية</span></a>
    <a class="bnav-item<?= in_array($self, ['categories.php', 'category.php', 'search.php'], true) ? ' active' : '' ?>" href="<?= e(url('categories.php')) ?>"><?= icon('grid', 21) ?><span>التصنيفات</span></a>
    <a class="bnav-item<?= $self === 'favorites.php' ? ' active' : '' ?>" href="<?= e(url('favorites.php')) ?>"><?= icon('heart', 21) ?><span>المفضلة</span></a>
    <a class="bnav-item<?= in_array($self, ['orders.php', 'order.php', 'checkout.php'], true) ? ' active' : '' ?>" href="<?= e(url('orders.php')) ?>"><?= icon('receipt', 21) ?><span>طلباتي</span>
      <?php if ($user && ($pendingCount = (int)fetch_col("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status NOT IN ('delivered','cancelled')", [$user['id']]))): ?>
        <span class="bnav-badge"><?= $pendingCount ?></span>
      <?php endif; ?>
    </a>
    <a class="bnav-item<?= in_array($self, ['account.php', 'login.php', 'register.php'], true) ? ' active' : '' ?>" href="<?= e(url('account.php')) ?>"><?= icon('user', 21) ?><span>حسابي</span></a>
  </div>
</nav>

<button class="to-top" type="button" aria-label="العودة إلى الأعلى"><?= icon('arrow-left', 18, 'rotate-90') ?></button>

<script src="<?= e(asset('js/app.js')) ?>?v=1.2" defer></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
