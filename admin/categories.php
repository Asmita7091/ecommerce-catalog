<?php
/**
 * Administrator Category Management Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'categories';
$pageTitle = 'Category Management';

require_once __DIR__ . '/includes/header.php';

$editCategory = null;
$editId = isset($_GET['edit']) && is_numeric($_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editId > 0) {
    $editStmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = :id");
    $editStmt->execute([':id' => $editId]);
    $editCategory = $editStmt->fetch();
}

// Handle Category Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();
    $action = $_POST['action'] ?? '';

    // 1. ADD NEW CATEGORY
    if ($action === 'create') {
        $categoryName = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-solid fa-tag');
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $categoryName), '-'));

        if (empty($categoryName)) {
            set_flash('error', 'Category name cannot be empty.');
        } elseif (mb_strlen($categoryName) > 100) {
            set_flash('error', 'Category name cannot exceed 100 characters.');
        } else {
            $chk = $pdo->prepare("SELECT category_id FROM categories WHERE category_name = :name");
            $chk->execute([':name' => $categoryName]);
            if ($chk->fetch()) {
                set_flash('error', 'A category named "' . e($categoryName) . '" already exists.');
            } else {
                $ins = $pdo->prepare("INSERT INTO categories (category_name, slug, icon, description, sort_order) VALUES (:name, :slug, :icon, :desc, 0)");
                $ins->execute([
                    ':name' => $categoryName,
                    ':slug' => $slug,
                    ':icon' => $icon !== '' ? $icon : 'fa-solid fa-tag',
                    ':desc' => $description !== '' ? $description : null,
                ]);
                set_flash('success', 'Category "' . e($categoryName) . '" created successfully.');
            }
        }
        redirect('admin/categories.php');
    }

    // 2. UPDATE CATEGORY
    if ($action === 'update') {
        $catId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $categoryName = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-solid fa-tag');
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $categoryName), '-'));

        if (empty($categoryName)) {
            set_flash('error', 'Category name cannot be empty.');
        } else {
            $chk = $pdo->prepare("SELECT category_id FROM categories WHERE category_name = :name AND category_id != :id");
            $chk->execute([':name' => $categoryName, ':id' => $catId]);
            if ($chk->fetch()) {
                set_flash('error', 'Another category already uses the name "' . e($categoryName) . '".');
            } else {
                $up = $pdo->prepare("UPDATE categories SET category_name = :name, slug = :slug, icon = :icon, description = :desc WHERE category_id = :id");
                $up->execute([
                    ':name' => $categoryName,
                    ':slug' => $slug,
                    ':icon' => $icon !== '' ? $icon : 'fa-solid fa-tag',
                    ':desc' => $description !== '' ? $description : null,
                    ':id'   => $catId,
                ]);
                set_flash('success', 'Category details updated successfully.');
            }
        }
        redirect('admin/categories.php');
    }

    // 3. DELETE CATEGORY (Protected against orphan products)
    if ($action === 'delete') {
        $delId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

        if ($delId > 0) {
            $pCountStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
            $pCountStmt->execute([':id' => $delId]);
            $assignedCount = (int)$pCountStmt->fetchColumn();

            if ($assignedCount > 0) {
                set_flash('error', 'Cannot delete this category: It contains ' . $assignedCount . ' product(s). Please reassign or delete those products first.');
            } else {
                $del = $pdo->prepare("DELETE FROM categories WHERE category_id = :id");
                $del->execute([':id' => $delId]);
                set_flash('success', 'Category removed successfully.');
            }
        }
        redirect('admin/categories.php');
    }
}

// Fetch all database categories with actual product counts
try {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.product_id) AS product_count
        FROM categories c
        LEFT JOIN products p ON c.category_id = p.category_id
        GROUP BY c.category_id
        ORDER BY c.sort_order ASC, c.category_name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error loading categories: " . $e->getMessage());
    $categories = [];
}

// Fetch breakdown of subcategories from products for taxonomy tree
$taxonomyBreakdown = [];
try {
    $taxStmt = $pdo->query("
        SELECT gender, main_category, subcategory, COUNT(*) as cnt
        FROM products
        WHERE gender IS NOT NULL AND gender != ''
        GROUP BY gender, main_category, subcategory
        ORDER BY gender ASC, main_category ASC, cnt DESC
    ");
    while ($row = $taxStmt->fetch()) {
        $g = $row['gender'];
        $m = $row['main_category'] ?: 'Uncategorized';
        $s = $row['subcategory'] ?: 'General';
        if (!isset($taxonomyBreakdown[$g])) {
            $taxonomyBreakdown[$g] = [];
        }
        if (!isset($taxonomyBreakdown[$g][$m])) {
            $taxonomyBreakdown[$g][$m] = [];
        }
        $taxonomyBreakdown[$g][$m][] = [
            'subcategory' => $s,
            'count'       => (int)$row['cnt']
        ];
    }
} catch (PDOException $e) {
    $taxonomyBreakdown = [];
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Category Management</h1>
    <p>Manage department categories, taxonomic classifications, and explore live product distributions.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/products.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-shirt"></i> View Products
    </a>
  </div>
</div>

<div class="admin-split-grid">
  <!-- Left Column: Add / Edit Form -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3>
        <i class="fa-solid <?= $editCategory ? 'fa-pen-to-square' : 'fa-square-plus' ?>" style="color:var(--admin-primary); margin-right:8px;"></i>
        <?= $editCategory ? 'Edit Category' : 'Create New Category' ?>
      </h3>
    </div>
    <div class="admin-card-body">
      <form action="<?= url('admin/categories.php') ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
        <?php if ($editCategory): ?>
          <input type="hidden" name="category_id" value="<?= (int)$editCategory['category_id'] ?>">
        <?php endif; ?>

        <div class="admin-form-group">
          <label class="admin-label required" for="category_name">Category Name</label>
          <input 
            type="text" 
            id="category_name" 
            name="category_name" 
            class="admin-input" 
            placeholder="e.g. Footwear & Shoes" 
            value="<?= e($editCategory['category_name'] ?? '') ?>" 
            required
          >
        </div>

        <div class="admin-form-group">
          <label class="admin-label" for="icon">FontAwesome Icon Class</label>
          <input 
            type="text" 
            id="icon" 
            name="icon" 
            class="admin-input" 
            placeholder="e.g. fa-solid fa-person-dress" 
            value="<?= e($editCategory['icon'] ?? 'fa-solid fa-tag') ?>"
          >
          <span class="admin-help-text">e.g. <code>fa-solid fa-person-dress</code>, <code>fa-solid fa-shirt</code></span>
        </div>

        <div class="admin-form-group">
          <label class="admin-label" for="description">Description <small style="color:var(--admin-text-muted); font-weight:normal;">(Optional)</small></label>
          <textarea 
            id="description" 
            name="description" 
            rows="3" 
            class="admin-textarea" 
            placeholder="Brief overview of products in this category..."
          ><?= e($editCategory['description'] ?? '') ?></textarea>
        </div>

        <div style="display:flex; gap:10px; margin-top:20px;">
          <button type="submit" class="btn-admin btn-admin-primary" style="flex:1; justify-content:center;">
            <i class="fa-solid fa-floppy-disk"></i> <?= $editCategory ? 'Save Changes' : 'Add Category' ?>
          </button>
          <?php if ($editCategory): ?>
            <a href="<?= url('admin/categories.php') ?>" class="btn-admin btn-admin-outline">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Right Column: Categories Table & Live Taxonomy Tree -->
  <div style="display:flex; flex-direction:column; gap:24px;">

    <!-- Categories Table Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-tags" style="color:var(--admin-primary); margin-right:8px;"></i> Registered Categories (<?= count($categories) ?>)</h3>
      </div>
      <div class="admin-card-body" style="padding:0;">
        <div class="admin-table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th style="width: 50px;">Icon</th>
                <th>Category Name</th>
                <th>Slug</th>
                <th>Active Products</th>
                <th style="text-align: right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($categories)): ?>
                <tr>
                  <td colspan="5" class="admin-empty-state">No categories defined yet.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                  <tr>
                    <td>
                      <div style="width: 38px; height: 38px; background: rgba(108, 74, 182, 0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--admin-primary); font-size:16px;">
                        <i class="<?= e($cat['icon']) ?>"></i>
                      </div>
                    </td>
                    <td>
                      <div style="font-weight: 600; color: var(--admin-text-dark);"><?= e($cat['category_name']) ?></div>
                      <?php if (!empty($cat['description'])): ?>
                        <div style="font-size: 12px; color: var(--admin-text-muted); margin-top:2px;">
                          <?= e(mb_strimwidth($cat['description'], 0, 70, '...')) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <code style="font-size: 12px; padding: 3px 6px; background: var(--admin-bg); border-radius: 4px; color: var(--admin-primary);"><?= e($cat['slug']) ?></code>
                    </td>
                    <td>
                      <a href="<?= url('admin/products.php?gender=' . urlencode($cat['category_name'])) ?>" class="admin-badge admin-badge-info" style="text-decoration:none; font-weight:600;">
                        <?= (int)$cat['product_count'] ?> items
                      </a>
                    </td>
                    <td style="text-align: right;">
                      <div style="display:inline-flex; gap:6px;">
                        <a href="<?= url('admin/categories.php?edit=' . $cat['category_id']) ?>" class="btn-admin btn-admin-outline" style="padding:6px 10px; font-size:13px;" title="Edit Category">
                          <i class="fa-solid fa-pen-to-square"></i>
                        </a>

                        <form action="<?= url('admin/categories.php') ?>" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete category \'<?= addslashes(e($cat['category_name'])) ?>\'?');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
                          <button 
                            type="submit" 
                            class="btn-admin btn-admin-danger" 
                            style="padding:6px 10px; font-size:13px;" 
                            title="<?= $cat['product_count'] > 0 ? 'Cannot delete category with associated products' : 'Delete Category' ?>" 
                            <?= $cat['product_count'] > 0 ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : '' ?>
                          >
                            <i class="fa-solid fa-trash-can"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Active Subcategory Distribution Tree Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-folder-tree" style="color:var(--admin-primary); margin-right:8px;"></i> Live Taxonomy &amp; Subcategories</h3>
      </div>
      <div class="admin-card-body">
        <p style="font-size:13px; color:var(--admin-text-muted); margin-bottom:18px;">
          Product catalog breakdown across Department &gt; Main Category &gt; Subcategory with real product counts.
        </p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
          <?php foreach ($taxonomyBreakdown as $deptName => $mainCategories): ?>
            <div style="border:1px solid var(--admin-border); border-radius:10px; padding:16px; background:#FAFAFC;">
              <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; padding-bottom:8px; border-bottom:2px solid rgba(108, 74, 182, 0.2);">
                <div style="font-weight:700; font-size:15px; color:var(--admin-primary); display:flex; align-items:center; gap:8px;">
                  <i class="fa-solid fa-vest-patches"></i> <?= e($deptName) ?>
                </div>
                <span class="admin-badge admin-badge-primary">
                  <?= array_reduce($mainCategories, function($carry, $items) {
                    return $carry + array_reduce($items, function($c, $i) { return $c + $i['count']; }, 0);
                  }, 0) ?> items
                </span>
              </div>

              <?php foreach ($mainCategories as $mainCatName => $subItems): ?>
                <div style="margin-bottom:12px;">
                  <div style="font-weight:600; font-size:13px; color:var(--admin-text-dark); margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-angle-right" style="color:var(--admin-coral); font-size:11px;"></i>
                    <?= e($mainCatName) ?>
                  </div>
                  <div style="display:flex; flex-wrap:wrap; gap:6px; margin-left:14px;">
                    <?php foreach ($subItems as $sub): ?>
                      <span style="display:inline-flex; align-items:center; gap:6px; padding:3px 8px; border-radius:6px; font-size:12px; background:#FFFFFF; border:1px solid var(--admin-border);">
                        <span><?= e($sub['subcategory']) ?></span>
                        <strong style="color:var(--admin-primary); font-size:11px;"><?= $sub['count'] ?></strong>
                      </span>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
