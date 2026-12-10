<?php
/**
 * Administrator Inventory & Stock Control Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'inventory';
$pageTitle = 'Inventory Management';

require_once __DIR__ . '/includes/header.php';

// Quick inline stock update handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stock') {
    verify_csrf_post();
    $productId = (int)($_POST['product_id'] ?? 0);
    $newStock = trim($_POST['stock'] ?? '');

    if ($productId > 0 && is_numeric($newStock) && (int)$newStock >= 0) {
        try {
            $upStmt = $pdo->prepare("UPDATE products SET stock = :stock, updated_at = NOW() WHERE product_id = :id");
            $upStmt->execute([':stock' => (int)$newStock, ':id' => $productId]);
            set_flash('success', "Stock for product #{$productId} updated to {$newStock} units.");
        } catch (PDOException $e) {
            error_log("Inventory stock update error: " . $e->getMessage());
            set_flash('error', 'Database error updating product stock.');
        }
    } else {
        set_flash('error', 'Please specify a valid non-negative stock quantity.');
    }

    $redirectUrl = 'admin/inventory.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    redirect($redirectUrl);
}

// Search & Filter parameters
$search = trim($_GET['search'] ?? '');
$stockStatus = trim($_GET['stock_status'] ?? '');
$genderFilter = trim($_GET['gender'] ?? '');
$sort = trim($_GET['sort'] ?? 'stock_asc');

$where = [];
$params = [];

if ($search !== '') {
    if (is_numeric($search)) {
        $where[] = "(product_id = :pid OR product_name LIKE :pname)";
        $params[':pid'] = (int)$search;
        $params[':pname'] = '%' . $search . '%';
    } else {
        $where[] = "(product_name LIKE :search OR brand LIKE :search OR subcategory LIKE :search OR main_category LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
}

if ($genderFilter !== '') {
    $where[] = "gender = :gender";
    $params[':gender'] = $genderFilter;
}

if ($stockStatus === 'out') {
    $where[] = "stock = 0";
} elseif ($stockStatus === 'low') {
    $where[] = "stock > 0 AND stock <= 5";
} elseif ($stockStatus === 'healthy') {
    $where[] = "stock > 5";
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$orderBy = "stock ASC";
if ($sort === 'stock_desc') $orderBy = "stock DESC";
if ($sort === 'price_desc') $orderBy = "price DESC";
if ($sort === 'name_asc') $orderBy = "product_name ASC";

// Pagination
$perPage = 25;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalItems = 0;

try {
    // Inventory high-level KPI counts
    $kpiTotalUnits = (int)$pdo->query("SELECT COALESCE(SUM(stock), 0) FROM products")->fetchColumn();
    $kpiTotalValue = (float)$pdo->query("SELECT COALESCE(SUM(stock * price), 0) FROM products")->fetchColumn();
    $kpiLowStock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= 5")->fetchColumn();
    $kpiOutOfStock = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();
    $kpiTotalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

    // Query filtered products
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSql");
    $cStmt->execute($params);
    $totalItems = (int)$cStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT product_id, product_name, brand, gender, main_category, subcategory, price, stock, image, sold_count
        FROM products
        $whereSql
        ORDER BY $orderBy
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

} catch (PDOException $e) {
    error_log("Inventory fetch error: " . $e->getMessage());
    $products = [];
    $totalPages = 1;
    $kpiTotalUnits = 0;
    $kpiTotalValue = 0;
    $kpiLowStock = 0;
    $kpiOutOfStock = 0;
    $kpiTotalProducts = 0;
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Inventory &amp; Stock Control</h1>
    <p>Monitor warehouse inventory levels, adjust unit quantities, and avoid stockouts.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/add-product.php') ?>" class="btn-admin btn-admin-primary">
      <i class="fa-solid fa-square-plus"></i> Add New Product
    </a>
  </div>
</div>

<!-- High-Level Inventory KPI Cards -->
<div class="admin-kpi-grid" style="margin-bottom: 24px;">
  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(108, 74, 182, 0.1); color: var(--admin-primary);">
      <i class="fa-solid fa-cubes-stacked"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Total Units in Stock</div>
      <div class="admin-kpi-value"><?= number_format($kpiTotalUnits) ?></div>
      <div class="admin-kpi-subtext">Across <?= $kpiTotalProducts ?> catalog items</div>
    </div>
  </div>

  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
      <i class="fa-solid fa-indian-rupee-sign"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Total Inventory Value</div>
      <div class="admin-kpi-value"><?= format_price($kpiTotalValue) ?></div>
      <div class="admin-kpi-subtext">At current selling prices</div>
    </div>
  </div>

  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
      <i class="fa-solid fa-triangle-exclamation"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Low Stock (≤ 5 units)</div>
      <div class="admin-kpi-value" style="color: #D97706;"><?= $kpiLowStock ?></div>
      <div class="admin-kpi-subtext">Requires replenishment</div>
    </div>
  </div>

  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(239, 68, 68, 0.1); color: #EF4444;">
      <i class="fa-solid fa-circle-xmark"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Out of Stock (0 units)</div>
      <div class="admin-kpi-value" style="color: #DC2626;"><?= $kpiOutOfStock ?></div>
      <div class="admin-kpi-subtext">Unavailable to shoppers</div>
    </div>
  </div>
</div>

<!-- Search & Filtering Bar -->
<div class="admin-card" style="margin-bottom: 24px;">
  <div class="admin-card-body" style="padding: 18px 24px;">
    <form action="<?= url('admin/inventory.php') ?>" method="GET" class="admin-filter-grid">
      <div class="admin-form-group admin-filter-search" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Search Item</label>
        <input 
          type="text" 
          name="search" 
          class="admin-input" 
          placeholder="Product title, brand, ID, or subcategory..." 
          value="<?= e($search) ?>"
        >
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Stock Status</label>
        <select name="stock_status" class="admin-select">
          <option value="">All Stock Levels</option>
          <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Low Stock (≤ 5)</option>
          <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Out of Stock (0)</option>
          <option value="healthy" <?= $stockStatus === 'healthy' ? 'selected' : '' ?>>In Stock (&gt; 5)</option>
        </select>
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Department</label>
        <select name="gender" class="admin-select">
          <option value="">All Departments</option>
          <option value="Women" <?= $genderFilter === 'Women' ? 'selected' : '' ?>>Women</option>
          <option value="Men" <?= $genderFilter === 'Men' ? 'selected' : '' ?>>Men</option>
          <option value="Girls" <?= $genderFilter === 'Girls' ? 'selected' : '' ?>>Girls</option>
          <option value="Boys" <?= $genderFilter === 'Boys' ? 'selected' : '' ?>>Boys</option>
        </select>
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Sort By</label>
        <select name="sort" class="admin-select">
          <option value="stock_asc" <?= $sort === 'stock_asc' ? 'selected' : '' ?>>Stock: Lowest First</option>
          <option value="stock_desc" <?= $sort === 'stock_desc' ? 'selected' : '' ?>>Stock: Highest First</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: Highest First</option>
          <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Product Title (A-Z)</option>
        </select>
      </div>

      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn-admin btn-admin-primary">
          <i class="fa-solid fa-filter"></i> Apply
        </button>
        <a href="<?= url('admin/inventory.php') ?>" class="btn-admin btn-admin-outline" title="Reset Filters">
          <i class="fa-solid fa-rotate-left"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Stock Management Table Card -->
<div class="admin-card">
  <div class="admin-card-header" style="justify-content: space-between;">
    <h3><i class="fa-solid fa-boxes-stacked" style="color:var(--admin-primary); margin-right:8px;"></i> Inventory Items (<?= $totalItems ?>)</h3>
    <span style="font-size: 13px; color: var(--admin-text-muted);">Page <?= $page ?> of <?= $totalPages ?></span>
  </div>
  <div class="admin-card-body" style="padding: 0;">
    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Product Item</th>
            <th>Department &amp; Category</th>
            <th>Unit Price</th>
            <th>Total Value</th>
            <th>Stock Status</th>
            <th style="width: 220px;">Quick Stock Update</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($products)): ?>
            <tr>
              <td colspan="7" class="admin-empty-state">
                <i class="fa-solid fa-box-open" style="font-size: 32px; color: var(--admin-border); margin-bottom: 12px; display: block;"></i>
                No catalog items match your inventory filter criteria.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($products as $prod): 
              $stockVal = (int)$prod['stock'];
              $itemValue = $stockVal * (float)$prod['price'];
            ?>
              <tr>
                <td>
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <img 
                      src="<?= product_image_url($prod['image'] ?? '') ?>" 
                      alt="<?= e($prod['product_name']) ?>" 
                      style="width: 44px; height: 54px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border);"
                    >
                    <div>
                      <a href="<?= url('admin/edit-product.php?id=' . (int)$prod['product_id']) ?>" style="font-weight: 600; color: var(--admin-text-dark); text-decoration: none;">
                        <?= e(mb_strimwidth($prod['product_name'], 0, 48, '...')) ?>
                      </a>
                      <div style="font-size: 11px; color: var(--admin-text-muted); margin-top: 2px;">
                        <?php if (!empty($prod['brand'])): ?>
                          <span style="color: var(--admin-primary); font-weight: 700;"><?= e($prod['brand']) ?></span> &bull;
                        <?php endif; ?>
                        ID: #<?= (int)$prod['product_id'] ?> &bull; Sold: <?= (int)($prod['sold_count'] ?? 0) ?>
                      </div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="font-size: 13px; font-weight: 500; color: var(--admin-text-dark);">
                    <?= e($prod['gender'] ?? 'Unisex') ?>
                  </div>
                  <div style="font-size: 11px; color: var(--admin-text-muted);">
                    <?= e($prod['main_category'] ?? '') ?> &gt; <?= e($prod['subcategory'] ?? '') ?>
                  </div>
                </td>
                <td>
                  <strong><?= format_price($prod['price']) ?></strong>
                </td>
                <td>
                  <strong style="color: var(--admin-text-dark);"><?= format_price($itemValue) ?></strong>
                </td>
                <td>
                  <?php if ($stockVal === 0): ?>
                    <span class="admin-badge admin-badge-danger"><i class="fa-solid fa-triangle-exclamation"></i> Out of Stock</span>
                  <?php elseif ($stockVal <= 5): ?>
                    <span class="admin-badge admin-badge-warning"><i class="fa-solid fa-clock"></i> Low Stock (<?= $stockVal ?>)</span>
                  <?php else: ?>
                    <span class="admin-badge admin-badge-success"><i class="fa-solid fa-circle-check"></i> In Stock (<?= $stockVal ?>)</span>
                  <?php endif; ?>
                </td>
                <td>
                  <!-- Fast inline stock update form -->
                  <form action="<?= url('admin/inventory.php?' . http_build_query($_GET)) ?>" method="POST" style="display:flex; align-items:center; gap:6px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_stock">
                    <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                    <input 
                      type="number" 
                      name="stock" 
                      value="<?= $stockVal ?>" 
                      min="0" 
                      class="admin-input" 
                      style="width: 80px; padding: 6px 8px; font-size: 13px; text-align: center; font-weight: 600;"
                    >
                    <button type="submit" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px;" title="Save stock quantity">
                      <i class="fa-solid fa-check"></i> Save
                    </button>
                  </form>
                </td>
                <td style="text-align: right;">
                  <a href="<?= url('admin/edit-product.php?id=' . (int)$prod['product_id']) ?>" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px;" title="Full Product Edit">
                    <i class="fa-solid fa-pen-to-square"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
      <div class="admin-pagination">
        <?php if ($page > 1): ?>
          <a href="<?= url('admin/inventory.php?' . http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-left"></i>
          </a>
        <?php endif; ?>

        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
          <a href="<?= url('admin/inventory.php?' . http_build_query(array_merge($_GET, ['page' => $p]))) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="<?= url('admin/inventory.php?' . http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-right"></i>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
