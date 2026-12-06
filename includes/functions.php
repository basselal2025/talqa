<?php
/**
 * طلقة — الدوال المساعدة العامة
 */
declare(strict_types=1);

/* ---------------------------------------------------------
 *  أساسيات
 * ------------------------------------------------------- */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(?string $path): string
{
    if (!$path) {
        return asset('img/placeholder.svg');
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return url(ltrim($path, '/'));
}

function img_url(?string $path): string
{
    return upload_url($path);
}

function money($amount, bool $withCurrency = true): string
{
    $formatted = number_format((float)$amount, 0, '.', ',');
    return $withCurrency ? $formatted . ' ' . setting('currency', DEFAULT_CURRENCY) : $formatted;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function current_path(): string
{
    return trim(str_replace(BASE_URL, '', strtok($_SERVER['REQUEST_URI'] ?? '/', '?')), '/');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = null)
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function int_input(string $key, int $default = 0): int
{
    return (int)input($key, $default);
}

function float_input(string $key, float $default = 0): float
{
    return (float)str_replace(',', '', (string)input($key, $default));
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetch_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function fetch_col(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

/* ---------------------------------------------------------
 *  الرسائل والتنبيهات
 * ------------------------------------------------------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------------------------------------------------------
 *  الحماية CSRF
 * ------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        if (str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            json_response(['ok' => false, 'message' => 'انتهت الجلسة، حدّث الصفحة وحاول مرة أخرى.'], 419);
        }
        http_response_code(419);
        exit('انتهت جلسة الحماية. ارجع للصفحة السابقة وحدّثها ثم أعد المحاولة.');
    }
}

/* ---------------------------------------------------------
 *  المستخدمون والصلاحيات
 * ------------------------------------------------------- */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    if (empty($_SESSION['user_id'])) {
        return $user = null;
    }
    $found = fetch_one('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']]);
    if (!$found) {
        unset($_SESSION['user_id']);
        return $user = null;
    }
    return $user = $found;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * كل متاجر المستخدم (البائع أو مقدم الخدمة).
 */
function seller_stores(?array $user = null): array
{
    $user = $user ?? current_user();
    if (!$user || !in_array($user['role'], ['seller', 'provider'], true)) {
        return [];
    }
    return fetch_all('SELECT s.*, sec.name AS section_name FROM stores s LEFT JOIN sections sec ON sec.id = s.section_id WHERE s.owner_id = ? ORDER BY s.id', [$user['id']]);
}

/**
 * المتجر النشط في لوحة البائع مع دعم التبديل بين عدة متاجر.
 */
function seller_store(?array $user = null): ?array
{
    $stores = seller_stores($user);
    if (!$stores) {
        return null;
    }
    $requested = int_input('store');
    $ids = array_map('intval', array_column($stores, 'id'));
    if ($requested && in_array($requested, $ids, true)) {
        $_SESSION['seller_store_id'] = $requested;
    }
    $selected = (int)($_SESSION['seller_store_id'] ?? 0);
    foreach ($stores as $s) {
        if ((int)$s['id'] === $selected) {
            return $s;
        }
    }
    $_SESSION['seller_store_id'] = (int)$stores[0]['id'];
    return $stores[0];
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], $roles, true);
}

function is_admin(): bool
{
    return has_role('admin');
}

function require_login(array $roles = []): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'سجّل الدخول أولاً للمتابعة.');
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('login.php');
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        include ROOT_PATH . '/includes/403.php';
        exit;
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

/**
 * لوحة البداية المناسبة لدور المستخدم.
 */
function dashboard_url_for_role(array $user): string
{
    return match ($user['role'] ?? 'customer') {
        'admin' => 'admin/index.php',
        'seller', 'provider' => 'seller/index.php',
        'courier' => 'courier/index.php',
        default => 'index.php',
    };
}

/**
 * بوابة الدخول. تُستدعى تلقائياً من config.php لكل الصفحات.
 * الصفحات العامة المسموحة قبل الدخول هي فقط صفحات الدخول والتسجيل.
 */
