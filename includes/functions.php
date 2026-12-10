<?php
/**
 * Shared Helper Functions & Application Utilities
 * Wishlist Store E-Commerce Platform
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $cookieParams['lifetime'],
        'path' => '/',
        'domain' => $cookieParams['domain'],
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

/**
 * Escape string for safe HTML output
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Clean & sanitize general string input
 */
function sanitize_input(string $data): string
{
    return trim(strip_tags($data));
}

/**
 * Generate a clean URL-friendly slug from string
 */
function slugify(string $text): string
{
    // Replace non letter or digits with hyphen
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // Transliterate
    if (function_exists('iconv')) {
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    }
    // Remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    // Trim hyphens
    $text = trim($text, '-');
    // Remove duplicate hyphens
    $text = preg_replace('~-+~', '-', $text);
    // Lowercase
    $text = strtolower($text);

    return empty($text) ? 'item-' . time() : $text;
}

/**
 * Supported Currencies Configuration (INR Base & USD Conversion)
 */
function get_supported_currencies(): array
{
    return [
        'INR' => ['code' => 'INR', 'symbol' => '₹', 'rate' => 1.00, 'name' => 'INR - Indian Rupee'],
        'USD' => ['code' => 'USD', 'symbol' => '$', 'rate' => 0.012, 'name' => 'USD - US Dollar'],
    ];
}

/**
 * Supported Languages Configuration (English & Hindi Only)
 */
function get_supported_languages(): array
{
    return [
        'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English'],
        'hi' => ['code' => 'hi', 'name' => 'Hindi', 'native' => 'हिन्दी (Hindi)'],
    ];
}

/**
 * Get current active language code
 */
function get_current_language(): string
{
    $supported = get_supported_languages();
    if (!empty($_SESSION['lang']) && isset($supported[$_SESSION['lang']])) {
        return $_SESSION['lang'];
    }
    return 'en';
}

/**
 * Set active language code
 */
function set_current_language(string $code): void
{
    $supported = get_supported_languages();
    $lower = strtolower(trim($code));
    if (isset($supported[$lower])) {
        $_SESSION['lang'] = $lower;
    }
}

/**
 * Get current active currency code
 */
function get_current_currency(): string
{
    $supported = get_supported_currencies();
    if (!empty($_SESSION['currency']) && isset($supported[$_SESSION['currency']])) {
        return $_SESSION['currency'];
    }
    return 'INR'; // Default to Indian Rupee or USD based on preference, let's keep USD or INR
}

/**
 * Set active currency code
 */
function set_current_currency(string $code): void
{
    $supported = get_supported_currencies();
    $upper = strtoupper(trim($code));
    if (isset($supported[$upper])) {
        $_SESSION['currency'] = $upper;
    }
}

/**
 * Format monetary amount with active currency conversion and symbol
 */
function format_price(float|int|string $amount, ?string $currency = null): string
{
    $currencies = get_supported_currencies();
    $currCode = $currency ?: get_current_currency();
    $currMeta = $currencies[$currCode] ?? $currencies['USD'];

    $converted = (float)$amount * $currMeta['rate'];

    if ($currMeta['code'] === 'INR') {
        return '₹' . number_format($converted, 2);
    }
    return $currMeta['symbol'] . number_format($converted, 2);
}

/**
 * Compute the base URL of the application relative to web root
 */
function url(string $path = ''): string
{
    static $baseUrl = null;

    if ($baseUrl === null) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
        $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

        if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
            $subPath = substr($projectRoot, strlen($docRoot));
            $baseUrl = rtrim($subPath, '/');
        } else {
            $baseUrl = '/ecommerce-catalog';
        }
    }

    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return $baseUrl !== '' ? $baseUrl . '/' : '/';
    }
    return ($baseUrl !== '' ? $baseUrl : '') . '/' . $cleanPath;
}

/**
 * Helper to build asset URLs
 */
function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $local = __DIR__ . '/../assets/' . $clean;
    $ver = file_exists($local) ? filemtime($local) : 1;
    return url('assets/' . $clean) . '?v=' . $ver;
}

/**
 * Resolve product image URL with fallback to placeholder SVG
 */
function product_image_url(?string $image): string
{
    if (!empty($image)) {
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }
        $normalized = str_replace('\\', '/', trim($image));

        // 1. Check direct path under uploads/ (e.g. products_2/Womens/Westen Wear/westen Dress_1.webp)
        $localUploadPath = __DIR__ . '/../uploads/' . $normalized;
        if (file_exists($localUploadPath)) {
            $parts = explode('/', $normalized);
            $encodedParts = array_map('rawurlencode', $parts);
            return url('uploads/' . implode('/', $encodedParts));
        }

        // 2. Check if clean basename exists under uploads/products/
        $clean = basename($normalized);
        $localProductsPath = __DIR__ . '/../uploads/products/' . $clean;
        if (file_exists($localProductsPath)) {
            return url('uploads/products/' . rawurlencode($clean));
        }
    }
    return asset('images/placeholder.svg');
}

/**
 * Redirect to an internal application URL and exit
 */
function redirect(string $path, ?string $message = null, string $type = 'success'): void
{
    if ($message !== null) {
        set_flash($type, $message);
    }
    header('Location: ' . url($path));
    exit;
}

/**
 * Set a flash message in the session
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Check if a flash message exists
 */
function has_flash(): bool
{
    return !empty($_SESSION['flash_message']);
}

/**
 * Retrieve and clear the flash message
 */
function get_flash(): ?array
{
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Render flash alert banner HTML
 */
function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }

    $type = e($flash['type']);
    $msg = e($flash['message']);

    $icon = match ($type) {
        'error', 'danger' => '<i class="fa-solid fa-circle-exclamation"></i>',
        'warning'         => '<i class="fa-solid fa-triangle-exclamation"></i>',
        'info'            => '<i class="fa-solid fa-circle-info"></i>',
        default           => '<i class="fa-solid fa-circle-check"></i>',
    };

    return '<div class="alert alert-' . $type . ' alert-dismissible" role="alert">' .
           '<div class="alert-content">' . $icon . ' <span>' . $msg . '</span></div>' .
           '<button type="button" class="alert-close" onclick="this.parentElement.remove();" aria-label="Close">&times;</button>' .
           '</div>';
}

/**
 * Authentication check: is user currently logged in?
 * Automatically verifies that the session user_id exists in the database.
 * If user does not exist (e.g. database reseeded/reset), purges stale session.
 */
