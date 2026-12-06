<?php
/**
 * طلقة | TALQA — الإعدادات العامة
 */
declare(strict_types=1);

define('APP_NAME', 'طلقة');
define('APP_NAME_EN', 'TALQA');
define('APP_TAGLINE', 'كل احتياجاتك في مكان واحد');
define('ROOT_PATH', dirname(__DIR__));

$localConfig = ROOT_PATH . '/includes/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
};

defined('DB_HOST') || define('DB_HOST', $env('TALQA_DB_HOST', '127.0.0.1'));
defined('DB_PORT') || define('DB_PORT', $env('TALQA_DB_PORT', '3306'));
defined('DB_NAME') || define('DB_NAME', $env('TALQA_DB_NAME', 'talqa'));
defined('DB_USER') || define('DB_USER', $env('TALQA_DB_USER', 'root'));
defined('DB_PASS') || define('DB_PASS', $env('TALQA_DB_PASS', ''));
defined('APP_DEBUG') || define('APP_DEBUG', $env('TALQA_APP_DEBUG', '0') === '1');
defined('AUTO_BOOTSTRAP') || define('AUTO_BOOTSTRAP', $env('TALQA_AUTO_BOOTSTRAP', '1') === '1');

define('DEFAULT_CURRENCY', 'ر.ي');
define('DEFAULT_COMMISSION', 5);
define('DEFAULT_DELIVERY_BASE', 0);
define('DEFAULT_DELIVERY_KM', 100);
define('DEFAULT_DELIVERY_MIN', 100);
define('MAX_UPLOAD_MB', 4);

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https,
    ]);
    session_name('TALQA_SESSION');
    session_start();
}

/**
 * اكتشاف المسار الأساسي للمشروع (يعمل في الجذر أو داخل مجلد فرعي أو مع php -S)
 */
function detect_base_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $subdirs = ['/admin', '/seller', '/courier', '/api'];
    foreach ($subdirs as $sub) {
        if ($dir === $sub || str_ends_with($dir, $sub)) {
            $dir = substr($dir, 0, -strlen($sub));
            break;
        }
    }
    return $dir;
}
define('BASE_URL', detect_base_url());

date_default_timezone_set('Asia/Aden');
mb_internal_encoding('UTF-8');

require_once ROOT_PATH . '/includes/db.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/dash.php';

/* بوابة الدخول: لا يمكن تصفّح المنصة قبل تسجيل الدخول */
auth_gate();