function auth_gate(): void
{
    if (is_logged_in()) {
        return;
    }

    $script = basename(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    $allowed = ['welcome.php', 'login.php', 'register.php', 'logout.php'];
    if (in_array($script, $allowed, true)) {
        return;
    }

    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (str_contains($uri, '/api/')) {
        json_response([
            'ok' => false,
            'login' => true,
            'message' => 'سجّل الدخول أولاً للمتابعة.',
        ], 401);
    }

    if (!empty($uri) && !str_starts_with($uri, '/welcome.php')) {
        $_SESSION['redirect_after_login'] = $uri;
    }
    flash('info', 'سجّل دخولك أولاً للمتابعة.');
    redirect('welcome.php');
}

function user_role_label(string $role): string
{
    return [
        'customer' => 'عميل',
        'seller' => 'صاحب متجر',
        'courier' => 'مندوب توصيل',
        'provider' => 'مقدم خدمة',
        'admin' => 'مدير النظام',
    ][$role] ?? $role;
}

/* ---------------------------------------------------------
 *  الإعدادات
 * ------------------------------------------------------- */
function settings_all(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (fetch_all('SELECT k, v FROM settings') as $row) {
            $cache[$row['k']] = $row['v'];
        }
    }
    return $cache;
}

function setting(string $key, $default = '')
{
    $all = settings_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
}

function money_currency(): string
{
    return setting('currency', DEFAULT_CURRENCY);
}

function commission_rate(): float
{
    return (float)setting('commission', (string)DEFAULT_COMMISSION);
}

/* ---------------------------------------------------------
 *  الروابط
 * ------------------------------------------------------- */
function product_url($id): string { return url('product.php?id=' . (int)$id); }
function store_url($id): string { return url('store.php?id=' . (int)$id); }
function ad_url($id): string { return url('ad.php?id=' . (int)$id); }
function section_url($slug): string { return url('category.php?section=' . urlencode((string)$slug)); }

/* ---------------------------------------------------------
 *  السلة (جلسة)
 * ------------------------------------------------------- */
function cart_items(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [];
    }
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = fetch_all(
        "SELECT p.*, s.name AS store_name, s.id AS store_id, s.city AS store_city,
                s.delivery_fee, s.delivery_time
         FROM products p JOIN stores s ON s.id = p.store_id
         WHERE p.id IN ($placeholders) AND p.is_active = 1 AND s.is_active = 1",
        $ids
    );
    $items = [];
    foreach ($rows as $row) {
        $qty = max(1, (int)($cart[$row['id']] ?? 1));
        $items[] = ['product' => $row, 'qty' => $qty, 'line_total' => (float)$row['price'] * $qty];
    }
    return $items;
}

function cart_count(): int
{
    return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
}

function cart_add(int $productId, int $qty = 1): void
{
    $qty = max(1, min(99, $qty));
    $_SESSION['cart'][$productId] = max(1, (int)($_SESSION['cart'][$productId] ?? 0) + $qty);
}

function cart_set(int $productId, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
        return;
    }
    $_SESSION['cart'][$productId] = min(99, $qty);
}

function cart_remove(int $productId): void
{
    unset($_SESSION['cart'][$productId]);
}

function cart_totals(): array
{
    $items = cart_items();
    $subtotal = 0.0;
    $storeIds = [];
    $delivery = 0.0;
    foreach ($items as $item) {
        $subtotal += $item['line_total'];
        $storeIds[$item['product']['store_id']] = true;
    }
    foreach (array_keys($storeIds) as $sid) {
        $fee = fetch_col('SELECT delivery_fee FROM stores WHERE id = ?', [$sid]);
        $delivery += (float)$fee;
    }
    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'delivery' => $delivery,
        'total' => $subtotal + $delivery,
    ];
}

/* ---------------------------------------------------------
 *  المفضلة
 * ------------------------------------------------------- */
function is_favorite(string $type, int $id): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    return (bool)fetch_col(
        'SELECT id FROM favorites WHERE user_id = ? AND item_type = ? AND item_id = ?',
        [$user['id'], $type, $id]
    );
}

/* ---------------------------------------------------------
 *  الأيقونات (SVG)
 * ------------------------------------------------------- */
