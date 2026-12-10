<?php
/**
 * Product Details Page
 * Wishlist Store
 * Matches Reference Screenshots 1, 2, and 3
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

$productId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    redirect('products.php', 'Invalid product requested.', 'error');
}

// Auto-ensure reviews table schema compatibility (guest_name, title, nullable user_id)
try {
    $existingCols = $pdo->query("SHOW COLUMNS FROM reviews LIKE 'guest_name'")->fetchAll();
    if (empty($existingCols)) {
        $pdo->exec("ALTER TABLE reviews ADD COLUMN guest_name VARCHAR(100) DEFAULT NULL AFTER user_id");
    }
    $titleCols = $pdo->query("SHOW COLUMNS FROM reviews LIKE 'title'")->fetchAll();
    if (empty($titleCols)) {
        $pdo->exec("ALTER TABLE reviews ADD COLUMN title VARCHAR(255) DEFAULT 'AWESOME PRODUCT!' AFTER rating");
    }
    $pdo->exec("ALTER TABLE reviews MODIFY COLUMN user_id INT NULL");
} catch (Throwable $ignore) {
    // Silently continue if permissions or already altered
}

// Fetch Product Details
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
        redirect('products.php', 'The requested product does not exist.', 'error');
    }

    // Handle Review Submission
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
        verify_csrf_post();

        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $title = trim($_POST['title'] ?? 'AWESOME PRODUCT!');
        if ($title === '') {
            $title = 'AWESOME PRODUCT!';
        }
        $comment = trim($_POST['comment'] ?? '');

        if (is_logged_in()) {
            $userId = current_user_id();
            $guestName = null;
        } else {
            $userId = null;
            $guestName = trim($_POST['guest_name'] ?? '');
            if ($guestName === '') {
                $guestName = 'Customer';
            }
        }

        if (empty($comment)) {
            set_flash('error', 'Please provide a comment for your review.');
        } else {
            try {
                $insRev = $pdo->prepare("
                    INSERT INTO reviews (user_id, guest_name, product_id, rating, title, comment, review_date) 
                    VALUES (:user_id, :guest_name, :product_id, :rating, :title, :comment, NOW())
                ");
                $insRev->execute([
                    ':user_id'    => $userId,
                    ':guest_name' => $guestName,
                    ':product_id' => $productId,
                    ':rating'     => $rating,
                    ':title'      => $title,
                    ':comment'    => $comment
                ]);
            } catch (PDOException $eIns) {
                // Fallback for legacy reviews table
                $insRev = $pdo->prepare("
                    INSERT INTO reviews (user_id, product_id, rating, comment, review_date) 
                    VALUES (:user_id, :product_id, :rating, :comment, NOW())
                ");
                $insRev->execute([
                    ':user_id'    => $userId ?? 1,
                    ':product_id' => $productId,
                    ':rating'     => $rating,
                    ':comment'    => $comment
                ]);
            }
            set_flash('success', 'Thank you! Your review has been submitted and is now published.');

            // Recalculate average rating & review count for this product from all reviews
            try {
                $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM reviews WHERE product_id = :id");
                $avgStmt->execute([':id' => $productId]);
                $stats = $avgStmt->fetch();

                $newAvg = round((float)($stats['avg_r'] ?? 5.0), 2);
                $newCnt = (int)($stats['cnt'] ?? 0);

                $upP = $pdo->prepare("UPDATE products SET rating = :rating, review_count = :count WHERE product_id = :id");
                $upP->execute([':rating' => $newAvg, ':count' => $newCnt, ':id' => $productId]);
            } catch (Throwable $eAvg) {
                // Non-critical
            }

            redirect('product-details.php?id=' . $productId . '#customer-reviews-section');
        }
    }

    // Fetch ALL Product Reviews with fallback
    $reviews = [];
    try {
        $revStmt = $pdo->prepare("
            SELECT r.*, 
                   COALESCE(u.name, r.guest_name, 'Verified Customer') as reviewer_name
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.user_id
            WHERE r.product_id = :id
            ORDER BY r.review_date DESC
        ");
        $revStmt->execute([':id' => $productId]);
        $reviews = $revStmt->fetchAll();
    } catch (PDOException $revEx) {
        try {
            $revStmt = $pdo->prepare("
                SELECT r.*, 
                       COALESCE(u.name, 'Verified Customer') as reviewer_name
                FROM reviews r
                LEFT JOIN users u ON r.user_id = u.user_id
                WHERE r.product_id = :id
                ORDER BY r.review_date DESC
            ");
            $revStmt->execute([':id' => $productId]);
            $reviews = $revStmt->fetchAll();
        } catch (Throwable $eRev) {
            $reviews = [];
        }
    }

    // Fetch Related Products from same gender and category
    $relatedProducts = [];
    try {
        $gender = $product['gender'] ?? '';
        $mainCat = $product['main_category'] ?? '';
        $subCat = $product['subcategory'] ?? '';
        $catId = (int)($product['category_id'] ?? 0);

        if (!empty($gender)) {
            $relStmt = $pdo->prepare("
                SELECT p.*, c.category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE p.gender = :gender AND (p.subcategory = :sub OR p.main_category = :main) AND p.product_id != :prod_id
                ORDER BY p.rating DESC
                LIMIT 4
            ");
            $relStmt->execute([
                ':gender'  => $gender,
                ':sub'     => $subCat,
                ':main'    => $mainCat,
                ':prod_id' => $productId
            ]);
            $relatedProducts = $relStmt->fetchAll();
        }

        if (empty($relatedProducts) && $catId > 0) {
            $relStmt = $pdo->prepare("
                SELECT p.*, c.category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE (p.category_id = :cat_id OR p.gender = :gender) AND p.product_id != :prod_id
                ORDER BY p.rating DESC
                LIMIT 4
            ");
            $relStmt->execute([
                ':cat_id'  => $catId,
                ':gender'  => $gender,
                ':prod_id' => $productId
            ]);
            $relatedProducts = $relStmt->fetchAll();
        }
    } catch (Throwable $eRel) {
        $relatedProducts = [];
    }

} catch (PDOException $e) {
    error_log("Product details error: " . $e->getMessage());
    redirect('products.php', 'Database query error.', 'error');
}

$inWishlist = is_in_wishlist($productId, $pdo);
$hasDiscount = !empty($product['original_price']) && (float)$product['original_price'] > (float)$product['price'];
$discountPct = $hasDiscount ? round((((float)$product['original_price'] - (float)$product['price']) / (float)$product['original_price']) * 100) : 0;

// Gallery Images
$galleryImages = [];
if (!empty($product['gallery_images'])) {
    $decoded = json_decode($product['gallery_images'], true);
    if (is_array($decoded)) {
        foreach ($decoded as $gImg) {
            $galleryImages[] = product_image_url($gImg);
        }
    }
}
if (empty($galleryImages)) {
    $galleryImages[] = product_image_url($product['image']);
}

// Colors (Dress & Image-Matched Swatches + Live Color Theme)
$colorList = [];
if (!empty($product['colors'])) {
    foreach (explode(',', (string)$product['colors']) as $c) {
        $c = trim($c);
        if ($c !== '') {
            $colorList[] = $c;
        }
    }
}
if (empty($colorList)) {
    $colorList = get_color_presets_for_dress(
        (string)($product['gender'] ?? ''),
        (string)($product['main_category'] ?? ''),
        (string)($product['subcategory'] ?? ''),
        (string)($product['product_name'] ?? '')
    );
}
$colorVariants = array_map('parse_color_variant', $colorList);
$primaryColor = $colorVariants[0];

// Sizes (Exact match to Women / Men / Girls / Boys Category Size Matrix)
$sizeList = [];
if (!empty($product['sizes'])) {
    foreach (explode(',', (string)$product['sizes']) as $s) {
        $s = trim($s);
        if ($s !== '') {
            $sizeList[] = $s;
        }
    }
}
if (empty($sizeList)) {
    $sizeList = get_sizes_for_product_category(
        (string)($product['gender'] ?? ''),
        (string)($product['main_category'] ?? ''),
        (string)($product['subcategory'] ?? ''),
        (string)($product['product_name'] ?? '')
    );
}

// Format Review count badge e.g. 2.2K
$totalRevCount = max((int)$product['review_count'], count($reviews));
if ($totalRevCount >= 1000) {
    $revBadgeText = round($totalRevCount / 1000, 1) . 'K';
} else {
    $revBadgeText = (string)$totalRevCount;
}

$pageTitle = e($product['product_name']) . ' — Wishlist Store';
require_once __DIR__ . '/includes/header.php';

// Smart fallback return URL if user opens PDP directly
$fallbackBackUrl = url('products.php');
if (!empty($product['gender']) && !empty($product['main_category']) && !empty($product['subcategory'])) {
    $fallbackBackUrl = url('products.php?gender=' . urlencode($product['gender']) . '&cat=' . urlencode($product['main_category']) . '&sub=' . urlencode($product['subcategory']));
} elseif (!empty($product['gender'])) {
    $fallbackBackUrl = url('products.php?gender=' . urlencode($product['gender']));
}
?>

<!-- Minimalist Breadcrumbs Bar with Back Button -->
<div class="product-breadcrumb-wrap">
  <div class="container product-breadcrumb-inner">
    <div class="pdp-back-action">
      <button type="button" class="btn-pdp-back" id="pdp-back-btn" onclick="handlePdpBack('<?= e($fallbackBackUrl) ?>')">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Back</span>
      </button>
    </div>
    <span class="pdp-breadcrumb-divider" aria-hidden="true"></span>
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <a href="<?= url('products.php') ?>">Shop</a>
      <?php if (!empty($product['gender'])): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <a href="<?= url('products.php?gender=' . urlencode($product['gender'])) ?>"><?= e($product['gender']) ?></a>
      <?php endif; ?>
      <?php if (!empty($product['main_category'])): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <a href="<?= url('products.php?gender=' . urlencode($product['gender'] ?? '') . '&cat=' . urlencode($product['main_category'])) ?>"><?= e($product['main_category']) ?></a>
      <?php endif; ?>
      <?php if (!empty($product['subcategory'])): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <a href="<?= url('products.php?gender=' . urlencode($product['gender'] ?? '') . '&cat=' . urlencode($product['main_category'] ?? '') . '&sub=' . urlencode($product['subcategory'])) ?>"><?= e($product['subcategory']) ?></a>
      <?php elseif (!empty($product['category_name'])): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <a href="<?= url('products.php?category=' . $product['category_id']) ?>"><?= e($product['category_name']) ?></a>
      <?php endif; ?>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <span class="current"><?= e($product['product_name']) ?></span>
    </div>
  </div>
</div>

<script>
function handlePdpBack(fallbackUrl) {
  if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.host) !== -1) {
    window.history.back();
  } else {
    window.location.href = fallbackUrl;
  }
}
</script>

<div
  class="container product-details-container"
  id="pdp-container"
  style="
    --pdp-theme: <?= e($primaryColor['hex']) ?>;
    --pdp-theme-btn: <?= e($primaryColor['theme_btn']) ?>;
    --pdp-theme-hover: <?= e($primaryColor['theme_hover']) ?>;
    --pdp-theme-accent: <?= e($primaryColor['theme_accent']) ?>;
    --pdp-theme-btn-text: <?= e($primaryColor['theme_btn_text']) ?>;
    --pdp-theme-soft: <?= e($primaryColor['theme_soft']) ?>;
    --pdp-theme-border: <?= e($primaryColor['theme_border']) ?>;
  "
>
  <?= render_flash() ?>

  <!-- Top Hero Row: Gallery Left + Purchase Information Right (Screenshot 1) -->
  <div class="pdp-hero-grid">
    
    <!-- Left Column: Interactive Product Image Gallery -->
    <div class="pdp-gallery-column">
      <div class="pdp-main-image-card" id="pdp-main-stage">
        <!-- Circular Discount Badge -->
        <?php if ($hasDiscount || !empty($product['badge'])): ?>
          <div class="pdp-discount-circle">
            <span class="pdp-discount-pct"><?= $discountPct > 0 ? $discountPct . '%' : e($product['badge']) ?></span>
            <span class="pdp-discount-label">OFF</span>
          </div>
        <?php endif; ?>

        <!-- Previous and Next Gallery Navigation Arrows (Only when multiple images exist) -->
        <?php if (count($galleryImages) > 1): ?>
          <button type="button" class="pdp-gallery-arrow pdp-arrow-prev" id="gallery-prev-btn" aria-label="Previous product image">
            <i class="fa-solid fa-chevron-left"></i>
          </button>
          <button type="button" class="pdp-gallery-arrow pdp-arrow-next" id="gallery-next-btn" aria-label="Next product image">
            <i class="fa-solid fa-chevron-right"></i>
          </button>
        <?php endif; ?>

        <!-- Main Product Image -->
        <img 
          src="<?= $galleryImages[0] ?>" 
          alt="<?= e($product['product_name']) ?>" 
          id="main-product-image"
          class="pdp-featured-img"
        >
      </div>

      <!-- Thumbnails Strip (Only when multiple gallery images exist) -->
      <?php if (count($galleryImages) > 1): ?>
        <div class="pdp-thumbnails-strip" id="pdp-thumbnails">
          <?php foreach ($galleryImages as $index => $imgSrc): ?>
            <button 
              type="button" 
              class="pdp-thumb-btn <?= $index === 0 ? 'active' : '' ?>" 
              data-index="<?= $index ?>" 
              data-src="<?= $imgSrc ?>"
              aria-label="View thumbnail <?= $index + 1 ?>"
            >
              <img src="<?= $imgSrc ?>" alt="<?= e($product['product_name']) ?> preview <?= $index + 1 ?>">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Column: Product Information & Interactive Buying Box -->
    <div class="pdp-info-column">
      
      <?php if (!empty($product['brand'])): ?>
        <a href="<?= url('products.php?brand=' . urlencode($product['brand'])) ?>" class="pdp-brand-eyebrow" title="View all <?= e($product['brand']) ?> products">
          <span><?= e($product['brand']) ?></span>
          <?php if (!empty($product['subcategory'])): ?>
            <span style="color: var(--text-muted); font-weight: 500;">&bull; <?= e($product['subcategory']) ?></span>
          <?php endif; ?>
        </a>
      <?php endif; ?>

      <!-- Product Title -->
      <h1 class="pdp-title"><?= e($product['product_name']) ?></h1>

      <!-- Star Rating & Review Meta Row -->
      <div class="pdp-rating-row">
        <div class="pdp-stars">
          <?php 
            $ratingVal = (float)$product['rating'];
            for ($s = 1; $s <= 5; $s++): 
          ?>
            <?php if ($ratingVal >= $s): ?>
              <i class="fa-solid fa-star star-filled"></i>
            <?php elseif ($ratingVal >= $s - 0.5): ?>
              <i class="fa-solid fa-star-half-stroke star-filled"></i>
            <?php else: ?>
              <i class="fa-regular fa-star star-empty"></i>
            <?php endif; ?>
          <?php endfor; ?>
        </div>
        <span class="pdp-review-count-text"><?= number_format($totalRevCount) ?> reviews</span>
        <span class="pdp-rating-sep" style="color: #CBD5E1;">&bull;</span>
        <a href="#customer-reviews-section" class="pdp-view-reviews-link" id="scroll-to-view-reviews-btn">
          <i class="fa-regular fa-comments"></i> View Reviews (<?= count($reviews) ?>)
        </a>
        <span class="pdp-rating-sep" style="color: #CBD5E1;">&bull;</span>
        <a href="#customer-reviews-section" class="pdp-add-review-link" id="scroll-to-reviews-link">
          <i class="fa-solid fa-pen-to-square"></i> Add Your Review
        </a>
      </div>

      <!-- Stock Status Badge & SKU Meta -->
      <div class="pdp-meta-row">
        <?php if ($product['stock'] > 0): ?>
          <span class="pdp-stock-pill in-stock">In Stock</span>
        <?php else: ?>
          <span class="pdp-stock-pill out-stock">Out of Stock</span>
        <?php endif; ?>
        <span class="pdp-sku-label"><?= e(!empty($product['sku']) ? $product['sku'] : ('SKU-' . $product['product_id'])) ?></span>
      </div>

      <!-- Price Stack: Current Price in Coral, Strikethrough Original in Gray -->
      <div class="pdp-price-row">
        <span class="pdp-price-current"><?= format_price($product['price']) ?></span>
        <?php if ($hasDiscount): ?>
          <span class="pdp-price-original"><?= format_price($product['original_price']) ?></span>
        <?php endif; ?>
      </div>

      <!-- Add To Cart & Variant Selection Form -->
      <form action="<?= url('cart.php') ?>" method="POST" id="pdp-buy-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
        <input type="hidden" name="color" id="selected-color-field" value="<?= e($primaryColor['value']) ?>">
        <input type="hidden" name="size" id="selected-size-field" value="<?= e($sizeList[0] ?? '') ?>">

        <!-- Color Variant Swatches & Live Theme Selector -->
        <div class="pdp-variant-block">
          <div class="pdp-variant-header">
            <span class="pdp-variant-title">Color</span>
            <span class="pdp-selected-color-pill" id="selected-color-pill">
              <span class="pdp-selected-color-dot" id="selected-color-dot" style="background-color: <?= e($primaryColor['hex']) ?>;"></span>
              <span id="selected-color-name"><?= e($primaryColor['name']) ?></span>
            </span>
          </div>
          <div class="pdp-color-swatches" id="color-swatches-group">
            <?php foreach ($colorVariants as $cIdx => $cv): ?>
              <button 
                type="button" 
                class="pdp-color-circle <?= $cIdx === 0 ? 'active' : '' ?>" 
                style="background-color: <?= e($cv['hex']) ?>;" 
                data-color="<?= e($cv['value']) ?>"
                data-color-name="<?= e($cv['name']) ?>"
                data-theme-hex="<?= e($cv['hex']) ?>"
                data-theme-btn="<?= e($cv['theme_btn']) ?>"
                data-theme-hover="<?= e($cv['theme_hover']) ?>"
                data-theme-accent="<?= e($cv['theme_accent']) ?>"
                data-theme-soft="<?= e($cv['theme_soft']) ?>"
                data-theme-border="<?= e($cv['theme_border']) ?>"
                title="Color: <?= e($cv['name']) ?>"
                aria-label="Color <?= e($cv['name']) ?>"
              ></button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Size Variant Swatches -->
        <div class="pdp-variant-block">
          <div class="pdp-variant-header">
            <span class="pdp-variant-title">Size</span>
          </div>
          <div class="pdp-size-swatches" id="size-swatches-group">
            <?php foreach ($sizeList as $sIdx => $sizeVal): ?>
              <button 
                type="button" 
                class="pdp-size-circle <?= $sIdx === 0 ? 'active' : '' ?>" 
                data-size="<?= e($sizeVal) ?>"
                aria-label="Size <?= e($sizeVal) ?>"
              >
                <?= e($sizeVal) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Stepper & Add to Cart Button -->
        <div class="pdp-purchase-row">
          <!-- Working Quantity Selector -->
          <div class="pdp-qty-stepper">
            <button type="button" class="pdp-qty-btn" id="qty-minus-btn" aria-label="Decrease quantity">&minus;</button>
            <input 
              type="number" 
              name="quantity" 
              id="pdp-quantity-input" 
              value="1" 
              min="1" 
              max="<?= max(1, (int)$product['stock']) ?>" 
              class="pdp-qty-field"
              readonly
            >
            <button type="button" class="pdp-qty-btn" id="qty-plus-btn" aria-label="Increase quantity">&plus;</button>
          </div>

          <!-- Prominent Coral Add to Cart Button -->
          <button 
            type="submit" 
            class="pdp-add-to-cart-btn" 
            <?= $product['stock'] <= 0 ? 'disabled' : '' ?>
          >
            Add To Cart
          </button>
        </div>
      </form>

      <!-- Wishlist and Share Action Row (Screenshot 1 & 2) -->
      <div class="pdp-action-links-row">
        <!-- Wishlist Button -->
        <button 
          type="button" 
          class="pdp-action-item wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" 
          data-product-id="<?= (int)$product['product_id'] ?>"
          title="<?= $inWishlist ? 'Remove from wishlist' : 'Save to wishlist' ?>"
        >
          <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart pdp-heart-icon"></i>
          <span class="pdp-action-label">WISHLIST</span>
        </button>

        <!-- Share Button -->
        <button 
          type="button" 
          class="pdp-action-item" 
          id="pdp-share-trigger" 
          data-title="<?= e($product['product_name']) ?>"
          data-url="<?= e('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '')) ?>"
        >
          <i class="fa-solid fa-share-nodes pdp-share-icon"></i>
          <span class="pdp-action-label">SHARE</span>
        </button>
      </div>

    </div>
  </div>

  <!-- Product Information Accordion & Customer Reviews (Screenshot 2 & 3) -->
  <div class="pdp-accordion-wrapper">

    <!-- 1. INFORMATION ACCORDION ITEM -->
    <div class="pdp-accordion-item open" id="accordion-information">
      <button type="button" class="pdp-accordion-header" aria-expanded="true">
        <span class="pdp-accordion-icon">&minus;</span>
        <span class="pdp-accordion-title">INFORMATION</span>
      </button>
      <div class="pdp-accordion-content" style="display: block;">
        <div class="pdp-specs-grid">
          <div class="pdp-spec-row">
            <span class="pdp-spec-label">BRANDS</span>
            <span class="pdp-spec-value">
              <?php if (!empty($product['brand'])): ?>
                <a href="<?= url('products.php?brand=' . urlencode($product['brand'])) ?>" style="color: var(--primary); font-weight: 600; text-decoration: none;">
                  <?= e($product['brand']) ?>
                </a>
              <?php else: ?>
                <?= e(!empty($product['badge']) ? $product['badge'] : 'Wishlist Branded') ?>
              <?php endif; ?>
            </span>
          </div>
          <div class="pdp-spec-row">
            <span class="pdp-spec-label">ACTIVITY</span>
            <span class="pdp-spec-value">
              <?php
                if (!empty($product['activity'])) {
                    echo e($product['activity']);
                } else {
                    $catId = (int)($product['category_id'] ?? 0);
                    echo match($catId) {
                        1 => "Men's Daily & Formal Wear",
                        2 => "Women's Casual & Occasion Wear",
                        3 => 'Streetwear & Active Casual',
                        4 => 'Footwear & Athletic Training',
                        5 => 'Fashion & Lifestyle Accessories',
                        6 => 'Kids & Children Daily Wear',
                        default => 'Lifestyle & Casual'
                    };
                }
              ?>
            </span>
          </div>
          <div class="pdp-spec-row">
            <span class="pdp-spec-label">MATERIAL</span>
            <span class="pdp-spec-value">
              <?php
                if (!empty($product['material'])) {
                    echo e($product['material']);
                } else {
                    $descLower = strtolower(($product['description'] ?? '') . ' ' . ($product['product_name'] ?? ''));
                    if (str_contains($descLower, 'denim')) {
                        echo '100% Premium Cotton Denim';
                    } elseif (str_contains($descLower, 'linen')) {
                        echo 'Airy Linen & Breathable Cotton Blend';
                    } elseif (str_contains($descLower, 'fleece')) {
                        echo 'Ultra-Soft Brushed Cotton Fleece';
                    } elseif (str_contains($descLower, 'leather')) {
                        echo 'Authentic Full-Grain Italian Leather';
                    } elseif (str_contains($descLower, 'velvet')) {
                        echo 'Plush Evening Velvet Blend';
                    } elseif (str_contains($descLower, 'chiffon') || str_contains($descLower, 'tulle')) {
                        echo 'Fine Tulle & Chiffon with Soft Lining';
                    } else {
                        echo 'Premium Combed Cotton & Fabric Blend';
                    }
                }
              ?>
            </span>
          </div>
          <div class="pdp-spec-row">
            <span class="pdp-spec-label">GENDER / SECTION</span>
            <span class="pdp-spec-value">
              <?php
                if (!empty($product['gender'])) {
                    echo e($product['gender']);
                } else {
                    $catId = (int)($product['category_id'] ?? 0);
                    echo match($catId) {
                        1 => 'Women',
                        2 => 'Men',
                        3 => 'Girls',
                        4 => 'Boys',
                        default => 'Fashion'
                    };
                }
              ?>
            </span>
          </div>
          <?php if (!empty($product['main_category'])): ?>
            <div class="pdp-spec-row">
              <span class="pdp-spec-label">MAIN CATEGORY</span>
              <span class="pdp-spec-value"><?= e($product['main_category']) ?></span>
            </div>
          <?php endif; ?>
          <?php if (!empty($product['subcategory'])): ?>
            <div class="pdp-spec-row">
              <span class="pdp-spec-label">SUBCATEGORY</span>
              <span class="pdp-spec-value"><?= e($product['subcategory']) ?></span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- 2. DETAILS ACCORDION ITEM -->
    <div class="pdp-accordion-item" id="accordion-details">
      <button type="button" class="pdp-accordion-header" aria-expanded="false">
        <span class="pdp-accordion-icon">&plus;</span>
        <span class="pdp-accordion-title">DETAILS</span>
      </button>
      <div class="pdp-accordion-content" style="display: none;">
        <div class="pdp-prose">
          <p><?= nl2br(e($product['description'])) ?></p>
          <?php if (!empty($product['short_description'])): ?>
            <p style="margin-top: 1rem; color: var(--text-muted); font-size: 0.95rem;">
              <strong>Highlights:</strong> <?= e($product['short_description']) ?>
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- 3. CUSTOM ACCORDION ITEM -->
    <div class="pdp-accordion-item" id="accordion-custom">
      <button type="button" class="pdp-accordion-header" aria-expanded="false">
        <span class="pdp-accordion-icon">&plus;</span>
        <span class="pdp-accordion-title">CUSTOM</span>
      </button>
      <div class="pdp-accordion-content" style="display: none;">
        <div class="pdp-prose">
          <p><?= nl2br(e(!empty($product['custom_info']) ? $product['custom_info'] : "Standard Express Delivery: 2-4 business days. Free shipping on orders over ₹999. 30-Day Hassle-Free Returns & Exchanges. Hand or machine wash cold with gentle detergent; air dry recommended.")) ?></p>
        </div>
      </div>
    </div>

    <!-- 4. REVIEWS ACCORDION ITEM (Customer Reviews Section) -->
    <div class="pdp-accordion-item open" id="customer-reviews-section">
      <button type="button" class="pdp-accordion-header" aria-expanded="true">
        <span class="pdp-accordion-icon">&minus;</span>
        <span class="pdp-accordion-title">REVIEWS<span class="pdp-reviews-badge"><?= $revBadgeText ?></span></span>
      </button>
      <div class="pdp-accordion-content" style="display: block;">
        
        <!-- Customers Reviews Block (Screenshot 3) -->
        <div class="pdp-reviews-inner">
          <h2 class="pdp-reviews-main-heading">Customers Reviews</h2>

          <!-- Average Score Block & Action Buttons -->
          <div class="pdp-score-overview">
            <div class="pdp-score-display">
              <span class="pdp-score-number"><?= number_format((float)$product['rating'], 1) ?></span>
              <span class="pdp-score-slash">/</span>
              <span class="pdp-score-count"><?= number_format($totalRevCount) ?> Reviews</span>
            </div>

            <div class="pdp-review-btn-group">
              <button type="button" class="pdp-view-reviews-btn" id="toggle-view-reviews-btn">
                <i class="fa-regular fa-comments"></i> View Reviews (<?= count($reviews) ?>)
              </button>
              <button type="button" class="pdp-write-review-btn" id="toggle-review-form-btn">
                <i class="fa-solid fa-pen"></i> Write review
              </button>
            </div>
          </div>

          <!-- Expandable Write Review Form -->
          <div class="pdp-review-form-card" id="pdp-review-form-wrap" style="display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
              <h3 class="pdp-form-title" style="margin-bottom: 0;">Share Your Experience</h3>
              <button type="button" class="pdp-form-close-btn" id="close-review-form-btn" aria-label="Close form" style="background:none; border:none; font-size:1.25rem; color:#64748B; cursor:pointer;">
                <i class="fa-solid fa-xmark"></i>
              </button>
            </div>
            
            <form action="<?= url('product-details.php?id=' . $productId) ?>" method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="submit_review">

              <?php if (!is_logged_in()): ?>
                <div class="pdp-form-group">
                  <label for="review-guest-name" class="pdp-label">Your Full Name *</label>
                  <input 
                    type="text" 
                    name="guest_name" 
                    id="review-guest-name" 
                    class="pdp-input" 
                    placeholder="e.g. Alex Johnson" 
                    required
                  >
                </div>
              <?php else: ?>
                <div style="font-size: 0.9rem; color: #475569; margin-bottom: 1.25rem;">
                  Posting as: <strong><?= e(current_user()['name']) ?></strong> (<span style="color: #059669; font-weight: 600;"><i class="fa-solid fa-shield-check"></i> Verified Account</span>)
                </div>
              <?php endif; ?>

              <div class="pdp-form-group">
                <label for="review-rating" class="pdp-label">Overall Rating *</label>
                <select name="rating" id="review-rating" class="pdp-select" required>
                  <option value="5">★★★★★ (5 Stars - Outstanding)</option>
                  <option value="4">★★★★☆ (4 Stars - Very Good)</option>
                  <option value="3">★★★☆☆ (3 Stars - Average)</option>
                  <option value="2">★★☆☆☆ (2 Stars - Below Average)</option>
                  <option value="1">★☆☆☆☆ (1 Star - Poor)</option>
                </select>
              </div>

              <div class="pdp-form-group">
                <label for="review-title" class="pdp-label">Review Headline / Title *</label>
                <input 
                  type="text" 
                  name="title" 
                  id="review-title" 
                  class="pdp-input" 
                  placeholder="e.g. AWESOME PRODUCT!" 
                  value="AWESOME PRODUCT!" 
                  required
                >
              </div>

              <div class="pdp-form-group">
                <label for="review-comment" class="pdp-label">Review Comments *</label>
                <textarea 
                  name="comment" 
                  id="review-comment" 
                  rows="4" 
                  class="pdp-textarea" 
                  placeholder="Tell other shoppers about comfort, fit, materials, and overall satisfaction..." 
                  required
                ></textarea>
              </div>

              <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                <button type="submit" class="pdp-submit-review-btn">
                  Submit Review
                </button>
                <?php if (!is_logged_in()): ?>
                  <span style="font-size: 0.85rem; color: #64748B;">
                    Have an account? <a href="<?= url('login.php?redirect=' . urlencode('product-details.php?id=' . $productId)) ?>" style="color: #FF666A; font-weight: 600;">Sign in here</a>
                  </span>
                <?php endif; ?>
              </div>
            </form>
          </div>

          <!-- Customer Reviews List (Cards matching Screenshot 3) -->
          <div class="pdp-reviews-cards-list" id="pdp-reviews-cards-container">
            <?php if (empty($reviews)): ?>
              <div class="pdp-no-reviews-card" style="padding: 2rem; background: #F8FAFC; border-radius: 8px; text-align: center;">
                <p class="pdp-no-reviews" style="margin-bottom: 1rem;">No reviews written yet. Be the first to share your experience!</p>
                <button type="button" class="pdp-write-review-btn" onclick="openReviewForm();">
                  <i class="fa-solid fa-pen"></i> Write the First Review
                </button>
              </div>
            <?php else: ?>
              <?php foreach ($reviews as $rIndex => $rev): ?>
                <div class="pdp-review-card <?= $rIndex >= 3 ? 'pdp-review-item-extra' : '' ?>" style="<?= $rIndex >= 3 ? 'display: none;' : '' ?>">
                  <!-- Reviewer Name -->
                  <div class="pdp-rev-author">
                    REVIEW BY <?= strtoupper(e($rev['reviewer_name'])) ?>
                  </div>
                  
                  <!-- Review Date (e.g. On 7/7/22) -->
                  <div class="pdp-rev-date">
                    On <?= date('n/j/y', strtotime($rev['review_date'])) ?>
                  </div>

                  <!-- Gold Stars -->
                  <div class="pdp-rev-stars">
                    <?php 
                      $revRating = (int)$rev['rating'];
                      for ($st = 1; $st <= 5; $st++):
                    ?>
                      <i class="<?= $st <= $revRating ? 'fa-solid star-filled' : 'fa-regular star-empty' ?> fa-star"></i>
                    <?php endfor; ?>
                  </div>

                  <!-- Review Title (e.g. AWESOME PRODUCT!) -->
                  <h4 class="pdp-rev-headline">
                    <?= strtoupper(e($rev['title'] ?: 'AWESOME PRODUCT!')) ?>
                  </h4>

                  <!-- Comment Body -->
                  <p class="pdp-rev-comment">
                    <?= nl2br(e($rev['comment'])) ?>
                  </p>
                </div>
              <?php endforeach; ?>

              <?php if (count($reviews) > 3): ?>
                <div class="pdp-view-all-reviews-wrapper" style="margin-top: 1.5rem; text-align: center;">
                  <button type="button" class="pdp-view-all-reviews-btn" id="view-all-reviews-toggle-btn" data-expanded="false">
                    <span id="view-all-btn-label">View All Reviews (<?= count($reviews) ?>)</span>
                    <i class="fa-solid fa-chevron-down" id="view-all-btn-icon" style="margin-left: 6px;"></i>
                  </button>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>

        </div>
      </div>
    </div>

  </div>

  <!-- Related Products Carousel / Grid -->
  <?php if (!empty($relatedProducts)): ?>
    <div class="section-header-row" style="margin-top: 4rem;">
      <h2 class="section-title">
        <span class="heading-purple-dot"></span>
        Related Products You May Like
      </h2>
      <a href="<?= url('products.php?category=' . $product['category_id']) ?>" class="section-view-all">
        View Category <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($relatedProducts as $rel): ?>
        <?php 
          $inRelWish = is_in_wishlist((int)$rel['product_id'], $pdo);
          $hasRelDisc = !empty($rel['original_price']) && (float)$rel['original_price'] > (float)$rel['price'];
        ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inRelWish ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$rel['product_id'] ?>" title="Wishlist">
              <i class="<?= $inRelWish ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$rel['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $rel['product_id']) ?>">
              <img src="<?= product_image_url($rel['image']) ?>" alt="<?= e($rel['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e(!empty($rel['subcategory']) ? $rel['subcategory'] : ($rel['category_name'] ?? 'Fashion')) ?><?php if (!empty($rel['brand'])): ?> &bull; <span class="product-card-brand"><?= e($rel['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $rel['product_id']) ?>"><?= e($rel['product_name']) ?></a>
            </h4>
            <div class="price-stack">
              <span class="price-current"><?= format_price($rel['price']) ?></span>
              <?php if ($hasRelDisc): ?>
                <span class="price-original"><?= format_price($rel['original_price']) ?></span>
              <?php endif; ?>
            </div>
            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$rel['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $rel['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
