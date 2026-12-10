<?php
/**
 * Product Catalog Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

// Parameters
$genderFilter   = isset($_GET['gender']) && trim($_GET['gender']) !== '' ? trim($_GET['gender']) : null;
$mainCatFilter  = isset($_GET['cat']) && trim($_GET['cat']) !== '' ? trim($_GET['cat']) : (isset($_GET['main_cat']) && trim($_GET['main_cat']) !== '' ? trim($_GET['main_cat']) : null);
$subCatFilter   = isset($_GET['sub']) && trim($_GET['sub']) !== '' ? trim($_GET['sub']) : (isset($_GET['subcategory']) && trim($_GET['subcategory']) !== '' ? trim($_GET['subcategory']) : null);
$brandFilter    = isset($_GET['brand']) && trim($_GET['brand']) !== '' ? trim($_GET['brand']) : null;
$categoryFilter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
$searchQuery    = isset($_GET['q']) ? trim($_GET['q']) : '';
$sortOption     = $_GET['sort'] ?? 'newest';
$minPrice       = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice       = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$inStockOnly    = !empty($_GET['in_stock']);
$featuredOnly   = !empty($_GET['featured']);
$viewMode       = ($_GET['view'] ?? 'grid') === 'list' ? 'list' : 'grid';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Resolve categoryFilter into gender, main_category, subcategory if provided
if ($categoryFilter !== null && $categoryFilter > 0) {
    try {
        $catRow = $pdo->prepare("SELECT c.*, p.category_name as parent_name FROM categories c LEFT JOIN categories p ON c.parent_id = p.category_id WHERE c.category_id = ?");
        $catRow->execute([$categoryFilter]);
        $catInfo = $catRow->fetch();
        
        if ($catInfo) {
            if ($catInfo['parent_id'] === null) {
                // Root category (Women, Men, Girls, Boys)
                $genderFilter = $catInfo['category_name'];
            } else {
                // Check grandparent
                $gpStmt = $pdo->prepare("SELECT category_name FROM categories WHERE category_id = (SELECT parent_id FROM categories WHERE category_id = ?)");
                $gpStmt->execute([$catInfo['parent_id']]);
                $grandParent = $gpStmt->fetchColumn();
                
                if ($grandParent) {
                    // Leaf subcategory (Level 3)
                    $genderFilter = $grandParent;
                    $mainCatFilter = $catInfo['parent_name'];
                    $subCatFilter = $catInfo['category_name'];
                } else {
                    // Main category (Level 2)
                    $genderFilter = $catInfo['parent_name'];
                    $mainCatFilter = $catInfo['category_name'];
                }
            }
        }
    } catch (Throwable $eFilt) {
        // Fallback
    }
}

// Base query construction
$whereClauses = ['1=1'];
$params = [];

if (!empty($genderFilter)) {
    $whereClauses[] = 'p.gender = :gender_filt';
    $params[':gender_filt'] = $genderFilter;
}

if (!empty($mainCatFilter)) {
    $whereClauses[] = 'p.main_category = :main_cat_filt';
    $params[':main_cat_filt'] = $mainCatFilter;
}

if (!empty($subCatFilter)) {
    $whereClauses[] = 'p.subcategory = :sub_cat_filt';
    $params[':sub_cat_filt'] = $subCatFilter;
}

if (!empty($brandFilter)) {
    $whereClauses[] = 'p.brand = :brand_filt';
    $params[':brand_filt'] = $brandFilter;
}

if (!empty($searchQuery)) {
    $cleanQuery = trim($searchQuery);

    // Common stopwords
    $stopWords = [
        'for', 'in', 'of', 'and', 'the', 'a', 'an', 'to', 'with', 'on', 'at', 'by', 'from', 'is', 'it', 'or', 'all',
        'ka', 'ki', 'ke', 'ko', 'me', 'mai', 'se', 'hai', 'kare', 'wala', 'wali', 'wale', 'aur', 'pe'
    ];

    $rawTokens = preg_split('/[\s,\+\-_]+/', strtolower($cleanQuery));
    $tokens = [];
    foreach ($rawTokens as $tok) {
        $tok = trim($tok);
        if ($tok !== '' && (!in_array($tok, $stopWords, true) || count($rawTokens) <= 1)) {
            $tokens[] = $tok;
        }
    }
    if (empty($tokens)) {
        $tokens = array_filter(array_map('trim', $rawTokens));
    }

    $tokenConditions = [];
    $tokenIndex = 0;

    foreach ($tokens as $token) {
        $tokenIndex++;
        $p1 = ":stok_{$tokenIndex}_name";
        $p2 = ":stok_{$tokenIndex}_desc";
        $p3 = ":stok_{$tokenIndex}_short";
        $p4 = ":stok_{$tokenIndex}_badge";
        $p5 = ":stok_{$tokenIndex}_cat";
        $p6 = ":stok_{$tokenIndex}_slug";
        $p7 = ":stok_{$tokenIndex}_gender";
        $p8 = ":stok_{$tokenIndex}_main";
        $p9 = ":stok_{$tokenIndex}_sub";
        $p10 = ":stok_{$tokenIndex}_brand";

        $term = '%' . $token . '%';
        $params[$p1] = $term;
        $params[$p2] = $term;
        $params[$p3] = $term;
        $params[$p4] = $term;
        $params[$p5] = $term;
        $params[$p6] = $term;
        $params[$p7] = $term;
        $params[$p8] = $term;
        $params[$p9] = $term;
        $params[$p10] = $term;

        $subConds = [
            "p.product_name LIKE {$p1}",
            "p.description LIKE {$p2}",
            "p.short_description LIKE {$p3}",
            "p.badge LIKE {$p4}",
            "c.category_name LIKE {$p5}",
            "p.slug LIKE {$p6}",
            "p.gender LIKE {$p7}",
            "p.main_category LIKE {$p8}",
            "p.subcategory LIKE {$p9}",
            "p.brand LIKE {$p10}"
        ];

        // High precision gender token mapping
        if (in_array($token, ['women', 'womens', "women's", 'woman', 'ladies', 'female'], true)) {
            $subConds[] = "p.gender = 'Women'";
        } elseif (in_array($token, ['men', 'mens', "men's", 'man', 'gents', 'male'], true)) {
            $subConds[] = "p.gender = 'Men'";
        } elseif (in_array($token, ['girl', 'girls', "girls'"], true)) {
            $subConds[] = "p.gender = 'Girls'";
        } elseif (in_array($token, ['boy', 'boys', "boys'"], true)) {
            $subConds[] = "p.gender = 'Boys'";
        }

        $tokenConditions[] = '(' . implode(' OR ', $subConds) . ')';
    }

    if (!empty($tokenConditions)) {
        $whereClauses[] = '(' . implode(' AND ', $tokenConditions) . ')';
    }
}

if ($minPrice !== null && $minPrice > 0) {
    $whereClauses[] = 'p.price >= :min_price';
    $params[':min_price'] = $minPrice;
}

if ($maxPrice !== null && $maxPrice > 0) {
    $whereClauses[] = 'p.price <= :max_price';
    $params[':max_price'] = $maxPrice;
}

if ($inStockOnly) {
    $whereClauses[] = 'p.stock > 0';
}

if ($featuredOnly) {
    $whereClauses[] = 'p.is_featured = 1';
}

$whereSql = implode(' AND ', $whereClauses);

// Sorting
$orderBy = match ($sortOption) {
    'price_asc'   => 'p.price ASC',
    'price_desc'  => 'p.price DESC',
    'name_asc'    => 'p.product_name ASC',
    'rating_desc' => 'p.rating DESC',
    'best_seller' => 'p.sold_count DESC',
    default       => 'p.created_at DESC',
};

// Count total matching items
$totalProducts = 0;
$products = [];
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalProducts = (int)$countStmt->fetchColumn();

    // Fallback: If AND search returned 0 items, try relaxed OR search of terms
    if ($totalProducts === 0 && !empty($tokenConditions) && count($tokenConditions) > 1) {
        $orWhereClauses = array_filter($whereClauses, fn($clause) => !str_starts_with($clause, '(' . implode(' AND ', $tokenConditions)));
        $orWhereClauses[] = '(' . implode(' OR ', $tokenConditions) . ')';
        $relaxedWhereSql = implode(' AND ', $orWhereClauses);

        $relaxedCountStmt = $pdo->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE {$relaxedWhereSql}");
        $relaxedCountStmt->execute($params);
        $relaxedCount = (int)$relaxedCountStmt->fetchColumn();

        if ($relaxedCount > 0) {
            $totalProducts = $relaxedCount;
            $whereSql = $relaxedWhereSql;
        }
    }

    $totalPages = max(1, (int)ceil($totalProducts / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Fetch products
    $sql = "
        SELECT p.*, c.category_name, c.slug as category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE {$whereSql}
        ORDER BY {$orderBy}
        LIMIT {$perPage} OFFSET {$offset}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Catalog query error: " . $e->getMessage());
    $products = [];
    $totalProducts = 0;
    $totalPages = 1;
}

// Fetch catalog sections, root categories & brands for sidebar
$catalogSections = get_catalog_sections($pdo);
$rootCategories = get_root_categories($pdo);
$sidebarBrands = get_catalog_brands_with_counts($pdo, $genderFilter, $mainCatFilter);

// Fetch sidebar featured deals / trending products to fill sidebar space
$sidebarFeaturedProducts = [];
try {
    $sfStmt = $pdo->query("
        SELECT p.*, c.category_name, c.slug as category_slug
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.is_featured = 1 OR p.is_best_seller = 1 OR p.is_trending = 1 OR p.rating >= 4.7
        ORDER BY p.rating DESC, p.sold_count DESC 
        LIMIT 4
    ");
    $sidebarFeaturedProducts = $sfStmt->fetchAll();
    if (empty($sidebarFeaturedProducts)) {
        $sfStmt = $pdo->query("
            SELECT p.*, c.category_name, c.slug as category_slug
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            ORDER BY p.rating DESC, p.created_at DESC 
            LIMIT 4
        ");
        $sidebarFeaturedProducts = $sfStmt->fetchAll();
    }
} catch (PDOException $e) {
    $sidebarFeaturedProducts = [];
}

// Active category / brand / breadcrumb title calculation
if ($subCatFilter) {
    $pageHeading = "{$genderFilter} › {$mainCatFilter} › {$subCatFilter}";
    $pageTitle = "{$subCatFilter} — {$genderFilter}'s {$mainCatFilter} — Wishlist Store";
} elseif ($mainCatFilter) {
    $pageHeading = "{$genderFilter} › {$mainCatFilter}";
    $pageTitle = "{$mainCatFilter} — {$genderFilter}'s Collection — Wishlist Store";
} elseif ($genderFilter) {
    $pageHeading = "{$genderFilter}'s Collection";
    $pageTitle = "{$genderFilter}'s Fashion & Clothing — Wishlist Store";
} elseif ($brandFilter) {
    $pageHeading = "{$brandFilter} Collection";
    $pageTitle = "{$brandFilter} Fashion & Clothing — Wishlist Store";
} elseif (!empty($searchQuery)) {
    $pageHeading = "Results for \"" . $searchQuery . "\"";
    $pageTitle = "Search: \"" . $searchQuery . "\" — Wishlist Store";
} else {
    $pageHeading = "All Products";
    $pageTitle = "Shop All Products — Wishlist Store";
}

if ($brandFilter && ($subCatFilter || $mainCatFilter || $genderFilter)) {
    $pageHeading .= " ({$brandFilter})";
    $pageTitle = "{$brandFilter} — " . $pageTitle;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div class="container">
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <a href="<?= url('products.php') ?>">Shop</a>
      <?php if ($genderFilter): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <?php if ($mainCatFilter || $subCatFilter): ?>
          <a href="<?= url('products.php?gender=' . urlencode($genderFilter)) ?>"><?= e($genderFilter) ?></a>
        <?php else: ?>
          <span class="current"><?= e($genderFilter) ?></span>
        <?php endif; ?>
      <?php endif; ?>
      <?php if ($mainCatFilter): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <?php if ($subCatFilter): ?>
          <a href="<?= url('products.php?gender=' . urlencode((string)$genderFilter) . '&cat=' . urlencode($mainCatFilter)) ?>"><?= e($mainCatFilter) ?></a>
        <?php else: ?>
          <span class="current"><?= e($mainCatFilter) ?></span>
        <?php endif; ?>
      <?php endif; ?>
      <?php if ($subCatFilter): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <span class="current"><?= e($subCatFilter) ?></span>
      <?php elseif (!empty($searchQuery)): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <span class="current">Search: "<?= e($searchQuery) ?>"</span>
      <?php endif; ?>
      <?php if ($brandFilter): ?>
        <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
        <span class="current">Brand: <?= e($brandFilter) ?></span>
      <?php endif; ?>
    </div>
    <h1 class="page-title">
      <?= e($pageHeading) ?>
    </h1>
    <p class="page-subtitle">Showing <?= count($products) ?> of <?= $totalProducts ?> available items in stock</p>
  </div>
</div>

<div class="container" style="padding-bottom: 4rem;">
  <?= render_flash() ?>

  <!-- Mobile Filter & Sorting Bar (Visible on mobile/tablet screens <= 992px) -->
  <div class="mobile-catalog-filter-bar">
    <button type="button" class="btn-mobile-filter" id="btn-mobile-filter" onclick="toggleCatalogSidebar();" aria-label="Toggle Catalog Filters">
      <i class="fa-solid fa-sliders"></i>
      <span>Filters &amp; Categories</span>
      <?php if (!empty($genderFilter) || !empty($mainCatFilter) || !empty($subCatFilter) || !empty($brandFilter) || !empty($inStockOnly) || !empty($minPrice) || !empty($maxPrice)): ?>
        <span class="filter-active-indicator">Applied</span>
      <?php endif; ?>
    </button>
    <div class="mobile-catalog-results-badge">
      <strong><?= count($products) ?></strong> / <?= $totalProducts ?> items
    </div>
  </div>

  <div class="catalog-layout-grid">
    <!-- FILTER SIDEBAR -->
    <aside class="catalog-sidebar" id="catalog-sidebar">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;"><i class="fa-solid fa-sliders"></i> Filters</h3>
        <div style="display: flex; align-items: center; gap: 12px;">
          <a href="<?= url('products.php') ?>" style="font-size: 0.8rem; color: var(--primary); font-weight: 600;">Clear All</a>
          <button type="button" class="sidebar-mobile-close-btn" onclick="toggleCatalogSidebar();" aria-label="Close filters">&times;</button>
        </div>
      </div>

      <!-- Departments / Genders Filter -->
      <div class="filter-block">
        <div class="filter-block-header-row" style="margin-bottom: 0.6rem; cursor: pointer;" onclick="toggleDepartmentsList()">
          <h4 class="filter-block-title" style="margin-bottom: 0;">Departments</h4>
          <button type="button" class="sidebar-cat-toggle-btn" id="dept-toggle-btn" onclick="toggleDepartmentsList(); event.stopPropagation();" aria-label="Slide to toggle departments">
            <i class="fa-solid fa-chevron-down"></i>
          </button>
        </div>
        <ul class="filter-category-list" id="sidebar-dept-list">
          <li>
            <a href="<?= url('products.php' . (!empty($searchQuery) ? '?q=' . urlencode($searchQuery) : '')) ?>" class="filter-category-link <?= empty($genderFilter) && empty($mainCatFilter) && empty($subCatFilter) ? 'active' : '' ?>">
              <span>All Departments</span>
              <span class="dept-count-badge"><?= array_sum(array_column($rootCategories, 'product_count')) ?></span>
            </a>
          </li>
          <?php foreach ($catalogSections as $sec): 
            $secName = $sec['category_name'];
            $isSecActive = ($genderFilter !== null && strcasecmp($genderFilter, $secName) === 0);
          ?>
            <li>
              <a href="<?= url('products.php?gender=' . urlencode($secName) . (!empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '')) ?>" class="filter-category-link <?= $isSecActive ? 'active' : '' ?>">
                <span><i class="<?= e($sec['icon']) ?>" style="font-size: 0.8rem; margin-right: 0.35rem; color: var(--secondary-purple);"></i> <?= e($secName) ?></span>
                <span class="dept-count-badge"><?= (int)$sec['total_products'] ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Categories & Subcategories Block (Collapsible Slide Accordion) -->
      <?php 
        $displayedSections = $genderFilter 
          ? array_filter($catalogSections, fn($s) => strcasecmp($s['category_name'], $genderFilter) === 0)
          : $catalogSections;
        $catGroupIndex = 0;
      ?>
      <div class="filter-block">
        <div class="filter-block-header-row">
          <h4 class="filter-block-title" style="margin-bottom: 0;">
            <?= $genderFilter ? e($genderFilter) . " Categories" : "Categories &amp; Subcategories" ?>
          </h4>
          <button type="button" class="sidebar-toggle-all-btn" id="sidebar-toggle-all" onclick="toggleAllSidebarCategories()" title="Slide to expand or collapse all categories">
            <i class="fa-solid fa-angles-down"></i>
            <span>Expand All</span>
          </button>
        </div>

        <div class="sidebar-category-accordion">
          <?php foreach ($displayedSections as $sec): ?>
            <?php if (!$genderFilter): ?>
              <div class="sidebar-gender-divider" style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: var(--secondary-purple); padding: 0.5rem 0.35rem 0.25rem; border-top: 2px solid #F1EBFB; margin-top: 0.5rem; display: flex; justify-content: space-between; align-items: center;">
                <span><i class="<?= e($sec['icon']) ?>"></i> <?= e($sec['category_name']) ?></span>
                <span style="font-size: 0.72rem; color: #8A94A6;"><?= (int)$sec['total_products'] ?> items</span>
              </div>
            <?php endif; ?>

            <?php foreach ($sec['main_categories'] as $mCat): 
              $catGroupIndex++;
              $isMActive = ($mainCatFilter !== null && strcasecmp($mainCatFilter, $mCat['category_name']) === 0 && ($genderFilter === null || strcasecmp($genderFilter, $sec['category_name']) === 0));
              $hasActiveChild = false;
              if ($isMActive && $subCatFilter !== null) {
                  $hasActiveChild = true;
              }
              // Active category is open by default; others remain collapsed
              $isOpen = ($isMActive || $hasActiveChild);
            ?>
              <div class="sidebar-cat-group">
                <div class="sidebar-cat-header <?= $isOpen ? 'open' : '' ?> <?= $isMActive ? 'active' : '' ?>" id="cat-hdr-<?= $catGroupIndex ?>" onclick="toggleSidebarCat(<?= $catGroupIndex ?>)">
                  <a href="<?= url('products.php?gender=' . urlencode($sec['category_name']) . '&cat=' . urlencode($mCat['category_name']) . (!empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '')) ?>" class="sidebar-cat-header-left" onclick="event.stopPropagation();" title="Filter by <?= e($mCat['category_name']) ?>">
                    <i class="<?= e($mCat['icon']) ?>"></i>
                    <span><?= e($mCat['category_name']) ?></span>
                  </a>
                  <div class="sidebar-cat-header-right">
                    <span class="sidebar-cat-count"><?= (int)$mCat['total_products'] ?></span>
                    <button type="button" class="sidebar-cat-toggle-btn" onclick="toggleSidebarCat(<?= $catGroupIndex ?>); event.stopPropagation();" aria-label="Slide to toggle subcategories">
                      <i class="fa-solid fa-chevron-down"></i>
                    </button>
                  </div>
                </div>

                <ul class="sidebar-subcat-list <?= $isOpen ? 'open' : '' ?>" id="cat-list-<?= $catGroupIndex ?>">
                  <?php foreach ($mCat['subcategories'] as $sCat): 
                    $isSActive = ($subCatFilter !== null && strcasecmp($subCatFilter, $sCat['category_name']) === 0 && $isMActive);
                  ?>
                    <li>
                      <a href="<?= url('products.php?gender=' . urlencode($sec['category_name']) . '&cat=' . urlencode($mCat['category_name']) . '&sub=' . urlencode($sCat['category_name']) . (!empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '')) ?>" class="sidebar-subcat-link <?= $isSActive ? 'active' : '' ?>">
                        <span><?= e($sCat['category_name']) ?></span>
                        <span class="sidebar-subcat-count"><?= (int)$sCat['product_count'] ?></span>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Top Brands Filter Block -->
      <?php if (!empty($sidebarBrands)): ?>
        <div class="filter-block">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
            <h4 class="filter-block-title" style="margin-bottom: 0;">Top Brands</h4>
            <?php if ($brandFilter):
              $clearBrandParams = $_GET;
              unset($clearBrandParams['brand'], $clearBrandParams['page']);
            ?>
              <a href="<?= url('products.php' . (!empty($clearBrandParams) ? '?' . http_build_query($clearBrandParams) : '')) ?>" style="font-size: 0.74rem; color: var(--primary); font-weight: 600;">Clear</a>
            <?php endif; ?>
          </div>
          <div class="sidebar-brands-list">
            <?php foreach ($sidebarBrands as $sb):
              $bName = $sb['brand_name'];
              $bCount = (int)$sb['product_count'];
              $isBrandActive = ($brandFilter !== null && strcasecmp($brandFilter, $bName) === 0);
              $bParams = $_GET;
              unset($bParams['page']);
              if ($isBrandActive) {
                  unset($bParams['brand']);
              } else {
                  $bParams['brand'] = $bName;
              }
            ?>
              <a href="<?= url('products.php' . (!empty($bParams) ? '?' . http_build_query($bParams) : '')) ?>" class="sidebar-brand-chip <?= $isBrandActive ? 'active' : '' ?>">
                <span><?= e($bName) ?></span>
                <span class="brand-chip-count">(<?= $bCount ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Price Range & Availability Filter Form -->
      <form action="<?= url('products.php') ?>" method="GET">
        <?php if ($genderFilter): ?>
          <input type="hidden" name="gender" value="<?= e($genderFilter) ?>">
        <?php endif; ?>
        <?php if ($mainCatFilter): ?>
          <input type="hidden" name="cat" value="<?= e($mainCatFilter) ?>">
        <?php endif; ?>
        <?php if ($subCatFilter): ?>
          <input type="hidden" name="sub" value="<?= e($subCatFilter) ?>">
        <?php endif; ?>
        <?php if ($brandFilter): ?>
          <input type="hidden" name="brand" value="<?= e($brandFilter) ?>">
        <?php endif; ?>
        <?php if ($categoryFilter): ?>
          <input type="hidden" name="category" value="<?= $categoryFilter ?>">
        <?php endif; ?>
        <?php if (!empty($searchQuery)): ?>
          <input type="hidden" name="q" value="<?= e($searchQuery) ?>">
        <?php endif; ?>
        <?php if (!empty($sortOption)): ?>
          <input type="hidden" name="sort" value="<?= e($sortOption) ?>">
        <?php endif; ?>

        <div class="filter-block">
          <h4 class="filter-block-title">Price Range (₹)</h4>
          <div class="price-inputs-row">
            <div class="price-input-wrap">
              <input type="number" name="min_price" placeholder="1000" value="<?= $minPrice !== null ? e((string)$minPrice) : '' ?>" min="0" step="1">
            </div>
            <span style="color: var(--text-muted);">&ndash;</span>
            <div class="price-input-wrap">
              <input type="number" name="max_price" placeholder="5999" value="<?= $maxPrice !== null ? e((string)$maxPrice) : '' ?>" min="0" step="1">
            </div>
          </div>
          <?php
          $pricePresets = [
              ['label' => '₹1,000 - ₹1,999', 'min' => 1000, 'max' => 1999],
              ['label' => '₹2,000 - ₹3,499', 'min' => 2000, 'max' => 3499],
              ['label' => '₹3,500 - ₹4,999', 'min' => 3500, 'max' => 4999],
              ['label' => '₹5,000 - ₹5,999', 'min' => 5000, 'max' => 5999],
          ];
          ?>
          <div class="sidebar-brands-list" style="margin-top: 0.65rem;">
            <?php foreach ($pricePresets as $preset):
              $isPresetActive = ($minPrice !== null && $maxPrice !== null && (int)$minPrice === $preset['min'] && (int)$maxPrice === $preset['max']);
              $pParams = $_GET;
              unset($pParams['page']);
              if ($isPresetActive) {
                  unset($pParams['min_price'], $pParams['max_price']);
              } else {
                  $pParams['min_price'] = $preset['min'];
                  $pParams['max_price'] = $preset['max'];
              }
            ?>
              <a href="<?= url('products.php' . (!empty($pParams) ? '?' . http_build_query($pParams) : '')) ?>" class="sidebar-brand-chip <?= $isPresetActive ? 'active' : '' ?>">
                <span><?= e($preset['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-block">
          <h4 class="filter-block-title">Availability</h4>
          <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
            <input type="checkbox" name="in_stock" value="1" <?= $inStockOnly ? 'checked' : '' ?>>
            <span>In Stock Only</span>
          </label>
          <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer; margin-top: 0.5rem;">
            <input type="checkbox" name="featured" value="1" <?= $featuredOnly ? 'checked' : '' ?>>
            <span>Featured Deals</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-sm" style="margin-top: 1rem;">
          <i class="fa-solid fa-filter"></i> Apply Filters
        </button>
      </form>

      <!-- SIDEBAR FEATURED & TRENDING PRODUCTS (Fills the blank space) -->
      <?php if (!empty($sidebarFeaturedProducts)): ?>
        <div class="sidebar-products-block">
          <div class="sidebar-products-header">
            <h4><i class="fa-solid fa-fire" style="color: var(--primary);"></i> Featured Deals</h4>
            <span class="sidebar-badge-hot">HOT</span>
          </div>

          <div class="sidebar-products-list">
            <?php foreach ($sidebarFeaturedProducts as $sProd): ?>
              <?php 
                $sHasDiscount = !empty($sProd['original_price']) && $sProd['original_price'] > $sProd['price'];
                $sDiscountPct = $sHasDiscount ? round((($sProd['original_price'] - $sProd['price']) / $sProd['original_price']) * 100) : 0;
              ?>
              <div class="sidebar-prod-item">
                <a href="<?= url('product-details.php?id=' . $sProd['product_id']) ?>" class="sidebar-prod-thumb" title="<?= e($sProd['product_name']) ?>">
                  <img src="<?= product_image_url($sProd['image']) ?>" alt="<?= e($sProd['product_name']) ?>" loading="lazy">
                  <?php if ($sHasDiscount): ?>
                    <span class="sidebar-prod-badge">-<?= $sDiscountPct ?>%</span>
                  <?php endif; ?>
                </a>
                <div class="sidebar-prod-details">
                  <span class="sidebar-prod-cat"><?= e($sProd['category_name'] ?? 'Deals') ?></span>
                  <h5 class="sidebar-prod-name">
                    <a href="<?= url('product-details.php?id=' . $sProd['product_id']) ?>" title="<?= e($sProd['product_name']) ?>">
                      <?= e($sProd['product_name']) ?>
                    </a>
                  </h5>
                  <div class="sidebar-prod-stars">
                    <i class="fa-solid fa-star" style="color: var(--star-gold); font-size: 0.7rem;"></i>
                    <span class="rating-num"><?= number_format((float)$sProd['rating'], 1) ?></span>
                    <span class="review-num">(<?= (int)$sProd['review_count'] ?>)</span>
                  </div>
                  <div class="sidebar-prod-price">
                    <span class="price-current"><?= format_price($sProd['price']) ?></span>
                    <?php if ($sHasDiscount): ?>
                      <span class="price-original"><?= format_price($sProd['original_price']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Sidebar Promo / Trust Card -->
        <div class="sidebar-trust-card">
          <div class="sidebar-trust-icon"><i class="fa-solid fa-truck-fast"></i></div>
          <div class="sidebar-trust-text">
            <strong>Free Express Delivery</strong>
            <p>On all qualifying orders over ₹999</p>
          </div>
        </div>
      <?php endif; ?>
    </aside>

    <!-- CATALOG PRODUCTS GRID -->
    <main>
      <!-- Catalog Toolbar -->
      <div class="catalog-toolbar">
        <div class="catalog-results-count">
          Showing <strong><?= count($products) ?></strong> of <strong><?= $totalProducts ?></strong> items
        </div>

        <div class="catalog-sort-group">
          <label for="catalog-sort" style="font-size: 0.875rem; font-weight: 600; color: var(--navy-dark);">Sort By:</label>
          <form id="sort-form" method="GET" action="<?= url('products.php') ?>" style="display: inline-block;">
            <?php if ($genderFilter): ?><input type="hidden" name="gender" value="<?= e($genderFilter) ?>"><?php endif; ?>
            <?php if ($mainCatFilter): ?><input type="hidden" name="cat" value="<?= e($mainCatFilter) ?>"><?php endif; ?>
            <?php if ($subCatFilter): ?><input type="hidden" name="sub" value="<?= e($subCatFilter) ?>"><?php endif; ?>
            <?php if ($brandFilter): ?><input type="hidden" name="brand" value="<?= e($brandFilter) ?>"><?php endif; ?>
            <?php if ($categoryFilter): ?><input type="hidden" name="category" value="<?= $categoryFilter ?>"><?php endif; ?>
            <?php if ($searchQuery): ?><input type="hidden" name="q" value="<?= e($searchQuery) ?>"><?php endif; ?>
            <?php if ($minPrice): ?><input type="hidden" name="min_price" value="<?= e((string)$minPrice) ?>"><?php endif; ?>
            <?php if ($maxPrice): ?><input type="hidden" name="max_price" value="<?= e((string)$maxPrice) ?>"><?php endif; ?>
            <?php if ($inStockOnly): ?><input type="hidden" name="in_stock" value="1"><?php endif; ?>

            <select id="catalog-sort" name="sort" onchange="this.form.submit();">
              <option value="newest" <?= $sortOption === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
              <option value="price_asc" <?= $sortOption === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sortOption === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
              <option value="name_asc" <?= $sortOption === 'name_asc' ? 'selected' : '' ?>>Product Name: A to Z</option>
              <option value="rating_desc" <?= $sortOption === 'rating_desc' ? 'selected' : '' ?>>Highest Rated</option>
              <option value="best_seller" <?= $sortOption === 'best_seller' ? 'selected' : '' ?>>Best Selling</option>
            </select>
          </form>
        </div>
      </div>

      <?php if (empty($products)): ?>
        <div class="empty-state-card" style="margin-top: 2rem;">
          <div class="empty-icon-circle">
            <i class="fa-solid fa-box-open"></i>
          </div>
          <h2>No Matching Products Found</h2>
          <p>We couldn't find any products matching your active filters. Try broadening your search or resetting the filters.</p>
          <div style="margin-top: 1.5rem;">
            <a href="<?= url('products.php') ?>" class="btn btn-primary">
              <i class="fa-solid fa-rotate-left"></i> Reset All Filters
            </a>
          </div>
        </div>
      <?php else: ?>

        <div class="products-grid-4 catalog-products-grid">
          <?php foreach ($products as $prod): ?>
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
                >
                  <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
                <button 
                  type="button" 
                  class="action-icon-btn quick-view-btn" 
                  data-product-id="<?= (int)$prod['product_id'] ?>" 
                  title="Quick View"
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
                <span class="product-category-sub"><?= e(!empty($prod['subcategory']) ? $prod['subcategory'] : ($prod['category_name'] ?? 'Catalog')) ?><?php if (!empty($prod['brand'])): ?> &bull; <span class="product-card-brand"><?= e($prod['brand']) ?></span><?php endif; ?></span>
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

                <?php if ($prod['stock'] <= 5 && $prod['stock'] > 0): ?>
                  <div class="low-stock-tag"><i class="fa-solid fa-triangle-exclamation"></i> Only <?= $prod['stock'] ?> left!</div>
                <?php else: ?>
                  <div class="shipping-tag"><i class="fa-solid fa-truck"></i> Free Shipping</div>
                <?php endif; ?>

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

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
          <div style="margin-top: 3rem; display: flex; justify-content: center; gap: 0.5rem;">
            <?php 
              // Preserve other query parameters
              $queryParams = $_GET;
            ?>
            <?php if ($page > 1): ?>
              <?php $queryParams['page'] = $page - 1; ?>
              <a href="<?= url('products.php?' . http_build_query($queryParams)) ?>" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-angle-left"></i> Previous
              </a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <?php $queryParams['page'] = $p; ?>
              <a href="<?= url('products.php?' . http_build_query($queryParams)) ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>">
                <?= $p ?>
              </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <?php $queryParams['page'] = $page + 1; ?>
              <a href="<?= url('products.php?' . http_build_query($queryParams)) ?>" class="btn btn-outline btn-sm">
                Next <i class="fa-solid fa-angle-right"></i>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      <?php endif; ?>
    </main>
  </div>
</div>

<script>
  // Ensure accordion slide toggle functions are available immediately
  function toggleSidebarCat(groupId) {
    var header = document.getElementById('cat-hdr-' + groupId);
    var list = document.getElementById('cat-list-' + groupId);
    if (!header || !list) return;

    var isOpen = header.classList.contains('open');
    if (isOpen) {
      header.classList.remove('open');
      list.classList.remove('open');
    } else {
      header.classList.add('open');
      list.classList.add('open');
    }
    updateToggleAllBtn();
  }

  function toggleAllSidebarCategories() {
    var headers = document.querySelectorAll('.sidebar-cat-header');
    var lists = document.querySelectorAll('.sidebar-subcat-list');
    var btn = document.getElementById('sidebar-toggle-all');
    if (!headers.length) return;

    var anyClosed = Array.from(headers).some(function (h) {
      return !h.classList.contains('open');
    });

    headers.forEach(function (h) {
      if (anyClosed) {
        h.classList.add('open');
      } else {
        h.classList.remove('open');
      }
    });

    lists.forEach(function (l) {
      if (anyClosed) {
        l.classList.add('open');
      } else {
        l.classList.remove('open');
      }
    });

    if (btn) {
      btn.innerHTML = anyClosed
        ? '<i class="fa-solid fa-angles-up"></i> <span>Collapse All</span>'
        : '<i class="fa-solid fa-angles-down"></i> <span>Expand All</span>';
    }
  }

  function updateToggleAllBtn() {
    var headers = document.querySelectorAll('.sidebar-cat-header');
    var btn = document.getElementById('sidebar-toggle-all');
    if (!headers.length || !btn) return;
    var allOpen = Array.from(headers).every(function (h) {
      return h.classList.contains('open');
    });
    btn.innerHTML = allOpen
      ? '<i class="fa-solid fa-angles-up"></i> <span>Collapse All</span>'
      : '<i class="fa-solid fa-angles-down"></i> <span>Expand All</span>';
  }

  function toggleCatalogSidebar() {
    var sb = document.getElementById('catalog-sidebar');
    if (!sb) return;
    sb.classList.toggle('show-mobile');
    if (sb.classList.contains('show-mobile')) {
      sb.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  function toggleDepartmentsList() {
    var list = document.getElementById('sidebar-dept-list');
    var btn = document.getElementById('dept-toggle-btn');
    if (!list) return;
    list.classList.toggle('collapsed');
    if (btn) {
      btn.classList.toggle('open');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    updateToggleAllBtn();
  });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