function icon(string $name, int $size = 22, string $class = ''): string
{
    $aliases = [
        'tshirt' => 'tag', 'shoe' => 'tag', 'baby' => 'heart', 'dumbbell' => 'zap',
        'plug' => 'zap', 'sofa' => 'home', 'coffee' => 'utensils', 'shopping-basket' => 'cart',
        'apple' => 'droplet', 'cake' => 'gift', 'pill' => 'shield', 'hospital' => 'building',
        'flask' => 'droplet', 'key' => 'tag', 'wind' => 'droplet', 'tools' => 'wrench',
        'briefcase' => 'package', 'smartphone' => 'mobile', 'laptop' => 'monitor',
        'phone' => 'phone', 'external-link' => 'external', 'store' => 'store',
        'share' => 'send', 'map-pin' => 'pin',
    ];
    $name = $aliases[$name] ?? $name;
    $paths = [
        'mobile' => '<rect x="6.5" y="2" width="11" height="20" rx="2.5"/><path d="M11 18.5h2"/>',
        'monitor' => '<rect x="2.5" y="4" width="19" height="12.5" rx="2"/><path d="M8 21h8M12 16.5V21"/>',
        'briefcase' => '<rect x="2.5" y="7" width="19" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M2.5 12h19"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/>',
        'receipt' => '<path d="M5 3v18l2-1.5L9 21l2-1.5L13 21l2-1.5L17 21l2-1.5V3l-2 1.5L15 3l-2 1.5L11 3 9 4.5 7 3 5 4.5z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><path d="M16.5 5.2a3.5 3.5 0 0 1 0 6.6"/><path d="M18 14.7c2.2.6 3.5 2.2 3.5 4.3"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'cart' => '<path d="M3 4h2.2l2.2 11.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/><circle cx="10" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/>',
        'pin' => '<path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/>',
        'phone' => '<path d="M5 3h4l2 5-2.5 1.5a12 12 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2.2 2A17 17 0 0 1 3 5.2 2 2 0 0 1 5 3z"/>',
        'whatsapp' => '<path d="M20.5 11.6a8.5 8.5 0 0 1-12.6 7.5L3 21l1.9-4.8A8.5 8.5 0 1 1 20.5 11.6z"/><path d="M8.7 8.2c.3-.7.7-.6 1-.6h.6c.2 0 .4 0 .6.4l.8 1.8c.1.3 0 .5-.2.7l-.6.7c-.2.2-.2.4-.1.6.4.8 1 1.4 1.8 1.9.3.2.5.1.7-.1l.6-.6c.2-.2.4-.3.7-.2l1.8.9c.3.1.4.2.4.4 0 .3-.2 1.4-.7 1.8-.3.3-1 .6-1.6.6-1 0-2.4-.5-3.8-1.7-1.3-1.2-2.1-2.6-2.3-3.6-.2-.8.2-1.4.5-1.8z"/>',
        'star' => '<path d="m12 3 2.7 5.7 6.3.9-4.6 4.4 1.1 6.2L12 17.3 6.5 20.2l1.1-6.2L3 9.6l6.3-.9z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'truck' => '<path d="M1.5 5h12v11h-12z"/><path d="M13.5 9H19l3 3.5V16h-8.5"/><circle cx="5.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/>',
        'shield' => '<path d="M12 2.5 20 6v5.5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6z"/><path d="m8.5 11.5 2.4 2.4 4.6-4.7"/>',
        'wallet' => '<path d="M3 7a2 2 0 0 1 2-2h14v4"/><path d="M3 7v11a2 2 0 0 0 2 2h16V9H5a2 2 0 0 1-2-2z"/><circle cx="16.5" cy="14.5" r="1.2"/>',
        'chart' => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="m7 15 4-5 3 3 5-7"/>',
        'store' => '<path d="M3 9 4.5 4h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4h4v4"/>',
        'package' => '<path d="m12 3 9 5v8l-9 5-9-5V8z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
        'megaphone' => '<path d="M3 11v3l14 6V5z"/><path d="M17 8.5a5 5 0 0 1 0 7"/><path d="M6 14.5V19a2 2 0 0 0 2 2h1"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21h-4v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3v-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.5V3h4v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.5 1h.1v4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'logout' => '<path d="M9 21H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5"/><path d="m15 16 5-4-5-4"/><path d="M20 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 14h10l1-14"/><path d="M10 11v6M14 11v6"/>',
        'arrow-right' => '<path d="M4 12h16"/><path d="m14 6 6 6-6 6"/>',
        'arrow-left' => '<path d="M20 12H4"/><path d="m10 18-6-6 6-6"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'filter' => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-left' => '<path d="m15 6-6 6 6 6"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'ban' => '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'bell' => '<path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/><path d="M10 19a2 2 0 0 0 4 0"/>',
        'bike' => '<circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M9 17.5h5l-3-9h-3"/><path d="M14 8.5h4"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0-5 5L3.6 17.4a2 2 0 0 0 3 3l6.1-6.1a4 4 0 0 0 5-5l-2.5 2.5-2.5-2.5z"/>',
        'stethoscope' => '<path d="M5 3v6a4 4 0 0 0 8 0V3"/><path d="M9 13v2a5 5 0 0 0 10 0v-1"/><circle cx="19" cy="11" r="2"/>',
        'car' => '<path d="M4 16v-3l2-5h12l2 5v3"/><path d="M4 16h16v3H4z"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="16.5" cy="19" r="1.5"/><path d="M6 11h12"/>',
        'building' => '<path d="M4 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17"/><path d="M15 9h4a1 1 0 0 1 1 1v11"/><path d="M8 7h3M8 11h3M8 15h3M2 21h20"/>',
        'utensils' => '<path d="M7 3v7a2 2 0 0 0 4 0V3"/><path d="M9 10v11"/><path d="M16 3c-1.5 2-1.5 4.5 0 6v12"/>',
        'tag' => '<path d="M20 13 13 20a2 2 0 0 1-2.8 0L3 12.8V4h8.8L20 12a2.2 2.2 0 0 0 0 1z"/><circle cx="8" cy="8" r="1.4"/>',
        'zap' => '<path d="M13 2 4 14h6l-1 8 9-12h-6z"/>',
        'droplet' => '<path d="M12 3s6 6.3 6 11a6 6 0 0 1-12 0c0-4.7 6-11 6-11z"/>',
        'sparkles' => '<path d="m12 3 1.8 4.6L18 9.5l-4.2 1.9L12 16l-1.8-4.6L6 9.5l4.2-1.9z"/><path d="M18.5 14.5 19.5 17l2.5 1-2.5 1-1 2.5-1-2.5-2.5-1 2.5-1z"/>',
        'credit-card' => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'alert' => '<path d="M10.3 3.9 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'layers' => '<path d="m12 2 9 5-9 5-9-5z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/>',
        'percent' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h10M18 18h2"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="16" cy="18" r="2"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
        'download' => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M4 20h16"/>',
        'external' => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M20 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h5"/>',
        'refresh' => '<path d="M20 11a8 8 0 0 0-14-4L3 10"/><path d="M3 4v6h6"/><path d="M4 13a8 8 0 0 0 14 4l3-3"/><path d="M21 20v-6h-6"/>',
        'map' => '<path d="m9 3-6 3v15l6-3 6 3 6-3V3l-6 3z"/><path d="M9 3v15M15 6v15"/>',
        'headset' => '<path d="M4 13a8 8 0 0 1 16 0"/><path d="M4 13v4a2 2 0 0 0 2 2h1v-6H6a2 2 0 0 0-2 2z"/><path d="M20 13v4a2 2 0 0 1-2 2h-1v-6h1a2 2 0 0 1 2 2z"/>',
        'gift' => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M3 12h18M12 8v13"/><path d="M12 8H8.5a2.5 2.5 0 1 1 0-5C11 3 12 8 12 8zM12 8h3.5a2.5 2.5 0 1 0 0-5C13 3 12 8 12 8z"/>',
        'external-link' => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M20 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h5"/>',
        'trending' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'flag' => '<path d="M4 22V4"/><path d="M4 4h10l1 2h5v10h-9l-1-2H4"/>',
        'clock-check' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    $path = $paths[$name] ?? $paths['grid'];
    $fill = in_array($name, ['star', 'whatsapp', 'zap'], true) ? 'currentColor' : 'none';
    return '<svg class="ic ' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function section_icon(?string $iconName, int $size = 24): string
{
    return icon($iconName ?: 'grid', $size);
}

function category_emoji(string $name): string
{
    $map = [
        'ملابس وأزياء' => '👕', 'أحذية وحقائب' => '👟', 'هواتف وإلكترونيات' => '📱',
        'أجهزة منزلية' => '🔌', 'أثاث ومفروشات' => '🛋️', 'مستلزمات أطفال' => '🧸',
        'أدوات رياضية' => '⚽', 'أدوات شخصية' => '🧴', 'مطاعم' => '🍽️', 'مقاهي' => '☕',
        'بقالات' => '🛒', 'خضروات وفواكه' => '🥬', 'مخابز وحلويات' => '🥐',
        'صيدليات' => '💊', 'مستشفيات' => '🏥', 'عيادات ومراكز' => '🩺', 'مختبرات' => '🧪',
        'سيارات جديدة' => '🚘', 'سيارات مستعملة' => '🚗', 'دراجات ومركبات' => '🏍️',
        'قطع غيار' => '⚙️', 'تأجير سيارات' => '🔑', 'عقارات للبيع' => '🏠',
        'عقارات للإيجار' => '🔑', 'أراضٍ' => '🗺️', 'محلات ومكاتب' => '🏢',
        'كهرباء' => '⚡', 'سباكة' => '🚰', 'تكييف وتبريد' => '❄️', 'تنظيف منازل' => '🧹',
        'نقل أثاث' => '🚚', 'صيانة سيارات' => '🔧', 'خدمات تقنية' => '💻',
        'سيارات' => '🚗', 'عقارات' => '🏠', 'هواتف' => '📱', 'أثاث' => '🛋️',
        'معدات وأدوات' => '🧰', 'خدمات' => '💼', 'أخرى' => '📦',
    ];
    return $map[$name] ?? '📁';
}

/* ---------------------------------------------------------
 *  التنسيق والتواريخ
 * ------------------------------------------------------- */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'الآن';
    }
    if ($diff < 3600) {
        return 'منذ ' . floor($diff / 60) . ' دقيقة';
    }
    if ($diff < 86400) {
        return 'منذ ' . floor($diff / 3600) . ' ساعة';
    }
    if ($diff < 2592000) {
        return 'منذ ' . floor($diff / 86400) . ' يوم';
    }
    return date('Y/m/d', $ts);
}

