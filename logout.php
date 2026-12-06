<?php
require_once __DIR__ . '/includes/config.php';
if (is_post()) {
    check_csrf();
    unset($_SESSION['user_id'], $_SESSION['cart']);
    session_regenerate_id(true);
    flash('success', 'تم تسجيل الخروج بنجاح.');
}
redirect('index.php');
