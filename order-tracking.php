<?php
/**
 * Order Tracking Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$orderNumberInput = trim($_GET['order_number'] ?? $_POST['order_number'] ?? '');
$verifyInput = trim($_GET['verify'] ?? $_POST['verify'] ?? '');

$matchedOrder = null;
$orderItems = [];
$lookupError = null;

if (!empty($orderNumberInput)) {
    try {
        // Query by order_number or order_id
        if (is_logged_in() && empty($verifyInput)) {
            // Logged-in user tracking their own order
            $stmt = $pdo->prepare("
                SELECT * FROM orders 
                WHERE (order_number = :num OR order_id = :id) 
                  AND user_id = :uid
            ");
            $stmt->execute([
                ':num' => $orderNumberInput,
                ':id'  => is_numeric($orderNumberInput) ? (int)$orderNumberInput : 0,
                ':uid' => current_user_id()
            ]);
            $matchedOrder = $stmt->fetch();
        } else {
            // Public tracking requires matching email or phone
            $stmt = $pdo->prepare("
                SELECT o.*, u.email 
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE (o.order_number = :num OR o.order_id = :id)
                  AND (u.email = :verify1 OR o.shipping_phone = :verify2 OR o.shipping_phone LIKE :verify_wild)
            ");
            $stmt->execute([
                ':num'         => $orderNumberInput,
                ':id'          => is_numeric($orderNumberInput) ? (int)$orderNumberInput : 0,
                ':verify1'     => $verifyInput,
                ':verify2'     => $verifyInput,
                ':verify_wild' => '%' . preg_replace('/[^0-9]/', '', $verifyInput) . '%'
            ]);
            $matchedOrder = $stmt->fetch();
        }

        if ($matchedOrder) {
            $itemsStmt = $pdo->prepare("
                SELECT oi.*, p.image, p.slug
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = :oid
            ");
            $itemsStmt->execute([':oid' => $matchedOrder['order_id']]);
            $orderItems = $itemsStmt->fetchAll();
        } else {
            $lookupError = 'No matching order was found. Please verify your Order Number and associated Email or Phone.';
        }
    } catch (PDOException $e) {
        error_log("Order tracking error: " . $e->getMessage());
        $lookupError = 'A temporary database error occurred while tracking your order.';
    }
}

// Recent orders for logged-in user
$userRecentOrders = [];
if (is_logged_in() && empty($matchedOrder)) {
    try {
        $rStmt = $pdo->prepare("
            SELECT order_id, order_number, order_date, total_amount, status 
            FROM orders 
            WHERE user_id = :uid 
            ORDER BY order_date DESC 
            LIMIT 5
        ");
        $rStmt->execute([':uid' => current_user_id()]);
        $userRecentOrders = $rStmt->fetchAll();
    } catch (PDOException $e) {
        $userRecentOrders = [];
    }
}

$pageTitle = 'Track Your Order — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div class="container">
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <span class="current">Order Tracking</span>
    </div>
    <h1 class="page-title">
      <i class="fa-solid fa-truck-fast" style="color: var(--primary); margin-right: 0.5rem;"></i>
      Track Your Order
    </h1>
    <p class="page-subtitle">Check real-time fulfillment status, shipping progress, and delivery estimates.</p>
  </div>
</div>

<div class="container" style="padding-top: 2.5rem; padding-bottom: 5rem;">
  <?= render_flash() ?>

  <!-- Lookup Search Card -->
  <div class="tracking-lookup-box">
    <div class="tracking-lookup-inner">
      <h2><i class="fa-solid fa-magnifying-glass-location"></i> Enter Tracking Details</h2>
      <p>Enter your unique Order Number (e.g., <code>ORD-2026-1001</code>) and the email or phone number used at checkout.</p>

      <?php if ($lookupError): ?>
        <div class="alert alert-error" style="margin-bottom: 1.5rem;">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <span><?= e($lookupError) ?></span>
        </div>
      <?php endif; ?>

      <form action="<?= url('order-tracking.php') ?>" method="GET" class="tracking-form-grid">
        <div class="form-group">
          <label for="order_number" class="form-label">Order Number / ID *</label>
          <input 
            type="text" 
            id="order_number" 
            name="order_number" 
            class="form-control" 
            placeholder="e.g. ORD-2026-1001 or 1001" 
            value="<?= e($orderNumberInput) ?>" 
            required
          >
        </div>

        <div class="form-group">
          <label for="verify" class="form-label">Email or Phone Number <?= is_logged_in() ? '(Optional if logged in)' : '*' ?></label>
          <input 
            type="text" 
            id="verify" 
            name="verify" 
            class="form-control" 
            placeholder="e.g. customer@example.com or +1 555-019-9234" 
            value="<?= e($verifyInput) ?>"
            <?= !is_logged_in() ? 'required' : '' ?>
          >
        </div>

        <div class="form-group" style="display: flex; align-items: flex-end;">
          <button type="submit" class="btn btn-primary" style="width: 100%; height: 46px;">
            <i class="fa-solid fa-location-crosshairs"></i> Track Shipment
          </button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($matchedOrder): ?>
    <!-- Order Tracking Result Card -->
    <div class="tracking-result-card">
      <div class="tracking-result-header">
        <div>
          <span class="tracking-label">ORDER NUMBER</span>
          <h2 class="tracking-order-num"><?= e($matchedOrder['order_number'] ?: ('#ORD-' . $matchedOrder['order_id'])) ?></h2>
          <div class="tracking-meta-line">
            <span>Placed on: <strong><?= date('M d, Y - h:i A', strtotime($matchedOrder['order_date'])) ?></strong></span>
            <span>&bull;</span>
            <span>Payment: <strong><?= e($matchedOrder['payment_method']) ?> (<?= ucfirst(e($matchedOrder['payment_status'])) ?>)</strong></span>
          </div>
        </div>
        <div style="text-align: right;">
          <span class="tracking-label">STATUS</span>
          <div><?= get_status_badge($matchedOrder['status']) ?></div>
        </div>
      </div>

      <!-- Timeline Progress Steps -->
      <?php
      $status = strtolower($matchedOrder['status']);
      $isCancelled = ($status === 'cancelled');

      $steps = [
          'pending'   => ['label' => 'Order Placed', 'icon' => 'fa-solid fa-receipt', 'desc' => 'We received your order.'],
          'confirmed' => ['label' => 'Confirmed & Packed', 'icon' => 'fa-solid fa-box-check', 'desc' => 'Items packed and verified.'],
          'shipped'   => ['label' => 'On the Way', 'icon' => 'fa-solid fa-truck-fast', 'desc' => 'Dispatched with carrier.'],
          'delivered' => ['label' => 'Delivered', 'icon' => 'fa-solid fa-house-chimney-check', 'desc' => 'Package successfully delivered.']
      ];

      $statusRank = [
          'pending'   => 1,
          'confirmed' => 2,
          'processing'=> 2,
          'shipped'   => 3,
          'delivered' => 4,
          'cancelled' => 0
      ];

      $currentRank = $statusRank[$status] ?? 1;
      ?>

      <?php if ($isCancelled): ?>
        <div class="alert alert-danger" style="margin: 2rem 0;">
          <i class="fa-solid fa-ban"></i>
          <div>
            <strong>This order was cancelled.</strong>
            <p style="margin: 0.25rem 0 0; font-size: 0.9rem;">The items were returned to inventory. If you have questions, please reach out to our customer care team.</p>
          </div>
        </div>
      <?php else: ?>
        <div class="tracking-timeline-wrapper">
          <div class="tracking-timeline">
            <?php 
            $i = 1;
            foreach ($steps as $stepKey => $stepMeta): 
              $isDone = ($currentRank >= $i);
              $isActive = ($currentRank === $i);
            ?>
              <div class="timeline-step <?= $isDone ? 'step-done' : '' ?> <?= $isActive ? 'step-active' : '' ?>">
                <div class="step-icon-bubble">
                  <i class="<?= $stepMeta['icon'] ?>"></i>
                </div>
                <div class="step-title"><?= e($stepMeta['label']) ?></div>
                <div class="step-desc"><?= e($stepMeta['desc']) ?></div>
              </div>
            <?php 
              $i++;
            endforeach; 
            ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Order Details Summary Grid -->
      <div class="tracking-details-grid">
        <!-- Shipping Address -->
        <div class="detail-box">
          <h3><i class="fa-solid fa-location-dot"></i> Shipping Destination</h3>
          <p class="recipient-name"><strong><?= e($matchedOrder['shipping_name']) ?></strong></p>
          <p><?= nl2br(e($matchedOrder['shipping_address'])) ?></p>
          <?php if (!empty($matchedOrder['shipping_city'])): ?>
            <p><?= e($matchedOrder['shipping_city']) ?>, <?= e($matchedOrder['shipping_state'] ?? '') ?> <?= e($matchedOrder['shipping_zip'] ?? '') ?></p>
          <?php endif; ?>
          <p style="margin-top: 0.5rem;"><i class="fa-solid fa-phone" style="font-size: 0.85rem; color: var(--text-muted);"></i> <?= e($matchedOrder['shipping_phone']) ?></p>
        </div>

        <!-- Order Items Breakdown -->
        <div class="detail-box">
          <h3><i class="fa-solid fa-bag-shopping"></i> Items in this Order</h3>
          <div class="tracking-items-list">
            <?php foreach ($orderItems as $item): ?>
              <div class="tracking-item-row">
                <img src="<?= product_image_url($item['image']) ?>" alt="<?= e($item['product_name'] ?? '') ?>" class="tracking-item-thumb">
                <div class="tracking-item-info">
                  <div class="item-name"><?= e($item['product_name'] ?? 'Product') ?></div>
                  <div class="item-qty">Qty: <?= (int)$item['quantity'] ?> &times; <?= format_price($item['unit_price']) ?></div>
                </div>
                <div class="item-total"><?= format_price($item['total_price'] ?? ($item['unit_price'] * $item['quantity'])) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="tracking-total-summary">
            <div class="total-line">
              <span>Subtotal:</span>
              <span><?= format_price($matchedOrder['subtotal_amount'] > 0 ? $matchedOrder['subtotal_amount'] : $matchedOrder['total_amount']) ?></span>
            </div>
            <div class="total-line">
              <span>Shipping:</span>
              <span><?= $matchedOrder['shipping_fee'] > 0 ? format_price($matchedOrder['shipping_fee']) : 'FREE' ?></span>
            </div>
            <div class="total-line grand-total">
              <span>Total Paid / Due:</span>
              <span class="total-val"><?= format_price($matchedOrder['total_amount']) ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>

  <?php elseif (is_logged_in() && !empty($userRecentOrders)): ?>

    <!-- User's Recent Orders List -->
    <div style="margin-top: 2rem;">
      <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1rem; color: var(--navy-dark);">
        <i class="fa-solid fa-clock-rotate-left"></i> Your Recent Orders
      </h3>
      <div class="table-responsive">
        <table class="cart-table">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Date Placed</th>
              <th>Total</th>
              <th>Status</th>
              <th style="text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userRecentOrders as $uo): ?>
              <tr>
                <td><strong><?= e($uo['order_number'] ?: ('#ORD-' . $uo['order_id'])) ?></strong></td>
                <td><?= date('M d, Y', strtotime($uo['order_date'])) ?></td>
                <td><strong style="color: var(--primary);"><?= format_price($uo['total_amount']) ?></strong></td>
                <td><?= get_status_badge($uo['status']) ?></td>
                <td style="text-align: right;">
                  <a href="<?= url('order-tracking.php?order_number=' . urlencode($uo['order_number'] ?: (string)$uo['order_id'])) ?>" class="btn btn-outline btn-sm">
                    <i class="fa-solid fa-location-crosshairs"></i> Track Live
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
