<?php
/**
 * Quick View AJAX Endpoint
 * Wishlist Store
 */

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid product identifier.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.category_name, c.slug as category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = :id
    ");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        echo json_encode(['success' => false, 'error' => 'Product not found.']);
        exit;
    }

    $inWishlist = is_in_wishlist($productId, $pdo);

    $rawColors = !empty($product['colors'])
        ? array_values(array_filter(array_map('trim', explode(',', (string)$product['colors']))))
        : get_color_presets_for_dress(
            (string)($product['gender'] ?? ''),
            (string)($product['main_category'] ?? ''),
            (string)($product['subcategory'] ?? ''),
            (string)($product['product_name'] ?? '')
        );
    $colorVariants = array_map('parse_color_variant', $rawColors);

    $rawSizes = !empty($product['sizes'])
        ? array_values(array_filter(array_map('trim', explode(',', (string)$product['sizes']))))
        : get_sizes_for_product_category(
            (string)($product['gender'] ?? ''),
            (string)($product['main_category'] ?? ''),
            (string)($product['subcategory'] ?? ''),
            (string)($product['product_name'] ?? '')
        );

    echo json_encode([
        'success' => true,
        'product' => [
            'id' => (int)$product['product_id'],
            'name' => $product['product_name'],
            'brand' => $product['brand'] ?? '',
            'gender' => $product['gender'] ?? '',
            'main_category' => $product['main_category'] ?? '',
            'subcategory' => $product['subcategory'] ?? '',
            'category_name' => (!empty($product['gender']) && !empty($product['main_category'])) ? ($product['gender'] . ' • ' . $product['main_category']) : ($product['category_name'] ?? 'Fashion'),
            'category_id' => (int)$product['category_id'],
            'price_formatted' => format_price($product['price']),
            'original_price_formatted' => !empty($product['original_price']) ? format_price($product['original_price']) : null,
            'price_raw' => (float)$product['price'],
            'stock' => (int)$product['stock'],
            'sold_count' => (int)$product['sold_count'],
            'badge' => $product['badge'],
            'rating' => (float)$product['rating'],
            'review_count' => (int)$product['review_count'],
            'colors' => $colorVariants,
            'sizes' => $rawSizes,
            'description' => $product['description'],
            'short_description' => $product['short_description'],
            'image_url' => product_image_url($product['image']),
            'product_url' => url('product-details.php?id=' . $product['product_id']),
            'in_wishlist' => $inWishlist,
            'csrf_token' => csrf_token()
        ]
    ]);
} catch (PDOException $e) {
    error_log("Quick view error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error.']);
}
