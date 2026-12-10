<?php
/**
 * Administrator Order Details & Status Transition Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'orders';
$pageTitle = 'Order Details';

require_once __DIR__ . '/includes/header.php';

$orderId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    set_flash('error', 'Invalid order identifier.');
    redirect('admin/orders.php');
}

// Fetch order header with customer profile details
try {
    $stmt = $pdo->prepare("
        SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        WHERE o.order_id = :id
    ");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        set_flash('error', 'Order not found.');
        redirect('admin/orders.php');
    }

    // Fetch order items with current product catalog state
    $itemStmt = $pdo->prepare("
        SELECT oi.*, p.product_name, p.image, p.stock AS current_stock, p.gender, p.main_category, p.subcategory
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = :id
    ");
    $itemStmt->execute([':id' => $orderId]);
    $items = $itemStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Admin order lookup error: " . $e->getMessage());
    set_flash('error', 'Database error loading order.');
    redirect('admin/orders.php');
}

// Handle Order Status Update (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verify_csrf_post();

    $newStatus = trim($_POST['status'] ?? '');
    $newPaymentStatus = trim($_POST['payment_status'] ?? $order['payment_status']);
    $currentStatus = $order['status'];

    $allowedStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    $allowedPayments = ['unpaid', 'paid', 'refunded'];

    if (!in_array($newStatus, $allowedStatuses, true)) {
        set_flash('error', 'Invalid order status selected.');
        redirect('admin/order-details.php?id=' . $orderId);
    }

    if (!in_array($newPaymentStatus, $allowedPayments, true)) {
        $newPaymentStatus = $order['payment_status'];
    }

    // Process update in database transaction
    try {
        $pdo->beginTransaction();

        // Stock Restoration Logic on Cancellation:
        // ONLY restore inventory if transitioning to cancelled and was NOT ALREADY cancelled!
        if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
            $restockStmt = $pdo->prepare("
                UPDATE products 
                SET stock = stock + :qty 
                WHERE product_id = :product_id
            ");

            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    $restockStmt->execute([
                        ':qty'        => (int)$item['quantity'],
                        ':product_id' => (int)$item['product_id'],
                    ]);
                }
            }
        }

        // Automatic payment status update if marked delivered with COD
        if ($newStatus === 'delivered' && stripos($order['payment_method'], 'delivery') !== false) {
            $newPaymentStatus = 'paid';
        }

        // Update Order record
        $upOrderStmt = $pdo->prepare("
            UPDATE orders 
            SET status = :status, payment_status = :payment_status, updated_at = NOW()
            WHERE order_id = :id
        ");
        $upOrderStmt->execute([
            ':status'         => $newStatus,
            ':payment_status' => $newPaymentStatus,
            ':id'             => $orderId,
        ]);

        $pdo->commit();

        $restockMsg = ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') ? ' Inventory stock was restored.' : '';
        set_flash('success', "Order #{$orderId} status successfully updated to " . ucfirst($newStatus) . ".{$restockMsg}");
        redirect('admin/order-details.php?id=' . $orderId);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Order update error: " . $e->getMessage());
        set_flash('error', 'Failed to update order due to a server error.');
        redirect('admin/order-details.php?id=' . $orderId);
    }
}

// Calculate totals
$itemsSubtotal = 0.00;
foreach ($items as $item) {
    $itemsSubtotal += (float)$item['unit_price'] * (int)$item['quantity'];
}
$shippingFee = max(0.00, (float)$order['total_amount'] - $itemsSubtotal);

$statusSteps = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
$currentStepIdx = array_search($order['status'], $statusSteps, true);
if ($currentStepIdx === false) {
    $currentStepIdx = -1; // e.g. cancelled
}
?>

<!-- Print-only styling -->
<style>
@media print {
  .admin-sidebar, .admin-topbar, .admin-footer, .no-print, .admin-page-actions {
    display: none !important;
  }
  .admin-main {
    margin-left: 0 !important;
    padding: 0 !important;
    background: #FFFFFF !important;
  }
  .admin-content {
    padding: 0 !important;
  }
  .admin-card {
    box-shadow: none !important;
    border: 1px solid #ddd !important;
  }
}

.order-timeline-step {
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  flex: 1;
  text-align: center;
}
.order-timeline-step:not(:last-child)::after {
  content: '';
  position: absolute;
  top: 18px;
  left: 50%;
  width: 100%;
  height: 3px;
  background: var(--admin-border);
  z-index: 1;
}
.order-timeline-step.completed:not(:last-child)::after {
  background: var(--admin-primary);
}
.order-timeline-icon {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: #FFFFFF;
  border: 2px solid var(--admin-border);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2;
  font-size: 14px;
  color: var(--admin-text-muted);
  transition: all 0.2s ease;
}
.order-timeline-step.completed .order-timeline-icon {
  background: var(--admin-primary);
  border-color: var(--admin-primary);
  color: #FFFFFF;
}
.order-timeline-step.active .order-timeline-icon {
  border-color: var(--admin-primary);
  color: var(--admin-primary);
  box-shadow: 0 0 0 4px rgba(108, 74, 182, 0.2);
}
.order-timeline-title {
  margin-top: 8px;
  font-size: 12px;
  font-weight: 600;
  color: var(--admin-text-muted);
}
.order-timeline-step.completed .order-timeline-title,
.order-timeline-step.active .order-timeline-title {
  color: var(--admin-text-dark);
}
</style>

<!-- Page Header Row -->
<div class="admin-page-header no-print">
  <div class="admin-page-title">
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px;">
      <h1 style="margin: 0;">Order #<?= $orderId ?></h1>
      <?php
        $st = strtolower($order['status']);
        $stBadgeClass = 'admin-badge-warning';
        if ($st === 'delivered') $stBadgeClass = 'admin-badge-success';
        elseif ($st === 'shipped') $stBadgeClass = 'admin-badge-info';
        elseif ($st === 'processing' || $st === 'confirmed') $stBadgeClass = 'admin-badge-primary';
        elseif ($st === 'cancelled') $stBadgeClass = 'admin-badge-danger';
      ?>
      <span class="admin-badge <?= $stBadgeClass ?>" style="font-size: 13px; padding: 4px 12px;">
        <?= ucfirst($st) ?>
      </span>
      <?php if ($order['payment_status'] === 'paid'): ?>
        <span class="admin-badge admin-badge-success" style="font-size: 13px; padding: 4px 12px;">
          <i class="fa-solid fa-circle-check"></i> Paid
        </span>
      <?php else: ?>
        <span class="admin-badge admin-badge-warning" style="font-size: 13px; padding: 4px 12px;">
          <i class="fa-solid fa-clock"></i> <?= ucfirst(e($order['payment_status'])) ?>
        </span>
      <?php endif; ?>
    </div>
    <p>Placed on <?= date('F j, Y \a\t g:i A', strtotime($order['order_date'])) ?></p>
  </div>
  <div class="admin-page-actions">
    <button onclick="window.print();" class="btn-admin btn-admin-outline" title="Print Invoice">
      <i class="fa-solid fa-print"></i> Print Invoice
    </button>
    <a href="<?= url('admin/orders.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-arrow-left"></i> Back to Orders
    </a>
  </div>
</div>

<!-- Order Lifecycle Progress Bar (if not cancelled) -->
<?php if ($order['status'] !== 'cancelled'): ?>
  <div class="admin-card no-print" style="margin-bottom: 24px;">
    <div class="admin-card-body" style="padding: 24px;">
      <div style="display: flex; justify-content: space-between;">
        <?php 
        $stepLabels = [
          'pending'    => ['icon' => 'fa-receipt', 'label' => 'Order Placed'],
          'confirmed'  => ['icon' => 'fa-check', 'label' => 'Confirmed'],
          'processing' => ['icon' => 'fa-boxes-packing', 'label' => 'Processing'],
          'shipped'    => ['icon' => 'fa-truck-fast', 'label' => 'Shipped'],
          'delivered'  => ['icon' => 'fa-house-circle-check', 'label' => 'Delivered'],
        ];
        $i = 0;
        foreach ($stepLabels as $key => $meta):
          $isCompleted = ($currentStepIdx >= $i);
          $isActive = ($currentStepIdx === $i);
        ?>
          <div class="order-timeline-step <?= $isCompleted ? 'completed' : '' ?> <?= $isActive ? 'active' : '' ?>">
            <div class="order-timeline-icon">
              <i class="fa-solid <?= $meta['icon'] ?>"></i>
            </div>
            <div class="order-timeline-title"><?= $meta['label'] ?></div>
          </div>
        <?php 
          $i++;
        endforeach; 
        ?>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="admin-card no-print" style="margin-bottom: 24px; background: #FEF2F2; border-color: #FCA5A5;">
    <div class="admin-card-body" style="padding: 18px 24px; display: flex; align-items: center; gap: 14px; color: #991B1B;">
      <i class="fa-solid fa-ban" style="font-size: 28px;"></i>
      <div>
        <strong style="font-size: 15px; display: block;">This order has been Cancelled.</strong>
        <span style="font-size: 13px;">Stock for all purchased merchandise has been returned to available catalog inventory.</span>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="admin-form-grid">
  <!-- Left Column: Merchandise & Customer Info -->
  <div class="admin-form-col-main">

    <!-- Ordered Items Table Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-bag-shopping" style="color:var(--admin-primary); margin-right:8px;"></i> Purchased Items (<?= count($items) ?>)</h3>
      </div>
      <div class="admin-card-body" style="padding: 0;">
        <div class="admin-table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Unit Price</th>
                <th>Qty</th>
                <th>Catalog Stock</th>
                <th style="text-align: right;">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $item): 
                $lineTotal = (float)$item['unit_price'] * (int)$item['quantity'];
              ?>
                <tr>
                  <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                      <img 
                        src="<?= product_image_url($item['image'] ?? '') ?>" 
                        alt="<?= e($item['product_name'] ?? 'Product') ?>" 
                        style="width: 48px; height: 58px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border);"
                      >
                      <div>
                        <?php if (!empty($item['product_id'])): ?>
                          <a href="<?= url('admin/edit-product.php?id=' . (int)$item['product_id']) ?>" style="font-weight: 600; color: var(--admin-text-dark); text-decoration: none;">
                            <?= e($item['product_name'] ?? 'Fashion Item') ?>
                          </a>
                        <?php else: ?>
                          <span style="font-weight: 600; color: var(--admin-text-dark);">Discontinued Product</span>
                        <?php endif; ?>
                        <div style="font-size: 12px; color: var(--admin-text-muted); margin-top: 2px;">
                          <?= e($item['gender'] ?? '') ?> &bull; <?= e($item['main_category'] ?? '') ?> &bull; <?= e($item['subcategory'] ?? '') ?>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td><?= format_price($item['unit_price']) ?></td>
                  <td><strong><?= (int)$item['quantity'] ?></strong></td>
                  <td>
                    <?php if (isset($item['current_stock'])): ?>
                      <span class="admin-badge <?= (int)$item['current_stock'] <= 5 ? 'admin-badge-warning' : 'admin-badge-info' ?>">
                        <?= (int)$item['current_stock'] ?> in stock
                      </span>
                    <?php else: ?>
                      <span class="admin-badge admin-badge-danger">Discontinued</span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align: right;">
                    <strong style="color: var(--admin-text-dark);"><?= format_price($lineTotal) ?></strong>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr style="background: #FAFAFC;">
                <td colspan="4" style="text-align: right; font-weight: 600; color: var(--admin-text-muted);">Items Subtotal:</td>
                <td style="text-align: right; font-weight: 600; color: var(--admin-text-dark);"><?= format_price($itemsSubtotal) ?></td>
              </tr>
              <tr style="background: #FAFAFC;">
                <td colspan="4" style="text-align: right; font-weight: 600; color: var(--admin-text-muted);">Delivery / Shipping Fee:</td>
                <td style="text-align: right; font-weight: 600; color: var(--admin-text-dark);">
                  <?= $shippingFee > 0 ? format_price($shippingFee) : '<span style="color:#10B981; font-weight:700;">FREE</span>' ?>
                </td>
              </tr>
              <tr style="background: #FAFAFC; border-top: 2px solid var(--admin-border);">
                <td colspan="4" style="text-align: right; font-size: 15px; font-weight: 700; color: var(--admin-text-dark);">Grand Total:</td>
                <td style="text-align: right; font-size: 18px; font-weight: 800; color: var(--admin-primary);"><?= format_price($order['total_amount']) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <!-- Customer & Delivery Address Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-address-card" style="color:var(--admin-primary); margin-right:8px;"></i> Customer &amp; Shipping Profile</h3>
      </div>
      <div class="admin-card-body">
        <div class="admin-split-grid-equal">
          <!-- Registered Account Profile -->
          <div style="background: var(--admin-bg); padding: 18px; border-radius: 8px; border: 1px solid var(--admin-border);">
            <div style="font-weight: 700; color: var(--admin-primary); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
              <i class="fa-solid fa-user-circle"></i> Registered Customer
            </div>
            <div style="font-weight: 600; color: var(--admin-text-dark); font-size: 15px;"><?= e($order['customer_name']) ?></div>
            <div style="font-size: 13px; color: var(--admin-text-muted); margin-top: 4px;">
              <i class="fa-solid fa-envelope" style="width: 16px;"></i> <?= e($order['customer_email']) ?>
            </div>
            <div style="font-size: 13px; color: var(--admin-text-muted); margin-top: 4px;">
              <i class="fa-solid fa-phone" style="width: 16px;"></i> <?= e($order['customer_phone'] ?: 'No account phone') ?>
            </div>
            <div style="margin-top: 12px;">
              <a href="<?= url('admin/customers.php?search=' . urlencode($order['customer_email'])) ?>" class="btn-admin btn-admin-outline" style="padding: 4px 10px; font-size: 12px;">
                <i class="fa-solid fa-clock-rotate-left"></i> View Customer History
              </a>
            </div>
          </div>

          <!-- Shipping Destination -->
          <div style="background: var(--admin-bg); padding: 18px; border-radius: 8px; border: 1px solid var(--admin-border);">
            <div style="font-weight: 700; color: var(--admin-coral); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
              <i class="fa-solid fa-location-dot"></i> Shipping Destination
            </div>
            <div style="font-weight: 600; color: var(--admin-text-dark); font-size: 15px;"><?= e($order['shipping_name']) ?></div>
            <div style="font-size: 13px; color: var(--admin-text-muted); margin-top: 4px;">
              <i class="fa-solid fa-phone" style="width: 16px;"></i> <?= e($order['shipping_phone']) ?>
            </div>
            <div style="font-size: 13px; color: var(--admin-text-dark); margin-top: 8px; line-height: 1.5;">
              <?= nl2br(e($order['shipping_address'])) ?><br>
              <?= e($order['shipping_city'] ?? '') ?><?= !empty($order['shipping_state']) ? ', ' . e($order['shipping_state']) : '' ?> <?= e($order['shipping_pincode'] ?? '') ?>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Right Column: Status Update Panel -->
  <div class="admin-form-col-side no-print">

    <!-- Status Control Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-sliders" style="color:var(--admin-primary); margin-right:8px;"></i> Fulfillment Control</h3>
      </div>
      <div class="admin-card-body">
        <form action="<?= url('admin/order-details.php?id=' . $orderId) ?>" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="update_status" value="1">

          <div class="admin-form-group">
            <label class="admin-label required" for="status">Order Status</label>
            <select name="status" id="status" class="admin-select" <?= $order['status'] === 'delivered' ? 'disabled' : '' ?>>
              <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending (Order Placed)</option>
              <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed (Payment Verified)</option>
              <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing (Packaging)</option>
              <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped (In Transit)</option>
              <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered (Completed)</option>
              <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled (Restock Items)</option>
            </select>
            <?php if ($order['status'] === 'delivered'): ?>
              <span class="admin-help-text" style="color:#10B981;"><i class="fa-solid fa-circle-check"></i> Delivered orders are final.</span>
            <?php elseif ($order['status'] === 'cancelled'): ?>
              <span class="admin-help-text" style="color:#EF4444;"><i class="fa-solid fa-ban"></i> Cancelled order; stock has been refunded.</span>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="payment_status">Payment Status</label>
            <select name="payment_status" id="payment_status" class="admin-select">
              <option value="unpaid" <?= $order['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
              <option value="paid" <?= $order['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
              <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
            </select>
          </div>

          <div class="admin-form-group">
            <label class="admin-label">Payment Gateway / Mode</label>
            <input type="text" class="admin-input" value="<?= e($order['payment_method']) ?>" disabled style="background:#F1F5F9; color:#475569;">
          </div>

          <div class="admin-form-group">
            <label class="admin-label">Order Date</label>
            <input type="text" class="admin-input" value="<?= date('M j, Y, g:i A', strtotime($order['order_date'])) ?>" disabled style="background:#F1F5F9; color:#475569;">
          </div>

          <?php if ($order['status'] !== 'delivered'): ?>
            <button type="submit" class="btn-admin btn-admin-primary" style="width:100%; justify-content:center; padding:12px; font-size:14px; margin-top:8px;">
              <i class="fa-solid fa-floppy-disk"></i> Update Order Status
            </button>
          <?php endif; ?>
        </form>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
