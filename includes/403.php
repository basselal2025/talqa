<?php
http_response_code(403);
$pageTitle = 'غير مصرّح بالوصول — طلقة';
include ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="padding:60px 20px">
  <div class="empty-state" style="max-width:560px;margin:auto">
    <div class="empty-ic" style="background:#fee2e2;color:#b91c1c"><?= icon('shield', 32) ?></div>
    <h3>هذه الصفحة غير متاحة لحسابك</h3>
    <p>تحتاج إلى صلاحية مختلفة للوصول إلى هذه الصفحة. إذا كنت تعتقد أن هذا خطأ، تواصل مع الدعم.</p>
    <div class="btn-group" style="justify-content:center">
      <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">العودة للرئيسية</a>
      <a class="btn btn-outline" href="<?= e(url('account.php')) ?>">حسابي</a>
    </div>
  </div>
</div>
<?php include ROOT_PATH . '/includes/footer.php'; ?>
