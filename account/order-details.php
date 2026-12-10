<?php
/**
 * Customer Account — Order Details & Invoice View
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login('account/orders.php');

$orderId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = current_user_id();

// Strict ownership verification: order must belong to active user unless user has admin role
try {
    $stmt = $pdo->prepare("
        SELECT * FROM orders 
        WHERE order_id = :order_id AND (user_id = :user_id OR :is_admin = 1)
    ");
    $stmt->execute([
        ':order_id' => $orderId,
        ':user_id'  => $userId,
        ':is_admin' => is_admin() ? 1 : 0,
    ]);
    $order = $stmt->fetch();

    if (!$order) {
        redirect('account/orders.php', 'Order not found or you do not have permission to access it.', 'error');
    }

    // Fetch order items with preserved product and category details
    $itemStmt = $pdo->prepare("
        SELECT oi.*, p.product_name, p.image, c.category_name
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE oi.order_id = :order_id
    ");
    $itemStmt->execute([':order_id' => $orderId]);
    $items = $itemStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Order details error: " . $e->getMessage());
    redirect('account/orders.php', 'Database error while loading order details.', 'error');
}

$pageTitle = 'Invoice Details #' . $order['order_id'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
  <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 1rem;">
    <div>
      <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.4rem;">
        <a href="<?= url('account/orders.php') ?>">&larr; Return to Orders</a>
      </div>
      <h1 style="font-size: 2rem; font-weight: 800; color: var(--navy-dark);">
        Order #<?= (int)$order['order_id'] ?>
      </h1>
    </div>
    <div style="display: flex; gap: 0.5rem; align-items: center;">
      <?= get_status_badge($order['status']) ?>
      <button type="button" class="btn btn-secondary btn-sm" onclick="window.print();">
        <i class="fa-solid fa-print"></i> Print Invoice
      </button>
    </div>
  </div>

  <div style="display: grid; grid-template-columns: 240px 1fr; gap: 2rem; align-items: start;">
    <!-- Account Navigation Sidebar -->
    <div class="card">
      <div class="card-body" style="padding: 1.25rem;">
        <ul class="filter-list" style="gap: 0.4rem;">
          <li>
            <a href="<?= url('account/profile.php') ?>" class="btn btn-secondary btn-block" style="justify-content: flex-start;">
              <i class="fa-solid fa-user" style="width: 20px;"></i> Profile Settings
            </a>
          </li>
          <li>
            <a href="<?= url('account/orders.php') ?>" class="btn btn-secondary btn-block" style="justify-content: flex-start; background: var(--primary-light); color: var(--primary); font-weight: 600; border-color: var(--primary-border);">
              <i class="fa-solid fa-box-archive" style="width: 20px;"></i> Order History
            </a>
          </li>
          <?php if (is_admin()): ?>
            <li>
              <a href="<?= url('admin/index.php') ?>" class="btn btn-secondary btn-block" style="justify-content: flex-start; color: var(--primary);">
                <i class="fa-solid fa-shield-halved" style="width: 20px;"></i> Admin Dashboard
              </a>
            </li>
          <?php endif; ?>
          <li style="margin-top: 1rem; border-top: 1px solid var(--border-light); padding-top: 0.75rem;">
            <a href="<?= url('logout.php') ?>" class="btn btn-secondary btn-block" style="justify-content: flex-start; color: var(--danger);">
              <i class="fa-solid fa-arrow-right-from-bracket" style="width: 20px;"></i> Log Out
            </a>
          </li>
        </ul>
      </div>
    </div>

    <!-- Main Order Breakdown Area -->
    <div class="card">
      <div class="card-body">
        <!-- Order Metadata Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.25rem; padding-bottom: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-light); font-size: 0.9rem;">
          <div>
            <div style="color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase; font-weight: 700;">Date Placed</div>
            <div style="font-weight: 600; color: var(--navy-dark);"><?= date('M j, Y, g:i A', strtotime($order['order_date'])) ?></div>
          </div>
          <div>
            <div style="color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase; font-weight: 700;">Payment Method</div>
            <div style="font-weight: 600; color: var(--navy-dark);"><?= e($order['payment_method']) ?></div>
          </div>
          <div>
            <div style="color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase; font-weight: 700;">Payment Status</div>
            <div><span class="badge badge-warning"><?= ucfirst(e($order['payment_status'])) ?></span></div>
          </div>
          <div>
            <div style="color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase; font-weight: 700;">Delivery Status</div>
            <div><?= get_status_badge($order['status']) ?></div>
          </div>
        </div>

        <!-- Shipping Destination -->
        <div style="background: var(--bg-subtle); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 2rem;">
          <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--navy-dark); margin-bottom: 0.5rem;">
            <i class="fa-solid fa-truck" style="color: var(--primary); margin-right: 0.4rem;"></i> Shipping Destination
          </h4>
          <div style="font-size: 0.92rem; color: var(--navy-slate); line-height: 1.6;">
            <strong><?= e($order['shipping_name']) ?></strong><br>
            <i class="fa-solid fa-phone" style="font-size: 0.8rem; color: var(--text-light); width: 16px;"></i> <?= e($order['shipping_phone']) ?><br>
            <i class="fa-solid fa-location-dot" style="font-size: 0.8rem; color: var(--text-light); width: 16px;"></i> <?= nl2br(e($order['shipping_address'])) ?>
          </div>
        </div>

        <!-- Order Items Table -->
        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--navy-dark); margin-bottom: 1rem;">
          Purchased Items (<?= count($items) ?>)
        </h3>

        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Product Description</th>
                <th>Unit Price</th>
                <th>Quantity</th>
                <th style="text-align: right;">Item Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $calculatedSubtotal = 0.00;
              foreach ($items as $item): 
                $lineTotal = (float)$item['unit_price'] * (int)$item['quantity'];
                $calculatedSubtotal += $lineTotal;
              ?>
                <tr>
                  <td>
                    <div style="display: flex; align-items: center; gap: 0.85rem;">
                      <img src="<?= product_image_url($item['image']) ?>" alt="<?= e($item['product_name'] ?? 'Product') ?>" style="width: 44px; height: 44px; border-radius: var(--radius-sm); object-fit: cover; background: var(--bg-subtle);">
                      <div>
                        <?php if (!empty($item['product_id'])): ?>
                          <a href="<?= url('product-details.php?id=' . (int)$item['product_id']) ?>" style="font-weight: 600; color: var(--navy-dark);">
                            <?= e($item['product_name'] ?? 'Catalog Item') ?>
                          </a>
                        <?php else: ?>
                          <span style="font-weight: 600; color: var(--text-muted);">
                            <?= e($item['product_name'] ?? 'Product Discontinued') ?>
                          </span>
                        <?php endif; ?>
                        <div style="font-size: 0.78rem; color: var(--text-muted);">
                          <?= e($item['category_name'] ?? 'General') ?>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td><?= format_price($item['unit_price']) ?></td>
                  <td><strong><?= (int)$item['quantity'] ?></strong></td>
                  <td style="text-align: right; font-weight: 700; color: var(--navy-dark);">
                    <?= format_price($lineTotal) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" style="text-align: right; font-weight: 600; border-top: 1px solid var(--border-light);">
                  Items Subtotal:
                </td>
                <td style="text-align: right; font-weight: 700; border-top: 1px solid var(--border-light);">
                  <?= format_price($calculatedSubtotal) ?>
                </td>
              </tr>
              <tr>
                <td colspan="3" style="text-align: right; font-weight: 600;">
                  Shipping & Handling:
                </td>
                <td style="text-align: right; font-weight: 700;">
                  <?= (float)$order['total_amount'] > $calculatedSubtotal ? format_price((float)$order['total_amount'] - $calculatedSubtotal) : 'FREE' ?>
                </td>
              </tr>
              <tr>
                <td colspan="3" style="text-align: right; font-size: 1.1rem; font-weight: 800; color: var(--navy-dark); border-top: 2px solid var(--border-light);">
                  Total Order Amount:
                </td>
                <td style="text-align: right; font-size: 1.25rem; font-weight: 800; color: var(--primary); border-top: 2px solid var(--border-light);">
                  <?= format_price($order['total_amount']) ?>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
