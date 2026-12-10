<?php
/**
 * Checkout & Order Processing Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

// Authentication required for final checkout
if (!is_logged_in()) {
    redirect('login.php?redirect=checkout.php', 'Please log in or create an account to proceed to checkout.', 'warning');
}

$user = current_user();
$userId = (int)$user['user_id'];

// Fetch current user's cart items from DB
$cartItems = [];
$subtotal = 0.00;

try {
    try {
        $stmt = $pdo->prepare("
            SELECT ci.cart_item_id, ci.quantity, ci.product_id, ci.selected_color, ci.selected_size,
                   p.product_name, p.price, p.stock, p.image,
                   c.category_name,
                   (ci.quantity * p.price) AS line_total
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.product_id
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE ci.user_id = :user_id
            ORDER BY ci.added_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        $cartItems = $stmt->fetchAll();
    } catch (PDOException $eVarFetch) {
        $stmt = $pdo->prepare("
            SELECT ci.cart_item_id, ci.quantity, ci.product_id, '' AS selected_color, '' AS selected_size,
                   p.product_name, p.price, p.stock, p.image,
                   c.category_name,
                   (ci.quantity * p.price) AS line_total
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.product_id
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE ci.user_id = :user_id
            ORDER BY ci.added_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        $cartItems = $stmt->fetchAll();
    }

    foreach ($cartItems as $item) {
        $subtotal += (float)$item['line_total'];
    }
} catch (PDOException $e) {
    error_log("Checkout cart fetch error: " . $e->getMessage());
    redirect('cart.php', 'Could not load your shopping cart.', 'error');
}

if (empty($cartItems)) {
    redirect('cart.php', 'Your cart is empty. Add items before checking out.', 'warning');
}

// Compute Shipping and Total
$shippingFee = ($subtotal >= 999.00) ? 0.00 : 99.00;
$grandTotal = $subtotal + $shippingFee;

$errors = [];

// Handle Checkout Form Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();

    $name = trim($_POST['shipping_name'] ?? '');
    $phone = trim($_POST['shipping_phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');
    $city = trim($_POST['shipping_city'] ?? '');
    $state = trim($_POST['shipping_state'] ?? '');
    $zip = trim($_POST['shipping_zip'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'Cash on Delivery';

    if (empty($name)) {
        $errors['shipping_name'] = 'Recipient full name is required.';
    }
    if (empty($phone)) {
        $errors['shipping_phone'] = 'A contact phone number is required.';
    }
    if (empty($address)) {
        $errors['shipping_address'] = 'Street delivery address is required.';
    }
    if (empty($city)) {
        $errors['shipping_city'] = 'City is required.';
    }

    if (empty($errors)) {
        try {
            // Begin Atomic Database Transaction
            $pdo->beginTransaction();

            // 1. Re-verify live stock for all items
            foreach ($cartItems as $ci) {
                $stockStmt = $pdo->prepare("SELECT stock, product_name FROM products WHERE product_id = :id FOR UPDATE");
                $stockStmt->execute([':id' => $ci['product_id']]);
                $currProd = $stockStmt->fetch();

                if (!$currProd || $currProd['stock'] < $ci['quantity']) {
                    $pdo->rollBack();
                    redirect('cart.php', 'Stock changed for "' . e($currProd['product_name'] ?? 'product') . '". Please review your quantities.', 'error');
                }
            }

            // 2. Generate unique order number
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            // 3. Create record in orders table
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (
                    order_number, user_id, order_date, subtotal_amount, shipping_fee, total_amount,
                    status, shipping_name, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_zip,
                    payment_method, payment_status
                ) VALUES (
                    :order_number, :user_id, NOW(), :subtotal, :shipping_fee, :total,
                    'pending', :name, :phone, :address, :city, :state, :zip,
                    :payment_method, 'unpaid'
                )
            ");
            $orderStmt->execute([
                ':order_number'   => $orderNumber,
                ':user_id'        => $userId,
                ':subtotal'       => $subtotal,
                ':shipping_fee'   => $shippingFee,
                ':total'          => $grandTotal,
                ':name'           => $name,
                ':phone'          => $phone,
                ':address'        => $address,
                ':city'           => $city,
                ':state'          => $state,
                ':zip'            => $zip,
                ':payment_method' => $paymentMethod
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // 4. Create order_items and atomically deduct stock + increment sold_count
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price, selected_color, selected_size)
                VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price, :total_price, :selected_color, :selected_size)
            ");

            $stockDeductStmt = $pdo->prepare("
                UPDATE products 
                SET stock = stock - :qty1, sold_count = sold_count + :qty2 
                WHERE product_id = :id
            ");

            foreach ($cartItems as $ci) {
                $lineTotal = $ci['quantity'] * $ci['price'];
                try {
                    $itemStmt->execute([
                        ':order_id'       => $orderId,
                        ':product_id'     => $ci['product_id'],
                        ':product_name'   => $ci['product_name'],
                        ':quantity'       => $ci['quantity'],
                        ':unit_price'     => $ci['price'],
                        ':total_price'    => $lineTotal,
                        ':selected_color' => $ci['selected_color'] ?? null,
                        ':selected_size'  => $ci['selected_size'] ?? null
                    ]);
                } catch (PDOException $eItemExec) {
                    $fallbackItemStmt = $pdo->prepare("
                        INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price)
                        VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price, :total_price)
                    ");
                    $fallbackItemStmt->execute([
                        ':order_id'     => $orderId,
                        ':product_id'   => $ci['product_id'],
                        ':product_name' => $ci['product_name'],
                        ':quantity'     => $ci['quantity'],
                        ':unit_price'   => $ci['price'],
                        ':total_price'  => $lineTotal
                    ]);
                }

                $stockDeductStmt->execute([
                    ':qty1' => $ci['quantity'],
                    ':qty2' => $ci['quantity'],
                    ':id'   => $ci['product_id']
                ]);
            }

            // 5. Clear cart items
            $clearStmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :user_id");
            $clearStmt->execute([':user_id' => $userId]);

            if (isset($_SESSION['guest_cart'])) {
                unset($_SESSION['guest_cart']);
            }

            // Commit transaction
            $pdo->commit();

            redirect('order-success.php?order_id=' . $orderId, 'Your order has been placed successfully!', 'success');

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Order placement transaction error: " . $e->getMessage());
            $errors['general'] = 'Failed to process order. Please try again.';
        }
    }
}

$pageTitle = 'Secure Checkout — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div class="container">
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <a href="<?= url('cart.php') ?>">Cart</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <span class="current">Checkout</span>
    </div>
    <h1 class="page-title">
      <i class="fa-solid fa-shield-halved" style="color: var(--primary); margin-right: 0.5rem;"></i>
      Secure Checkout
    </h1>
    <p class="page-subtitle">Provide your delivery information and select your preferred payment option.</p>
  </div>
</div>

<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
  <?= render_flash() ?>

  <?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error">
      <i class="fa-solid fa-triangle-exclamation"></i> <?= e($errors['general']) ?>
    </div>
  <?php endif; ?>

  <div class="cart-layout-grid">
    <!-- Left: Delivery Address Form -->
    <div>
      <div style="background-color: #FFFFFF; border: 1px solid var(--border-light); border-radius: var(--radius-lg); padding: 2.25rem; box-shadow: var(--shadow-sm);">
        <h2 style="font-size: 1.35rem; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
          <i class="fa-solid fa-location-dot" style="color: var(--primary); margin-right: 0.5rem;"></i>
          Shipping &amp; Delivery Details
        </h2>

        <form action="<?= url('checkout.php') ?>" method="POST" id="checkout-form">
          <?= csrf_field() ?>

          <div class="form-group" style="margin-bottom: 1.25rem;">
            <label for="shipping_name" class="form-label">Recipient Full Name *</label>
            <input 
              type="text" 
              id="shipping_name" 
              name="shipping_name" 
              class="form-control <?= isset($errors['shipping_name']) ? 'is-invalid' : '' ?>" 
              value="<?= e($_POST['shipping_name'] ?? $user['name'] ?? '') ?>" 
              placeholder="e.g. Jane Doe"
              required
            >
            <?php if (isset($errors['shipping_name'])): ?>
              <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['shipping_name']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-group" style="margin-bottom: 1.25rem;">
            <label for="shipping_phone" class="form-label">Phone Number *</label>
            <input 
              type="tel" 
              id="shipping_phone" 
              name="shipping_phone" 
              class="form-control <?= isset($errors['shipping_phone']) ? 'is-invalid' : '' ?>" 
              value="<?= e($_POST['shipping_phone'] ?? $user['phone'] ?? '') ?>" 
              placeholder="+1 (555) 019-9234"
              required
            >
            <?php if (isset($errors['shipping_phone'])): ?>
              <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['shipping_phone']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-group" style="margin-bottom: 1.25rem;">
            <label for="shipping_address" class="form-label">Street Address *</label>
            <textarea 
              id="shipping_address" 
              name="shipping_address" 
              rows="3" 
              class="form-control <?= isset($errors['shipping_address']) ? 'is-invalid' : '' ?>" 
              placeholder="House/Apartment number, street name, and neighborhood..."
              required
            ><?= e($_POST['shipping_address'] ?? '') ?></textarea>
            <?php if (isset($errors['shipping_address'])): ?>
              <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['shipping_address']) ?></span>
            <?php endif; ?>
          </div>

          <div class="checkout-city-state-row" style="margin-bottom: 1.75rem;">
            <div class="form-group">
              <label for="shipping_city" class="form-label">City *</label>
              <input 
                type="text" 
                id="shipping_city" 
                name="shipping_city" 
                class="form-control <?= isset($errors['shipping_city']) ? 'is-invalid' : '' ?>" 
                value="<?= e($_POST['shipping_city'] ?? '') ?>" 
                placeholder="Springfield"
                required
              >
            </div>
            <div class="form-group">
              <label for="shipping_state" class="form-label">State / Province</label>
              <input 
                type="text" 
                id="shipping_state" 
                name="shipping_state" 
                class="form-control" 
                value="<?= e($_POST['shipping_state'] ?? '') ?>" 
                placeholder="Oregon"
              >
            </div>
            <div class="form-group">
              <label for="shipping_zip" class="form-label">Postal / ZIP</label>
              <input 
                type="text" 
                id="shipping_zip" 
                name="shipping_zip" 
                class="form-control" 
                value="<?= e($_POST['shipping_zip'] ?? '') ?>" 
                placeholder="97477"
              >
            </div>
          </div>

          <!-- Payment Method Selection -->
          <h2 style="font-size: 1.35rem; margin: 2rem 0 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-light);">
            <i class="fa-solid fa-credit-card" style="color: var(--primary); margin-right: 0.5rem;"></i>
            Payment Method
          </h2>

          <div style="background-color: var(--primary-light); border: 2px solid var(--primary); border-radius: var(--radius-md); padding: 1.25rem; display: flex; align-items: flex-start; gap: 1rem;">
            <input type="radio" name="payment_method" value="Cash on Delivery" checked style="margin-top: 0.25rem; accent-color: var(--primary);">
            <div>
              <strong style="color: var(--navy-dark); font-size: 1rem;">Cash on Delivery (COD)</strong>
              <p style="margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--text-main);">
                Pay with cash or card upon arrival of your package. No advance payment required.
              </p>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Right: Order Items & Subtotal Review -->
    <aside>
      <div class="cart-summary-card">
        <h2 class="summary-title">Order Overview (<?= count($cartItems) ?> Items)</h2>

        <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem; max-height: 280px; overflow-y: auto;">
          <?php foreach ($cartItems as $item): ?>
            <div style="display: flex; align-items: center; gap: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-subtle);">
              <img src="<?= product_image_url($item['image']) ?>" alt="<?= e($item['product_name']) ?>" style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; background: #f1f5f9;">
              <div style="flex: 1; min-width: 0;">
                <div style="font-size: 0.85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($item['product_name']) ?></div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">Qty: <?= (int)$item['quantity'] ?> &times; <?= format_price($item['price']) ?></div>
              </div>
              <div style="font-size: 0.9rem; font-weight: 700; color: var(--navy-dark);"><?= format_price($item['line_total']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="summary-row">
          <span>Items Subtotal:</span>
          <span><?= format_price($subtotal) ?></span>
        </div>

        <div class="summary-row">
          <span>Shipping Fee:</span>
          <span>
            <?php if ($shippingFee == 0): ?>
              <strong style="color: var(--success);">FREE</strong>
            <?php else: ?>
              <?= format_price($shippingFee) ?>
            <?php endif; ?>
          </span>
        </div>

        <div class="summary-row grand-total">
          <span>Amount to Pay:</span>
          <span class="amount"><?= format_price($grandTotal) ?></span>
        </div>

        <div style="margin-top: 1.75rem;">
          <button type="submit" form="checkout-form" class="btn btn-primary btn-block btn-lg">
            <i class="fa-solid fa-check"></i> Place Order Now
          </button>
        </div>

        <div style="margin-top: 1.25rem; font-size: 0.775rem; color: var(--text-muted); text-align: center; line-height: 1.5;">
          By placing your order, you agree to Wishlist Store's terms and conditions. Stock is reserved immediately upon placement.
        </div>
      </div>
    </aside>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
