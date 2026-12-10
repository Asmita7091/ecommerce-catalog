<?php
/**
 * Wishlist Store — Homepage
 * Complete Premium Multi-Category Shopping Interface
 */

declare(strict_types=1);

$pageTitle = 'Wishlist Store — Discover Your Everyday Style';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/header.php';

// Fetch Catalog Sections and Categories
$catalogSections = get_catalog_sections($pdo);
$rootCategories = get_root_categories($pdo);
$categories = $rootCategories;

// Helper function to query products
function fetch_home_products(PDO $pdo, string $condition = '1=1', int $limit = 4, string $orderBy = 'p.created_at DESC'): array {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.category_name, c.slug as category_slug
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE {$condition}
            ORDER BY {$orderBy}
            LIMIT {$limit}
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error fetching home products: " . $e->getMessage());
        return [];
    }
}

// 1. Trending Large Promo Product
$trendingPromoProduct = null;
try {
    $tStmt = $pdo->query("
        SELECT p.*, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.is_trending = 1 AND p.original_price IS NOT NULL 
        ORDER BY p.sold_count DESC 
        LIMIT 1
    ");
    $trendingPromoProduct = $tStmt->fetch();
    if (!$trendingPromoProduct) {
        $trendingPromoProduct = $pdo->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id LIMIT 1")->fetch();
    }
} catch (PDOException $e) {
    $trendingPromoProduct = null;
}

// 2. Trending Compact Products (8 items - 2 columns x 4 rows)
$trendingCompact = fetch_home_products($pdo, "p.is_trending = 1 AND p.product_id != " . ($trendingPromoProduct['product_id'] ?? 0), 8, "p.sold_count DESC");

// 3. Featured Products Grid (8 items)
$featuredProducts = fetch_home_products($pdo, "p.is_featured = 1", 8, "p.rating DESC");

// 4. Dedicated Ethnic & Winter Showcase: Sarees, Kurtis, Kurta Sets & Coats (8 items)
$ethnicAndCoats = fetch_home_products($pdo, "p.subcategory IN ('Sarees', 'Kurtis', 'Kurta Sets', 'Coats')", 8, "p.rating DESC, p.sold_count DESC");

// 5. New Arrivals (8 items)
$newArrivals = fetch_home_products($pdo, "p.is_new_arrival = 1", 8, "p.created_at DESC");

// 6. Best Sellers (8 items)
$bestSellers = fetch_home_products($pdo, "p.is_best_seller = 1", 8, "p.sold_count DESC");

// 7. Women's Fashion (8 items)
$womensCollection = fetch_home_products($pdo, "p.gender = 'Women'", 8, "p.rating DESC, p.sold_count DESC");

// 8. Men's Fashion (8 items)
$mensCollection = fetch_home_products($pdo, "p.gender = 'Men'", 8, "p.rating DESC, p.sold_count DESC");

// 9. Girls' Fashion (8 items)
$girlsCollection = fetch_home_products($pdo, "p.gender = 'Girls'", 8, "p.rating DESC, p.sold_count DESC");

// 10. Boys' Fashion (8 items)
$boysCollection = fetch_home_products($pdo, "p.gender = 'Boys'", 8, "p.rating DESC, p.sold_count DESC");
?>

<?= render_flash() ?>

<!-- 1. HERO SECTION & LEFT CATEGORY SIDEBAR -->
<section class="hero-layout-section">
  <div class="container hero-layout-grid">
    <!-- Left: Department Categories Sidebar -->
    <aside class="category-sidebar">
      <div class="sidebar-heading">
        <i class="fa-solid fa-layer-group" style="margin-right: 0.5rem; color: var(--secondary-purple);"></i>
        Top Departments
      </div>

      <!-- 4 Core Genders / Departments with Hover Flyout Submenus -->
      <ul class="department-list">
        <?php foreach ($catalogSections as $sec): ?>
          <li class="department-item has-flyout">
            <a href="<?= url('products.php?gender=' . urlencode($sec['category_name'])) ?>" class="department-link">
              <span class="department-link-left">
                <i class="<?= e($sec['icon']) ?>"></i>
                <span><?= e($sec['category_name']) ?></span>
              </span>
              <span class="department-link-right">
                <span class="dept-count-badge"><?= (int)$sec['total_products'] ?></span>
                <i class="fa-solid fa-angle-right dept-chevron"></i>
              </span>
            </a>

            <!-- Rich Flyout Mega-Panel on Hover -->
            <div class="department-flyout-menu">
              <div class="flyout-header">
                <span class="flyout-header-title">
                  <i class="<?= e($sec['icon']) ?>" style="color: var(--secondary-purple); margin-right: 0.35rem;"></i>
                  <?= e($sec['category_name']) ?>'s Fashion Collection
                </span>
                <a href="<?= url('products.php?gender=' . urlencode($sec['category_name'])) ?>" class="flyout-view-all">
                  View All (<?= (int)$sec['total_products'] ?>) &rarr;
                </a>
              </div>
              <div class="flyout-grid">
                <?php foreach ($sec['main_categories'] as $mCat): ?>
                  <div class="flyout-col">
                    <a href="<?= url('products.php?gender=' . urlencode($sec['category_name']) . '&cat=' . urlencode($mCat['category_name'])) ?>" class="flyout-col-title">
                      <i class="<?= e($mCat['icon']) ?>"></i>
                      <span><?= e($mCat['category_name']) ?></span>
                    </a>
                    <ul class="flyout-subcat-list">
                      <?php foreach ($mCat['subcategories'] as $sCat): ?>
                        <li>
                          <a href="<?= url('products.php?gender=' . urlencode($sec['category_name']) . '&cat=' . urlencode($mCat['category_name']) . '&sub=' . urlencode($sCat['category_name'])) ?>" class="flyout-subcat-link">
                            <span><?= e($sCat['category_name']) ?></span>
                            <span class="flyout-subcat-count"><?= (int)$sCat['product_count'] ?></span>
                          </a>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>

      <!-- Trending Collections Quick Access -->
      <div class="sidebar-subheading">
        <i class="fa-solid fa-fire" style="color: #EF4444; margin-right: 0.4rem;"></i>
        Trending Collections
      </div>
      <ul class="sidebar-quick-list">
        <li class="sidebar-quick-item">
          <a href="<?= url('products.php?cat=Western+Wear') ?>" class="sidebar-quick-link">
            <span class="sidebar-quick-link-left">
              <i class="fa-solid fa-wand-magic-sparkles" style="color: #EC4899; width: 16px;"></i>
              <span>Western Wear</span>
            </span>
            <span class="quick-tag-badge hot">Hot</span>
          </a>
        </li>
        <li class="sidebar-quick-item">
          <a href="<?= url('products.php?cat=Ethnic+Wear') ?>" class="sidebar-quick-link">
            <span class="sidebar-quick-link-left">
              <i class="fa-solid fa-spa" style="color: #F59E0B; width: 16px;"></i>
              <span>Ethnic Kurtis &amp; Sets</span>
            </span>
            <span class="quick-tag-badge new">New</span>
          </a>
        </li>
        <li class="sidebar-quick-item">
          <a href="<?= url('products.php?gender=Men&cat=Top+Wear') ?>" class="sidebar-quick-link">
            <span class="sidebar-quick-link-left">
              <i class="fa-solid fa-shirt" style="color: #3B82F6; width: 16px;"></i>
              <span>Men's Shirts &amp; Polos</span>
            </span>
            <span class="quick-tag-badge trending">Popular</span>
          </a>
        </li>
        <li class="sidebar-quick-item">
          <a href="<?= url('products.php?cat=Bottom+Wear') ?>" class="sidebar-quick-link">
            <span class="sidebar-quick-link-left">
              <i class="fa-solid fa-socks" style="color: #8B5CF6; width: 16px;"></i>
              <span>Denim Jeans &amp; Pants</span>
            </span>
            <span class="quick-tag-badge" style="background: #F1F5F9; color: #64748B;">44</span>
          </a>
        </li>
        <li class="sidebar-quick-item">
          <a href="<?= url('products.php?cat=Winter+Wear') ?>" class="sidebar-quick-link">
            <span class="sidebar-quick-link-left">
              <i class="fa-solid fa-snowflake" style="color: #06B6D4; width: 16px;"></i>
              <span>Winter Jackets &amp; Coats</span>
            </span>
            <span class="quick-tag-badge sale">Sale</span>
          </a>
        </li>
      </ul>

      <!-- Mini Offer Strip at Bottom of Sidebar -->
      <a href="<?= url('products.php') ?>" class="sidebar-promo-banner" title="Explore New Season Fashion Sale">
        <div class="spb-left">
          <div class="spb-icon"><i class="fa-solid fa-bolt"></i></div>
          <div class="spb-info">
            <div class="spb-title">Flat 20% OFF</div>
            <div class="spb-desc">Use coupon: <span class="spb-code">STYLE20</span></div>
          </div>
        </div>
        <i class="fa-solid fa-arrow-right spb-arrow"></i>
      </a>
    </aside>

    <!-- Right: High-Impact Hero Carousel -->
    <div class="hero-carousel-wrap">
      <div class="carousel-slides-container">
        <!-- Slide 1: Everyday Style & Fashion - Women's Saree Collection -->
        <div class="hero-slide hero-slide-1 active">
          <div class="hero-slide-content">
            <span class="hero-slide-badge">SPRING / SUMMER '26</span>
            <h1 class="hero-slide-title">
              Discover Your <br>Everyday <span class="highlight-coral">Style</span>.
            </h1>
            <p class="hero-slide-desc">
              Curated contemporary designer sarees, graceful ethnic apparel, and handcrafted festive styles for timeless elegance.
            </p>
            <a href="<?= url('products.php?gender=Women') ?>" class="btn btn-primary btn-lg">
              <i class="fa-solid fa-person-dress"></i> Shop Women's Clothing
            </a>
          </div>
          <img src="<?= product_image_url('products_2/Womens/Ethnic Wear/saree 1.jpg') ?>" alt="Women's Designer Saree Collection" class="hero-slide-image">
        </div>

        <!-- Slide 2: Women's Western & Ethnic Wear -->
        <div class="hero-slide hero-slide-2">
          <div class="hero-slide-content">
            <span class="hero-slide-badge" style="background-color: #BE185D;">NEW WOMEN'S ARRIVALS</span>
            <h1 class="hero-slide-title">
              Chic &amp; Timeless <br><span class="highlight-coral">Women's Fashion</span>.
            </h1>
            <p class="hero-slide-desc">
              From statement Western dresses and tops to authentic ethnic Kurtis, comfortable trousers, and winter coats.
            </p>
            <a href="<?= url('products.php?gender=Women') ?>" class="btn btn-primary btn-lg">
              <i class="fa-solid fa-person-dress"></i> Explore Women's Collection
            </a>
          </div>
          <img src="<?= product_image_url('products_2/Womens/Westen Wear/westen Dress_1.webp') ?>" alt="Women's Fashion Preview" class="hero-slide-image">
        </div>

        <!-- Slide 3: Men's Signature Collection -->
        <div class="hero-slide hero-slide-3">
          <div class="hero-slide-content">
            <span class="hero-slide-badge" style="background-color: #1E3A8A;">MEN'S SIGNATURE COLLECTION</span>
            <h1 class="hero-slide-title">
              Elevate Your <br>Signature <span class="highlight-coral">Look</span>.
            </h1>
            <p class="hero-slide-desc">
              Tailored casual &amp; formal shirts, classic denim jeans, ethnic Kurtas, and cozy winter jackets.
            </p>
            <a href="<?= url('products.php?gender=Men') ?>" class="btn btn-primary btn-lg">
              <i class="fa-solid fa-shirt"></i> Shop Men's Collection
            </a>
          </div>
          <img src="<?= product_image_url('products_2/Mens/Top Wear/Formal Shirts 1.webp') ?>" alt="Men's Collection Preview" class="hero-slide-image">
        </div>
      </div>

      <!-- Carousel Navigation Buttons -->
      <button type="button" class="carousel-nav-btn carousel-prev-btn" aria-label="Previous slide">
        <i class="fa-solid fa-angle-left"></i>
      </button>
      <button type="button" class="carousel-nav-btn carousel-next-btn" aria-label="Next slide">
        <i class="fa-solid fa-angle-right"></i>
      </button>

      <!-- Carousel Dots Indicators -->
      <div class="carousel-indicators">
        <button type="button" class="carousel-dot active" aria-label="Go to slide 1"></button>
        <button type="button" class="carousel-dot" aria-label="Go to slide 2"></button>
        <button type="button" class="carousel-dot" aria-label="Go to slide 3"></button>
      </div>
    </div>
  </div>
</section>

<!-- 2. BRAND LOGO STRIP -->
<section class="brand-strip-section">
  <div class="container">
    <div class="brand-strip-wrap" style="gap: 0.75rem; padding: 1.1rem 1.5rem; justify-content: flex-start;">
      <?php
        $featuredTopBrands = [
          'Zara', 'H&M', 'Biba', 'ONLY', 'Vero Moda', 'W', 'Libas', 'Soch',
          "Levi's", 'U.S. Polo Assn.', 'Allen Solly', 'Peter England', 'Louis Philippe',
          'Manyavar', 'Fabindia', 'Monte Carlo', 'Woodland', 'Puma', 'Adidas',
          'H&M Kids', 'Zara Kids', 'Max Fashion', 'Mothercare', 'Gini & Jony'
        ];
        foreach ($featuredTopBrands as $fb):
      ?>
        <a href="<?= url('products.php?brand=' . urlencode($fb)) ?>" class="brand-pill-link" title="Shop <?= e($fb) ?>">
          <?= e($fb) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. TRENDING PRODUCTS SECTION (Promotional Card + Compact Grid) -->
<section class="trending-products-section">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot"></span>
        Trending Products
      </h2>
      <a href="<?= url('products.php?sort=best_seller') ?>" class="section-view-all">
        View All Trending <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="trending-layout-grid">
      <!-- Left: Large Promotional Product Card -->
      <?php if ($trendingPromoProduct): ?>
        <?php 
          $pStock = max(1, (int)$trendingPromoProduct['stock']);
          $pSold = max(1, (int)$trendingPromoProduct['sold_count']);
          $progressPercent = min(100, (int)round(($pSold / ($pStock + $pSold)) * 100));
          $hasPromoDisc = !empty($trendingPromoProduct['original_price']) && $trendingPromoProduct['original_price'] > $trendingPromoProduct['price'];
          $promoDiscPct = $hasPromoDisc ? round((($trendingPromoProduct['original_price'] - $trendingPromoProduct['price']) / $trendingPromoProduct['original_price']) * 100) : 31;
        ?>
        <div class="trending-promo-card">
          <!-- Countdown Timer Header -->
          <div class="promo-timer-header">
            <span class="promo-timer-label">Offer ends at</span>
            <div class="promo-timer-boxes" id="promo-countdown">
              <span class="timer-box" id="timer-days">01</span>
              <span class="timer-sep">:</span>
              <span class="timer-box" id="timer-hours">15</span>
              <span class="timer-sep">:</span>
              <span class="timer-box" id="timer-mins">27</span>
              <span class="timer-sep">:</span>
              <span class="timer-box" id="timer-secs">60</span>
            </div>
          </div>

          <div class="promo-card-image-wrap">
            <a href="<?= url('product-details.php?id=' . $trendingPromoProduct['product_id']) ?>">
              <img src="<?= product_image_url($trendingPromoProduct['image']) ?>" alt="<?= e($trendingPromoProduct['product_name']) ?>">
            </a>
            <?php if ($hasPromoDisc): ?>
              <span class="promo-circle-badge"><?= $promoDiscPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="promo-card-content">
            <div class="rating-stars">
              <?= render_star_rating((float)$trendingPromoProduct['rating'], 0, false) ?>
              <span class="rating-count-parens">(<?= number_format((int)$trendingPromoProduct['review_count']) ?>)</span>
            </div>

            <?php if (!empty($trendingPromoProduct['brand']) || !empty($trendingPromoProduct['subcategory'])): ?>
              <span class="product-category-sub" style="display: block; margin-bottom: 0.25rem;">
                <?= e(!empty($trendingPromoProduct['subcategory']) ? $trendingPromoProduct['subcategory'] : ($trendingPromoProduct['category_name'] ?? 'Featured')) ?>
                <?php if (!empty($trendingPromoProduct['brand'])): ?> &bull; <span class="product-card-brand"><?= e($trendingPromoProduct['brand']) ?></span><?php endif; ?>
              </span>
            <?php endif; ?>

            <h3 class="promo-card-title">
              <a href="<?= url('product-details.php?id=' . $trendingPromoProduct['product_id']) ?>">
                <?= e($trendingPromoProduct['product_name']) ?>
              </a>
            </h3>

            <div class="price-stack">
              <span class="price-current"><?= format_price($trendingPromoProduct['price']) ?></span>
              <?php if ($hasPromoDisc): ?>
                <span class="price-original"><?= format_price($trendingPromoProduct['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <!-- Stock Progress Indicator with Real Sold & Available Data -->
            <div class="stock-progress-wrap">
              <div class="stock-progress-meta">
                <span>Stock: <strong><?= $pStock ?></strong></span>
                <span>Sold: <strong><?= number_format($pSold) ?></strong></span>
              </div>
              <div class="stock-progress-bar">
                <div class="stock-progress-fill" style="width: <?= $progressPercent ?>%;"></div>
              </div>
            </div>

            <form action="<?= url('cart.php') ?>" method="POST" class="promo-card-form" style="margin-top: 0.85rem;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= (int)$trendingPromoProduct['product_id'] ?>">
              <input type="hidden" name="quantity" value="1">
              <button type="submit" class="btn btn-primary btn-block btn-sm">
                <i class="fa-solid fa-cart-shopping"></i> Add to Cart
              </button>
            </form>
          </div>
        </div>
      <?php endif; ?>

      <!-- Right: 2 Columns x 4 Rows of Compact Horizontal Cards -->
      <div class="trending-compact-grid">
        <?php foreach ($trendingCompact as $prod): ?>
          <?php 
            $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
            $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
            $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 25;
          ?>
          <div class="compact-horizontal-card">
            <!-- Media Thumbnail with Circular Badge and Hover Actions -->
            <div class="compact-card-media">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
              </a>

              <?php if ($hasDiscount): ?>
                <span class="compact-circle-badge"><?= $discountPct ?>%</span>
              <?php endif; ?>

              <!-- Hover Floating Action Icons -->
              <div class="compact-hover-actions">
                <button 
                  type="button" 
                  class="action-icon-circle wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" 
                  data-product-id="<?= (int)$prod['product_id'] ?>" 
                  title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>"
                  aria-label="Wishlist toggle"
                >
                  <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>

                <button 
                  type="button" 
                  class="action-icon-circle quick-view-btn" 
                  data-product-id="<?= (int)$prod['product_id'] ?>" 
                  title="Quick View"
                  aria-label="Quick View product"
                >
                  <i class="fa-regular fa-eye"></i>
                </button>

                <form action="<?= url('cart.php') ?>" method="POST" style="margin: 0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                  <input type="hidden" name="quantity" value="1">
                  <button type="submit" class="action-icon-circle" title="Add to Cart" aria-label="Add to cart">
                    <i class="fa-solid fa-cart-shopping"></i>
                  </button>
                </form>
              </div>
            </div>

            <!-- Card Info -->
            <div class="compact-card-info">
              <h4 class="compact-card-title">
                <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>" title="<?= e($prod['product_name']) ?>">
                  <?= e($prod['product_name']) ?>
                </a>
              </h4>

              <div class="rating-stars">
                <?= render_star_rating((float)$prod['rating'], 0, false) ?>
                <span class="rating-count-parens">(<?= number_format((int)$prod['review_count']) ?>)</span>
              </div>

              <div class="price-stack">
                <span class="price-current"><?= format_price($prod['price']) ?></span>
                <?php if ($hasDiscount): ?>
                  <span class="price-original"><?= format_price($prod['original_price']) ?></span>
                <?php endif; ?>
              </div>

              <div class="compact-meta-row">
                <span class="meta-sold"><?= number_format((int)$prod['sold_count']) ?> sold</span>
                <span class="meta-shipping">Free shipping</span>
              </div>

              <?php if ($prod['stock'] <= 5 && $prod['stock'] > 0): ?>
                <div class="compact-stock-warning">Stock: <?= (int)$prod['stock'] ?> left!</div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- 4. FEATURED PRODUCTS GRID -->
<section class="product-section-wrap" style="background-color: #FFFFFF;">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot"></span>
        Featured Products
      </h2>
      <a href="<?= url('products.php?featured=1') ?>" class="section-view-all">
        View All Products <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($featuredProducts as $prod): ?>
        <?php 
          $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
          $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
          $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
        ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button 
              type="button" 
              class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" 
              data-product-id="<?= (int)$prod['product_id'] ?>"
              title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>"
              aria-label="Wishlist toggle"
            >
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button 
              type="button" 
              class="action-icon-btn quick-view-btn" 
              data-product-id="<?= (int)$prod['product_id'] ?>"
              title="Quick View"
              aria-label="Quick View product"
            >
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php elseif (!empty($prod['badge'])): ?>
              <span class="badge-tag"><?= e($prod['badge']) ?></span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e(!empty($prod['subcategory']) ? $prod['subcategory'] : ($prod['category_name'] ?? 'Featured')) ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 5. PROMOTIONAL SALE BANNERS (Banner A & Banner B) -->
<section class="promo-banners-section">
  <div class="container">
    <div class="promo-banners-grid">
      <!-- Banner A: Women's Fashion Collection -->
      <div class="promo-banner-card promo-banner-a">
        <div class="banner-content">
          <span class="banner-subtitle" style="color: #BE185D;">WOMEN'S TRENDING FASHION</span>
          <h3 class="banner-title">Modern &amp; Elegant Women's Wear</h3>
          <p class="banner-desc">
            Discover designer Western dresses, stylish tops, graceful ethnic Kurtis, and chic bottom wear crafted for style and comfort.
          </p>
          <a href="<?= url('products.php?gender=Women') ?>" class="btn btn-primary">
            <i class="fa-solid fa-person-dress"></i> Explore Women's Clothing
          </a>
        </div>
        <img src="<?= product_image_url('products_2/Womens/Westen Wear/westen dress_2.webp') ?>" alt="Women's Clothing Collection" class="banner-bg-img">
      </div>

      <!-- Banner B: Men's Shirts & Top Wear -->
      <div class="promo-banner-card promo-banner-b">
        <div class="banner-content">
          <span class="banner-subtitle" style="color: #1D4ED8;">MEN'S PREMIUM SHIRTS</span>
          <h3 class="banner-title">Casual &amp; Formal Men's Shirts</h3>
          <p class="banner-desc">
            Discover tailored casual button-downs, crisp office formal shirts, and stylish everyday cotton shirts designed for unmatched comfort.
          </p>
          <a href="<?= url('products.php?gender=Men&cat=Top+Wear') ?>" class="btn btn-secondary">
            <i class="fa-solid fa-shirt"></i> Explore Men's Shirts
          </a>
        </div>
        <img src="<?= product_image_url('products_2/Mens/Top Wear/Casual Shirts 1.webp') ?>" alt="Men's Casual & Formal Shirts" class="banner-bg-img">
      </div>
    </div>
  </div>
</section>

<!-- 6. NEW ARRIVALS SECTION -->
<section class="product-section-wrap">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot"></span>
        New Arrivals
      </h2>
      <a href="<?= url('products.php?sort=newest') ?>" class="section-view-all">
        View All New Arrivals <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($newArrivals as $prod): ?>
        <?php 
          $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
          $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
          $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
        ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$prod['product_id'] ?>" title="Wishlist">
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$prod['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <span class="badge-tag" style="background-color: var(--secondary-purple); color: #fff; border: none;">NEW</span>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e(!empty($prod['subcategory']) ? $prod['subcategory'] : ($prod['category_name'] ?? 'New Arrival')) ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 7. BEST SELLERS SECTION -->
<section class="product-section-wrap" style="background-color: #FFFFFF;">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot"></span>
        Best Sellers
      </h2>
      <a href="<?= url('products.php?sort=best_seller') ?>" class="section-view-all">
        View All Best Sellers <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($bestSellers as $prod): ?>
        <?php 
          $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
          $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
          $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
        ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$prod['product_id'] ?>" title="Wishlist">
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$prod['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <span class="badge-tag" style="background-color: #F59E0B; color: #fff; border: none;"><i class="fa-solid fa-fire"></i> HOT</span>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e(!empty($prod['subcategory']) ? $prod['subcategory'] : ($prod['category_name'] ?? 'Best Seller')) ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 7.5 ETHNIC & WINTER COATS SHOWCASE (Sarees, Kurtis, Kurta Sets & Winter Coats) -->
<?php if (!empty($ethnicAndCoats)): ?>
<section class="product-section-wrap" style="background-color: #FAF5FF; border-top: 1px solid #EDE9FE; border-bottom: 1px solid #EDE9FE;">
  <div class="container">
    <div class="section-header-row">
      <div>
        <h2 class="section-title" style="margin-bottom: 0.35rem;">
          <span class="heading-purple-dot" style="background-color: #EC4899;"></span>
          Festive Sarees, Kurtis, Kurta Sets &amp; Coats
        </h2>
        <p style="margin: 0; font-size: 0.88rem; color: #64748B;">
          Explore authentic silk sarees, elegant chikankari kurtis, festive kurta sets, and tailored winter coats.
        </p>
      </div>
      <a href="<?= url('products.php?cat=Ethnic+Wear') ?>" class="section-view-all">
        View All Ethnic &amp; Winter Wear <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($ethnicAndCoats as $prod): 
        $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
        $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
        $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
      ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button 
              type="button" 
              class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" 
              data-product-id="<?= (int)$prod['product_id'] ?>"
              title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>"
              aria-label="Wishlist toggle"
            >
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button 
              type="button" 
              class="action-icon-btn quick-view-btn" 
              data-product-id="<?= (int)$prod['product_id'] ?>"
              title="Quick View"
              aria-label="Quick View product"
            >
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <span class="badge-tag" style="background: #7C3AED; color: #FFFFFF; font-weight: 700;"><?= e($prod['subcategory']) ?></span>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e($prod['gender']) ?> &bull; <?= e($prod['main_category']) ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>" title="<?= e($prod['product_name']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 8. WOMEN'S FASHION SHOWCASE -->
<?php if (!empty($womensCollection)): ?>
<section class="product-section-wrap" style="background-color: #FFFFFF;">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot" style="background-color: #9333ea;"></span>
        Women's Collection (Western, Ethnic, Bottom &amp; Winter Wear)
      </h2>
      <a href="<?= url('products.php?gender=Women') ?>" class="section-view-all">
        View All Women's Fashion (51 items) <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($womensCollection as $prod): 
        $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
        $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
        $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
      ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$prod['product_id'] ?>" title="Wishlist">
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$prod['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <?php if (!empty($prod['badge'])): ?>
              <span class="badge-tag" style="background-color: #9333ea; color: #fff; border: none;"><?= e($prod['badge']) ?></span>
            <?php endif; ?>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e($prod['main_category'] ?? $prod['category_name']) ?> &bull; <?= e($prod['subcategory'] ?? '') ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 9. MEN'S FASHION SHOWCASE -->
<?php if (!empty($mensCollection)): ?>
<section class="product-section-wrap" style="background-color: var(--bg-light);">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot" style="background-color: #2563eb;"></span>
        Men's Collection (Top Wear, Bottom Wear, Ethnic &amp; Winter Wear)
      </h2>
      <a href="<?= url('products.php?gender=Men') ?>" class="section-view-all">
        View All Men's Fashion (55 items) <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($mensCollection as $prod): 
        $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
        $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
        $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
      ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$prod['product_id'] ?>" title="Wishlist">
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$prod['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <?php if (!empty($prod['badge'])): ?>
              <span class="badge-tag" style="background-color: #2563eb; color: #fff; border: none;"><?= e($prod['badge']) ?></span>
            <?php endif; ?>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e($prod['main_category'] ?? $prod['category_name']) ?> &bull; <?= e($prod['subcategory'] ?? '') ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 10. GIRLS' FASHION SHOWCASE -->
<?php if (!empty($girlsCollection)): ?>
<section class="product-section-wrap" style="background-color: #FFFFFF;">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot" style="background-color: #ec4899;"></span>
        Girls' Collection (Western Wear, Ethnic, Bottom &amp; Winter Wear)
      </h2>
      <a href="<?= url('products.php?gender=Girls') ?>" class="section-view-all">
        View All Girls' Fashion (48 items) <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($girlsCollection as $prod): 
        $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
        $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
        $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
      ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$prod['product_id'] ?>" title="Wishlist">
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$prod['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <?php if (!empty($prod['badge'])): ?>
              <span class="badge-tag" style="background-color: #ec4899; color: #fff; border: none;"><?= e($prod['badge']) ?></span>
            <?php endif; ?>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e($prod['main_category'] ?? $prod['category_name']) ?> &bull; <?= e($prod['subcategory'] ?? '') ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 11. BOYS' FASHION SHOWCASE -->
<?php if (!empty($boysCollection)): ?>
<section class="product-section-wrap" style="background-color: var(--bg-light);">
  <div class="container">
    <div class="section-header-row">
      <h2 class="section-title">
        <span class="heading-purple-dot" style="background-color: #059669;"></span>
        Boys' Collection (Top Wear, Bottom Wear, Ethnic &amp; Winter Wear)
      </h2>
      <a href="<?= url('products.php?gender=Boys') ?>" class="section-view-all">
        View All Boys' Fashion (50 items) <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>

    <div class="products-grid-4">
      <?php foreach ($boysCollection as $prod): 
        $inWishlist = is_in_wishlist((int)$prod['product_id'], $pdo);
        $hasDiscount = !empty($prod['original_price']) && $prod['original_price'] > $prod['price'];
        $discountPct = $hasDiscount ? round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100) : 0;
      ?>
        <div class="product-card">
          <div class="card-floating-actions">
            <button type="button" class="action-icon-btn wishlist-toggle-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-product-id="<?= (int)$prod['product_id'] ?>" title="Wishlist">
              <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
            <button type="button" class="action-icon-btn quick-view-btn" data-product-id="<?= (int)$prod['product_id'] ?>" title="Quick View">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>

          <div class="card-top-badges">
            <?php if (!empty($prod['badge'])): ?>
              <span class="badge-tag" style="background-color: #059669; color: #fff; border: none;"><?= e($prod['badge']) ?></span>
            <?php endif; ?>
            <?php if ($hasDiscount): ?>
              <span class="badge-discount">-<?= $discountPct ?>%</span>
            <?php endif; ?>
          </div>

          <div class="product-card-top">
            <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
              <img src="<?= product_image_url($prod['image']) ?>" alt="<?= e($prod['product_name']) ?>" loading="lazy">
            </a>
          </div>

          <div class="product-card-body">
            <span class="product-category-sub"><?= e($prod['main_category'] ?? $prod['category_name']) ?> &bull; <?= e($prod['subcategory'] ?? '') ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
            <h4 class="product-title">
              <a href="<?= url('product-details.php?id=' . $prod['product_id']) ?>">
                <?= e($prod['product_name']) ?>
              </a>
            </h4>

            <div class="rating-stars">
              <?= render_star_rating((float)$prod['rating'], (int)$prod['review_count']) ?>
            </div>

            <div class="price-stack">
              <span class="price-current"><?= format_price($prod['price']) ?></span>
              <?php if ($hasDiscount): ?>
                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="product-card-footer">
              <form action="<?= url('cart.php') ?>" method="POST" style="width: 100%;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-outline btn-sm btn-block" <?= $prod['stock'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
