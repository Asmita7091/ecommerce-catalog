<?php
/**
 * Customer Account — Order History
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login('account/orders.php');

$userId = current_user_id();

try {
    $stmt = $pdo->prepare("
        SELECT o.*, COUNT(oi.order_item_id) AS total_items
        FROM orders o
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.user_id = :user_id
        GROUP BY o.order_id
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([':user_id' => $userId]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Order history error: " . $e->getMessage());
    $orders = [];
}

$pageTitle = 'My Order History';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
  <div style="margin-bottom: 2rem;">
    <h1 style="font-size: 2rem; font-weight: 800; color: var(--navy-dark);">Order History</h1>
    <p style="color: var(--text-muted); font-size: 0.95rem;">Track past and ongoing deliveries linked to your account.</p>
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

    <!-- Orders Content Area -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title" style="font-size: 1.15rem;">Placed Orders (<?= count($orders) ?>)</h2>
      </div>

      <?php if (empty($orders)): ?>
        <div class="empty-state" style="border: none;">
          <div class="empty-icon"><i class="fa-solid fa-box-open"></i></div>
          <h3 class="empty-title">No orders yet</h3>
          <p class="empty-desc">You have not placed any orders yet. Once you complete a checkout, your receipt and fulfillment status will appear here.</p>
          <a href="<?= url('products.php') ?>" class="btn btn-primary">Start Shopping</a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Order ID</th>
                <th>Date</th>
                <th>Items</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $ord): ?>
                <tr>
                  <td>
                    <strong>#<?= (int)$ord['order_id'] ?></strong>
                  </td>
                  <td>
                    <?= date('M j, Y', strtotime($ord['order_date'])) ?>
                  </td>
                  <td>
                    <?= (int)$ord['total_items'] ?> item(s)
                  </td>
                  <td>
                    <span style="font-weight: 700; color: var(--navy-dark);">
                      <?= format_price($ord['total_amount']) ?>
                    </span>
                  </td>
                  <td>
                    <?= get_status_badge($ord['status']) ?>
                  </td>
                  <td style="text-align: right;">
                    <a href="<?= url('account/order-details.php?id=' . (int)$ord['order_id']) ?>" class="btn btn-secondary btn-sm">
                      <i class="fa-solid fa-eye"></i> View Invoice
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