function is_logged_in(?PDO $pdo = null): bool
{
    if (empty($_SESSION['user']) || empty($_SESSION['user']['user_id'])) {
        return false;
    }

    $userId = (int)$_SESSION['user']['user_id'];
    if ($userId <= 0) {
        unset($_SESSION['user']);
        return false;
    }

    // Static request cache to avoid multiple DB lookups per HTTP request
    static $verified = [];
    if (isset($verified[$userId])) {
        return $verified[$userId];
    }

    if ($pdo === null) {
        global $pdo;
    }

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT user_id, role, name, email FROM users WHERE user_id = :id LIMIT 1");
            $stmt->execute([':id' => $userId]);
            $u = $stmt->fetch();
            if (!$u) {
                // Stale or deleted user session! Clean it up so no FK errors occur
                unset($_SESSION['user']);
                $verified[$userId] = false;
                return false;
            }
            // Keep role and name updated
            if (!empty($u['role'])) $_SESSION['user']['role'] = $u['role'];
            if (!empty($u['name'])) $_SESSION['user']['name'] = $u['name'];
            if (!empty($u['email'])) $_SESSION['user']['email'] = $u['email'];
            $verified[$userId] = true;
            return true;
        } catch (Throwable $e) {
            $verified[$userId] = false;
            return false;
        }
    }

    return true;
}

/**
 * Get current authenticated user array or null
 */
function current_user(): ?array
{
    return is_logged_in() ? $_SESSION['user'] : null;
}

/**
 * Get current authenticated user ID
 */
function current_user_id(): ?int
{
    return is_logged_in() ? (int)$_SESSION['user']['user_id'] : null;
}

/**
 * Check if current user is an administrator
 */
function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/**
 * Get count of items in active shopping cart (Supports logged in + guest session)
 */
function get_cart_count(?PDO $pdo = null): int
{
    if (is_logged_in()) {
        if ($pdo === null) {
            require_once __DIR__ . '/../config/database.php';
            $pdo = getDB();
        }
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) AS total_items FROM cart_items WHERE user_id = :user_id");
            $stmt->execute([':user_id' => current_user_id()]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error fetching cart count: " . $e->getMessage());
            return 0;
        }
    }

    // Guest cart in session
    if (!empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
        $count = 0;
        foreach ($_SESSION['guest_cart'] as $item) {
            if (is_array($item)) {
                $count += (int)($item['quantity'] ?? 0);
            } else {
                $count += (int)$item;
            }
        }
        return $count;
    }

    return 0;
}

/**
 * Calculate shopping cart subtotal amount
 */
function get_cart_subtotal(?PDO $pdo = null): float
{
    if ($pdo === null) {
        require_once __DIR__ . '/../config/database.php';
        $pdo = getDB();
    }

    if (is_logged_in()) {
        try {
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(ci.quantity * p.price), 0) AS subtotal
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.product_id
                WHERE ci.user_id = :user_id
            ");
            $stmt->execute([':user_id' => current_user_id()]);
            return (float)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error computing cart subtotal: " . $e->getMessage());
            return 0.00;
        }
    }

    // Guest cart
    if (!empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
        $subtotal = 0.00;
        foreach ($_SESSION['guest_cart'] as $k => $item) {
            if (is_array($item)) {
                $productId = (int)($item['product_id'] ?? 0);
                $qty = (int)($item['quantity'] ?? 0);
            } else {
                $productId = (int)$k;
                $qty = (int)$item;
            }
            $stmt = $pdo->prepare("SELECT price FROM products WHERE product_id = :id");
            $stmt->execute([':id' => $productId]);
            $price = $stmt->fetchColumn();
            if ($price !== false) {
                $subtotal += ((float)$price * $qty);
            }
        }
        return $subtotal;
    }

    return 0.00;
}

/**
 * Sync guest cart items into database upon login
 */