function arabic_date(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $months = ['', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $ts = strtotime($datetime);
    return (int)date('j', $ts) . ' ' . ($months[(int)date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
}

function discount_percent($price, $oldPrice): int
{
    $price = (float)$price;
    $oldPrice = (float)$oldPrice;
    if ($oldPrice <= 0 || $oldPrice <= $price) {
        return 0;
    }
    return (int)round((($oldPrice - $price) / $oldPrice) * 100);
}

function status_label(string $status): string
{
    return [
        'pending' => 'بانتظار التأكيد',
        'confirmed' => 'تم التأكيد',
        'preparing' => 'قيد التجهيز',
        'ready' => 'جاهز للتوصيل',
        'on_way' => 'في الطريق',
        'delivered' => 'تم التسليم',
        'cancelled' => 'ملغي',
        'approved' => 'مقبول',
        'rejected' => 'مرفوض',
        'open' => 'مفتوح',
        'resolved' => 'تم الحل',
        'dismissed' => 'مغلق',
        'paid' => 'مدفوع',
        'unpaid' => 'غير مدفوع',
        'completed' => 'مكتمل',
        'active' => 'نشط',
        'expired' => 'منتهي',
    ][$status] ?? $status;
}

function status_class(string $status): string
{
    return [
        'pending' => 'warn',
        'confirmed' => 'info',
        'preparing' => 'info',
        'ready' => 'info',
        'on_way' => 'brand',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'approved' => 'success',
        'rejected' => 'danger',
        'open' => 'warn',
        'resolved' => 'success',
        'dismissed' => 'muted',
        'paid' => 'success',
        'unpaid' => 'warn',
        'completed' => 'success',
        'active' => 'success',
        'expired' => 'danger',
    ][$status] ?? 'muted';
}

function order_steps(): array
{
    return [
        'pending' => 'تم الطلب',
        'confirmed' => 'تم التأكيد',
        'preparing' => 'قيد التجهيز',
        'on_way' => 'في الطريق',
        'delivered' => 'تم التسليم',
    ];
}

function stars(float $rating): string
{
    $html = '<span class="stars" title="' . e((string)$rating) . ' من 5">';
    for ($i = 1; $i <= 5; $i++) {
        $class = $i <= round($rating) ? 'on' : '';
        $html .= '<span class="star ' . $class . '">' . icon('star', 14) . '</span>';
    }
    return $html . '</span>';
}

function excerpt(?string $text, int $limit = 90): string
{
    $text = trim(preg_replace('/\s+/u', ' ', (string)$text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit) . '…';
}

/* ---------------------------------------------------------
 *  رفع الصور
 * ------------------------------------------------------- */
function upload_image(array $file, string $folder = 'products'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
        flash('error', 'تعذّر رفع الصورة، حاول مرة أخرى.');
        return null;
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_MB * 1024 * 1024) {
        flash('error', 'حجم الصورة أكبر من ' . MAX_UPLOAD_MB . ' ميجابايت.');
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($allowed[$info[2]])) {
        flash('error', 'صيغة الصورة غير مدعومة. استخدم JPG أو PNG أو WEBP.');
        return null;
    }
    $folder = preg_replace('/[^a-z0-9_-]/i', '', $folder) ?: 'misc';
    $dir = ROOT_PATH . '/uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        flash('error', 'تعذّر إنشاء مجلد الصور.');
        return null;
    }
    $name = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        flash('error', 'تعذّر حفظ الصورة.');
        return null;
    }
    return 'uploads/' . $folder . '/' . $name;
}

/* ---------------------------------------------------------
 *  مكونات العرض
 * ------------------------------------------------------- */
function render_product_card(array $p, bool $compact = false): string
{
    $discount = discount_percent($p['price'] ?? 0, $p['old_price'] ?? 0);
    $fav = is_favorite('product', (int)$p['id']);
    $storeName = $p['store_name'] ?? '';
    $html = '<article class="card product-card' . ($compact ? ' compact' : '') . '">';
    $html .= '<a class="card-media" href="' . e(product_url($p['id'])) . '">';
    $html .= '<img src="' . e(img_url($p['image'])) . '" alt="' . e($p['name']) . '" loading="lazy">';
    if ($discount > 0) {
        $html .= '<span class="badge badge-sale">-' . $discount . '%</span>';
    }
    if (!empty($p['is_featured'])) {
        $html .= '<span class="badge badge-feature">' . icon('zap', 12) . ' مميز</span>';
    }
    $html .= '<button class="fav-btn' . ($fav ? ' active' : '') . '" type="button" data-fav="product" data-id="' . (int)$p['id'] . '" aria-label="أضف إلى المفضلة">' . icon('heart', 18) . '</button>';
    $html .= '</a>';
    $html .= '<div class="card-body">';
    if ($storeName) {
        $html .= '<div class="card-store">' . e($storeName) . '</div>';
    }
    $html .= '<h3 class="card-title"><a href="' . e(product_url($p['id'])) . '">' . e($p['name']) . '</a></h3>';
    $html .= '<div class="price-row"><strong class="price">' . money($p['price']) . '</strong>';
    if (!empty($p['old_price']) && (float)$p['old_price'] > (float)$p['price']) {
        $html .= '<del class="old-price">' . money($p['old_price'], false) . '</del>';
    }
    $html .= '</div>';
    $html .= '<div class="card-meta">' . stars((float)($p['rating'] ?? 5)) . '<span>' . e($p['unit'] ?? '') . '</span></div>';
    $html .= '<form class="add-cart-form" method="post" action="' . e(url('cart.php')) . '">' . csrf_field();
    $html .= '<input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="' . (int)$p['id'] . '">';
    $html .= '<button class="btn btn-soft btn-sm btn-block" type="submit">' . icon('cart', 16) . ' أضف للسلة</button></form>';
    $html .= '</div></article>';
    return $html;
}

function render_store_card(array $s): string
{
    $fav = is_favorite('store', (int)$s['id']);
    $isOpen = true;
    if (!empty($s['opens_at']) && !empty($s['closes_at'])) {
        $now = date('H:i:s');
        $isOpen = ($now >= $s['opens_at'] && $now <= $s['closes_at']);
    }
    $html = '<article class="card store-card">';
    $html .= '<a class="store-cover" href="' . e(store_url($s['id'])) . '">';
    $html .= '<img src="' . e(img_url($s['cover'] ?? $s['logo'])) . '" alt="' . e($s['name']) . '" loading="lazy"></a>';
    $html .= '<div class="store-logo"><img src="' . e(img_url($s['logo'])) . '" alt="' . e($s['name']) . '" loading="lazy"></div>';
    $html .= '<div class="card-body">';
    $html .= '<div class="store-title-row"><h3 class="card-title"><a href="' . e(store_url($s['id'])) . '">' . e($s['name']) . '</a></h3>';
    if (!empty($s['is_verified'])) {
        $html .= '<span class="verified" title="متجر موثّق">' . icon('check-circle', 17) . '</span>';
    }
    $html .= '</div>';
    $html .= '<div class="store-sub">' . icon('pin', 13) . ' ' . e($s['city']) . ' · ' . e($s['district'] ?: '') . '</div>';
    $html .= '<div class="store-meta">' . stars((float)$s['rating']) . '<span class="rating-num">' . number_format((float)$s['rating'], 1) . '</span>';
    $html .= '<span class="dot"></span><span class="' . ($isOpen ? 'open-now' : 'closed-now') . '">' . ($isOpen ? 'مفتوح الآن' : 'مغلق') . '</span></div>';
    if (!empty($s['delivery_time']) || (float)$s['delivery_fee'] > 0) {
        $html .= '<div class="store-chips">';
        if (!empty($s['delivery_time'])) {
            $html .= '<span class="chip chip-sm">' . icon('clock', 13) . ' ' . e($s['delivery_time']) . '</span>';
        }
        if ((float)$s['delivery_fee'] > 0) {
            $html .= '<span class="chip chip-sm">' . icon('truck', 13) . ' ' . money($s['delivery_fee']) . '</span>';
        }
        $html .= '</div>';
    }
    $html .= '</div></article>';
    return $html;
}

function render_ad_card(array $a, bool $showStatus = false): string
{
    $fav = is_favorite('ad', (int)$a['id']);
    $html = '<article class="card ad-card">';
    $html .= '<a class="card-media" href="' . e(ad_url($a['id'])) . '">';
    $html .= '<img src="' . e(img_url($a['image'])) . '" alt="' . e($a['title']) . '" loading="lazy">';
    if (!empty($a['is_featured'])) {
        $html .= '<span class="badge badge-feature">' . icon('zap', 12) . ' مميز</span>';
    }
    if ($showStatus) {
        $html .= '<span class="badge badge-' . e(status_class($a['status'])) . '">' . e(status_label($a['status'])) . '</span>';
    }
    $html .= '<button class="fav-btn' . ($fav ? ' active' : '') . '" type="button" data-fav="ad" data-id="' . (int)$a['id'] . '" aria-label="حفظ الإعلان">' . icon('heart', 18) . '</button>';
    $html .= '</a><div class="card-body">';
    $html .= '<div class="price-row"><strong class="price">' . money($a['price']) . '</strong><span class="ad-date">' . e(time_ago($a['created_at'])) . '</span></div>';
    $html .= '<h3 class="card-title"><a href="' . e(ad_url($a['id'])) . '">' . e($a['title']) . '</a></h3>';
    $html .= '<div class="store-sub">' . icon('pin', 13) . ' ' . e($a['city']) . ($a['district'] ? ' · ' . e($a['district']) : '') . '</div>';
    $html .= '</div></article>';
    return $html;
}

function render_section_cards(array $sections): string
{
    $html = '<div class="section-grid">';
    foreach ($sections as $s) {
        $html .= '<a class="section-tile" href="' . e(section_url($s['slug'])) . '" style="--tile-color:' . e($s['color']) . '">';
        $html .= '<span class="tile-icon">' . section_icon($s['icon'], 26) . '</span>';
        $html .= '<span class="tile-name">' . e($s['name']) . '</span></a>';
    }
    return $html . '</div>';
}

function pagination(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="التنقل بين الصفحات">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 8 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 1) {
            if ($i === 3) {
                $html .= '<span class="page-dots">…</span>';
            }
            continue;
        }
        $query['page'] = $i;
        $href = '?' . http_build_query($query);
        $html .= '<a class="page-link' . ($i === $page ? ' active' : '') . '" href="' . e($href) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

function nav_active(string $file): string
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    return $current === $file ? ' active' : '';
}

