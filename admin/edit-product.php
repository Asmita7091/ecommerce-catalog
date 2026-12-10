<?php
/**
 * Administrator Edit Product Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'products';
$pageTitle = 'Edit Product';

require_once __DIR__ . '/includes/header.php';

$productId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    set_flash('error', 'Invalid product identifier.');
    redirect('admin/products.php');
}

// Fetch existing product record
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = :id LIMIT 1");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        set_flash('error', 'Requested product could not be found.');
        redirect('admin/products.php');
    }
} catch (PDOException $e) {
    error_log("Error fetching product for edit: " . $e->getMessage());
    set_flash('error', 'Database error loading product details.');
    redirect('admin/products.php');
}

$errors = [];
$formData = [
    'product_name'      => $product['product_name'] ?? '',
    'brand'             => $product['brand'] ?? '',
    'gender'            => $product['gender'] ?? 'Women',
    'main_category'     => $product['main_category'] ?? 'Western Wear',
    'subcategory'       => $product['subcategory'] ?? 'Dresses',
    'colors'            => $product['colors'] ?? implode(',', get_color_presets_for_dress((string)($product['gender'] ?? ''), (string)($product['main_category'] ?? ''), (string)($product['subcategory'] ?? ''), (string)($product['product_name'] ?? ''))),
    'sizes'             => $product['sizes'] ?? implode(',', get_sizes_for_product_category((string)($product['gender'] ?? ''), (string)($product['main_category'] ?? ''), (string)($product['subcategory'] ?? ''), (string)($product['product_name'] ?? ''))),
    'price'             => (string)$product['price'],
    'original_price'    => (string)($product['original_price'] ?? ''),
    'stock'             => (string)$product['stock'],
    'badge'             => $product['badge'] ?? '',
    'short_description' => $product['short_description'] ?? '',
    'description'       => $product['description'] ?? '',
    'is_featured'       => (int)($product['is_featured'] ?? 0),
    'is_new_arrival'    => (int)($product['is_new_arrival'] ?? 0),
    'is_best_seller'    => (int)($product['is_best_seller'] ?? 0),
    'is_trending'       => (int)($product['is_trending'] ?? 0),
];

// Department, Subcategory & Top Brands Hierarchy (synced with database)
$categoryMap = get_admin_category_hierarchy($pdo);
$brandMap = get_admin_brand_hierarchy($pdo);
$allCatalogBrands = get_all_catalog_brands($pdo);

// Ensure currently assigned custom subcategory stays available in the dropdown
if (!empty($formData['gender']) && !empty($formData['main_category']) && !empty($formData['subcategory'])) {
    $categoryMap[$formData['gender']][$formData['main_category']] ??= [];
    if (!in_array($formData['subcategory'], $categoryMap[$formData['gender']][$formData['main_category']], true)) {
        $categoryMap[$formData['gender']][$formData['main_category']][] = $formData['subcategory'];
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();

    $formData['product_name']      = trim($_POST['product_name'] ?? '');
    $formData['brand']             = trim($_POST['brand'] ?? '');
    $formData['gender']            = trim($_POST['gender'] ?? 'Women');
    $formData['main_category']     = trim($_POST['main_category'] ?? 'Western Wear');
    $formData['subcategory']       = trim($_POST['subcategory'] ?? 'Dresses');
    $customSubcategory             = trim($_POST['custom_subcategory'] ?? '');
    if ($formData['subcategory'] === '__custom__' || $customSubcategory !== '') {
        $formData['subcategory'] = $customSubcategory;
    }
    $formData['colors']            = trim($_POST['colors'] ?? '');
    $formData['sizes']             = trim($_POST['sizes'] ?? '');
    $formData['price']             = trim($_POST['price'] ?? '');
    $formData['original_price']    = trim($_POST['original_price'] ?? '');
    $formData['stock']             = trim($_POST['stock'] ?? '0');
    $formData['badge']             = trim($_POST['badge'] ?? '');
    $formData['short_description'] = trim($_POST['short_description'] ?? '');
    $formData['description']       = trim($_POST['description'] ?? '');
    $formData['is_featured']       = isset($_POST['is_featured']) ? 1 : 0;
    $formData['is_new_arrival']    = isset($_POST['is_new_arrival']) ? 1 : 0;
    $formData['is_best_seller']    = isset($_POST['is_best_seller']) ? 1 : 0;
    $formData['is_trending']       = isset($_POST['is_trending']) ? 1 : 0;

    // Validation
    if (empty($formData['product_name'])) {
        $errors['product_name'] = 'Product title is required.';
    } elseif (mb_strlen($formData['product_name']) > 200) {
        $errors['product_name'] = 'Product title cannot exceed 200 characters.';
    }

    if (mb_strlen($formData['brand']) > 100) {
        $errors['brand'] = 'Brand name cannot exceed 100 characters.';
    }

    if ($formData['price'] === '' || !is_numeric($formData['price']) || (float)$formData['price'] <= 0) {
        $errors['price'] = 'Please enter a valid selling price greater than 0.';
    }

    if ($formData['original_price'] !== '' && (!is_numeric($formData['original_price']) || (float)$formData['original_price'] < 0)) {
        $errors['original_price'] = 'Original price must be a valid positive number.';
    }

    if ($formData['stock'] === '' || !is_numeric($formData['stock']) || (int)$formData['stock'] < 0) {
        $errors['stock'] = 'Stock quantity must be a non-negative integer.';
    }

    if (empty($formData['subcategory'])) {
        $errors['subcategory'] = 'Please select or enter a product subcategory.';
    }

    if (empty($formData['description'])) {
        $errors['description'] = 'Full product description is required.';
    }

    // Image Upload Handling (Optional on Edit)
    $imagePath = $product['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['image'] = 'Error uploading product image (Code: ' . $file['error'] . ').';
        } else {
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/jpg'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!in_array($mime, $allowedMimes, true)) {
                $errors['image'] = 'Invalid file format. Only JPG, PNG, WEBP, and AVIF images are permitted.';
            } elseif ($file['size'] > 6 * 1024 * 1024) { // 6MB limit
                $errors['image'] = 'Uploaded image size exceeds maximum allowed limit of 6MB.';
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $cleanBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($formData['product_name']));
                $fileName = time() . '_' . substr($cleanBase, 0, 30) . '.' . $ext;
                
                $uploadDir = __DIR__ . '/../uploads/products/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $destination = $uploadDir . $fileName;
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $imagePath = 'products/' . $fileName;
                } else {
                    $errors['image'] = 'Failed to persist uploaded image on server disk.';
                }
            }
        }
    }

    // If validation passed, update database
    if (empty($errors)) {
        try {
            // Resolve exact 3rd-level Subcategory ID in categories table (auto-creates if custom)
            $catId = resolve_product_category_id(
                $pdo,
                $formData['gender'],
                $formData['main_category'],
                $formData['subcategory']
            ) ?: $product['category_id'];

            $shortDesc = $formData['short_description'] ?: mb_strimwidth(strip_tags($formData['description']), 0, 160, '...');
            $finalColors = $formData['colors'] !== ''
                ? $formData['colors']
                : implode(',', get_color_presets_for_dress($formData['gender'], $formData['main_category'], $formData['subcategory'], $formData['product_name']));
            $finalSizes = $formData['sizes'] !== ''
                ? $formData['sizes']
                : implode(',', get_sizes_for_product_category($formData['gender'], $formData['main_category'], $formData['subcategory'], $formData['product_name']));

            $updStmt = $pdo->prepare("
                UPDATE products SET
                    category_id       = :category_id,
                    gender            = :gender,
                    main_category     = :main_category,
                    subcategory       = :subcategory,
                    brand             = :brand,
                    colors            = :colors,
                    sizes             = :sizes,
                    product_name      = :product_name,
                    description       = :description,
                    short_description = :short_description,
                    price             = :price,
                    original_price    = :original_price,
                    stock             = :stock,
                    badge             = :badge,
                    is_featured       = :is_featured,
                    is_trending       = :is_trending,
                    is_best_seller    = :is_best_seller,
                    is_new_arrival    = :is_new_arrival,
                    image             = :image,
                    updated_at        = NOW()
                WHERE product_id = :id
            ");

            $updStmt->execute([
                ':category_id'       => $catId,
                ':gender'            => $formData['gender'],
                ':main_category'     => $formData['main_category'],
                ':subcategory'       => $formData['subcategory'],
                ':brand'             => $formData['brand'] !== '' ? $formData['brand'] : null,
                ':colors'            => $finalColors,
                ':sizes'             => $finalSizes,
                ':product_name'      => $formData['product_name'],
                ':description'       => $formData['description'],
                ':short_description' => $shortDesc,
                ':price'             => (float)$formData['price'],
                ':original_price'    => $formData['original_price'] !== '' ? (float)$formData['original_price'] : null,
                ':stock'             => (int)$formData['stock'],
                ':badge'             => $formData['badge'] !== '' ? $formData['badge'] : null,
                ':is_featured'       => $formData['is_featured'],
                ':is_trending'       => $formData['is_trending'],
                ':is_best_seller'    => $formData['is_best_seller'],
                ':is_new_arrival'    => $formData['is_new_arrival'],
                ':image'             => $imagePath,
                ':id'                => $productId,
            ]);

            set_flash('success', "Product #{$productId} (\"{$formData['product_name']}\") updated successfully!");
            redirect('admin/products.php');

        } catch (PDOException $e) {
            error_log("Edit product database error: " . $e->getMessage());
            $errors['general'] = 'Database error while saving changes: ' . $e->getMessage();
        }
    }
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Edit Product #<?= $productId ?></h1>
    <p>Update product specifications, images, pricing, or stock availability.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('product-details.php?id=' . $productId) ?>" target="_blank" class="btn-admin btn-admin-outline" title="Preview on live website">
      <i class="fa-solid fa-arrow-up-right-from-square"></i> View on Store
    </a>
    <a href="<?= url('admin/products.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-arrow-left"></i> Back to Catalog
    </a>
  </div>
</div>

<?php if (!empty($errors['general'])): ?>
  <div class="alert alert-danger" style="margin-bottom: 24px; padding: 14px 18px; border-radius: 10px; background: #FEF2F2; color: #991B1B; border: 1px solid #FCA5A5;">
    <i class="fa-solid fa-triangle-exclamation" style="margin-right: 8px;"></i>
    <?= e($errors['general']) ?>
  </div>
<?php endif; ?>

<form action="<?= url('admin/edit-product.php?id=' . $productId) ?>" method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="admin-form-grid">
    <!-- Left / Primary Column -->
    <div class="admin-form-col-main">

      <!-- Basic Information Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h3><i class="fa-solid fa-circle-info" style="color:var(--admin-primary); margin-right:8px;"></i> General Information</h3>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group">
            <label class="admin-label required" for="product_name">Product Title</label>
            <input 
              type="text" 
              name="product_name" 
              id="product_name" 
              class="admin-input <?= isset($errors['product_name']) ? 'is-invalid' : '' ?>" 
              value="<?= e($formData['product_name']) ?>" 
              placeholder="e.g. Women's Floral Print Chiffon Maxi Dress"
              required
            >
            <?php if (isset($errors['product_name'])): ?>
              <span class="admin-error-text"><?= e($errors['product_name']) ?></span>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-label" for="brand">Brand Name</label>
            <input
              type="text"
              name="brand"
              id="brand"
              list="brand-suggestions"
              class="admin-input <?= isset($errors['brand']) ? 'is-invalid' : '' ?>"
              value="<?= e($formData['brand']) ?>"
              placeholder="Write brand name e.g. Zara, Biba, Manyavar, Levi's..."
              maxlength="100"
              autocomplete="off"
            >
            <datalist id="brand-suggestions">
              <?php foreach ($allCatalogBrands as $bOpt): ?>
                <option value="<?= e($bOpt) ?>">
              <?php endforeach; ?>
            </datalist>
            <span class="admin-help-text" id="brand-suggest-label" style="display:block; margin-top:6px;">Top Brands (click to fill or type any brand above):</span>
            <div id="brand-quick-pills" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;"></div>
            <?php if (isset($errors['brand'])): ?>
              <span class="admin-error-text"><?= e($errors['brand']) ?></span>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-label" for="short_description">Short Summary</label>
            <input 
              type="text" 
              name="short_description" 
              id="short_description" 
              class="admin-input" 
              value="<?= e($formData['short_description']) ?>" 
              placeholder="Brief 1-2 sentence hook for cards and search results"
            >
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="description">Full Description</label>
            <textarea 
              name="description" 
              id="description" 
              class="admin-textarea <?= isset($errors['description']) ? 'is-invalid' : '' ?>" 
              rows="6" 
              placeholder="Detailed product overview, fabric composition, fit, care instructions..."
              required
            ><?= e($formData['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?>
              <span class="admin-error-text"><?= e($errors['description']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Pricing & Inventory Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h3><i class="fa-solid fa-tags" style="color:var(--admin-primary); margin-right:8px;"></i> Pricing &amp; Inventory</h3>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="price">Selling Price (₹)</label>
              <input 
                type="number" 
                step="0.01" 
                min="0.01" 
                name="price" 
                id="price" 
                class="admin-input <?= isset($errors['price']) ? 'is-invalid' : '' ?>" 
                value="<?= e($formData['price']) ?>" 
                placeholder="1499.00"
                required
              >
              <?php if (isset($errors['price'])): ?>
                <span class="admin-error-text"><?= e($errors['price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="admin-form-group">
              <label class="admin-label" for="original_price">Original MRP (₹) <small style="color:var(--admin-text-muted); font-weight:normal;">(Optional)</small></label>
              <input 
                type="number" 
                step="0.01" 
                min="0" 
                name="original_price" 
                id="original_price" 
                class="admin-input <?= isset($errors['original_price']) ? 'is-invalid' : '' ?>" 
                value="<?= e($formData['original_price']) ?>" 
                placeholder="1999.00"
              >
              <span class="admin-help-text">Shows strikethrough discount if higher than selling price.</span>
              <?php if (isset($errors['original_price'])): ?>
                <span class="admin-error-text"><?= e($errors['original_price']) ?></span>
              <?php endif; ?>
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="stock">Available Stock</label>
              <input 
                type="number" 
                min="0" 
                name="stock" 
                id="stock" 
                class="admin-input <?= isset($errors['stock']) ? 'is-invalid' : '' ?>" 
                value="<?= e($formData['stock']) ?>" 
                placeholder="25"
                required
              >
              <span class="admin-help-text">Stock <= 5 triggers a Low Stock alert.</span>
              <?php if (isset($errors['stock'])): ?>
                <span class="admin-error-text"><?= e($errors['stock']) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Merchandising Badges & Visibility Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h3><i class="fa-solid fa-ribbon" style="color:var(--admin-primary); margin-right:8px;"></i> Merchandising &amp; Badges</h3>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-row">
            <div class="admin-form-group" style="flex:1;">
              <label class="admin-label" for="badge">Card Badge Label</label>
              <input 
                type="text" 
                name="badge" 
                id="badge" 
                class="admin-input" 
                value="<?= e($formData['badge']) ?>" 
                placeholder="e.g. New, 20% OFF, Bestseller, Trending"
              >
            </div>
          </div>

          <div style="margin-top: 16px;">
            <label class="admin-label" style="margin-bottom:10px;">Storefront Display Collections</label>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
              <label style="display:flex; align-items:center; gap:8px; font-size:14px; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= $formData['is_featured'] ? 'checked' : '' ?> style="accent-color:var(--admin-primary); width:18px; height:18px;">
                <span>Featured Collection</span>
              </label>
              <label style="display:flex; align-items:center; gap:8px; font-size:14px; cursor:pointer;">
                <input type="checkbox" name="is_new_arrival" value="1" <?= $formData['is_new_arrival'] ? 'checked' : '' ?> style="accent-color:var(--admin-primary); width:18px; height:18px;">
                <span>New Arrival</span>
              </label>
              <label style="display:flex; align-items:center; gap:8px; font-size:14px; cursor:pointer;">
                <input type="checkbox" name="is_best_seller" value="1" <?= $formData['is_best_seller'] ? 'checked' : '' ?> style="accent-color:var(--admin-primary); width:18px; height:18px;">
                <span>Best Seller</span>
              </label>
              <label style="display:flex; align-items:center; gap:8px; font-size:14px; cursor:pointer;">
                <input type="checkbox" name="is_trending" value="1" <?= $formData['is_trending'] ? 'checked' : '' ?> style="accent-color:var(--admin-primary); width:18px; height:18px;">
                <span>Trending Now</span>
              </label>
            </div>
          </div>
        </div>
      </div>

      <?php
      $variantGenderId = 'gender';
      $variantMainId = 'main_category';
      $variantSubId = 'subcategory';
      $variantCustomSubId = 'custom_subcategory';
      $variantTitleId = 'product_name';
      $variantInputClass = 'admin-input';
      require __DIR__ . '/includes/product-variants-card.php';
      ?>

    </div>

    <!-- Right / Secondary Column -->
    <div class="admin-form-col-side">

      <!-- Category Hierarchy Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h3><i class="fa-solid fa-sitemap" style="color:var(--admin-primary); margin-right:8px;"></i> Classification</h3>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group">
            <label class="admin-label required" for="gender">Department</label>
            <select name="gender" id="gender" class="admin-select" required>
              <?php foreach (array_keys($categoryMap) as $dept): ?>
                <option value="<?= $dept ?>" <?= $formData['gender'] === $dept ? 'selected' : '' ?>><?= $dept ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="main_category">Main Category</label>
            <select name="main_category" id="main_category" class="admin-select" required>
              <!-- Populated by JavaScript based on Department -->
            </select>
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="subcategory">Subcategory</label>
            <select name="subcategory" id="subcategory" class="admin-select" required>
              <!-- Populated by JavaScript based on Main Category -->
            </select>
            <div id="custom-subcategory-wrap" style="display: none; margin-top: 8px;">
              <input
                type="text"
                id="custom_subcategory"
                name="custom_subcategory"
                class="admin-input"
                placeholder="Enter custom category e.g. Saree, Lehenga, Blazer..."
                value="<?= e($_POST['custom_subcategory'] ?? '') ?>"
              >
            </div>
            <?php if (!empty($errors['subcategory'])): ?>
              <span class="admin-error-text"><?= e($errors['subcategory']) ?></span>
            <?php endif; ?>
            <span class="admin-help-text">Storefront card label: <strong id="card-label-preview" style="color: var(--admin-primary); text-transform: uppercase;"><?= e($formData['subcategory']) ?></strong></span>
          </div>
        </div>
      </div>

      <!-- Image Upload Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h3><i class="fa-solid fa-image" style="color:var(--admin-primary); margin-right:8px;"></i> Product Image</h3>
        </div>
        <div class="admin-card-body">
          <div class="admin-form-group">
            <!-- Current Product Image Preview -->
            <div style="margin-bottom: 12px; text-align: center;">
              <span style="font-size: 12px; color: var(--admin-text-muted); display: block; margin-bottom: 6px;">Current Image</span>
              <img 
                src="<?= product_image_url($product['image'] ?? '') ?>" 
                alt="<?= e($product['product_name']) ?>" 
                style="width: 140px; height: 170px; object-fit: cover; border-radius: 8px; border: 1px solid var(--admin-border); box-shadow: 0 2px 8px rgba(0,0,0,0.06);"
              >
            </div>

            <label class="admin-label">Replace Image <small style="color:var(--admin-text-muted); font-weight:normal;">(Leave blank to keep current)</small></label>
            <div class="admin-dropzone" id="image-dropzone" onclick="document.getElementById('image').click();">
              <i class="fa-solid fa-cloud-arrow-up"></i>
              <p>Click to select replacement image or drag &amp; drop</p>
              <span>WEBP, PNG, JPG, AVIF up to 6MB</span>
              <input type="file" name="image" id="image" accept="image/*" style="display:none;" onchange="previewProductImage(this);">
            </div>
            <?php if (isset($errors['image'])): ?>
              <span class="admin-error-text"><?= e($errors['image']) ?></span>
            <?php endif; ?>

            <!-- New Image Upload Preview -->
            <div id="image-preview-container" style="display:none; margin-top:14px; text-align:center;">
              <span style="font-size: 12px; color: var(--admin-text-muted); display: block; margin-bottom: 6px;">New Image Preview</span>
              <img id="image-preview" src="#" alt="New Preview" style="max-width:100%; max-height:200px; border-radius:8px; border:1px solid var(--admin-border); object-fit:cover;">
            </div>
          </div>
        </div>
      </div>

      <!-- Publishing Actions Card -->
      <div class="admin-card">
        <div class="admin-card-body" style="display:flex; flex-direction:column; gap:12px;">
          <button type="submit" class="btn-admin btn-admin-primary" style="width:100%; justify-content:center; padding:12px; font-size:15px;">
            <i class="fa-solid fa-floppy-disk"></i> Save Product Changes
          </button>
          <a href="<?= url('admin/products.php') ?>" class="btn-admin btn-admin-outline" style="width:100%; justify-content:center;">
            Cancel &amp; Return
          </a>
        </div>
      </div>

    </div>
  </div>
</form>

<script>
// Hierarchy Data
const categoryHierarchy = <?= json_encode($categoryMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const brandHierarchy = <?= json_encode($brandMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

const genderSelect = document.getElementById('gender');
const mainCatSelect = document.getElementById('main_category');
const subCatSelect = document.getElementById('subcategory');
const customWrap = document.getElementById('custom-subcategory-wrap');
const customInput = document.getElementById('custom_subcategory');
const cardLabelPreview = document.getElementById('card-label-preview');
const brandInput = document.getElementById('brand');
const brandQuickPills = document.getElementById('brand-quick-pills');
const brandSuggestLabel = document.getElementById('brand-suggest-label');

const initialMainCategory = <?= json_encode($formData['main_category']) ?>;
const initialSubcategory = <?= json_encode($formData['subcategory']) ?>;

function renderBrandSuggestions() {
  const gender = genderSelect.value;
  const main = mainCatSelect.value;
  const suggested = (brandHierarchy[gender] && brandHierarchy[gender][main]) ? brandHierarchy[gender][main] : [];
  const activeBrand = brandInput.value.trim().toLowerCase();

  brandSuggestLabel.textContent = suggested.length
    ? `Top Brands for ${gender} › ${main} (click to fill or write any custom brand):`
    : 'Write a brand name above or choose from suggestions:';

  if (suggested.length) {
    brandInput.placeholder = `Write brand or pick: ${suggested.join(', ')}`;
  }

  brandQuickPills.innerHTML = '';
  suggested.forEach(brandName => {
    const btn = document.createElement('button');
    btn.type = 'button';
    const isSelected = activeBrand !== '' && activeBrand === brandName.toLowerCase();
    btn.textContent = brandName;
    btn.style.cssText = isSelected
      ? 'padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid var(--admin-primary); background: var(--admin-primary); color: #FFFFFF; transition: all 0.15s ease;'
      : 'padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid var(--admin-primary-border, #D8CCF6); background: var(--admin-primary-light, #F0EBFB); color: var(--admin-primary); transition: all 0.15s ease;';
    btn.addEventListener('click', () => {
      brandInput.value = brandName;
      renderBrandSuggestions();
      syncCustomAndPreview();
    });
    brandQuickPills.appendChild(btn);
  });
}

function syncCustomAndPreview() {
  const isCustom = subCatSelect.value === '__custom__';
  customWrap.style.display = isCustom ? 'block' : 'none';
  customInput.required = isCustom;
  let subLabel = !isCustom
    ? (subCatSelect.value || 'Catalog')
    : (customInput.value.trim() || 'Custom');
  if (!isCustom) {
    customInput.value = '';
  }
  const brandText = brandInput.value.trim();
  cardLabelPreview.textContent = brandText
    ? `${subLabel.toUpperCase()} • ${brandText.toUpperCase()}`
    : subLabel.toUpperCase();
}

function updateMainCategories(selectedMain = null) {
  const gender = genderSelect.value;
  const mains = categoryHierarchy[gender] ? Object.keys(categoryHierarchy[gender]) : [];
  
  mainCatSelect.innerHTML = '';
  mains.forEach(main => {
    const opt = document.createElement('option');
    opt.value = main;
    opt.textContent = main;
    if (selectedMain && selectedMain === main) {
      opt.selected = true;
    }
    mainCatSelect.appendChild(opt);
  });

  updateSubcategories(selectedMain ? initialSubcategory : null);
  renderBrandSuggestions();
}

function updateSubcategories(selectedSub = null) {
  const gender = genderSelect.value;
  const main = mainCatSelect.value;
  const subs = (categoryHierarchy[gender] && categoryHierarchy[gender][main]) ? categoryHierarchy[gender][main] : [];

  subCatSelect.innerHTML = '';
  let matched = false;
  subs.forEach(sub => {
    const opt = document.createElement('option');
    opt.value = sub;
    opt.textContent = sub;
    if (selectedSub && selectedSub === sub) {
      opt.selected = true;
      matched = true;
    }
    subCatSelect.appendChild(opt);
  });

  const customOpt = document.createElement('option');
  customOpt.value = '__custom__';
  customOpt.textContent = '+ Custom Subcategory...';
  subCatSelect.appendChild(customOpt);

  if (selectedSub && !matched) {
    customOpt.selected = true;
    customInput.value = selectedSub;
  }

  syncCustomAndPreview();
}

genderSelect.addEventListener('change', () => {
  updateMainCategories();
});

mainCatSelect.addEventListener('change', () => {
  updateSubcategories();
  renderBrandSuggestions();
});

subCatSelect.addEventListener('change', syncCustomAndPreview);
customInput.addEventListener('input', syncCustomAndPreview);
brandInput.addEventListener('input', () => {
  renderBrandSuggestions();
  syncCustomAndPreview();
});

// Initialize on page load
updateMainCategories(initialMainCategory);

function previewProductImage(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const previewImg = document.getElementById('image-preview');
      const previewCont = document.getElementById('image-preview-container');
      previewImg.src = e.target.result;
      previewCont.style.display = 'block';
    }
    reader.readAsDataURL(input.files[0]);
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
