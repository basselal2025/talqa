<?php
require_once __DIR__ . '/../includes/config.php';
require_login(['admin']);

if (is_post()) {
    check_csrf();
    $id = int_input('id');
    $action = input('action', '');
    $target = fetch_one('SELECT * FROM users WHERE id=?', [$id]);
    if (!$target) {
        flash('error', 'المستخدم غير موجود.');
    } elseif ($action === 'toggle') {
        if ($id === (int)current_user()['id']) {
            flash('error', 'لا يمكنك إيقاف حسابك الحالي.');
        } else {
            q('UPDATE users SET is_active = 1 - is_active WHERE id=?', [$id]);
            flash('success', $target['is_active'] ? 'تم إيقاف الحساب.' : 'تم تفعيل الحساب.');
        }
    } elseif ($action === 'role') {
        $role = input('role', 'customer');
        if (!in_array($role, ['customer', 'seller', 'provider', 'courier', 'admin'], true)) {
            flash('error', 'الصلاحية غير صحيحة.');
        } else {
            q('UPDATE users SET role=? WHERE id=?', [$role, $id]);
            flash('success', 'تم تحديث صلاحية الحساب.');
        }
    } elseif ($action === 'password') {
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash('123456', PASSWORD_DEFAULT), $id]);
        flash('success', 'تمت إعادة كلمة المرور إلى 123456.');
    }
    redirect('admin/users.php');
}

$role = input('role', '');
$where = '1=1';
$params = [];
if (in_array($role, ['customer', 'seller', 'provider', 'courier', 'admin'], true)) {
    $where .= ' AND role=?';
    $params[] = $role;
}
$page = max(1, int_input('page', 1));
$perPage = 20;
$total = (int)fetch_col("SELECT COUNT(*) FROM users WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$users = fetch_all("SELECT * FROM users WHERE $where ORDER BY id DESC LIMIT $perPage OFFSET $offset", $params);
$counts = fetch_all('SELECT role, COUNT(*) c FROM users GROUP BY role');
$countMap = [];
foreach ($counts as $c) { $countMap[$c['role']] = (int)$c['c']; }

dash_header('المستخدمون', 'إدارة الحسابات والصلاحيات', 'admin', 'users.php');
?>

<div class="panel">
  <div class="panel-head">
    <h3><?= icon('users', 18) ?> جميع المستخدمين <span class="chip chip-sm"><?= $total ?></span></h3>
    <div class="flex items-center gap-1" style="margin-inline-start:auto">
      <?= dash_table_search('#usersTable') ?>
    </div>
  </div>
  <div class="panel-body" style="padding-bottom:8px">
    <div class="chips-row">
      <a class="chip-link<?= !$role ? ' active' : '' ?>" href="?">الكل (<?= array_sum($countMap) ?>)</a>
      <?php foreach (['customer' => 'عملاء', 'seller' => 'بائعون', 'provider' => 'مقدمو خدمة', 'courier' => 'مندوبون', 'admin' => 'مديرون'] as $key => $label): ?>
        <a class="chip-link<?= $role === $key ? ' active' : '' ?>" href="?role=<?= e($key) ?>"><?= e($label) ?> (<?= $countMap[$key] ?? 0 ?>)</a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="panel-body flush">
    <div class="table-wrap">
      <table class="table" id="usersTable">
        <thead><tr><th>المستخدم</th><th>الصلاحية</th><th>المدينة</th><th>المحفظة</th><th>الحالة</th><th>التاريخ</th><th>إجراءات</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><div class="cell-main">
                <span class="avatar" style="width:32px;height:32px;font-size:11px"><?= e(mb_substr($u['name'], 0, 1)) ?></span>
                <div><strong><?= e(excerpt($u['name'], 24)) ?></strong><span dir="ltr" style="direction:ltr"><?= e($u['phone']) ?></span></div>
              </div></td>
              <td>
                <form method="post" class="flex items-center gap-1">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="role">
                  <select class="form-control" name="role" style="min-width:120px;padding:5px 8px;font-size:11px">
                    <?php foreach (['customer' => 'عميل', 'seller' => 'صاحب متجر', 'provider' => 'مقدم خدمة', 'courier' => 'مندوب', 'admin' => 'مدير'] as $k => $l): ?>
                      <option value="<?= e($k) ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= e($l) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-soft btn-sm" type="submit" title="حفظ الصلاحية"><?= icon('check', 13) ?></button>
                </form>
              </td>
              <td><?= e($u['city'] ?? '—') ?></td>
              <td><strong style="color:var(--teal-700)"><?= money($u['wallet']) ?></strong></td>
              <td><span class="badge badge-<?= $u['is_active'] ? 'success' : 'danger' ?>"><?= $u['is_active'] ? 'نشط' : 'موقوف' ?></span></td>
              <td><?= e(time_ago($u['created_at'])) ?></td>
              <td><div class="table-actions">
                <form method="post" data-confirm="<?= $u['is_active'] ? 'إيقاف هذا الحساب؟' : 'تفعيل هذا الحساب؟' ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-outline btn-sm" type="submit"><?= icon($u['is_active'] ? 'ban' : 'check-circle', 13) ?> <?= $u['is_active'] ? 'إيقاف' : 'تفعيل' ?></button></form>
                <form method="post" data-confirm="إعادة كلمة المرور إلى 123456؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="password"><button class="btn btn-ghost btn-sm" type="submit" title="إعادة كلمة المرور"><?= icon('refresh', 13) ?></button></form>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (!$users): ?><div class="table-empty">لا يوجد مستخدمون مطابقون.</div><?php endif; ?>
    </div>
    <?= dash_pagination($page, $pages, $role ? ['role' => $role] : []) ?>
  </div>
</div>

<?php dash_footer(); ?>