function order_badge(string $status): string
{
    return '<span class="badge badge-' . status_class($status) . '">' . status_label($status) . '</span>';
}

function settings_cities(): array
{
    return ['صنعاء', 'عدن', 'تعز', 'الحديدة', 'إب', 'المكلا', 'حضرموت', 'مأرب', 'حجة', 'ذمار', 'أبين', 'لحج'];
}

function get_sections(bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM sections' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id';
    return fetch_all($sql);
}

function get_section_by_slug(string $slug): ?array
{
    return fetch_one('SELECT * FROM sections WHERE slug = ?', [$slug]);
}

/**
 * ألوان هوية القسم. كل قسم يملك لوناً أساسياً ونسخة فاتحة/غامقة.
 */
function section_theme(?array $section): array
{
    $fallback = '#0f766e';
    $hex = strtoupper((string)($section['color'] ?? $fallback));
    if (!preg_match('/^#([0-9A-F]{3}|[0-9A-F]{6})$/', $hex)) {
        $hex = $fallback;
    }
    if (strlen($hex) === 4) {
        $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
    }
    $r = hexdec(substr($hex, 1, 2));
    $g = hexdec(substr($hex, 3, 2));
    $b = hexdec(substr($hex, 5, 2));

    $mix = static function (int $channel, int $target, float $weight): int {
        return (int)round($channel * (1 - $weight) + $target * $weight);
    };

    $softR = $mix($r, 255, 0.90);
    $softG = $mix($g, 255, 0.90);
    $softB = $mix($b, 255, 0.90);
    $darkR = $mix($r, 0, 0.22);
    $darkG = $mix($g, 0, 0.22);
    $darkB = $mix($b, 0, 0.22);

    return [
        'color' => $hex,
        'dark' => sprintf('#%02x%02x%02x', $darkR, $darkG, $darkB),
        'soft' => sprintf('#%02x%02x%02x', $softR, $softG, $softB),
        'slug' => (string)($section['slug'] ?? ''),
        'name' => (string)($section['name'] ?? ''),
    ];
}

