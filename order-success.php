<?php
/**
 * Order Success & Receipt Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$orderId = isset($_GET['order_id']) && is_numeric($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId <= 0) {
    redirect('index.php');
}

// Fetch order
try {
    $stmt = $pdo->prepare("
        SELECT * FROM orders 
        WHERE order_id = :id 
          AND (user_id = :uid OR :is_admin = 1)
    ");
    $stmt->execute([
        ':id'       => $orderId,
        ':uid'      => current_user_id() ?? 0,
        ':is_admin' => is_admin() ? 1 : 0
    ]);
    $order = $stmt->fetch();

    if (!$order) {
        redirect('index.php', 'Order not found.', 'error');
    }

    // Fetch order items
    $itemsStmt = $pdo->prepare("
        SELECT oi.*, p.image 
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = :id
    ");
    $itemsStmt->execute([':id' => $orderId]);
    $items = $itemsStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Order success error: " . $e->getMessage());
    redirect('index.php', 'Database error.', 'error');
}

$pageTitle = 'Order Confirmed: ' . e($order['order_number'] ?: ('#ORD-' . $order['order_id'])) . ' — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3rem; padding-bottom: 5rem; max-width: 800px;">
  <?= render_flash() ?>

  <div style="background-color: #FFFFFF; border: 1px solid var(--border-light); border-radius: var(--radius-lg); padding: 3rem 2.5rem; box-shadow: var(--shadow-md); text-align: center;">
    <div style="width: 72px; height: 72px; background-color: var(--success-bg); color: var(--success); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2.25rem; margin-bottom: 1.5rem;">
      <i class="fa-solid fa-check"></i>
    </div>

    <h1 style="font-size: 2rem; margin-bottom: 0.5rem; color: var(--navy-dark);">
      Thank You! Your Order is Placed.
    </h1>
    <p style="color: var(--text-muted); font-size: 1rem; margin-bottom: 2rem;">
      We have received your order and are getting it ready for shipment. A confirmation has been generated in your account.
    </p>

    <!-- Order Metadata Box -->
    <div class="order-summary-meta-grid" style="background-color: var(--bg-subtle); border-radius: var(--radius-md); padding: 1.5rem; gap: 1rem; text-align: left; margin-bottom: 2rem;">
      <div>
        <span class="tracking-label">ORDER NUMBER</span>
        <div style="font-weight: 700; color: var(--navy-dark); font-size: 0.95rem; margin-top: 0.25rem;">
          <?= e($order['order_number'] ?: ('#ORD-' . $order['order_id'])) ?>
        </div>
      </div>
      <div>
        <span class="tracking-label">DATE PLACED</span>
        <div style="font-weight: 600; color: var(--navy-dark); font-size: 0.95rem; margin-top: 0.25rem;">
          <?= date('M d, Y', strtotime($order['order_date'])) ?>
        </div>
      </div>
      <div>
        <span class="tracking-label">TOTAL AMOUNT</span>
        <div style="font-weight: 800; color: var(--primary); font-size: 0.95rem; margin-top: 0.25rem;">
          <?= format_price($order['total_amount']) ?>
        </div>
      </div>
      <div>
        <span class="tracking-label">PAYMENT</span>
        <div style="font-weight: 600; color: var(--navy-dark); font-size: 0.95rem; margin-top: 0.25rem;">
          <?= e($order['payment_method']) ?>
        </div>
      </div>
    </div>

    <!-- Items Summary -->
    <div style="text-align: left; margin-bottom: 2.5rem;">
      <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-light);">
        Items Ordered
      </h3>
      <div style="display: flex; flex-direction: column; gap: 0.75rem;">
        <?php foreach ($items as $item): ?>
          <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-subtle);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <img src="<?= product_image_url($item['image']) ?>" alt="" style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; background: #f1f5f9;">
              <div>
                <strong style="font-size: 0.95rem;"><?= e($item['product_name'] ?? 'Product') ?></strong>
                <div style="font-size: 0.8rem; color: var(--text-muted);">Quantity: <?= (int)$item['quantity'] ?> &times; <?= format_price($item['unit_price']) ?></div>
              </div>
            </div>
            <strong style="color: var(--navy-dark);"><?= format_price($item['total_price'] ?? ($item['unit_price'] * $item['quantity'])) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-light); display: flex; flex-direction: column; gap: 0.5rem;">
        <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
          <span>Items Subtotal:</span>
          <span><?= format_price($order['subtotal_amount'] > 0 ? $order['subtotal_amount'] : $order['total_amount']) ?></span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
          <span>Delivery Shipping:</span>
          <span><?= $order['shipping_fee'] > 0 ? format_price($order['shipping_fee']) : 'FREE' ?></span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 1.15rem; font-weight: 800; color: var(--navy-dark); padding-top: 0.5rem; border-top: 1px solid var(--border-light);">
          <span>Grand Total:</span>
          <span style="color: var(--primary);"><?= format_price($order['total_amount']) ?></span>
        </div>
      </div>
    </div>

    <!-- Actions -->
    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
      <a href="<?= url('order-tracking.php?order_number=' . urlencode($order['order_number'] ?: (string)$order['order_id'])) ?>" class="btn btn-primary btn-lg">
        <i class="fa-solid fa-truck-fast"></i> Track Shipment
      </a>
      <button type="button" onclick="window.print();" class="btn btn-outline btn-lg">
        <i class="fa-solid fa-print"></i> Print Receipt
      </button>
      <a href="<?= url('products.php') ?>" class="btn btn-secondary btn-lg">
        Continue Shopping
      </a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
