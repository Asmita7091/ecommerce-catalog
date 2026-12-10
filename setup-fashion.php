<?php
/**
 * Fashion & Footwear & Accessories Store Database Migration / Setup Script
 * Access via browser: http://localhost/ecommerce-catalog/setup-fashion.php
 * Or run via PHP CLI: php setup-fashion.php
 */
declare(strict_types=1);

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'ecommerce_catalog';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$isCli = (php_sapi_name() === 'cli');

function output_msg(string $msg, string $type = 'info', bool $isCli = false): void {
    if ($isCli) {
        $prefix = match($type) {
            'success' => '[SUCCESS] ',
            'error'   => '[ERROR] ',
            default   => '[INFO] '
        };
        echo $prefix . strip_tags($msg) . PHP_EOL;
    } else {
        $colors = match($type) {
            'success' => 'background:#dcfce7;color:#166534;border:1px solid #86efac;',
            'error'   => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
            default   => 'background:#f0fdf4;color:#1e3a8a;border:1px solid #bfdbfe;'
        };
        echo "<div style='padding:12px 16px;margin:8px 0;border-radius:6px;font-family:sans-serif;font-size:14px;{$colors}'>{$msg}</div>";
    }
}

if (!$isCli) {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Fashion Catalog DB Setup</title>' .
         '<style>body{font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;background:#f8fafc;padding:30px;max-width:800px;margin:0 auto;color:#1e293b;}' .
         'h1{color:#0f172a;margin-bottom:10px;font-size:24px;}table{width:100%;border-collapse:collapse;margin-top:15px;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);}' .
         'th,td{padding:10px 14px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:13px;}th{background:#f1f5f9;font-weight:600;}tr:hover{background:#f8fafc;}' .
         '.badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:bold;background:#e0e7ff;color:#3730a3;}' .
         '.btn{display:inline-block;padding:10px 20px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;margin-top:20px;}' .
         '</style></head><body>';
    echo '<h1>Branded Fashion Catalog Database Setup</h1>';
    echo '<p style="color:#64748b;">Applying exclusive catalog update: Clothing, Footwear & Fashion Accessories...</p>';
}

try {
    // 1. Connect without database first
    $dsnNoDb = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
    $pdo = new PDO($dsnNoDb, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `{$dbName}`;");
    output_msg("Connected to MySQL server and selected database <strong>{$dbName}</strong>.", 'success', $isCli);

    // 2. Read SQL file
    $sqlFile = __DIR__ . '/database/database.sql';
    if (!file_exists($sqlFile)) {
        throw new RuntimeException("SQL file not found at: {$sqlFile}");
    }

    $sqlContent = file_get_contents($sqlFile);
    if ($sqlContent === false) {
        throw new RuntimeException("Failed to read SQL file: {$sqlFile}");
    }

    // 3. Execute SQL file queries
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec($sqlContent);
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    output_msg("Successfully executed <code>database.sql</code> schema & seed data!", 'success', $isCli);

    // 4. Verification queries
    $catStmt = $pdo->query("SELECT category_id, category_name, slug FROM categories ORDER BY sort_order ASC");
    $categories = $catStmt->fetchAll();

    $prodStmt = $pdo->query("SELECT p.product_id, p.product_name, c.category_name, p.badge, p.price, p.rating FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.product_id ASC");
    $products = $prodStmt->fetchAll();

    if ($isCli) {
        output_msg("Categories (" . count($categories) . " loaded):", 'info', true);
        foreach ($categories as $cat) {
            echo "  #{$cat['category_id']}: {$cat['category_name']} ({$cat['slug']})" . PHP_EOL;
        }
        output_msg("Products (" . count($products) . " loaded):", 'info', true);
        foreach ($products as $p) {
            echo "  #{$p['product_id']}: [{$p['badge']}] {$p['product_name']} - \${$p['price']} ({$p['category_name']})" . PHP_EOL;
        }
        output_msg("Migration finished successfully! All non-fashion products removed.", 'success', true);
    } else {
        echo "<h3 style='margin-top:20px;'>Active Categories (" . count($categories) . ")</h3>";
        echo "<table><thead><tr><th>ID</th><th>Category Name</th><th>Slug</th></tr></thead><tbody>";
        foreach ($categories as $cat) {
            echo "<tr><td>{$cat['category_id']}</td><td><strong>" . htmlspecialchars($cat['category_name']) . "</strong></td><td><code>" . htmlspecialchars($cat['slug']) . "</code></td></tr>";
        }
        echo "</tbody></table>";

        echo "<h3 style='margin-top:25px;'>Fashion Products (" . count($products) . ")</h3>";
        echo "<table><thead><tr><th>ID</th><th>Brand</th><th>Product Name</th><th>Category</th><th>Price</th><th>Rating</th></tr></thead><tbody>";
        foreach ($products as $p) {
            echo "<tr>" .
                 "<td>{$p['product_id']}</td>" .
                 "<td><span class='badge'>" . htmlspecialchars($p['badge'] ?: 'Fashion') . "</span></td>" .
                 "<td>" . htmlspecialchars($p['product_name']) . "</td>" .
                 "<td>" . htmlspecialchars($p['category_name'] ?? 'Uncategorized') . "</td>" .
                 "<td>\${$p['price']}</td>" .
                 "<td>⭐ {$p['rating']}</td>" .
                 "</tr>";
        }
        echo "</tbody></table>";

        echo "<div style='margin-top:25px;'>";
        echo "<a class='btn' href='index.php'>Go to Homepage &rarr;</a> ";
        echo "<a class='btn' style='background:#059669;margin-left:10px;' href='products.php'>Browse All Products &rarr;</a>";
        echo "</div>";
        echo "</body></html>";
    }

} catch (Throwable $e) {
    output_msg("Setup Failed: " . $e->getMessage(), 'error', $isCli);
    if (!$isCli) {
        echo "<p style='color:#64748b;font-size:13px;'>Make sure MySQL service is running in XAMPP.</p>";
        echo "</body></html>";
    }
}
