<?php
/**
 * Admin Panel Left Sidebar Component
 */

declare(strict_types=1);

$currentAdmin = get_current_admin();
$activeNav = $activeNav ?? 'dashboard';

// Fetch quick counts for badges if database is available
$pendingOrdersBadge = 0;
$lowStockBadge = 0;
$unreadMessagesBadge = 0;

try {
    if (isset($pdo)) {
        $pendingOrdersBadge = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
        $lowStockBadge = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();
        $unreadMessagesBadge = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
    }
} catch (PDOException $e) {
    // Fail gracefully
}
?>

<aside class="admin-sidebar" id="admin-sidebar">
  <!-- Brand Header -->
  <a href="<?= url('admin/dashboard.php') ?>" class="admin-brand">
    <div class="admin-brand-icon">
      <i class="fa-solid fa-crown"></i>
    </div>
    <div class="admin-brand-text">
      <h3>Wishlist Admin</h3>
      <span>Fashion Management</span>
    </div>
  </a>

  <!-- Navigation Menu -->
  <div class="admin-nav-section-title">Core Management</div>
  <ul class="admin-nav-list">
    <li>
      <a href="<?= url('admin/dashboard.php') ?>" class="admin-nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i class="fa-solid fa-chart-pie"></i>
        <span>Dashboard</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/products.php') ?>" class="admin-nav-link <?= $activeNav === 'products' ? 'active' : '' ?>">
        <i class="fa-solid fa-shirt"></i>
        <span>Products</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/add-product.php') ?>" class="admin-nav-link <?= $activeNav === 'add-product' ? 'active' : '' ?>">
        <i class="fa-solid fa-square-plus"></i>
        <span>Add Product</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/categories.php') ?>" class="admin-nav-link <?= $activeNav === 'categories' ? 'active' : '' ?>">
        <i class="fa-solid fa-tags"></i>
        <span>Categories</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/orders.php') ?>" class="admin-nav-link <?= $activeNav === 'orders' ? 'active' : '' ?>">
        <i class="fa-solid fa-box-archive"></i>
        <span>Orders</span>
        <?php if ($pendingOrdersBadge > 0): ?>
          <span class="admin-nav-badge" title="<?= $pendingOrdersBadge ?> Pending Orders"><?= $pendingOrdersBadge ?></span>
        <?php endif; ?>
      </a>
    </li>
  </ul>

  <div class="admin-nav-section-title">Operations &amp; Sales</div>
  <ul class="admin-nav-list">
    <li>
      <a href="<?= url('admin/customers.php') ?>" class="admin-nav-link <?= $activeNav === 'customers' ? 'active' : '' ?>">
        <i class="fa-solid fa-users"></i>
        <span>Customers</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/inventory.php') ?>" class="admin-nav-link <?= $activeNav === 'inventory' ? 'active' : '' ?>">
        <i class="fa-solid fa-boxes-stacked"></i>
        <span>Inventory</span>
        <?php if ($lowStockBadge > 0): ?>
          <span class="admin-nav-badge" style="background:#F59E0B;" title="<?= $lowStockBadge ?> Low Stock Items"><?= $lowStockBadge ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/coupons.php') ?>" class="admin-nav-link <?= $activeNav === 'coupons' ? 'active' : '' ?>">
        <i class="fa-solid fa-ticket"></i>
        <span>Coupons &amp; Discounts</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/reports.php') ?>" class="admin-nav-link <?= $activeNav === 'reports' ? 'active' : '' ?>">
        <i class="fa-solid fa-chart-line"></i>
        <span>Reports &amp; Analytics</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/messages.php') ?>" class="admin-nav-link <?= $activeNav === 'messages' ? 'active' : '' ?>">
        <i class="fa-solid fa-envelope"></i>
        <span>Customer Messages</span>
        <?php if ($unreadMessagesBadge > 0): ?>
          <span class="admin-badge-pill" style="margin-left: auto; background: #E86A6A; color: #FFFFFF; font-size: 0.72rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 999px;">
            <?= $unreadMessagesBadge ?>
          </span>
        <?php endif; ?>
      </a>
    </li>
  </ul>

  <div class="admin-nav-section-title">System</div>
  <ul class="admin-nav-list">
    <li>
      <a href="<?= url('admin/settings.php') ?>" class="admin-nav-link <?= $activeNav === 'settings' ? 'active' : '' ?>">
        <i class="fa-solid fa-sliders"></i>
        <span>Settings</span>
      </a>
    </li>
    <li>
      <a href="<?= url('index.php') ?>" class="admin-nav-link" target="_blank" title="Open customer storefront in a new tab">
        <i class="fa-solid fa-arrow-up-right-from-square"></i>
        <span>View Storefront</span>
      </a>
    </li>
    <li>
      <a href="<?= url('admin/logout.php') ?>" class="admin-nav-link" style="color: #F87171;">
        <i class="fa-solid fa-arrow-right-from-bracket" style="color: #F87171;"></i>
        <span>Logout</span>
      </a>
    </li>
  </ul>

  <!-- Bottom Admin User Profile Card -->
  <div class="admin-sidebar-footer">
    <div class="admin-avatar">
      <?= strtoupper(substr($currentAdmin['name'] ?? 'A', 0, 1)) ?>
    </div>
    <div class="admin-user-info">
      <div class="admin-user-name"><?= e($currentAdmin['name'] ?? 'Administrator') ?></div>
      <div class="admin-user-role"><?= e($currentAdmin['email'] ?? 'admin@store.com') ?></div>
    </div>
    <a href="<?= url('admin/logout.php') ?>" class="admin-logout-btn" title="Sign Out">
      <i class="fa-solid fa-power-off"></i>
    </a>
  </div>
</aside>

<!-- Backdrop overlay for mobile sidebar -->
<div class="admin-sidebar-backdrop" id="admin-sidebar-backdrop"></div>