function sync_guest_cart(int $userId, PDO $pdo): void
{
    if (empty($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        return;
    }

    foreach ($_SESSION['guest_cart'] as $k => $item) {
        if (is_array($item)) {
            $productId = (int)($item['product_id'] ?? 0);
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $color = trim((string)($item['color'] ?? ''));
            $size = trim((string)($item['size'] ?? ''));
        } else {
            $productId = (int)$k;
            $qty = max(1, (int)$item);
            $color = '';
            $size = '';
        }

        if ($productId <= 0) continue;

        // Check if item already exists in database cart with same variant
        $existing = false;
        $hasVariantCols = true;
        try {
            $stmt = $pdo->prepare("
                SELECT cart_item_id, quantity 
                FROM cart_items 
                WHERE user_id = :user_id 
                  AND product_id = :product_id 
                  AND (
                    (selected_color = :color OR (:color = '' AND selected_color IS NULL)) 
                    AND 
                    (selected_size = :size OR (:size = '' AND selected_size IS NULL))
                  )
                LIMIT 1
            ");
            $stmt->execute([
                ':user_id'    => $userId,
                ':product_id' => $productId,
                ':color'      => $color,
                ':size'       => $size
            ]);
            $existing = $stmt->fetch();
        } catch (PDOException $eVarSync) {
            $hasVariantCols = false;
            $stmt = $pdo->prepare("
                SELECT cart_item_id, quantity 
                FROM cart_items 
                WHERE user_id = :user_id 
                  AND product_id = :product_id 
                LIMIT 1
            ");
            $stmt->execute([
                ':user_id'    => $userId,
                ':product_id' => $productId
            ]);
            $existing = $stmt->fetch();
        }

        if ($existing) {
            $newQty = $existing['quantity'] + $qty;
            $up = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE cart_item_id = :id");
            $up->execute([':qty' => $newQty, ':id' => $existing['cart_item_id']]);
        } else {
            if ($hasVariantCols) {
                try {
                    $ins = $pdo->prepare("
                        INSERT INTO cart_items (user_id, product_id, quantity, selected_color, selected_size) 
                        VALUES (:user_id, :product_id, :qty, :color, :size)
                    ");
                    $ins->execute([
                        ':user_id'    => $userId,
                        ':product_id' => $productId,
                        ':qty'        => $qty,
                        ':color'      => $color !== '' ? $color : null,
                        ':size'       => $size !== '' ? $size : null
                    ]);
                } catch (PDOException $eInsVar) {
                    $ins = $pdo->prepare("
                        INSERT INTO cart_items (user_id, product_id, quantity) 
                        VALUES (:user_id, :product_id, :qty)
                    ");
                    $ins->execute([
                        ':user_id'    => $userId,
                        ':product_id' => $productId,
                        ':qty'        => $qty
                    ]);
                }
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO cart_items (user_id, product_id, quantity) 
                    VALUES (:user_id, :product_id, :qty)
                ");
                $ins->execute([
                    ':user_id'    => $userId,
                    ':product_id' => $productId,
                    ':qty'        => $qty
                ]);
            }
        }
    }

    unset($_SESSION['guest_cart']);
}

/**
 * Get count of items in active wishlist
 */
function get_wishlist_count(?PDO $pdo = null): int
{
    if (is_logged_in()) {
        if ($pdo === null) {
            require_once __DIR__ . '/../config/database.php';
            $pdo = getDB();
        }
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist_items WHERE user_id = :user_id");
            $stmt->execute([':user_id' => current_user_id()]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error fetching wishlist count: " . $e->getMessage());
            return 0;
        }
    }

    // Guest wishlist
    if (!empty($_SESSION['guest_wishlist']) && is_array($_SESSION['guest_wishlist'])) {
        return count($_SESSION['guest_wishlist']);
    }

    return 0;
}

/**
 * Check if a product is in the current user's wishlist
 */
function is_in_wishlist(int $productId, ?PDO $pdo = null): bool
{
    if (is_logged_in()) {
        if ($pdo === null) {
            require_once __DIR__ . '/../config/database.php';
            $pdo = getDB();
        }
        try {
            $stmt = $pdo->prepare("SELECT 1 FROM wishlist_items WHERE user_id = :user_id AND product_id = :product_id");
            $stmt->execute([':user_id' => current_user_id(), ':product_id' => $productId]);
            return (bool)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    if (!empty($_SESSION['guest_wishlist']) && is_array($_SESSION['guest_wishlist'])) {
        return in_array($productId, $_SESSION['guest_wishlist'], true);
    }

    return false;
}

/**
 * Toggle product in wishlist (Add if not present, remove if present)
 * Returns ['status' => 'added'|'removed', 'count' => int]
 */
function toggle_wishlist(int $productId, ?PDO $pdo = null): array
{
    if ($pdo === null) {
        require_once __DIR__ . '/../config/database.php';
        $pdo = getDB();
    }

    if (is_logged_in()) {
        $userId = current_user_id();
        $inWishlist = is_in_wishlist($productId, $pdo);

        if ($inWishlist) {
            $stmt = $pdo->prepare("DELETE FROM wishlist_items WHERE user_id = :user_id AND product_id = :product_id");
            $stmt->execute([':user_id' => $userId, ':product_id' => $productId]);
            $status = 'removed';
        } else {
            $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist_items (user_id, product_id) VALUES (:user_id, :product_id)");
            $stmt->execute([':user_id' => $userId, ':product_id' => $productId]);
            $status = 'added';
        }

        return [
            'status' => $status,
            'count' => get_wishlist_count($pdo)
        ];
    }

    // Guest wishlist
    if (!isset($_SESSION['guest_wishlist']) || !is_array($_SESSION['guest_wishlist'])) {
        $_SESSION['guest_wishlist'] = [];
    }

    $idx = array_search($productId, $_SESSION['guest_wishlist'], true);
    if ($idx !== false) {
        unset($_SESSION['guest_wishlist'][$idx]);
        $_SESSION['guest_wishlist'] = array_values($_SESSION['guest_wishlist']);
        $status = 'removed';
    } else {
        $_SESSION['guest_wishlist'][] = $productId;
        $status = 'added';
    }

    return [
        'status' => $status,
        'count' => count($_SESSION['guest_wishlist'])
    ];
}

/**
 * Sync guest wishlist into database upon login
 */
function sync_guest_wishlist(int $userId, PDO $pdo): void
{
    if (empty($_SESSION['guest_wishlist']) || !is_array($_SESSION['guest_wishlist'])) {
        return;
    }

    foreach ($_SESSION['guest_wishlist'] as $productId) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist_items (user_id, product_id) VALUES (:user_id, :product_id)");
        $stmt->execute([':user_id' => $userId, ':product_id' => (int)$productId]);
    }

    unset($_SESSION['guest_wishlist']);
}

/**
 * Fetch hierarchical catalog sections (Genders > Main Categories > Subcategories)
 */
function get_catalog_sections(?PDO $pdo = null): array
{
    if ($pdo === null) {
        require_once __DIR__ . '/../config/database.php';
        $pdo = getDB();
    }

    try {
        $stmt = $pdo->query("SELECT category_id, category_name, slug, icon, description, parent_id, sort_order FROM categories ORDER BY sort_order ASC, category_id ASC");
        $allCats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pCounts = $pdo->query("SELECT category_id, COUNT(*) as cnt FROM products GROUP BY category_id")->fetchAll(PDO::FETCH_KEY_PAIR);

        $roots = [];
        $level2 = [];

        foreach ($allCats as $c) {
            $c['product_count'] = (int)($pCounts[$c['category_id']] ?? 0);
            if ($c['parent_id'] === null) {
                $c['main_categories'] = [];
                $c['total_products'] = 0;
                $roots[$c['category_id']] = $c;
            }
        }

        foreach ($allCats as $c) {
            $c['product_count'] = (int)($pCounts[$c['category_id']] ?? 0);
            if ($c['parent_id'] !== null && isset($roots[$c['parent_id']])) {
                $c['subcategories'] = [];
                $c['total_products'] = 0;
                $level2[$c['category_id']] = $c;
            }
        }

        foreach ($allCats as $c) {
            $c['product_count'] = (int)($pCounts[$c['category_id']] ?? 0);
            if ($c['parent_id'] !== null && isset($level2[$c['parent_id']])) {
                $level2[$c['parent_id']]['subcategories'][] = $c;
                $level2[$c['parent_id']]['total_products'] += $c['product_count'];
            }
        }

        foreach ($level2 as $mCat) {
            $parentId = $mCat['parent_id'];
            if (isset($roots[$parentId])) {
                $roots[$parentId]['main_categories'][] = $mCat;
                $roots[$parentId]['total_products'] += $mCat['total_products'];
            }
        }

        return $roots;
    } catch (PDOException $e) {
        error_log("Error fetching catalog sections: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetch top-level root categories (Women, Men, Girls, Boys) with total product counts
 */
function get_root_categories(?PDO $pdo = null): array
{
    $sections = get_catalog_sections($pdo);
    $roots = [];
    foreach ($sections as $sec) {
        $roots[] = [
            'category_id'   => $sec['category_id'],
            'category_name' => $sec['category_name'],
            'slug'          => $sec['slug'],
            'icon'          => $sec['icon'],
            'description'   => $sec['description'],
            'product_count' => $sec['total_products']
        ];
    }
    return $roots;
}

/**
 * Fetch all categories with dynamic product count
 */
function get_all_categories(?PDO $pdo = null): array
{
    if ($pdo === null) {
        require_once __DIR__ . '/../config/database.php';
        $pdo = getDB();
    }

    try {
        $stmt = $pdo->query("
            SELECT c.category_id, c.category_name, c.slug, c.icon, c.description, c.parent_id,
                   COUNT(p.product_id) AS product_count
            FROM categories c
            LEFT JOIN products p ON c.category_id = p.category_id
            GROUP BY c.category_id, c.category_name, c.slug, c.icon, c.description, c.parent_id
            ORDER BY c.sort_order ASC, c.category_name ASC
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching categories: " . $e->getMessage());
        return [];
    }
}

/**
 * Render visual star rating HTML
 */
function render_star_rating(float $rating, int $totalReviews = 0, bool $showNumber = true): string
{
    $rounded = round($rating * 2) / 2;
    $html = '<div class="rating-stars" title="' . number_format($rating, 1) . ' out of 5 stars">';

    for ($i = 1; $i <= 5; $i++) {
        if ($rounded >= $i) {
            $html .= '<i class="fa-solid fa-star star-filled"></i>';
        } elseif ($rounded >= ($i - 0.5)) {
            $html .= '<i class="fa-solid fa-star-half-stroke star-half"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star star-empty"></i>';
        }
    }

    if ($showNumber) {
        $html .= ' <span class="rating-number">' . number_format($rating, 1) . '</span>';
    }
    if ($totalReviews > 0) {
        $html .= ' <span class="rating-count">(' . $totalReviews . ')</span>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * Render order status pill badge
 */
function get_status_badge(string $status): string
{
    $statusClass = match (strtolower($status)) {
        'pending'    => 'badge-warning',
        'confirmed'  => 'badge-info',
        'processing' => 'badge-info',
        'shipped'    => 'badge-primary',
        'delivered'  => 'badge-success',
        'cancelled'  => 'badge-danger',
        default      => 'badge-secondary',
    };

    return '<span class="status-badge ' . $statusClass . '">' . ucfirst(e($status)) . '</span>';
}

/**
 * Validate permitted order status transitions
 */
function can_transition_status(string $currentStatus, string $newStatus): bool
{
    $current = strtolower($currentStatus);
    $new = strtolower($newStatus);

    if ($current === $new) {
        return true;
    }

    if ($current === 'delivered' && $new !== 'delivered') {
        return false;
    }
    if ($current === 'cancelled' && $new !== 'cancelled') {
        return false;
    }

    $transitions = [
        'pending'    => ['confirmed', 'shipped', 'cancelled'],
        'confirmed'  => ['shipped', 'cancelled'],
        'shipped'    => ['delivered', 'cancelled'],
    ];

    return in_array($new, $transitions[$current] ?? [], true);
}

/**
 * Safely validate and process uploaded product image
 */
function handle_product_image_upload(array $file, ?string $existingImage = null): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => $existingImage, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'File upload error code: ' . $file['error']];
    }

    $maxBytes = 4 * 1024 * 1024; // 4MB
    if ($file['size'] > $maxBytes) {
        return ['success' => false, 'filename' => null, 'error' => 'Image size exceeds maximum limit of 4MB.'];
    }

    $allowedMimes = [
        'image/jpeg'    => 'jpg',
        'image/png'     => 'png',
        'image/webp'    => 'webp',
        'image/svg+xml' => 'svg'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['success' => false, 'filename' => null, 'error' => 'Invalid image format. Allowed: JPG, PNG, WEBP, SVG.'];
    }

    $origExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $expectedExt = $allowedMimes[$mimeType];
    
    if ($origExt === 'jpeg') {
        $origExt = 'jpg';
    }

    if ($origExt !== $expectedExt) {
        return ['success' => false, 'filename' => null, 'error' => 'File extension does not match detected image format.'];
    }

    $newFilename = 'prod_' . bin2hex(random_bytes(8)) . '.' . $expectedExt;
    $targetDir = __DIR__ . '/../uploads/products/';

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $targetPath = $targetDir . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'filename' => null, 'error' => 'Failed to save uploaded file.'];
    }

    if (!empty($existingImage) && str_starts_with($existingImage, 'prod_')) {
        $oldFile = $targetDir . basename($existingImage);
        if (file_exists($oldFile)) {
            @unlink($oldFile);
        }
    }

    return ['success' => true, 'filename' => $newFilename, 'error' => null];
}

/**
 * Render reusable admin sidebar navigation
 */
function render_admin_sidebar(string $activePage = 'dashboard'): string
{
    $navs = [
        'dashboard'  => ['label' => 'Overview', 'icon' => 'fa-solid fa-gauge', 'url' => url('admin/index.php')],
        'products'   => ['label' => 'Products', 'icon' => 'fa-solid fa-boxes-stacked', 'url' => url('admin/products.php')],
        'categories' => ['label' => 'Categories', 'icon' => 'fa-solid fa-tags', 'url' => url('admin/categories.php')],
        'orders'     => ['label' => 'Orders', 'icon' => 'fa-solid fa-cart-flatbed', 'url' => url('admin/orders.php')],
        'users'      => ['label' => 'Users', 'icon' => 'fa-solid fa-users', 'url' => url('admin/users.php')],
    ];

    $html = '<aside class="admin-sidebar">';
    $html .= '<div style="padding: 0 1.25rem 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 1rem;">';
    $html .= '<div style="font-size: 0.75rem; text-transform: uppercase; color: #a5b4fc; font-weight: 700; letter-spacing: 0.05em;">Management Console</div>';
    $html .= '<div style="color: white; font-weight: 800; font-size: 1.15rem; margin-top: 0.25rem;">Wishlist Store</div>';
    $html .= '</div>';
    $html .= '<ul class="admin-nav">';

    foreach ($navs as $key => $nav) {
        $activeClass = $key === $activePage ? ' active' : '';
        $html .= '<li class="admin-nav-item' . $activeClass . '">';
        $html .= '<a href="' . $nav['url'] . '"><i class="' . $nav['icon'] . '"></i> ' . e($nav['label']) . '</a>';
        $html .= '</li>';
    }

    $html .= '<li style="margin-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 1rem;">';
    $html .= '<a href="' . url('index.php') . '" style="display: flex; align-items: center; gap: 0.75rem; color: #94a3b8; padding: 0.6rem 1rem; font-size: 0.9rem;">';
    $html .= '<i class="fa-solid fa-arrow-left"></i> View Live Store';
    $html .= '</a>';
    $html .= '</li>';

    $html .= '</ul>';
    $html .= '</aside>';

    return $html;
}

/**
 * Load all key-value store settings from database (cached per request)
 */
function get_all_store_settings(PDO $pdo, bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = [
        'store_name'            => 'Wishlist Fashion Store',
        'store_email'           => 'smitakumari6205@gmail.com',
        'store_phone'           => '+91 98765 43210',
        'store_currency'        => 'INR',
        'currency_symbol'       => '₹',
        'standard_shipping_fee' => '99',
        'free_shipping_min'     => '999',
        'low_stock_threshold'   => '5',
        'tax_percentage'        => '5.0',
        'smtp_host'             => 'smtp.gmail.com',
        'smtp_port'             => '587',
        'smtp_encryption'       => 'tls',
        'smtp_username'         => 'smitakumari6205@gmail.com',
        'smtp_password'         => '',
        'smtp_from_name'        => 'Wishlist Fashion Store',
    ];

    try {
        $rows = $pdo->query("SELECT setting_key, setting_value FROM store_settings")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = (string)$row['setting_value'];
        }
    } catch (Throwable $e) {
        // Return defaults gracefully if table unavailable
    }

    $cache = $defaults;
    return $cache;
}

/**
 * Fetch a single store setting value with optional fallback
 */
function get_store_setting(PDO $pdo, string $key, string $default = ''): string
{
    $all = get_all_store_settings($pdo);
    $val = $all[$key] ?? '';
    return $val !== '' ? $val : $default;
}

/**
 * Build full Department -> Main Category -> Subcategory hierarchy for Admin Product forms
 */
function get_admin_category_hierarchy(PDO $pdo): array
{
    $hierarchy = [
        'Women' => [
            'Western Wear' => ['Dresses', 'Tops', 'T-Shirts', 'Jumpsuits'],
            'Ethnic Wear'  => ['Sarees', 'Kurtis', 'Salwar Suits', 'Kurta Sets'],
            'Bottom Wear'  => ['Jeans', 'Trousers', 'Skirts'],
            'Winter Wear'  => ['Coats', 'Jackets', 'Sweaters', 'Hoodies'],
        ],
        'Men' => [
            'Top Wear'    => ['T-Shirts', 'Casual Shirts', 'Formal Shirts', 'Polo T-Shirts'],
            'Bottom Wear' => ['Jeans', 'Trousers', 'Shorts'],
            'Ethnic Wear' => ['Kurta', 'Kurta Sets'],
            'Winter Wear' => ['Coats', 'Jackets', 'Hoodies', 'Sweaters'],
        ],
        'Girls' => [
            'Western Wear' => ['Dresses', 'Tops', 'T-Shirts', 'Jumpsuits'],
            'Ethnic Wear'  => ['Kurtis', 'Kurta Sets', 'Salwar Suits'],
            'Bottom Wear'  => ['Jeans', 'Skirts', 'Shorts'],
            'Winter Wear'  => ['Jackets', 'Sweaters', 'Hoodies', 'Coats'],
        ],
        'Boys' => [
            'Top Wear'    => ['T-Shirts', 'Casual Shirts', 'Polo T-Shirts', 'Sweatshirts'],
            'Bottom Wear' => ['Jeans', 'Trousers', 'Joggers'],
            'Ethnic Wear' => ['Kurta', 'Kurta Sets'],
            'Winter Wear' => ['Coats', 'Jackets', 'Sweaters', 'Hoodies'],
        ],
    ];

    try {
        foreach (get_catalog_sections($pdo) as $sec) {
            $dept = trim((string)($sec['category_name'] ?? ''));
            if ($dept === '') {
                continue;
            }
            if (!isset($hierarchy[$dept])) {
                $hierarchy[$dept] = [];
            }
            foreach ($sec['main_categories'] ?? [] as $mCat) {
                $main = trim((string)($mCat['category_name'] ?? ''));
                if ($main === '') {
                    continue;
                }
                if (!isset($hierarchy[$dept][$main])) {
                    $hierarchy[$dept][$main] = [];
                }
                foreach ($mCat['subcategories'] ?? [] as $sCat) {
                    $sub = trim((string)($sCat['category_name'] ?? ''));
                    if ($sub !== '' && !in_array($sub, $hierarchy[$dept][$main], true)) {
                        $hierarchy[$dept][$main][] = $sub;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Fallback cleanly to default hierarchy
    }

    return $hierarchy;
}

/**
 * Find or create the exact 3rd-level Subcategory category_id for a product
 */
function resolve_product_category_id(PDO $pdo, string $gender, string $mainCategory, string $subcategory): ?int
{
    $makeUniqueSlug = function (string $parts) use ($pdo): string {
        $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $parts), '-'));
        if ($base === '') {
            $base = 'category';
        }
        $slug = $base;
        $i = 1;
        $chk = $pdo->prepare('SELECT category_id FROM categories WHERE slug = ? LIMIT 1');
        while (true) {
            $chk->execute([$slug]);
            if (!$chk->fetch()) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    };

    $findOrCreateNode = function (string $name, ?int $parentId, string $slugSeed, string $defaultIcon) use ($pdo, $makeUniqueSlug): ?int {
        $cleanName = trim($name);
        if ($cleanName === '') {
            return $parentId;
        }
        if ($parentId === null) {
            $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE parent_id IS NULL AND category_name = ? LIMIT 1');
            $stmt->execute([$cleanName]);
        } else {
            $stmt = $pdo->prepare('SELECT category_id FROM categories WHERE parent_id = ? AND category_name = ? LIMIT 1');
            $stmt->execute([$parentId, $cleanName]);
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return (int)$row['category_id'];
        }

        $slug = $makeUniqueSlug($slugSeed);
        $ins = $pdo->prepare('INSERT INTO categories (category_name, slug, icon, parent_id, sort_order) VALUES (?, ?, ?, ?, 0)');
        $ins->execute([$cleanName, $slug, $defaultIcon, $parentId]);
        return (int)$pdo->lastInsertId();
    };

    try {
        $deptId = $findOrCreateNode($gender, null, $gender, 'fa-solid fa-tags');
        $mainId = $findOrCreateNode($mainCategory, $deptId, $gender . '-' . $mainCategory, 'fa-solid fa-layer-group');
        $subId  = $findOrCreateNode($subcategory, $mainId, $gender . '-' . $mainCategory . '-' . $subcategory, 'fa-solid fa-tag');
        return $subId ?: ($mainId ?: $deptId);
    } catch (PDOException $e) {
        error_log('resolve_product_category_id error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Build Department -> Main Category -> Top Brands mapping for Admin & Storefront
 */
function get_admin_brand_hierarchy(?PDO $pdo = null): array
{
    $brands = [
        'Women' => [
            'Western Wear' => ['Zara', 'H&M', 'ONLY', 'Vero Moda', 'AND'],
            'Ethnic Wear'  => ['Biba', 'W', 'Libas', 'Aurelia', 'Soch'],
            'Bottom Wear'  => ["Levi's", 'ONLY', 'Wrangler', 'Lee', 'Pepe Jeans'],
            'Winter Wear'  => ['Monte Carlo', 'H&M', 'Zara', 'ONLY', 'Marks & Spencer'],
        ],
        'Men' => [
            'Top Wear'    => ['U.S. Polo Assn.', "Levi's", 'Allen Solly', 'Peter England', 'Louis Philippe'],
            'Bottom Wear' => ["Levi's", 'Wrangler', 'Lee', 'Jack & Jones', 'Pepe Jeans'],
            'Ethnic Wear' => ['Manyavar', 'Tasva', 'Fabindia', 'Sojanya', 'KISAH'],
            'Winter Wear' => ['Monte Carlo', 'Woodland', 'Puma', 'Adidas', 'Jack & Jones'],
        ],
        'Girls' => [
            'Western Wear' => ['H&M Kids', 'Zara Kids', 'Max Fashion', 'Mothercare', 'Gini & Jony'],
            'Ethnic Wear'  => ['Biba', 'Fayon Kids', 'Little Bansi', 'Hopscotch'],
            'Bottom Wear'  => ['H&M Kids', 'Zara Kids', 'Max Fashion', 'Gini & Jony', 'Pantaloons'],
            'Winter Wear'  => ['H&M Kids', 'Zara Kids', 'Mothercare', 'Max Fashion', 'Decathlon'],
        ],
        'Boys' => [
            'Top Wear'    => ['U.S. Polo Assn. Kids', 'H&M Kids', 'Zara Kids', 'Allen Solly Junior', 'Gini & Jony'],
            'Bottom Wear' => ["Levi's Kids", 'H&M Kids', 'Zara Kids', 'Max Fashion', 'Gini & Jony'],
            'Ethnic Wear' => ['Manyavar', 'Fayon Kids', 'Little Bansi', 'Sojanya', 'Hopscotch'],
            'Winter Wear' => ['H&M Kids', 'Zara Kids', 'U.S. Polo Assn. Kids', 'Mothercare', 'Decathlon'],
        ],
    ];

    if ($pdo instanceof PDO) {
        try {
            $rows = $pdo->query("
                SELECT DISTINCT gender, main_category, brand
                FROM products
                WHERE brand IS NOT NULL AND TRIM(brand) != ''
                  AND gender IS NOT NULL AND main_category IS NOT NULL
                ORDER BY brand ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $dept  = trim((string)$row['gender']);
                $main  = trim((string)$row['main_category']);
                $brand = trim((string)$row['brand']);
                if ($dept === '' || $main === '' || $brand === '') {
                    continue;
                }
                $brands[$dept][$main] ??= [];
                if (!in_array($brand, $brands[$dept][$main], true)) {
                    $brands[$dept][$main][] = $brand;
                }
            }
        } catch (Throwable $e) {
            // Silently keep default brand map
        }
    }

    return $brands;
}

/**
 * Return unique alphabetically sorted list of all catalog brands
 */
function get_all_catalog_brands(?PDO $pdo = null): array
{
    $all = [];
    foreach (get_admin_brand_hierarchy($pdo) as $mains) {
        foreach ($mains as $brandList) {
            foreach ($brandList as $b) {
                if (!in_array($b, $all, true)) {
                    $all[] = $b;
                }
            }
        }
    }
    natcasesort($all);
    return array_values($all);
}

/**
 * Fetch active product brands and item counts (optionally scoped by gender/main_category)
 */
function get_catalog_brands_with_counts(PDO $pdo, ?string $gender = null, ?string $mainCategory = null): array
{
    try {
        $where = ["p.brand IS NOT NULL", "TRIM(p.brand) != ''"];
        $params = [];

        if (!empty($gender)) {
            $where[] = "p.gender = :gender";
            $params[':gender'] = $gender;
        }
        if (!empty($mainCategory)) {
            $where[] = "p.main_category = :main_category";
            $params[':main_category'] = $mainCategory;
        }

        $sql = "
            SELECT TRIM(p.brand) AS brand_name, COUNT(*) AS product_count
            FROM products p
            WHERE " . implode(' AND ', $where) . "
            GROUP BY TRIM(p.brand)
            ORDER BY product_count DESC, brand_name ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Exact Department -> Main Category -> Subcategory -> Available Sizes matrix
 */
function get_product_size_matrix(): array
{
    $kidsSizes = ['2-3Y', '3-4Y', '4-5Y', '5-6Y', '7-8Y', '9-10Y', '11-12Y'];

    return [
        'Women' => [
            'Western Wear' => [
                'Dresses'   => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                'Tops'      => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                'T-Shirts'  => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                'Jumpsuits' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            ],
            'Ethnic Wear' => [
                'Kurtis'       => ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Sarees'       => ['Free Size'],
                'Salwar Suits' => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Kurta Sets'   => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
            ],
            'Bottom Wear' => [
                'Jeans'    => ['26', '28', '30', '32', '34', '36'],
                'Trousers' => ['26', '28', '30', '32', '34', '36'],
                'Skirts'   => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            ],
            'Winter Wear' => [
                'Jackets'  => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                'Sweaters' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                'Hoodies'  => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                'Coats'    => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            ],
        ],
        'Men' => [
            'Top Wear' => [
                'T-Shirts'      => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Casual Shirts' => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Formal Shirts' => ['38', '39', '40', '42', '44', '46'],
                'Polo T-Shirts' => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
            ],
            'Bottom Wear' => [
                'Jeans'    => ['28', '30', '32', '34', '36', '38', '40'],
                'Trousers' => ['28', '30', '32', '34', '36', '38', '40'],
                'Shorts'   => ['S', 'M', 'L', 'XL', 'XXL'],
            ],
            'Ethnic Wear' => [
                'Kurta'      => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Kurta Sets' => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
            ],
            'Winter Wear' => [
                'Jackets'  => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Hoodies'  => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Sweaters' => ['S', 'M', 'L', 'XL', 'XXL', '3XL'],
                'Coats'    => ['38', '40', '42', '44', '46', '48'],
            ],
        ],
        'Girls' => [
            'Western Wear' => [
                'Dresses'   => $kidsSizes,
                'Tops'      => $kidsSizes,
                'T-Shirts'  => $kidsSizes,
                'Jumpsuits' => $kidsSizes,
            ],
            'Ethnic Wear' => [
                'Kurtis'       => $kidsSizes,
                'Kurta Sets'   => $kidsSizes,
                'Salwar Suits' => $kidsSizes,
            ],
            'Bottom Wear' => [
                'Jeans'  => $kidsSizes,
                'Skirts' => $kidsSizes,
                'Shorts' => $kidsSizes,
            ],
            'Winter Wear' => [
                'Jackets'  => $kidsSizes,
                'Sweaters' => $kidsSizes,
                'Hoodies'  => $kidsSizes,
                'Coats'    => $kidsSizes,
            ],
        ],
        'Boys' => [
            'Top Wear' => [
                'T-Shirts'      => $kidsSizes,
                'Casual Shirts' => $kidsSizes,
                'Polo T-Shirts' => $kidsSizes,
                'Sweatshirts'   => $kidsSizes,
            ],
            'Bottom Wear' => [
                'Jeans'    => $kidsSizes,
                'Trousers' => $kidsSizes,
                'Joggers'  => $kidsSizes,
            ],
            'Ethnic Wear' => [
                'Kurta'      => $kidsSizes,
                'Kurta Sets' => $kidsSizes,
            ],
            'Winter Wear' => [
                'Jackets'  => $kidsSizes,
                'Sweaters' => $kidsSizes,
                'Hoodies'  => $kidsSizes,
                'Coats'    => $kidsSizes,
            ],
        ],
    ];
}

/**
 * Resolve exact available sizes list for any product department/category/subcategory
 */
function get_sizes_for_product_category(string $gender, string $mainCategory, string $subcategory, ?string $productName = null): array
{
    $matrix = get_product_size_matrix();
    $g = trim($gender);
    $m = trim($mainCategory);
    $s = trim($subcategory);

    foreach ($matrix as $deptKey => $mains) {
        if (strcasecmp($deptKey, $g) !== 0) {
            continue;
        }
        foreach ($mains as $mainKey => $subs) {
            if (strcasecmp($mainKey, $m) !== 0) {
                continue;
            }
            foreach ($subs as $subKey => $sizes) {
                if (strcasecmp($subKey, $s) === 0) {
                    return $sizes;
                }
            }
        }
    }

    // Subcategory keyword fallbacks by department (handles custom admin subcategories)
    $subLower = strtolower($s . ' ' . ($productName ?? ''));
    if (strcasecmp($g, 'Girls') === 0 || strcasecmp($g, 'Boys') === 0) {
        return ['2-3Y', '3-4Y', '4-5Y', '5-6Y', '7-8Y', '9-10Y', '11-12Y'];
    }
    if (strcasecmp($g, 'Women') === 0) {
        if (str_contains($subLower, 'saree') || str_contains($subLower, 'sari')) {
            return ['Free Size'];
        }
        if (str_contains($subLower, 'kurti')) {
            return ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];
        }
        if (str_contains($subLower, 'salwar') || str_contains($subLower, 'kurta set')) {
            return ['S', 'M', 'L', 'XL', 'XXL', '3XL'];
        }
        if (str_contains($subLower, 'jean') || str_contains($subLower, 'trouser') || str_contains($subLower, 'pant')) {
            return ['26', '28', '30', '32', '34', '36'];
        }
        return ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    }
    if (strcasecmp($g, 'Men') === 0) {
        if (str_contains($subLower, 'formal')) {
            return ['38', '39', '40', '42', '44', '46'];
        }
        if (str_contains($subLower, 'coat') || str_contains($subLower, 'blazer')) {
            return ['38', '40', '42', '44', '46', '48'];
        }
        if (str_contains($subLower, 'jean') || str_contains($subLower, 'trouser') || str_contains($subLower, 'chino')) {
            return ['28', '30', '32', '34', '36', '38', '40'];
        }
        if (str_contains($subLower, 'short')) {
            return ['S', 'M', 'L', 'XL', 'XXL'];
        }
        return ['S', 'M', 'L', 'XL', 'XXL', '3XL'];
    }

    return ['S', 'M', 'L', 'XL', 'XXL'];
}

/**
 * Curated fashion dress color catalog keyed by normalized uppercase #HEX
 */
function get_fashion_color_catalog(): array
{
    return [
        '#6D1D5A' => 'Wine Purple',
        '#7E22CE' => 'Royal Purple',
        '#A78BFA' => 'Lavender Mist',
        '#9E1B32' => 'Crimson Maroon',
        '#C81E1E' => 'Classic Red',
        '#FF666A' => 'Coral Red',
        '#BE185D' => 'Royal Magenta',
        '#C06C84' => 'Dusty Rose',
        '#F472B6' => 'Blush Pink',
        '#FDBA74' => 'Warm Peach',
        '#C2410C' => 'Terracotta Rust',
        '#EA580C' => 'Tangerine Orange',
        '#CA8A04' => 'Mustard Gold',
        '#D4AF37' => 'Champagne Gold',
        '#EAB308' => 'Sunny Yellow',
        '#047857' => 'Emerald Green',
        '#166534' => 'Forest Green',
        '#658354' => 'Sage Green',
        '#556B2F' => 'Olive Green',
        '#34D399' => 'Mint Green',
        '#0F766E' => 'Teal Blue',
        '#38BDF8' => 'Sky Blue',
        '#5B7FA6' => 'Faded Denim',
        '#2563EB' => 'Royal Blue',
        '#1E40AF' => 'Classic Indigo',
        '#1E293B' => 'Midnight Navy',
        '#374151' => 'Charcoal Grey',
        '#64748B' => 'Slate Grey',
        '#111827' => 'Jet Black',
        '#F8FAFC' => 'Crisp White',
        '#F5EFE6' => 'Ivory Cream',
        '#D2B48C' => 'Khaki Beige',
        '#C19A6B' => 'Camel Tan',
        '#6F4E37' => 'Earthy Brown',
    ];
}

/**
 * Resolve any color token (#HEX, named color, or "Name|#HEX") into UI swatch + PDP color theme metadata
 */
function parse_color_variant(string $token): array
{
    $raw = trim($token);
    $catalog = get_fashion_color_catalog();

    // Reverse lookup map by lowercase name
    static $byName = null;
    if ($byName === null) {
        $byName = [];
        foreach ($catalog as $h => $n) {
            $byName[strtolower($n)] = $h;
        }
        $byName['navy'] = '#1E293B';
        $byName['navy blue'] = '#1E293B';
        $byName['blue'] = '#2563EB';
        $byName['denim'] = '#5B7FA6';
        $byName['indigo'] = '#1E40AF';
        $byName['purple'] = '#6D1D5A';
        $byName['plum'] = '#6D1D5A';
        $byName['wine'] = '#6D1D5A';
        $byName['maroon'] = '#9E1B32';
        $byName['red'] = '#C81E1E';
        $byName['coral'] = '#FF666A';
        $byName['pink'] = '#F472B6';
        $byName['magenta'] = '#BE185D';
        $byName['green'] = '#047857';
        $byName['emerald'] = '#047857';
        $byName['olive'] = '#556B2F';
        $byName['sage'] = '#658354';
        $byName['teal'] = '#0F766E';
        $byName['yellow'] = '#EAB308';
        $byName['mustard'] = '#CA8A04';
        $byName['gold'] = '#D4AF37';
        $byName['black'] = '#111827';
        $byName['white'] = '#F8FAFC';
        $byName['cream'] = '#F5EFE6';
        $byName['ivory'] = '#F5EFE6';
        $byName['beige'] = '#D2B48C';
        $byName['camel'] = '#C19A6B';
        $byName['brown'] = '#6F4E37';
        $byName['grey'] = '#64748B';
        $byName['gray'] = '#64748B';
        $byName['charcoal'] = '#374151';
        $byName['lavender'] = '#A78BFA';
        $byName['orange'] = '#EA580C';
        $byName['rust'] = '#C2410C';
    }

    $hex = '#1E293B';
    $explicitName = null;

    if (str_contains($raw, '|')) {
        [$nPart, $hPart] = explode('|', $raw, 2);
        $explicitName = trim($nPart);
        $raw = trim($hPart);
    }

    if (preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $raw)) {
        if (strlen($raw) === 4) {
            $hex = '#' . strtoupper($raw[1] . $raw[1] . $raw[2] . $raw[2] . $raw[3] . $raw[3]);
        } else {
            $hex = '#' . strtoupper(substr($raw, 1));
        }
    } elseif ($raw !== '' && isset($byName[strtolower($raw)])) {
        $hex = $byName[strtolower($raw)];
        if ($explicitName === null) {
            $explicitName = ucwords(strtolower($raw));
        }
    }

    $r = hexdec(substr($hex, 1, 2));
    $g = hexdec(substr($hex, 3, 2));
    $b = hexdec(substr($hex, 5, 2));

    // Resolve closest human color name if not exact catalog hit
    $name = $explicitName ?: ($catalog[$hex] ?? null);
    if ($name === null) {
        $bestDist = PHP_INT_MAX;
        $name = 'Classic Shade';
        foreach ($catalog as $cHex => $cName) {
            $cr = hexdec(substr($cHex, 1, 2));
            $cg = hexdec(substr($cHex, 3, 2));
            $cb = hexdec(substr($cHex, 5, 2));
            $dist = (($r - $cr) ** 2) + (($g - $cg) ** 2) + (($b - $cb) ** 2);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $name = $cName;
            }
        }
    }

    // Compute luminance (0..255) to guarantee readable buttons/pills for very light shades (White/Cream/Yellow)
    $luma = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
    $isLight = $luma >= 185;

    if ($isLight) {
        $btnR = max(15, (int)round($r * 0.45));
        $btnG = max(23, (int)round($g * 0.45));
        $btnB = max(42, (int)round($b * 0.45));
        $btnHex = sprintf('#%02X%02X%02X', $btnR, $btnG, $btnB);
        $hoverHex = sprintf('#%02X%02X%02X', max(10, $btnR - 15), max(15, $btnG - 15), max(25, $btnB - 15));
        $accentHex = $btnHex;
        $softBg = sprintf('rgba(%d, %d, %d, 0.28)', $r, $g, $b);
        $borderBg = 'rgba(100, 116, 139, 0.35)';
    } else {
        $btnHex = $hex;
        $hoverHex = sprintf('#%02X%02X%02X', max(0, $r - 22), max(0, $g - 22), max(0, $b - 22));
        $accentHex = $hex;
        $softBg = sprintf('rgba(%d, %d, %d, 0.11)', $r, $g, $b);
        $borderBg = sprintf('rgba(%d, %d, %d, 0.35)', $r, $g, $b);
    }

    return [
        'value'          => $hex,
        'hex'            => $hex,
        'name'           => $name,
        'is_light'       => $isLight,
        'theme_btn'      => $btnHex,
        'theme_hover'    => $hoverHex,
        'theme_accent'   => $accentHex,
        'theme_btn_text' => '#FFFFFF',
        'theme_soft'     => $softBg,
        'theme_border'   => $borderBg,
    ];
}

/**
 * Suggest realistic dress color presets based on garment category & title
 */
function get_color_presets_for_dress(string $gender, string $mainCategory, string $subcategory, string $title = ''): array
{
    $sub = strtolower($subcategory . ' ' . $mainCategory . ' ' . $title);
    if (str_contains($sub, 'saree') || str_contains($sub, 'salwar') || str_contains($sub, 'kurta') || str_contains($sub, 'kurti') || str_contains($sub, 'ethnic')) {
        return ['#6D1D5A', '#9E1B32', '#047857', '#D4AF37'];
    }
    if (str_contains($sub, 'jean') || str_contains($sub, 'denim')) {
        return ['#5B7FA6', '#1E40AF', '#1E293B', '#374151'];
    }
    if (str_contains($sub, 'formal shirt')) {
        return ['#F8FAFC', '#38BDF8', '#1E293B', '#64748B'];
    }
    if (str_contains($sub, 'coat') || str_contains($sub, 'jacket') || str_contains($sub, 'sweater') || str_contains($sub, 'hoodie') || str_contains($sub, 'winter')) {
        return ['#C19A6B', '#1E293B', '#374151', '#556B2F'];
    }
    if (str_contains($sub, 'trouser') || str_contains($sub, 'jogger')) {
        return ['#1E293B', '#D2B48C', '#374151', '#556B2F'];
    }
    if (strcasecmp(trim($gender), 'Girls') === 0) {
        return ['#F472B6', '#A78BFA', '#38BDF8', '#EAB308'];
    }
    if (strcasecmp(trim($gender), 'Boys') === 0) {
        return ['#2563EB', '#FF666A', '#1E293B', '#047857'];
    }
    return ['#BE185D', '#047857', '#1E293B', '#D2B48C'];
}
