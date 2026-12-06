<?php
/**
 * مثال إعدادات محلية (انسخه إلى config.local.php أو استخدم متغيرات البيئة)
 * لا تضع أسرار حقيقية داخل config.php المرفوع إلى GitHub.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'talqa');
define('DB_USER', 'root');
define('DB_PASS', '');

// إعداد المدير الأول (يُستخدم فقط عند أول تثبيت لقاعدة بيانات فارغة)
putenv('TALQA_ADMIN_NAME=مدير النظام');
putenv('TALQA_ADMIN_PHONE=7XXXXXXXX');
putenv('TALQA_ADMIN_PASSWORD=change-me');
