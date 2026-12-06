<?php
/**
 * طلقة — الاتصال بقاعدة البيانات + التثبيت التلقائي
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $server = new PDO($dsn, DB_USER, DB_PASS, $options);
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+03:00'");

        $installed = false;
        try {
            $check = $pdo->query("SHOW TABLES LIKE 'users'");
            $installed = (bool)$check->fetchColumn();
        } catch (Throwable $e) {
        }

        if (!$installed) {
            $sqlFile = ROOT_PATH . '/database/talqa.sql';
            if (!is_file($sqlFile)) {
                throw new RuntimeException('ملف قاعدة البيانات database/talqa.sql غير موجود.');
            }
            $sql = file_get_contents($sqlFile);
            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException('ملف قاعدة البيانات فارغ.');
            }
            $pdo->exec($sql);
            require ROOT_PATH . '/includes/seed.php';
            seed_database($pdo);
        }

        require_once ROOT_PATH . '/includes/migrate.php';
        migrate_database($pdo);
    } catch (PDOException $e) {
        http_response_code(500);
        $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8">'
            . '<div style="font-family:Tahoma;direction:rtl;padding:40px;max-width:760px;margin:auto">'
            . '<h2>تعذّر الاتصال بقاعدة البيانات</h2>'
            . '<p>تأكد من تشغيل MySQL في XAMPP، ثم أعد تحديث الصفحة.</p>'
            . '<pre style="background:#f4f4f4;padding:16px;border-radius:8px;overflow:auto">' . $msg . '</pre>'
            . '</div>';
        exit;
    }

    return $pdo;
}
