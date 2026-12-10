<?php
/**
 * Administrator Catalog Products Management
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'products';
$pageTitle = 'Products Catalog';

require_once __DIR__ . '/includes/header.php';

// Handle Product Deletion via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    verify_csrf_post();
    $deleteId = (int)($_POST['product_id'] ?? 0);

    if ($deleteId > 0) {
        try {
            // Check if product exists
            $pStmt = $pdo->prepare("SELECT product_name FROM products WHERE product_id = :id");
            $pStmt->execute([':id' => $deleteId]);
            $delProduct = $pStmt->fetch();

            if ($delProduct) {
                // Remove product associations (cart items, wishlist items)
                $pdo->prepare("DELETE FROM cart_items WHERE product_id = :id")->execute([':id' => $deleteId]);
                $pdo->prepare("DELETE FROM wishlist_items WHERE product_id = :id")->execute([':id' => $deleteId]);
                
                // Delete product record
                $delStmt = $pdo->prepare("DELETE FROM products WHERE product_id = :id");
                $delStmt->execute([':id' => $deleteId]);

                set_flash('success', "Product \"{$delProduct['product_name']}\" deleted successfully.");
            } else {
                set_flash('error', 'Product not found.');
            }
        } catch (PDOException $e) {
            error_log("Delete product error: " . $e->getMessage());
            set_flash('error', 'Could not delete product due to associated historical order records.');
        }
    }
    redirect('admin/products.php');
}

// Filters & Search Parameters
$search = trim($_GET['q'] ?? '');
$genderFilter = trim($_GET['gender'] ?? '');
$brandFilter = trim($_GET['brand'] ?? '');
$stockFilter = trim($_GET['stock'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Build query
$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.product_name LIKE :q OR p.brand LIKE :q OR p.description LIKE :q OR p.subcategory LIKE :q OR p.product_id = :qid)";
    $params[':q'] = "%$search%";
    $params[':qid'] = is_numeric($search) ? (int)$search : 0;
}

if ($genderFilter !== '') {
    $where[] = "p.gender = :gender";
    $params[':gender'] = $genderFilter;
}

if ($brandFilter !== '') {
    $where[] = "p.brand = :brand";
    $params[':brand'] = $brandFilter;
}

if ($stockFilter === 'in_stock') {
    $where[] = "p.stock > 5";
} elseif ($stockFilter === 'low_stock') {
    $where[] = "p.stock > 0 AND p.stock <= 5";
} elseif ($stockFilter === 'out_of_stock') {
    $where[] = "p.stock = 0";
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Sorting
$orderSql = 'ORDER BY p.product_id DESC';
switch ($sort) {
    case 'oldest':
        $orderSql = 'ORDER BY p.product_id ASC';
        break;
    case 'price_low':
        $orderSql = 'ORDER BY p.price ASC';
        break;
    case 'price_high':
        $orderSql = 'ORDER BY p.price DESC';
        break;
    case 'stock_low':
        $orderSql = 'ORDER BY p.stock ASC';
        break;
    case 'stock_high':
        $orderSql = 'ORDER BY p.stock DESC';
        break;
    case 'top_selling':
        $orderSql = 'ORDER BY p.sold_count DESC';
        break;
    case 'name_asc':
        $orderSql = 'ORDER BY p.product_name ASC';
        break;
}

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / $perPage));

// Fetch paginated products
$sql = "
    SELECT p.*, c.category_name as legacy_category
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    $whereSql
    $orderSql
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
$brandOptions = get_catalog_brands_with_counts($pdo, $genderFilter !== '' ? $genderFilter : null);
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Products Catalog</h1>
    <p>Manage store inventory, update prices, upload images, and control catalog visibility.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/add-product.php') ?>" class="btn-admin btn-admin-primary">
      <i class="fa-solid fa-plus"></i> Add New Product
    </a>
  </div>
</div>

<!-- Filters & Search Toolbar -->
<div class="admin-filters-bar">
  <form action="<?= url('admin/products.php') ?>" method="GET" class="admin-filters-left" style="flex: 1;">
    <!-- Search Field -->
    <div style="position: relative; min-width: 240px;">
      <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--admin-text-muted); font-size: 0.85rem;"></i>
      <input 
        type="text" 
        name="q" 
        class="admin-form-control" 
        style="padding-left: 2.3rem; height: 38px;" 
        placeholder="Search name, brand, ID, subcategory..." 
        value="<?= e($search) ?>"
      >
    </div>

    <!-- Gender / Department Filter -->
    <select name="gender" class="admin-form-control" style="width: auto; height: 38px;">
      <option value="">All Departments</option>
      <option value="Women" <?= $genderFilter === 'Women' ? 'selected' : '' ?>>Women</option>
      <option value="Men" <?= $genderFilter === 'Men' ? 'selected' : '' ?>>Men</option>
      <option value="Girls" <?= $genderFilter === 'Girls' ? 'selected' : '' ?>>Girls</option>
      <option value="Boys" <?= $genderFilter === 'Boys' ? 'selected' : '' ?>>Boys</option>
    </select>

    <!-- Brand Filter -->
    <select name="brand" class="admin-form-control" style="width: auto; height: 38px;">
      <option value="">All Brands</option>
      <?php foreach ($brandOptions as $bOpt): ?>
        <option value="<?= e($bOpt['brand_name']) ?>" <?= $brandFilter === $bOpt['brand_name'] ? 'selected' : '' ?>>
          <?= e($bOpt['brand_name']) ?> (<?= (int)$bOpt['product_count'] ?>)
        </option>
      <?php endforeach; ?>
    </select>

    <!-- Stock Status Filter -->
    <select name="stock" class="admin-form-control" style="width: auto; height: 38px;">
      <option value="">All Stock Levels</option>
      <option value="in_stock" <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>>In Stock (&gt; 5)</option>
      <option value="low_stock" <?= $stockFilter === 'low_stock' ? 'selected' : '' ?>>Low Stock (&le; 5)</option>
      <option value="out_of_stock" <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock (0)</option>
    </select>

    <!-- Sort Selector -->
    <select name="sort" class="admin-form-control" style="width: auto; height: 38px;">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Added</option>
      <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
      <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
      <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
      <option value="stock_low" <?= $sort === 'stock_low' ? 'selected' : '' ?>>Stock: Low to High</option>
      <option value="stock_high" <?= $sort === 'stock_high' ? 'selected' : '' ?>>Stock: High to Low</option>
      <option value="top_selling" <?= $sort === 'top_selling' ? 'selected' : '' ?>>Top Selling</option>
      <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
    </select>

    <button type="submit" class="btn-admin btn-admin-primary btn-admin-sm" style="height: 38px;">
      <i class="fa-solid fa-filter"></i> Apply
    </button>

    <?php if ($search !== '' || $genderFilter !== '' || $brandFilter !== '' || $stockFilter !== '' || $sort !== 'newest'): ?>
      <a href="<?= url('admin/products.php') ?>" class="btn-admin btn-admin-outline btn-admin-sm" style="height: 38px;" title="Reset filters">
        <i class="fa-solid fa-rotate-left"></i> Reset
      </a>
    <?php endif; ?>
  </form>

  <div class="admin-filters-right">
    <span style="font-size: 0.82rem; color: var(--admin-text-muted); font-weight: 600;">
      Showing <?= count($products) ?> of <?= $totalProducts ?> products
    </span>
  </div>
</div>

<!-- Products Table Card -->
<div class="admin-card" style="padding: 0; overflow: hidden;">
  <div class="admin-table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th style="width: 50px;">ID</th>
          <th>Product Details</th>
          <th>Department &amp; Category</th>
          <th>Price</th>
          <th>Stock Status</th>
          <th>Sales</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr>
            <td colspan="7" style="text-align: center; color: var(--admin-text-muted); padding: 3rem;">
              <i class="fa-solid fa-box-open" style="font-size: 2rem; color: #CBD5E1; margin-bottom: 0.5rem; display: block;"></i>
              No products found matching the specified search criteria.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <?php 
              $hasDiscount = !empty($p['original_price']) && $p['original_price'] > $p['price'];
              $isLow = $p['stock'] > 0 && $p['stock'] <= 5;
              $isOut = $p['stock'] <= 0;
            ?>
            <tr>
              <td>
                <span style="font-size: 0.78rem; font-weight: 700; color: #94A3B8;">#<?= (int)$p['product_id'] ?></span>
              </td>
              <td>
                <div class="table-product-cell">
                  <img src="<?= product_image_url($p['image']) ?>" alt="<?= e($p['product_name']) ?>" class="table-product-thumb">
                  <div class="table-product-info">
                    <a href="<?= url('admin/edit-product.php?id=' . $p['product_id']) ?>" class="table-product-name">
                      <?= e($p['product_name']) ?>
                    </a>
                    <div class="table-product-meta" style="margin-top: 2px;">
                      <?php if (!empty($p['brand'])): ?>
                        <span style="display:inline-block; background:#F1ECFC; color:#6C4AB6; border-radius:4px; padding:1px 6px; font-size:0.68rem; font-weight:700; margin-right:4px;"><?= e($p['brand']) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($p['badge'])): ?>
                        <span class="status-badge active" style="font-size: 0.65rem; padding: 1px 6px;"><?= e($p['badge']) ?></span>
                      <?php endif; ?>
                      <?php if ($p['is_featured']): ?>
                        <span style="color: var(--admin-primary); font-weight: 600;">&bull; Featured</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div style="font-weight: 600; font-size: 0.85rem; color: var(--admin-text-main);">
                  <?= e($p['gender'] ?? 'Unisex') ?>
                </div>
                <div style="font-size: 0.75rem; color: var(--admin-text-muted);">
                  <?= e($p['main_category'] ?? '') ?> &rsaquo; <?= e($p['subcategory'] ?? '') ?>
                </div>
              </td>
              <td>
                <div style="font-weight: 700; font-size: 0.92rem; color: var(--admin-text-main);">
                  <?= format_price($p['price']) ?>
                </div>
                <?php if ($hasDiscount): ?>
                  <div style="font-size: 0.75rem; color: #94A3B8; text-decoration: line-through;">
                    <?= format_price($p['original_price']) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($isOut): ?>
                  <span class="status-badge out-of-stock">Out of Stock (0)</span>
                <?php elseif ($isLow): ?>
                  <span class="status-badge low-stock">Low Stock (<?= (int)$p['stock'] ?>)</span>
                <?php else: ?>
                  <span class="status-badge delivered">In Stock (<?= (int)$p['stock'] ?>)</span>
                <?php endif; ?>
              </td>
              <td>
                <span style="font-weight: 700; color: var(--admin-primary);"><?= (int)$p['sold_count'] ?></span> units
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <!-- View on Storefront -->
                <a href="<?= url('product-details.php?id=' . $p['product_id']) ?>" target="_blank" class="btn-admin btn-admin-outline btn-admin-sm" title="View product in storefront">
                  <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>

                <!-- Edit Button -->
                <a href="<?= url('admin/edit-product.php?id=' . $p['product_id']) ?>" class="btn-admin btn-admin-primary btn-admin-sm" title="Edit Product">
                  <i class="fa-solid fa-pen-to-square"></i> Edit
                </a>

                <!-- Delete Button with Confirmation Form -->
                <form action="<?= url('admin/products.php') ?>" method="POST" style="display: inline-block;" class="confirm-delete-form" data-item-name="<?= e($p['product_name']) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                  <button type="submit" class="btn-admin btn-admin-danger btn-admin-sm" title="Delete Product">
                    <i class="fa-solid fa-trash-can"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination Controls -->
<?php if ($totalPages > 1): ?>
  <div class="admin-pagination">
    <div>
      Showing Page <strong><?= $page ?></strong> of <strong><?= $totalPages ?></strong>
    </div>

    <div class="admin-pagination-pages">
      <?php 
        $params = $_GET;
        $prevPage = $page - 1;
        $nextPage = $page + 1;
      ?>

      <?php if ($page > 1): ?>
        <?php $params['page'] = $prevPage; ?>
        <a href="<?= url('admin/products.php?' . http_build_query($params)) ?>" class="admin-page-link" title="Previous Page">
          <i class="fa-solid fa-angle-left"></i>
        </a>
      <?php endif; ?>

      <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <?php $params['page'] = $p; ?>
        <a href="<?= url('admin/products.php?' . http_build_query($params)) ?>" class="admin-page-link <?= $p === $page ? 'active' : '' ?>">
          <?= $p ?>
        </a>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <?php $params['page'] = $nextPage; ?>
        <a href="<?= url('admin/products.php?' . http_build_query($params)) ?>" class="admin-page-link" title="Next Page">
          <i class="fa-solid fa-angle-right"></i>
        </a>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