function section_theme_style(?array $section): string
{
    if (!$section) {
        return '';
    }
    $theme = section_theme($section);
    return '--teal: ' . $theme['color'] . ';'
        . '--teal-600: ' . $theme['color'] . ';'
        . '--teal-700: ' . $theme['dark'] . ';'
        . '--teal-50: ' . $theme['soft'] . ';'
        . '--section-color: ' . $theme['color'] . ';'
        . '--section-soft: ' . $theme['soft'] . ';'
        . '--section-dark: ' . $theme['dark'] . ';';
}

function order_no(): string
{
    return 'TQ-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function store_is_open(array $store): bool
{
    if (empty($store['opens_at']) || empty($store['closes_at'])) {
        return true;
    }
    $now = date('H:i:s');
    return $now >= $store['opens_at'] && $now <= $store['closes_at'];
}

function group_cart_by_store(array $items): array
{
    $groups = [];
    foreach ($items as $item) {
        $sid = (int)$item['product']['store_id'];
        if (!isset($groups[$sid])) {
            $groups[$sid] = [
                'store' => [
                    'id' => $sid,
                    'name' => $item['product']['store_name'],
                    'city' => $item['product']['store_city'],
                    'delivery_fee' => $item['product']['delivery_fee'],
                ],
                'items' => [],
                'subtotal' => 0,
            ];
        }
        $groups[$sid]['items'][] = $item;
        $groups[$sid]['subtotal'] += $item['line_total'];
    }
    return $groups;
}

/* ---------------------------------------------------------
 *  التوصيل والخرائط
 * ------------------------------------------------------- */
function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earth = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return round($earth * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a))), 2);
}

