<?php
require_once __DIR__ . '/../config/database.php';

try {
    echo "Seeding enhanced product details and reviews...\n";

    // 1. Check if the flagship shoe product exists, or create/update it
    $shoeSlug = 'men-slip-on-shoes-causal-with-arch-support-insoles';
    $chkShoe = $pdo->prepare("SELECT product_id FROM products WHERE slug = :slug OR product_name LIKE '%Men slip on Shoes%'");
    $chkShoe->execute([':slug' => $shoeSlug]);
    $shoeId = $chkShoe->fetchColumn();

    $shoeData = [
        'product_name' => 'Men slip on Shoes Causal with Arch Support Insoles',
        'slug' => $shoeSlug,
        'description' => "Engineered for maximum endurance and lightweight breathability, these slip-on athletic shoes feature advanced ergonomic arch support insoles that relieve foot fatigue during intense runs and everyday wear. Built with adaptive knitted upper mesh, durable rubber traction outsoles, and multi-density foam shock absorption, this pair delivers supreme agility, style, and cloud-like walking comfort.",
        'short_description' => "High-performance slip on athletic running shoes featuring ergonomic arch support insoles, breathable knit upper, and lightweight cushioning.",
        'price' => 80.90,
        'original_price' => 120.00,
        'stock' => 48,
        'sold_count' => 640,
        'badge' => '32% OFF',
        'rating' => 4.90,
        'review_count' => 2251,
        'is_featured' => 1,
        'is_trending' => 1,
        'is_best_seller' => 1,
        'image' => 'shoe-red.png',
        'gallery_images' => json_encode(['shoe-red.png', 'shoe-green.png', 'shoe-white.png']),
        'sku' => 'SKU-881',
        'brand' => 'Nike',
        'activity' => 'Running',
        'material' => 'Fleece',
        'gender' => 'Men',
        'colors' => '#5A6B7C,#3B82F6,#8B5CF6',
        'sizes' => '40,41,42,43',
        'custom_info' => "Standard Express Delivery: 2-4 business days. Free exchanges and 30-day return policy. Machine wash cold with mild detergent; air dry only."
    ];

    if ($shoeId) {
        $sql = "UPDATE products SET 
            product_name = :product_name,
            slug = :slug,
            description = :description,
            short_description = :short_description,
            price = :price,
            original_price = :original_price,
            stock = :stock,
            sold_count = :sold_count,
            badge = :badge,
            rating = :rating,
            review_count = :review_count,
            is_featured = :is_featured,
            is_trending = :is_trending,
            is_best_seller = :is_best_seller,
            image = :image,
            gallery_images = :gallery_images,
            sku = :sku,
            brand = :brand,
            activity = :activity,
            material = :material,
            gender = :gender,
            colors = :colors,
            sizes = :sizes,
            custom_info = :custom_info
            WHERE product_id = :id";
        $stmt = $pdo->prepare($sql);
        $shoeData['id'] = $shoeId;
        $stmt->execute($shoeData);
        echo "Updated flagship shoe product (ID: $shoeId)\n";
    } else {
        // Find sports category id
        $catStmt = $pdo->query("SELECT category_id FROM categories WHERE slug IN ('sports', 'mens-fashion') LIMIT 1");
        $catId = $catStmt->fetchColumn() ?: 1;

        $sql = "INSERT INTO products (
            category_id, product_name, slug, description, short_description, price, original_price,
            stock, sold_count, badge, rating, review_count, is_featured, is_trending, is_best_seller,
            image, gallery_images, sku, brand, activity, material, gender, colors, sizes, custom_info
        ) VALUES (
            :cat_id, :product_name, :slug, :description, :short_description, :price, :original_price,
            :stock, :sold_count, :badge, :rating, :review_count, :is_featured, :is_trending, :is_best_seller,
            :image, :gallery_images, :sku, :brand, :activity, :material, :gender, :colors, :sizes, :custom_info
        )";
        $stmt = $pdo->prepare($sql);
        $shoeData['cat_id'] = $catId;
        $stmt->execute($shoeData);
        $shoeId = (int)$pdo->lastInsertId();
        echo "Created flagship shoe product (ID: $shoeId)\n";
    }

    // 2. Ensure test users exist for reviews (Sarah and Pankaj)
    $users = [
        ['Sarah Jenkins', 'sarah@example.com'],
        ['Pankaj Sharma', 'pankaj@example.com']
    ];
    $userIds = [];
    foreach ($users as $u) {
        $chkU = $pdo->prepare("SELECT user_id FROM users WHERE email = :email");
        $chkU->execute([':email' => $u[1]]);
        $uid = $chkU->fetchColumn();
        if (!$uid) {
            $insU = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :pass, 'customer')");
            $insU->execute([
                ':name' => $u[0],
                ':email' => $u[1],
                ':pass' => password_hash('Customer123!', PASSWORD_BCRYPT)
            ]);
            $uid = (int)$pdo->lastInsertId();
        }
        $userIds[] = $uid;
    }

    // 3. Insert or update sample reviews matching the reference screenshots
    $sampleReviews = [
        [
            'user_id' => $userIds[0],
            'product_id' => $shoeId,
            'rating' => 5,
            'title' => 'AWESOME PRODUCT!',
            'comment' => 'Lorem ipsum dolor sit amet, consectetur adipisicing elit. Quisquam, voluptatibus, quibusdam, voluptates, quis, quos, cumque, doloremque.',
            'date' => '2022-07-07 14:32:00'
        ],
        [
            'user_id' => $userIds[1],
            'product_id' => $shoeId,
            'rating' => 5,
            'title' => 'AWESOME PRODUCT!',
            'comment' => 'Lorem ipsum dolor sit amet, consectetur adipisicing elit. Quisquam, voluptatibus, quibusdam, voluptates, quis, quos, cumque, doloremque.',
            'date' => '2022-09-02 10:15:00'
        ]
    ];

    foreach ($sampleReviews as $sr) {
        $chkR = $pdo->prepare("SELECT review_id FROM reviews WHERE user_id = :uid AND product_id = :pid");
        $chkR->execute([':uid' => $sr['user_id'], ':pid' => $sr['product_id']]);
        $rid = $chkR->fetchColumn();
        if ($rid) {
            $upR = $pdo->prepare("UPDATE reviews SET rating = :rating, title = :title, comment = :comment, review_date = :date WHERE review_id = :id");
            $upR->execute([':rating' => $sr['rating'], ':title' => $sr['title'], ':comment' => $sr['comment'], ':date' => $sr['date'], ':id' => $rid]);
        } else {
            $insR = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, title, comment, review_date) VALUES (:uid, :pid, :rating, :title, :comment, :date)");
            $insR->execute([':uid' => $sr['user_id'], ':pid' => $sr['product_id'], ':rating' => $sr['rating'], ':title' => $sr['title'], ':comment' => $sr['comment'], ':date' => $sr['date']]);
        }
    }
    echo "Seeded reference reviews for Sarah and Pankaj.\n";

    // 4. Update all other products with realistic SKU, brand, activity, material, gender, colors, sizes
    $allProds = $pdo->query("SELECT product_id, category_id, product_name, sku, brand, colors, sizes FROM products")->fetchAll();
    foreach ($allProds as $p) {
        $pId = (int)$p['product_id'];
        $updates = [];
        $params = [':id' => $pId];

        if (empty($p['sku'])) {
            $updates[] = "sku = :sku";
            $params[':sku'] = 'SKU-' . str_pad((string)$pId, 3, '0', STR_PAD_LEFT);
        }
        if (empty($p['brand'])) {
            $updates[] = "brand = :brand";
            $params[':brand'] = 'Wishlist Studio';
        }
        if (empty($p['activity'])) {
            $updates[] = "activity = :activity";
            $params[':activity'] = 'Lifestyle & Daily Wear';
        }
        if (empty($p['material'])) {
            $updates[] = "material = :material";
            $params[':material'] = 'Premium Cotton / Composite';
        }
        if (empty($p['gender'])) {
            $updates[] = "gender = :gender";
            $params[':gender'] = 'Unisex';
        }
        if (empty($p['colors'])) {
            $updates[] = "colors = :colors";
            $params[':colors'] = '#5A6B7C,#3B82F6,#8B5CF6';
        }
        if (empty($p['sizes'])) {
            $updates[] = "sizes = :sizes";
            $params[':sizes'] = 'S,M,L,XL';
        }
        if (empty($p['custom_info'])) {
            $updates[] = "custom_info = :custom_info";
            $params[':custom_info'] = "Standard delivery across USA & International within 3-5 business days. Hassle-free 30-day return policy.";
        }

        if (!empty($updates)) {
            $sql = "UPDATE products SET " . implode(', ', $updates) . " WHERE product_id = :id";
            $upStmt = $pdo->prepare($sql);
            $upStmt->execute($params);
        }
    }
    echo "Updated all products with default attributes.\n";

    echo "Seed script executed successfully!\n";
} catch (Exception $e) {
    echo "SEED ERROR: " . $e->getMessage() . "\n";
}
