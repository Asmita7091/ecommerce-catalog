<?php
require_once __DIR__ . '/../config/database.php';

try {
    echo "Running database schema updates...\n";

    // 1. Update products table
    $productCols = [
        'sku' => "VARCHAR(50) DEFAULT NULL AFTER badge",
        'brand' => "VARCHAR(100) DEFAULT NULL AFTER sku",
        'activity' => "VARCHAR(100) DEFAULT NULL AFTER brand",
        'material' => "VARCHAR(100) DEFAULT NULL AFTER activity",
        'gender' => "VARCHAR(50) DEFAULT NULL AFTER material",
        'colors' => "VARCHAR(255) DEFAULT NULL AFTER gender",
        'sizes' => "VARCHAR(255) DEFAULT NULL AFTER colors",
        'custom_info' => "TEXT DEFAULT NULL AFTER sizes"
    ];

    foreach ($productCols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM products LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec("ALTER TABLE products ADD COLUMN `$col` $def");
            echo "Added `$col` to `products`.\n";
        } else {
            echo "Column `$col` already exists in `products`.\n";
        }
    }

    // 2. Update reviews table
    $revCols = [
        'title' => "VARCHAR(150) NOT NULL DEFAULT 'AWESOME PRODUCT!' AFTER rating"
    ];
    foreach ($revCols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM reviews LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec("ALTER TABLE reviews ADD COLUMN `$col` $def");
            echo "Added `$col` to `reviews`.\n";
        } else {
            echo "Column `$col` already exists in `reviews`.\n";
        }
    }

    // 3. Update cart_items table
    $cartCols = [
        'selected_color' => "VARCHAR(50) DEFAULT NULL AFTER quantity",
        'selected_size' => "VARCHAR(50) DEFAULT NULL AFTER selected_color"
    ];
    foreach ($cartCols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM cart_items LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec("ALTER TABLE cart_items ADD COLUMN `$col` $def");
            echo "Added `$col` to `cart_items`.\n";
        } else {
            echo "Column `$col` already exists in `cart_items`.\n";
        }
    }

    // Adjust unique key on cart_items if needed
    // Check existing unique indexes on cart_items
    $idx = $pdo->query("SHOW INDEX FROM cart_items WHERE Key_name = 'uq_cart_user_product'")->fetchAll();
    if ($idx) {
        try {
            $pdo->exec("ALTER TABLE cart_items DROP INDEX `uq_cart_user_product`");
            echo "Dropped old `uq_cart_user_product` index.\n";
        } catch (Exception $e) {
            echo "Note dropping index: " . $e->getMessage() . "\n";
        }
    }

    // Add composite index for user, product, color, size if not present
    $checkIdx = $pdo->query("SHOW INDEX FROM cart_items WHERE Key_name = 'idx_cart_user_item_variant'")->fetch();
    if (!$checkIdx) {
        $pdo->exec("ALTER TABLE cart_items ADD INDEX `idx_cart_user_item_variant` (`user_id`, `product_id`, `selected_color`, `selected_size`)");
        echo "Added `idx_cart_user_item_variant` index.\n";
    }

    // 4. Update order_items table
    $orderItemCols = [
        'selected_color' => "VARCHAR(50) DEFAULT NULL AFTER quantity",
        'selected_size' => "VARCHAR(50) DEFAULT NULL AFTER selected_color"
    ];
    foreach ($orderItemCols as $col => $def) {
        $check = $pdo->query("SHOW COLUMNS FROM order_items LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec("ALTER TABLE order_items ADD COLUMN `$col` $def");
            echo "Added `$col` to `order_items`.\n";
        } else {
            echo "Column `$col` already exists in `order_items`.\n";
        }
    }

    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "MIGRATION ERROR: " . $e->getMessage() . "\n";
}