function delivery_fee_for(float $distanceKm): float
{
    $base = (float)setting('delivery_base', DEFAULT_DELIVERY_BASE);
    $perKm = (float)setting('delivery_per_km', DEFAULT_DELIVERY_KM);
    $min = (float)setting('delivery_min_fee', DEFAULT_DELIVERY_MIN);
    $fee = $base + max(0, $distanceKm) * $perKm;
    return (float)max($min, round($fee));
}

function maps_dir_url(?float $fromLat, ?float $fromLng, ?float $toLat, ?float $toLng, string $travel = 'driving'): ?string
{
    if (!$toLat || !$toLng) {
        return null;
    }
    $destination = $toLat . ',' . $toLng;
    $params = 'api=1&destination=' . $destination . '&travelmode=' . rawurlencode($travel);
    if ($fromLat && $fromLng) {
        $params = 'api=1&origin=' . $fromLat . ',' . $fromLng . '&destination=' . $destination . '&travelmode=' . rawurlencode($travel);
    }
    return 'https://www.google.com/maps/dir/?' . $params;
}

function order_maps_url(array $order, string $from = 'pickup'): ?string
{
    $pickupLat = (float)($order['pickup_lat'] ?? 0);
    $pickupLng = (float)($order['pickup_lng'] ?? 0);
    $dropLat = (float)($order['dropoff_lat'] ?? 0);
    $dropLng = (float)($order['dropoff_lng'] ?? 0);
    if ($from === 'dropoff') {
        return maps_dir_url($dropLat, $dropLng, $pickupLat, $pickupLng);
    }
    return maps_dir_url($pickupLat, $pickupLng, $dropLat, $dropLng);
}
