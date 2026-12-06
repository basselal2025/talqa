<?php
/**
 * طلقة — تهيئة البيانات الأساسية (بدون بيانات تجريبية)
 */
declare(strict_types=1);

function seed_database(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        /* ---------------- الأقسام الأساسية ---------------- */
        $sections = [
            ['health', 'الصحة', 'stethoscope', '#0ea5e9', 'صيدليات، مستشفيات، عيادات وحجز مواعيد', 'stores', 1],
            ['market', 'التسوق', 'cart', '#0d9488', 'منتجات المتاجر القريبة منك بأفضل الأسعار', 'products', 2],
            ['cars', 'السيارات', 'car', '#111827', 'سيارات جديدة ومستعملة وقطع غيار', 'ads', 3],
            ['delivery', 'التوصيل', 'truck', '#4f46e5', 'اطلب مندوباً لتوصيل أي شيء بسرعة', 'delivery', 4],
            ['food', 'المطاعم', 'utensils', '#f97316', 'مطاعم، مقاهي، بقالات ومخابز', 'stores', 5],
            ['realestate', 'العقارات', 'building', '#7c3aed', 'بيوت وشقق وأراضٍ للبيع والإيجار', 'ads', 6],
            ['services', 'الصيانة', 'wrench', '#ea580c', 'كهربائي، سباك، تكييف وخدمات منزلية', 'services', 7],
            ['ads', 'الإعلانات', 'megaphone', '#db2777', 'سوق الإعلانات المبوبة للأفراد والمحلات', 'ads', 8],
            ['wallet', 'المحافظ', 'wallet', '#059669', 'رصيدك ومعاملاتك وطرق الدفع', 'wallet', 9],
        ];
        $sectionStmt = $pdo->prepare('INSERT INTO sections (slug, name, icon, color, description, type, sort_order, is_active) VALUES (?,?,?,?,?,?,?,1)');
        $sectionIds = [];
        foreach ($sections as $s) {
            $sectionStmt->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6]]);
            $sectionIds[$s[0]] = (int)$pdo->lastInsertId();
        }

        /* ---------------- التصنيفات الأساسية ---------------- */
        $categories = [
            'market' => [['ملابس وأزياء', 'tshirt'], ['أحذية وحقائب', 'tag'], ['هواتف وإلكترونيات', 'smartphone'], ['أجهزة منزلية', 'plug'], ['أثاث ومفروشات', 'sofa'], ['مستلزمات أطفال', 'baby'], ['أدوات رياضية', 'dumbbell'], ['أدوات شخصية', 'sparkles']],
            'food' => [['مطاعم', 'utensils'], ['مقاهي', 'coffee'], ['بقالات', 'shopping-basket'], ['خضروات وفواكه', 'apple'], ['مخابز وحلويات', 'cake']],
            'health' => [['صيدليات', 'pill'], ['مستشفيات', 'hospital'], ['عيادات ومراكز', 'stethoscope'], ['مختبرات', 'flask']],
            'cars' => [['سيارات جديدة', 'car'], ['سيارات مستعملة', 'car'], ['دراجات ومركبات', 'bike'], ['قطع غيار', 'wrench'], ['تأجير سيارات', 'key']],
            'realestate' => [['عقارات للبيع', 'home'], ['عقارات للإيجار', 'key'], ['أراضٍ', 'map'], ['محلات ومكاتب', 'building']],
            'services' => [['كهرباء', 'zap'], ['سباكة', 'droplet'], ['تكييف وتبريد', 'wind'], ['تنظيف منازل', 'sparkles'], ['نقل أثاث', 'truck'], ['صيانة سيارات', 'wrench'], ['خدمات تقنية', 'laptop']],
            'ads' => [['سيارات', 'car'], ['عقارات', 'building'], ['هواتف', 'smartphone'], ['أثاث', 'sofa'], ['معدات وأدوات', 'tools'], ['خدمات', 'briefcase'], ['أخرى', 'tag']],
        ];
        $catStmt = $pdo->prepare('INSERT INTO categories (section_id, name, slug, icon, sort_order, is_active) VALUES (?,?,?,?,?,1)');
        foreach ($categories as $sectionSlug => $cats) {
            foreach ($cats as $index => $c) {
                $slug = $sectionSlug . '-' . ($index + 1);
                $catStmt->execute([$sectionIds[$sectionSlug], $c[0], $slug, $c[1], $index + 1]);
            }
        }

        /* ---------------- الإعدادات الافتراضية (قابلة للتعديل من لوحة المدير) ---------------- */
        $settings = [
            ['site_name', 'طلقة'],
            ['tagline', 'كل احتياجاتك في مكان واحد'],
            ['support_phone', ''],
            ['support_whatsapp', ''],
            ['currency', DEFAULT_CURRENCY],
            ['commission', (string)DEFAULT_COMMISSION],
            ['delivery_base', (string)DEFAULT_DELIVERY_BASE],
            ['delivery_per_km', (string)DEFAULT_DELIVERY_KM],
            ['delivery_min_fee', (string)DEFAULT_DELIVERY_MIN],
            ['default_city', 'صنعاء'],
            ['demo_mode', '0'],
        ];
        $settingStmt = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
        foreach ($settings as $s) {
            $settingStmt->execute($s);
        }

        /* ---------------- إنشاء مدير أول (اختياري عبر متغيرات البيئة) ---------------- */
        $adminPhone = getenv('TALQA_ADMIN_PHONE') ?: '';
        $adminPass = getenv('TALQA_ADMIN_PASSWORD') ?: '';
        $adminName = getenv('TALQA_ADMIN_NAME') ?: 'مدير النظام';
        if ($adminPhone !== '' && $adminPass !== '') {
            $normalized = preg_replace('/\D+/', '', $adminPhone);
            if ($normalized !== '') {
                $adminStmt = $pdo->prepare('INSERT INTO users (name, phone, role, password_hash, is_active, profile_completed, created_at) VALUES (?,?,?,?,1,1,NOW())');
                $adminStmt->execute([$adminName, $normalized, 'admin', password_hash($adminPass, PASSWORD_DEFAULT)]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
