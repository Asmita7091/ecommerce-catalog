<?php
/**
 * Administrator Add New Product Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'add-product';
$pageTitle = 'Add New Product';

require_once __DIR__ . '/includes/header.php';

$errors = [];
$formData = [
    'product_name'      => '',
    'brand'             => '',
    'gender'            => 'Women',
    'main_category'     => 'Western Wear',
    'subcategory'       => 'Dresses',
    'colors'            => '#BE185D,#047857,#1E293B,#D2B48C',
    'sizes'             => 'XS,S,M,L,XL,XXL',
    'price'             => '',
    'original_price'    => '',
    'stock'             => '25',
    'badge'             => 'New',
    'short_description' => '',
    'description'       => '',
    'is_featured'       => 0,
    'is_new_arrival'    => 1,
    'is_best_seller'    => 0,
    'is_trending'       => 0,
];

// Department, Subcategory & Top Brands Hierarchy (synced with database)
$categoryMap = get_admin_category_hierarchy($pdo);
$brandMap = get_admin_brand_hierarchy($pdo);
$allCatalogBrands = get_all_catalog_brands($pdo);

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

    // Image Upload Handling
    $imagePath = null;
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
    } else {
        // Fallback default image or placeholder
        $imagePath = 'products_2/Womens/Westen Wear/westen Dress_1.webp';
    }

    // If validation passed, insert into database
    if (empty($errors)) {
        try {
            // Defensive check for slugify helper
            if (!function_exists('slugify')) {
                function slugify(string $text): string
                {
                    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
                    if (function_exists('iconv')) {
                        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
                    }
                    $text = preg_replace('~[^-\w]+~', '', $text);
                    $text = trim($text, '-');
                    $text = preg_replace('~-+~', '-', $text);
                    $text = strtolower($text);
                    return empty($text) ? 'item-' . time() : $text;
                }
            }

            // Generate clean slug
            $baseSlug = slugify($formData['product_name']);
            $slug = $baseSlug;
            $slugSuffix = 1;
            while (true) {
                $chk = $pdo->prepare("SELECT product_id FROM products WHERE slug = :s LIMIT 1");
                $chk->execute([':s' => $slug]);
                if (!$chk->fetch()) break;
                $slug = $baseSlug . '-' . (++$slugSuffix);
            }

            // Resolve exact 3rd-level Subcategory ID in categories table (auto-creates if custom)
            $catId = resolve_product_category_id(
                $pdo,
                $formData['gender'],
                $formData['main_category'],
                $formData['subcategory']
            );

            $shortDesc = $formData['short_description'] ?: mb_strimwidth(strip_tags($formData['description']), 0, 160, '...');
            $finalColors = $formData['colors'] !== ''
                ? $formData['colors']
                : implode(',', get_color_presets_for_dress($formData['gender'], $formData['main_category'], $formData['subcategory'], $formData['product_name']));
            $finalSizes = $formData['sizes'] !== ''
                ? $formData['sizes']
                : implode(',', get_sizes_for_product_category($formData['gender'], $formData['main_category'], $formData['subcategory'], $formData['product_name']));

            $insStmt = $pdo->prepare("
                INSERT INTO products (
                    category_id, gender, main_category, subcategory, brand, colors, sizes, product_name, slug,
                    description, short_description, price, original_price, stock, sold_count,
                    badge, rating, review_count, is_featured, is_trending, is_best_seller, is_new_arrival,
                    image, created_at, updated_at
                ) VALUES (
                    :category_id, :gender, :main_category, :subcategory, :brand, :colors, :sizes, :product_name, :slug,
                    :description, :short_description, :price, :original_price, :stock, 0,
                    :badge, 5.00, 0, :is_featured, :is_trending, :is_best_seller, :is_new_arrival,
                    :image, NOW(), NOW()
                )
            ");

            $insStmt->execute([
                ':category_id'       => $catId,
                ':gender'            => $formData['gender'],
                ':main_category'     => $formData['main_category'],
                ':subcategory'       => $formData['subcategory'],
                ':brand'             => $formData['brand'] !== '' ? $formData['brand'] : null,
                ':colors'            => $finalColors,
                ':sizes'             => $finalSizes,
                ':product_name'      => $formData['product_name'],
                ':slug'              => $slug,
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
            ]);

            $newId = (int)$pdo->lastInsertId();

            set_flash('success', "Product \"{$formData['product_name']}\" added successfully to catalog!");
            redirect('admin/products.php');

        } catch (PDOException $e) {
            error_log("Add product database error: " . $e->getMessage());
            $errors['general'] = 'Database error while saving new product: ' . $e->getMessage();
        }
    }
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Create New Product</h1>
    <p>Add a new fashion item to your store. It will immediately appear on the customer storefront.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/products.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-arrow-left"></i> Back to Products
    </a>
  </div>
</div>

<?php if (!empty($errors['general'])): ?>
  <div style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FCA5A5; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600;">
    <i class="fa-solid fa-triangle-exclamation"></i> <?= e($errors['general']) ?>
  </div>
<?php endif; ?>

<form action="<?= url('admin/add-product.php') ?>" method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="admin-grid-2">
    <!-- Left Column: Primary Product Details & Hierarchy -->
    <div>
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-title">
            <i class="fa-solid fa-pen-nib"></i>
            <span>Basic Information</span>
          </div>
        </div>

        <!-- Product Name -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="product_name">Product Title / Name *</label>
          <input 
            type="text" 
            id="product_name" 
            name="product_name" 
            class="admin-form-control" 
            placeholder="e.g. Women's Floral Print Chiffon A-Line Maxi Dress" 
            value="<?= e($formData['product_name']) ?>" 
            required
          >
          <?php if (!empty($errors['product_name'])): ?>
            <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['product_name']) ?></p>
          <?php endif; ?>
        </div>

        <!-- Brand Name (Type custom OR quick-pick Department Top Brand) -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="brand-input">Brand Name</label>
          <input
            type="text"
            id="brand-input"
            name="brand"
            list="brand-suggestions"
            class="admin-form-control"
            placeholder="Write brand name e.g. Zara, Biba, Manyavar, Levi's..."
            value="<?= e($formData['brand']) ?>"
            maxlength="100"
            autocomplete="off"
          >
          <datalist id="brand-suggestions">
            <?php foreach ($allCatalogBrands as $bOpt): ?>
              <option value="<?= e($bOpt) ?>">
            <?php endforeach; ?>
          </datalist>
          <div style="margin-top: 0.45rem; font-size: 0.75rem; color: var(--admin-text-muted);">
            <span id="brand-suggest-label">Top Brands (click to select or type your own above):</span>
            <div id="brand-quick-pills" style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.35rem;"></div>
          </div>
          <?php if (!empty($errors['brand'])): ?>
            <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['brand']) ?></p>
          <?php endif; ?>
        </div>

        <!-- Short Description -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="short_description">Short Summary / Tagline</label>
          <input 
            type="text" 
            id="short_description" 
            name="short_description" 
            class="admin-form-control" 
            placeholder="Brief 1-sentence product highlight for cards and previews..." 
            value="<?= e($formData['short_description']) ?>"
          >
        </div>

        <!-- Full Description -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="description">Full Product Description *</label>
          <textarea 
            id="description" 
            name="description" 
            rows="6" 
            class="admin-form-control" 
            placeholder="Detailed product specifications, fabric composition, fit instructions, style recommendations..." 
            required
          ><?= e($formData['description']) ?></textarea>
          <?php if (!empty($errors['description'])): ?>
            <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['description']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Pricing & Inventory Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-title">
            <i class="fa-solid fa-indian-rupee-sign"></i>
            <span>Pricing &amp; Inventory</span>
          </div>
        </div>

        <div class="admin-form-row">
          <div class="admin-form-group">
            <label class="admin-form-label" for="price">Selling Price (₹) *</label>
            <input 
              type="number" 
              step="0.01" 
              id="price" 
              name="price" 
              class="admin-form-control" 
              placeholder="e.g. 1499.00" 
              value="<?= e($formData['price']) ?>" 
              required
            >
            <?php if (!empty($errors['price'])): ?>
              <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['price']) ?></p>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-form-label" for="original_price">Original / MRP Price (₹)</label>
            <input 
              type="number" 
              step="0.01" 
              id="original_price" 
              name="original_price" 
              class="admin-form-control" 
              placeholder="e.g. 1999.00 (Optional for discount % badge)" 
              value="<?= e($formData['original_price']) ?>"
            >
            <?php if (!empty($errors['original_price'])): ?>
              <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['original_price']) ?></p>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-form-label" for="stock">Available Stock Units *</label>
            <input 
              type="number" 
              id="stock" 
              name="stock" 
              class="admin-form-control" 
              placeholder="25" 
              value="<?= e($formData['stock']) ?>" 
              required
            >
            <?php if (!empty($errors['stock'])): ?>
              <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['stock']) ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php
      $variantGenderId = 'gender-select';
      $variantMainId = 'main-category-select';
      $variantSubId = 'subcategory-select';
      $variantCustomSubId = 'custom-subcategory-input';
      $variantTitleId = 'product_name';
      $variantInputClass = 'admin-form-control';
      require __DIR__ . '/includes/product-variants-card.php';
      ?>
    </div>

    <!-- Right Column: Hierarchy, Badges, Image Upload & Visibility -->
    <div>
      <!-- Category & Subcategory Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-title">
            <i class="fa-solid fa-sitemap"></i>
            <span>Department &amp; Category</span>
          </div>
        </div>

        <!-- Gender Department -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="gender-select">Department *</label>
          <select id="gender-select" name="gender" class="admin-form-control" required>
            <?php foreach (array_keys($categoryMap) as $g): ?>
              <option value="<?= $g ?>" <?= $formData['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Main Category -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="main-category-select">Main Category *</label>
          <select id="main-category-select" name="main_category" class="admin-form-control" required>
            <!-- Dynamically populated via JS -->
          </select>
        </div>

        <!-- Subcategory -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="subcategory-select">Subcategory *</label>
          <select id="subcategory-select" name="subcategory" class="admin-form-control" required>
            <!-- Dynamically populated via JS -->
          </select>
          <div id="custom-subcategory-wrap" style="display: none; margin-top: 0.6rem;">
            <input
              type="text"
              id="custom-subcategory-input"
              name="custom_subcategory"
              class="admin-form-control"
              placeholder="Enter custom category e.g. Saree, Lehenga, Blazer..."
              value="<?= e($_POST['custom_subcategory'] ?? '') ?>"
            >
          </div>
          <?php if (!empty($errors['subcategory'])): ?>
            <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.3rem;"><?= e($errors['subcategory']) ?></p>
          <?php endif; ?>
          <div style="margin-top: 0.5rem; font-size: 0.75rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.4rem;">
            <span>Storefront card label:</span>
            <strong id="card-label-preview" style="color: var(--admin-primary); text-transform: uppercase; letter-spacing: 0.5px;"><?= e($formData['subcategory']) ?></strong>
          </div>
        </div>

        <!-- Product Badge -->
        <div class="admin-form-group">
          <label class="admin-form-label" for="badge">Card Badge Tag</label>
          <select id="badge" name="badge" class="admin-form-control">
            <option value="" <?= $formData['badge'] === '' ? 'selected' : '' ?>>None</option>
            <option value="New" <?= $formData['badge'] === 'New' ? 'selected' : '' ?>>New</option>
            <option value="Hot" <?= $formData['badge'] === 'Hot' ? 'selected' : '' ?>>Hot</option>
            <option value="Best Seller" <?= $formData['badge'] === 'Best Seller' ? 'selected' : '' ?>>Best Seller</option>
            <option value="Popular" <?= $formData['badge'] === 'Popular' ? 'selected' : '' ?>>Popular</option>
            <option value="Sale" <?= $formData['badge'] === 'Sale' ? 'selected' : '' ?>>Sale</option>
          </select>
        </div>
      </div>

      <!-- Image Upload Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-title">
            <i class="fa-solid fa-image"></i>
            <span>Product Image</span>
          </div>
        </div>

        <div class="admin-form-group">
          <label class="admin-form-label">Upload Featured Photo</label>
          <div class="image-upload-dropzone" onclick="document.getElementById('product-image-file').click();">
            <div class="dropzone-icon">
              <i class="fa-solid fa-cloud-arrow-up"></i>
            </div>
            <strong style="color: var(--admin-primary); font-size: 0.9rem;">Click to browse image file</strong>
            <p style="font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 0.25rem;">Supports JPG, PNG, WEBP, AVIF (Max 6MB)</p>
          </div>

          <input 
            type="file" 
            id="product-image-file" 
            name="image" 
            class="admin-image-input" 
            data-preview-target="product-image-preview" 
            accept="image/jpeg,image/png,image/webp,image/avif,image/jpg" 
            style="display: none;"
          >

          <!-- Live Preview Box -->
          <div style="display: flex; align-items: center; gap: 1rem; margin-top: 1rem;">
            <div class="image-preview-box" id="product-image-preview">
              <span style="font-size: 0.75rem; color: #94A3B8; text-align: center; padding: 0.5rem;">
                No file chosen
              </span>
            </div>
            <div style="font-size: 0.78rem; color: var(--admin-text-muted);">
              Recommended ratio: <strong>3:4 vertical portrait</strong> (e.g. 750 &times; 1000px) for best clothing representation without cropping.
            </div>
          </div>

          <?php if (!empty($errors['image'])): ?>
            <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.4rem;"><?= e($errors['image']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Store Visibility & Placement Card -->
      <div class="admin-card">
        <div class="admin-card-header">
          <div class="admin-card-title">
            <i class="fa-solid fa-bullhorn"></i>
            <span>Homepage &amp; Storefront Promotion</span>
          </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
          <label style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.86rem; cursor: pointer;">
            <input type="checkbox" name="is_featured" value="1" <?= $formData['is_featured'] ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: var(--admin-primary);">
            <span><strong>Featured Product</strong> — Show in Featured Products grid</span>
          </label>

          <label style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.86rem; cursor: pointer;">
            <input type="checkbox" name="is_new_arrival" value="1" <?= $formData['is_new_arrival'] ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: var(--admin-primary);">
            <span><strong>New Arrival</strong> — Display in New Arrivals collection</span>
          </label>

          <label style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.86rem; cursor: pointer;">
            <input type="checkbox" name="is_best_seller" value="1" <?= $formData['is_best_seller'] ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: var(--admin-primary);">
            <span><strong>Best Seller</strong> — Include in Top Best Sellers section</span>
          </label>

          <label style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.86rem; cursor: pointer;">
            <input type="checkbox" name="is_trending" value="1" <?= $formData['is_trending'] ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: var(--admin-primary);">
            <span><strong>Trending</strong> — Showcase in Trending Picks strip</span>
          </label>
        </div>

        <div style="margin-top: 1.5rem; border-top: 1px solid var(--admin-border); padding-top: 1.25rem;">
          <button type="submit" class="btn-admin btn-admin-primary" style="width: 100%; justify-content: center; padding: 0.75rem; font-size: 0.95rem;">
            <i class="fa-solid fa-cloud-arrow-up"></i> Save &amp; Publish Product
          </button>
        </div>
      </div>
    </div>
  </div>
</form>

<!-- Cascading Hierarchy Dropdown Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const categoryMap = <?= json_encode($categoryMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const brandMap = <?= json_encode($brandMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const genderSelect = document.getElementById('gender-select');
  const mainCatSelect = document.getElementById('main-category-select');
  const subCatSelect = document.getElementById('subcategory-select');
  const customWrap = document.getElementById('custom-subcategory-wrap');
  const customInput = document.getElementById('custom-subcategory-input');
  const cardLabelPreview = document.getElementById('card-label-preview');
  const brandInput = document.getElementById('brand-input');
  const brandQuickPills = document.getElementById('brand-quick-pills');
  const brandSuggestLabel = document.getElementById('brand-suggest-label');

  const initialMain = <?= json_encode($formData['main_category']) ?>;
  const initialSub = <?= json_encode($formData['subcategory']) ?>;

  function renderBrandSuggestions() {
    const currentGender = genderSelect.value;
    const currentMain = mainCatSelect.value;
    const suggested = (brandMap[currentGender] && brandMap[currentGender][currentMain]) || [];
    const activeBrand = brandInput.value.trim().toLowerCase();

    brandSuggestLabel.textContent = suggested.length
      ? `Top Brands for ${currentGender} › ${currentMain} (click to fill or write any custom brand):`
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
        ? 'padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.74rem; font-weight: 600; cursor: pointer; border: 1px solid var(--admin-primary); background: var(--admin-primary); color: #FFFFFF; transition: all 0.15s ease;'
        : 'padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.74rem; font-weight: 600; cursor: pointer; border: 1px solid var(--admin-primary-border, #D8CCF6); background: var(--admin-primary-light, #F0EBFB); color: var(--admin-primary); transition: all 0.15s ease;';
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

  function updateMainCategories(preferredMain = null, preferredSub = null) {
    const currentGender = genderSelect.value;
    const mains = Object.keys(categoryMap[currentGender] || {});

    mainCatSelect.innerHTML = '';
    mains.forEach(m => {
      const opt = document.createElement('option');
      opt.value = m;
      opt.textContent = m;
      if (preferredMain && m === preferredMain) opt.selected = true;
      mainCatSelect.appendChild(opt);
    });

    updateSubcategories(preferredSub);
    renderBrandSuggestions();
  }

  function updateSubcategories(preferredSub = null) {
    const currentGender = genderSelect.value;
    const currentMain = mainCatSelect.value;
    const subs = (categoryMap[currentGender] && categoryMap[currentGender][currentMain]) || [];

    subCatSelect.innerHTML = '';
    let matched = false;
    subs.forEach(s => {
      const opt = document.createElement('option');
      opt.value = s;
      opt.textContent = s;
      if (preferredSub && s === preferredSub) {
        opt.selected = true;
        matched = true;
      }
      subCatSelect.appendChild(opt);
    });

    const customOpt = document.createElement('option');
    customOpt.value = '__custom__';
    customOpt.textContent = '+ Custom Subcategory...';
    subCatSelect.appendChild(customOpt);

    if (preferredSub && !matched) {
      customOpt.selected = true;
      customInput.value = preferredSub;
    }

    syncCustomAndPreview();
  }

  genderSelect.addEventListener('change', () => updateMainCategories());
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

  // Initialize
  updateMainCategories(initialMain, initialSub);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
