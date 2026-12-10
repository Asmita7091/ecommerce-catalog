<?php
/**
 * Shopping Cart Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

// Handle Cart Actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();
    $action = $_POST['action'] ?? '';
    $userId = current_user_id();

    // 1. ADD ITEM TO CART
    if ($action === 'add') {
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $selectedColor = trim($_POST['color'] ?? $_POST['selected_color'] ?? '');
        $selectedSize = trim($_POST['size'] ?? $_POST['selected_size'] ?? '');

        // Fetch product and real-time stock
        $stmt = $pdo->prepare("SELECT product_id, product_name, price, stock FROM products WHERE product_id = :id");
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) {
            redirect('products.php', 'The selected product does not exist.', 'error');
        }

        if ($product['stock'] <= 0) {
            redirect('product-details.php?id=' . $productId, 'Sorry, "' . e($product['product_name']) . '" is currently out of stock.', 'error');
        }

        $savedToDb = false;
        if (is_logged_in()) {
            try {
                $existing = false;
                $hasVariantCols = true;
                try {
                    // Check if product with exact variant already exists in user's cart in MySQL
                    $cartStmt = $pdo->prepare("
                        SELECT cart_item_id, quantity 
                        FROM cart_items 
                        WHERE user_id = :user_id 
                          AND product_id = :product_id 
                          AND (
                            (selected_color = :color OR (:color = '' AND selected_color IS NULL)) 
                            AND 
                            (selected_size = :size OR (:size = '' AND selected_size IS NULL))
                          )
                        LIMIT 1
                    ");
                    $cartStmt->execute([
                        ':user_id'    => $userId,
                        ':product_id' => $productId,
                        ':color'      => $selectedColor,
                        ':size'       => $selectedSize
                    ]);
                    $existing = $cartStmt->fetch();
                } catch (PDOException $eVar) {
                    // Fallback for database schema without variant columns
                    $hasVariantCols = false;
                    $cartStmt = $pdo->prepare("
                        SELECT cart_item_id, quantity 
                        FROM cart_items 
                        WHERE user_id = :user_id 
                          AND product_id = :product_id 
                        LIMIT 1
                    ");
                    $cartStmt->execute([
                        ':user_id'    => $userId,
                        ':product_id' => $productId
                    ]);
                    $existing = $cartStmt->fetch();
                }

                if ($existing) {
                    $newQuantity = $existing['quantity'] + $quantity;
                    if ($newQuantity > $product['stock']) {
                        $newQuantity = $product['stock'];
                        $msg = 'Quantity capped at maximum available stock (' . $product['stock'] . ') for ' . e($product['product_name']) . '.';
                        $msgType = 'warning';
                    } else {
                        $msg = 'Updated quantity for ' . e($product['product_name']) . ' in your cart.';
                        $msgType = 'success';
                    }
                    $upStmt = $pdo->prepare("UPDATE cart_items SET quantity = :quantity WHERE cart_item_id = :id");
                    $upStmt->execute([':quantity' => $newQuantity, ':id' => $existing['cart_item_id']]);
                } else {
                    if ($quantity > $product['stock']) {
                        $quantity = $product['stock'];
                    }

                    if ($hasVariantCols) {
                        try {
                            $insStmt = $pdo->prepare("
                                INSERT INTO cart_items (user_id, product_id, quantity, selected_color, selected_size) 
                                VALUES (:user_id, :product_id, :quantity, :color, :size)
                            ");
                            $insStmt->execute([
                                ':user_id'    => $userId,
                                ':product_id' => $productId,
                                ':quantity'   => $quantity,
                                ':color'      => $selectedColor !== '' ? $selectedColor : null,
                                ':size'       => $selectedSize !== '' ? $selectedSize : null
                            ]);
                        } catch (PDOException $eIns) {
                            $insStmt = $pdo->prepare("
                                INSERT INTO cart_items (user_id, product_id, quantity) 
                                VALUES (:user_id, :product_id, :quantity)
                            ");
                            $insStmt->execute([
                                ':user_id'    => $userId,
                                ':product_id' => $productId,
                                ':quantity'   => $quantity
                            ]);
                        }
                    } else {
                        $insStmt = $pdo->prepare("
                            INSERT INTO cart_items (user_id, product_id, quantity) 
                            VALUES (:user_id, :product_id, :quantity)
                        ");
                        $insStmt->execute([
                            ':user_id'    => $userId,
                            ':product_id' => $productId,
                            ':quantity'   => $quantity
                        ]);
                    }
                    $msg = 'Added ' . e($product['product_name']) . ' to your cart.';
                    $msgType = 'success';
                }
                $savedToDb = true;
            } catch (PDOException $eDbCart) {
                // If foreign key constraint or user issue occurs, purge invalid session and fall back to guest session cart
                error_log("Cart DB exception (user_id: {$userId}): " . $eDbCart->getMessage());
                unset($_SESSION['user']);
                $savedToDb = false;
            }
        }

        if (!$savedToDb) {
            // Guest Session Cart
            if (!isset($_SESSION['guest_cart'])) {
                $_SESSION['guest_cart'] = [];
            }
            $cartKey = $productId . ($selectedColor !== '' ? ('_' . substr(md5($selectedColor), 0, 6)) : '') . ($selectedSize !== '' ? ('_' . substr(md5($selectedSize), 0, 6)) : '');
            
            $currentQty = 0;
            if (isset($_SESSION['guest_cart'][$cartKey])) {
                $currentQty = is_array($_SESSION['guest_cart'][$cartKey]) ? (int)$_SESSION['guest_cart'][$cartKey]['quantity'] : (int)$_SESSION['guest_cart'][$cartKey];
            }
            
            $newQuantity = $currentQty + $quantity;
            if ($newQuantity > $product['stock']) {
                $newQuantity = $product['stock'];
                $msg = 'Quantity capped at maximum available stock (' . $product['stock'] . ').';
                $msgType = 'warning';
            } else {
                $msg = 'Added ' . e($product['product_name']) . ' to your cart.';
                $msgType = 'success';
            }
            
            $_SESSION['guest_cart'][$cartKey] = [
                'product_id' => $productId,
                'quantity'   => $newQuantity,
                'color'      => $selectedColor,
                'size'       => $selectedSize
            ];
        }

        redirect('cart.php', $msg, $msgType);
    }

    // 2. UPDATE QUANTITY
    if ($action === 'update') {
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $cartItemId = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
        $itemKey = trim($_POST['item_key'] ?? (string)$productId);

        if (isset($_POST['step'])) {
            $baseQty = (int)($_POST['quantity'] ?? 1);
            if ($_POST['step'] === 'dec') {
                $quantity = max(1, $baseQty - 1);
            } elseif ($_POST['step'] === 'inc') {
                $quantity = $baseQty + 1;
            } else {
                $quantity = $baseQty;
            }
        } elseif (isset($_POST['change_qty']) && $_POST['change_qty'] !== '') {
            $quantity = (int)$_POST['change_qty'];
        } else {
            $quantity = (int)($_POST['quantity'] ?? 1);
        }

        if ($quantity <= 0) {
            // Remove
            if (is_logged_in() && $cartItemId > 0) {
                $del = $pdo->prepare("DELETE FROM cart_items WHERE cart_item_id = :id AND user_id = :uid");
                $del->execute([':id' => $cartItemId, ':uid' => $userId]);
            } else {
                unset($_SESSION['guest_cart'][$itemKey]);
            }
            redirect('cart.php', 'Item removed from your cart.', 'info');
        } else {
            // Check stock
            $stmt = $pdo->prepare("SELECT stock, product_name FROM products WHERE product_id = :id");
            $stmt->execute([':id' => $productId]);
            $product = $stmt->fetch();

            if ($product) {
                if ($quantity > $product['stock']) {
                    $quantity = $product['stock'];
                    set_flash('warning', 'Quantity capped at available stock (' . $product['stock'] . ').');
                } else {
                    set_flash('success', 'Cart updated successfully.');
                }

                if (is_logged_in() && $cartItemId > 0) {
                    $up = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE cart_item_id = :id AND user_id = :uid");
                    $up->execute([':qty' => $quantity, ':id' => $cartItemId, ':uid' => $userId]);
                } else {
                    if (isset($_SESSION['guest_cart'][$itemKey])) {
                        if (is_array($_SESSION['guest_cart'][$itemKey])) {
                            $_SESSION['guest_cart'][$itemKey]['quantity'] = $quantity;
                        } else {
                            $_SESSION['guest_cart'][$itemKey] = $quantity;
                        }
                    }
                }
            }
            redirect('cart.php');
        }
    }

    // 3. REMOVE ITEM
    if ($action === 'remove') {
        $cartItemId = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
        $itemKey = trim($_POST['item_key'] ?? '');
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

        if (is_logged_in() && $cartItemId > 0) {
            $del = $pdo->prepare("DELETE FROM cart_items WHERE cart_item_id = :id AND user_id = :uid");
            $del->execute([':id' => $cartItemId, ':uid' => $userId]);
        } else {
            if ($itemKey !== '' && isset($_SESSION['guest_cart'][$itemKey])) {
                unset($_SESSION['guest_cart'][$itemKey]);
            } elseif ($productId > 0 && isset($_SESSION['guest_cart'][$productId])) {
                unset($_SESSION['guest_cart'][$productId]);
            }
        }
        redirect('cart.php', 'Item removed from your cart.', 'info');
    }

    // 4. CLEAR ENTIRE CART
    if ($action === 'clear') {
        if (is_logged_in()) {
            $delAll = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid");
            $delAll->execute([':uid' => $userId]);
        } else {
            unset($_SESSION['guest_cart']);
        }
        redirect('cart.php', 'Your shopping cart has been cleared.', 'info');
    }
}

// Fetch Cart Items for Display
$cartItems = [];
$subtotal = 0.00;

try {
    if (is_logged_in()) {
        try {
            $stmt = $pdo->prepare("
                SELECT ci.cart_item_id, ci.quantity, ci.product_id, ci.selected_color, ci.selected_size,
                       p.product_name, p.price, p.original_price, p.stock, p.image,
                       c.category_name,
                       (ci.quantity * p.price) AS line_total
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE ci.user_id = :user_id
                ORDER BY ci.added_at DESC
            ");
            $stmt->execute([':user_id' => current_user_id()]);
            $cartItems = $stmt->fetchAll();
        } catch (PDOException $eFetchVariants) {
            $stmt = $pdo->prepare("
                SELECT ci.cart_item_id, ci.quantity, ci.product_id, '' AS selected_color, '' AS selected_size,
                       p.product_name, p.price, p.original_price, p.stock, p.image,
                       c.category_name,
                       (ci.quantity * p.price) AS line_total
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE ci.user_id = :user_id
                ORDER BY ci.added_at DESC
            ");
            $stmt->execute([':user_id' => current_user_id()]);
            $cartItems = $stmt->fetchAll();
        }
    } else {
        if (!empty($_SESSION['guest_cart'])) {
            foreach ($_SESSION['guest_cart'] as $k => $item) {
                if (is_array($item)) {
                    $pId = (int)($item['product_id'] ?? 0);
                    $qty = max(1, (int)($item['quantity'] ?? 1));
                    $color = trim((string)($item['color'] ?? ''));
                    $size = trim((string)($item['size'] ?? ''));
                } else {
                    $pId = (int)$k;
                    $qty = max(1, (int)$item);
                    $color = '';
                    $size = '';
                }

                if ($pId <= 0) continue;

                $stmt = $pdo->prepare("
                    SELECT p.product_id, p.product_name, p.price, p.original_price, p.stock, p.image,
                           c.category_name
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.category_id
                    WHERE p.product_id = :id
                ");
                $stmt->execute([':id' => $pId]);
                $prod = $stmt->fetch();
                if ($prod) {
                    $prod['cart_item_id'] = 0;
                    $prod['item_key'] = (string)$k;
                    $prod['selected_color'] = $color;
                    $prod['selected_size'] = $size;
                    $prod['quantity'] = $qty;
                    $prod['line_total'] = $qty * (float)$prod['price'];
                    $cartItems[] = $prod;
                }
            }
        }
    }

    foreach ($cartItems as $item) {
        $subtotal += (float)$item['line_total'];
    }
} catch (PDOException $e) {
    error_log("Error fetching cart items: " . $e->getMessage());
    $cartItems = [];
}

// Shipping calculation (Free over ₹999, else ₹99)
$shippingFee = ($subtotal >= 999.00 || $subtotal == 0) ? 0.00 : 99.00;
$grandTotal = $subtotal + $shippingFee;

$pageTitle = 'Your Shopping Cart (' . count($cartItems) . ') — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div class="container">
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <span class="current">Shopping Cart</span>
    </div>
    <h1 class="page-title">
      <i class="fa-solid fa-cart-shopping" style="color: var(--primary); margin-right: 0.5rem;"></i>
      Shopping Cart
    </h1>
    <p class="page-subtitle">Review your selected items, adjust quantities, and proceed to secure checkout.</p>
  </div>
</div>

<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
  <?= render_flash() ?>

  <?php if (empty($cartItems)): ?>
    <div class="empty-state-card">
      <div class="empty-icon-circle">
        <i class="fa-solid fa-basket-shopping"></i>
      </div>
      <h2>Your Shopping Cart is Empty</h2>
      <p>Looks like you haven't added anything to your cart yet. Explore our featured collections, trending fashion, and everyday essentials!</p>
      <div style="margin-top: 1.5rem; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
        <a href="<?= url('products.php') ?>" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-bag-shopping"></i> Browse Catalog
        </a>
        <a href="<?= url('wishlist.php') ?>" class="btn btn-outline btn-lg">
          <i class="fa-solid fa-heart"></i> View Saved Wishlist
        </a>
      </div>
    </div>
  <?php else: ?>

    <div class="cart-layout-grid">
      <!-- Left: Cart Items Table -->
      <div>
        <div class="cart-table-wrapper">
          <table class="cart-table">
            <thead>
              <tr>
                <th style="width: 100px;">Product</th>
                <th>Details</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cartItems as $item): ?>
                <tr>
                  <td>
                    <a href="<?= url('product-details.php?id=' . $item['product_id']) ?>">
                      <img src="<?= product_image_url($item['image']) ?>" alt="<?= e($item['product_name']) ?>" class="cart-item-img">
                    </a>
                  </td>
                  <td>
                    <span class="cart-item-category"><?= e($item['category_name'] ?? 'General') ?></span>
                    <h3 class="cart-item-title">
                      <a href="<?= url('product-details.php?id=' . $item['product_id']) ?>">
                        <?= e($item['product_name']) ?>
                      </a>
                    </h3>
                    <?php if (!empty($item['selected_color']) || !empty($item['selected_size'])): ?>
                      <div style="font-size: 0.825rem; color: var(--secondary-purple); margin: 0.25rem 0; font-weight: 500; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <?php if (!empty($item['selected_color'])): ?>
                          <?php $cMeta = parse_color_variant((string)$item['selected_color']); ?>
                          <span style="display: inline-flex; align-items: center; gap: 4px;">
                            <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: <?= e($cMeta['hex']) ?>; border: 1px solid rgba(0,0,0,0.2);"></span>
                            Color: <strong><?= e($cMeta['name']) ?></strong>
                          </span>
                        <?php endif; ?>
                        <?php if (!empty($item['selected_color']) && !empty($item['selected_size'])): ?>
                          <span style="color: var(--text-light);">&bull;</span>
                        <?php endif; ?>
                        <?php if (!empty($item['selected_size'])): ?>
                          <span>Size: <strong><?= e($item['selected_size']) ?></strong></span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">
                      <?php if ($item['stock'] < $item['quantity']): ?>
                        <span style="color: var(--danger); font-weight: 700;"><i class="fa-solid fa-triangle-exclamation"></i> Only <?= $item['stock'] ?> in stock!</span>
                      <?php else: ?>
                        <span style="color: var(--success);"><i class="fa-solid fa-check"></i> In Stock</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <strong><?= format_price($item['price']) ?></strong>
                  </td>
                  <td>
                    <!-- Live Quantity Adjust Form -->
                    <form action="<?= url('cart.php') ?>" method="POST" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                      <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                      <input type="hidden" name="item_key" value="<?= e($item['item_key'] ?? '') ?>">

                      <div class="qty-control-group">
                        <button type="submit" name="step" value="dec" class="qty-btn" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?> title="Decrease" onclick="event.preventDefault(); let inp = this.form.querySelector('.qty-input'); if (inp && parseInt(inp.value) > 1) { inp.value = parseInt(inp.value) - 1; this.form.submit(); }">&minus;</button>
                        <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock'] ?>" class="qty-input" onchange="this.form.submit();">
                        <button type="submit" name="step" value="inc" class="qty-btn" <?= $item['quantity'] >= $item['stock'] ? 'disabled' : '' ?> title="Increase" onclick="event.preventDefault(); let inp = this.form.querySelector('.qty-input'); let max = parseInt(inp.max) || 999; if (inp && parseInt(inp.value) < max) { inp.value = parseInt(inp.value) + 1; this.form.submit(); }">&plus;</button>
                      </div>
                    </form>
                  </td>
                  <td>
                    <strong style="color: var(--primary); font-size: 1.05rem;">
                      <?= format_price($item['line_total']) ?>
                    </strong>
                  </td>
                  <td style="text-align: right;">
                    <form action="<?= url('cart.php') ?>" method="POST" style="display: inline-block;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                      <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                      <input type="hidden" name="item_key" value="<?= e($item['item_key'] ?? '') ?>">
                      <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Remove item" onclick="return confirm('Remove this item from your cart?');">
                        <i class="fa-solid fa-trash-can"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Table Bottom Actions -->
        <div style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
          <a href="<?= url('products.php') ?>" class="btn btn-outline">
            <i class="fa-solid fa-arrow-left"></i> Continue Shopping
          </a>

          <form action="<?= url('cart.php') ?>" method="POST" onsubmit="return confirm('Are you sure you want to clear your entire cart?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-ghost text-danger">
              <i class="fa-solid fa-trash"></i> Clear Entire Cart
            </button>
          </form>
        </div>
      </div>

      <!-- Right: Order Summary Card -->
      <aside>
        <div class="cart-summary-card">
          <h2 class="summary-title">Order Summary</h2>

          <div class="summary-row">
            <span>Items Subtotal:</span>
            <span><?= format_price($subtotal) ?></span>
          </div>

          <div class="summary-row">
            <span>Estimated Shipping:</span>
            <span>
              <?php if ($shippingFee == 0): ?>
                <strong style="color: var(--success);">FREE</strong>
              <?php else: ?>
                <?= format_price($shippingFee) ?>
              <?php endif; ?>
            </span>
          </div>

          <?php if ($subtotal < 999.00): ?>
            <div style="background-color: var(--primary-light); padding: 0.65rem 0.85rem; border-radius: var(--radius-sm); font-size: 0.8rem; color: var(--primary); margin: 0.75rem 0;">
              <i class="fa-solid fa-truck-fast"></i> Add <strong><?= format_price(999.00 - $subtotal) ?></strong> more for <strong>FREE Shipping</strong>!
            </div>
          <?php endif; ?>

          <div class="summary-row grand-total">
            <span>Grand Total:</span>
            <span class="amount"><?= format_price($grandTotal) ?></span>
          </div>

          <div style="margin-top: 1.5rem;">
            <a href="<?= url('checkout.php') ?>" class="btn btn-primary btn-block btn-lg">
              Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
            </a>
          </div>

          <div style="margin-top: 1.25rem; text-align: center; font-size: 0.8rem; color: var(--text-muted);">
            <i class="fa-solid fa-lock" style="color: var(--success);"></i> 256-Bit SSL Encrypted &amp; Verified Checkout
          </div>
        </div>
      </aside>
    </div>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
