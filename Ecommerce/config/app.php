<?php
/**
 * BlueCart - Application Bootstrap & Helper Functions
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';

define('APP_NAME', 'BlueCart');
define('APP_TAGLINE', 'Modern Multi-Vendor Storefront');
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products');
define('UPLOAD_URL', 'uploads/products');

/**
 * Compute base URL path relative to web root automatically (works in /Ecommerce or root).
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        // Strip /actions suffix if called inside actions/*.php
        if (str_ends_with($dir, '/actions')) {
            $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
        }
        $base = $dir === '' || $dir === '.' ? '' : $dir;
    }
    $clean = ltrim($path, '/');
    return $base . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * HTML escaping helper.
 */
function e(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Currency formatting helper.
 */
function money(float|int|string|null $amount): string
{
    return '$' . number_format((float)($amount ?? 0), 2);
}

/**
 * Redirect and terminate.
 */
function redirect(string $path): never
{
    $url = preg_match('#^https?://#i', $path) ? $path : base_url($path);
    header('Location: ' . $url);
    exit;
}

/**
 * Flash message helpers.
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

/**
 * CSRF token helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submitted) || $expected === '' || !hash_equals($expected, $submitted)) {
        flash('error', 'Your session token expired. Please try again.');
        $ref = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header('Location: ' . $ref);
        exit;
    }
}

/**
 * Auth helpers.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return is_logged_in() ? (int)$_SESSION['user_id'] : null;
}

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    $uid = current_user_id();
    if ($uid === null) {
        $cached = null;
        return null;
    }
    $user = db_fetch_one(
        'SELECT [user_id], [full_name], [email], [role], [store_name], [phone], [address], [city], [created_at] FROM [users] WHERE [user_id] = ?',
        [$uid]
    );
    if (!$user) {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }
    $cached = $user;
    return $user;
}

function is_seller(): bool
{
    $user = current_user();
    return $user !== null && strtolower((string)$user['role']) === 'seller';
}

function require_login(string $redirectTo = ''): array
{
    $user = current_user();
    if (!$user) {
        if ($redirectTo !== '') {
            $_SESSION['intended_url'] = $redirectTo;
        } else {
            $_SESSION['intended_url'] = basename($_SERVER['REQUEST_URI'] ?? 'dashboard.php');
        }
        flash('info', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $user;
}

function require_seller(): array
{
    $user = require_login();
    if (strtolower((string)$user['role']) !== 'seller') {
        flash('warning', 'Activate your seller account from your dashboard to access the Seller Panel.');
        redirect('dashboard.php');
    }
    return $user;
}

/**
 * Login a user and merge any guest session cart into MS Access cart_items.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['user_id'];
    merge_guest_cart_into_db((int)$user['user_id']);
}

/**
 * Cart count (DB for logged-in user, session for guests).
 */
function cart_count(): int
{
    $uid = current_user_id();
    if ($uid !== null) {
        $count = db_scalar(
            'SELECT SUM([quantity]) FROM [cart_items] WHERE [user_id] = ?',
            [$uid],
            0
        );
        return (int)$count;
    }
    $guest = $_SESSION['guest_cart'] ?? [];
    return (int)array_sum($guest);
}

/**
 * Merge guest session cart items into MS Access cart_items on login/register.
 */
function merge_guest_cart_into_db(int $userId): void
{
    $guest = $_SESSION['guest_cart'] ?? [];
    if (empty($guest) || !is_array($guest)) {
        return;
    }
    foreach ($guest as $productId => $qty) {
        $pid = (int)$productId;
        $q = max(1, (int)$qty);
        $product = db_fetch_one(
            'SELECT [product_id], [stock_qty], [is_active] FROM [products] WHERE [product_id] = ?',
            [$pid]
        );
        if (!$product || (int)$product['is_active'] !== 1 || (int)$product['stock_qty'] <= 0) {
            continue;
        }
        $maxQty = (int)$product['stock_qty'];
        $existing = db_fetch_one(
            'SELECT [cart_id], [quantity] FROM [cart_items] WHERE [user_id] = ? AND [product_id] = ?',
            [$userId, $pid]
        );
        if ($existing) {
            $newQty = min($maxQty, (int)$existing['quantity'] + $q);
            db_exec(
                'UPDATE [cart_items] SET [quantity] = ? WHERE [cart_id] = ?',
                [$newQty, (int)$existing['cart_id']]
            );
        } else {
            $newQty = min($maxQty, $q);
            db_insert(
                'INSERT INTO [cart_items] ([user_id], [product_id], [quantity], [added_at]) VALUES (?, ?, ?, ?)',
                [$userId, $pid, $newQty, db_now()]
            );
        }
    }
    unset($_SESSION['guest_cart']);
}

/**
 * Fetch detailed cart rows for current user or guest.
 */
function get_cart_details(): array
{
    $uid = current_user_id();
    $items = [];
    $subtotal = 0.0;

    if ($uid !== null) {
        $rows = db_fetch_all(
            'SELECT c.[cart_id], c.[product_id], c.[quantity],
                    p.[title], p.[price], p.[stock_qty], p.[image_path], p.[is_active], p.[sku], p.[seller_id],
                    u.[full_name] AS seller_name, u.[store_name],
                    cat.[cat_name]
             FROM (([cart_items] c
             INNER JOIN [products] p ON c.[product_id] = p.[product_id])
             INNER JOIN [users] u ON p.[seller_id] = u.[user_id])
             INNER JOIN [categories] cat ON p.[category_id] = cat.[category_id]
             WHERE c.[user_id] = ?
             ORDER BY c.[cart_id] DESC',
            [$uid]
        );
        foreach ($rows as $row) {
            $qty = (int)$row['quantity'];
            $price = (float)$row['price'];
            $line = round($qty * $price, 2);
            $row['line_total'] = $line;
            $subtotal += $line;
            $items[] = $row;
        }
    } else {
        $guest = $_SESSION['guest_cart'] ?? [];
        foreach ($guest as $pid => $qty) {
            $row = db_fetch_one(
                'SELECT p.[product_id], p.[title], p.[price], p.[stock_qty], p.[image_path], p.[is_active], p.[sku], p.[seller_id],
                        u.[full_name] AS seller_name, u.[store_name],
                        cat.[cat_name]
                 FROM ([products] p
                 INNER JOIN [users] u ON p.[seller_id] = u.[user_id])
                 INNER JOIN [categories] cat ON p.[category_id] = cat.[category_id]
                 WHERE p.[product_id] = ?',
                [(int)$pid]
            );
            if ($row) {
                $q = max(1, (int)$qty);
                $price = (float)$row['price'];
                $line = round($q * $price, 2);
                $row['cart_id'] = 0;
                $row['quantity'] = $q;
                $row['line_total'] = $line;
                $subtotal += $line;
                $items[] = $row;
            }
        }
    }

    $shipping = $subtotal > 0 ? ($subtotal >= 100 ? 0.0 : 9.99) : 0.0;
    return [
        'items'    => $items,
        'subtotal' => round($subtotal, 2),
        'shipping' => round($shipping, 2),
        'total'    => round($subtotal + $shipping, 2),
    ];
}

/**
 * Fetch all categories.
 */
function get_categories(): array
{
    return db_fetch_all('SELECT [category_id], [cat_name], [cat_slug], [cat_icon] FROM [categories] ORDER BY [cat_name] ASC');
}

/**
 * Render status badge CSS class.
 */
function status_badge_class(string $status): string
{
    return match (strtolower(trim($status))) {
        'delivered'  => 'badge-success',
        'shipped'    => 'badge-info',
        'processing' => 'badge-primary',
        'pending'    => 'badge-warning',
        'cancelled'  => 'badge-danger',
        default      => 'badge-neutral',
    };
}

/**
 * Return safe product image src (supports local assets, uploads, or http/https URLs).
 */
function product_image_src(?string $path): string
{
    $p = trim((string)($path ?? ''));
    if ($p === '') {
        return base_url('assets/images/products/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $p)) {
        return $p;
    }
    return base_url($p);
}

/**
 * Simple inline SVG icon library (zero external dependencies).
 */
function icon(string $name, int $size = 18, string $class = ''): string
{
    $cls = $class ? ' class="' . e($class) . '"' : '';
    $attrs = 'width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"' . $cls;
    $paths = match ($name) {
        'bag'       => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'cart'      => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'user'      => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'store'     => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/>',
        'box'       => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'plus'      => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'     => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'check'     => '<path d="M20 6 9 17l-5-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'truck'     => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
        'shield'    => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'credit'    => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>',
        'dollar'    => '<line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'arrow-left'  => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'database'  => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
        'tag'       => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'alert'     => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
        'upload'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
        'menu'      => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'eye'       => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'laptop'    => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/>',
        'home'      => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'sparkles'  => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'shirt'     => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
        'watch'     => '<circle cx="12" cy="12" r="6"/><polyline points="12 10 12 12 13 13"/><path d="m16.13 7.66-.81-4.05a2 2 0 0 0-2-1.61h-2.68a2 2 0 0 0-2 1.61l-.78 4.05"/><path d="m7.88 16.36.8 4a2 2 0 0 0 2 1.61h2.72a2 2 0 0 0 2-1.61l.81-4.05"/>',
        default     => '<circle cx="12" cy="12" r="9"/>',
    };
    return "<svg {$attrs}>{$paths}</svg>";
}
