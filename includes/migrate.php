<?php
/**
 * طلقة — ترقيات قاعدة البيانات التلقائية
 * يعمل هذا الملف على قواعد البيانات الموجودة دون حذف أي بيانات.
 */
declare(strict_types=1);

function migrate_has_column(PDO $pdo, string $table, string $column): bool
{
    try {
        $stmt = $pdo->query('SHOW COLUMNS FROM `' . $table . '`');
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (isset($row['Field']) && strcasecmp((string)$row['Field'], $column) === 0) {
                return true;
            }
        }
        return false;
    } catch (Throwable $e) {
        return false;
    }
}

function migrate_add_column(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!migrate_has_column($pdo, $table, $column)) {
        $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
    }
}

function migrate_database(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $version = (int)$pdo->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn();
    } catch (Throwable $e) {
        $version = 0;
    }

    /* --- الأعمدة الجديدة --- */
    migrate_add_column($pdo, 'users', 'national_id', "VARCHAR(30) DEFAULT NULL");
    migrate_add_column($pdo, 'users', 'id_card_name', "VARCHAR(120) DEFAULT NULL");
    migrate_add_column($pdo, 'users', 'vehicle_no', "VARCHAR(30) DEFAULT NULL");
    migrate_add_column($pdo, 'users', 'vehicle_type', "VARCHAR(40) DEFAULT NULL");
    migrate_add_column($pdo, 'users', 'id_card_image', "VARCHAR(255) DEFAULT NULL");
    migrate_add_column($pdo, 'users', 'intent', "VARCHAR(30) DEFAULT NULL");
    migrate_add_column($pdo, 'users', 'profile_completed', "TINYINT(1) NOT NULL DEFAULT 1");

    migrate_add_column($pdo, 'orders', 'pickup_lat', "DECIMAL(10,7) DEFAULT NULL");
    migrate_add_column($pdo, 'orders', 'pickup_lng', "DECIMAL(10,7) DEFAULT NULL");
    migrate_add_column($pdo, 'orders', 'dropoff_lat', "DECIMAL(10,7) DEFAULT NULL");
    migrate_add_column($pdo, 'orders', 'dropoff_lng', "DECIMAL(10,7) DEFAULT NULL");

    if ($version < 2) {
        /* الأرقام الرسمية الموحّدة */
        $defaults = [
            'support_phone' => '',
            'support_whatsapp' => '',
            'support_name' => 'إدارة طلقة',
            'wallet_owner_phone' => '',
            'delivery_base' => '0',
            'delivery_per_km' => '100',
            'delivery_min_fee' => '100',
            'demo_mode' => '0',
        ];
        $stmt = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
        foreach ($defaults as $key => $value) {
            $stmt->execute([$key, $value]);
        }

        /* هوية لونية لكل قسم */
        $colors = [
            'health' => '#0ea5e9',
            'market' => '#0d9488',
            'cars' => '#111827',
            'delivery' => '#4f46e5',
            'food' => '#f97316',
            'realestate' => '#7c3aed',
            'services' => '#ea580c',
            'ads' => '#db2777',
            'wallet' => '#059669',
        ];
        $colorStmt = $pdo->prepare('UPDATE sections SET color = ? WHERE slug = ?');
        foreach ($colors as $slug => $color) {
            $colorStmt->execute([$color, $slug]);
        }

        $pdo->exec('UPDATE users SET profile_completed = 1 WHERE profile_completed IS NULL');

        $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)')
            ->execute(['schema_version', '2']);
    }
}

