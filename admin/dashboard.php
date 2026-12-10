<?php
/**
 * Administrator Executive Dashboard & Real-Time Analytics
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

$activeNav = 'dashboard';
$pageTitle = 'Dashboard Overview';

require_once __DIR__ . '/includes/header.php';

// Compile live metrics from database
try {
    // 1. Total Revenue (excluding cancelled orders)
    $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();

    // 2. Total Orders
    $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

    // 3. Total Products
    $totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $inStockProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0")->fetchColumn();

    // 4. Total Customers
    $totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

    // 5. Pending Orders
    $pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();

    // 6. Low Stock Products (stock <= 5)
    $lowStockProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();

    // Order status breakdown for Doughnut Chart
    $statusStmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM orders 
        GROUP BY status
    ");
    $rawStatuses = $statusStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $orderStatusData = [
        'pending'    => (int)($rawStatuses['pending'] ?? 0),
        'confirmed'  => (int)($rawStatuses['confirmed'] ?? 0),
        'processing' => (int)($rawStatuses['processing'] ?? 0),
        'shipped'    => (int)($rawStatuses['shipped'] ?? 0),
        'delivered'  => (int)($rawStatuses['delivered'] ?? 0),
        'cancelled'  => (int)($rawStatuses['cancelled'] ?? 0),
    ];

    // Monthly Sales for Line Chart (Past 6 months)
    $salesStmt = $pdo->query("
        SELECT 
            DATE_FORMAT(order_date, '%b %Y') as month_label,
            DATE_FORMAT(order_date, '%Y-%m') as ym,
            COALESCE(SUM(total_amount), 0) as monthly_sales,
            COUNT(*) as order_count
        FROM orders
        WHERE status != 'cancelled'
          AND order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY ym, month_label
        ORDER BY ym ASC
    ");
    $monthlySalesRaw = $salesStmt->fetchAll(PDO::FETCH_ASSOC);

    // If less than 6 months of historical orders exist, fill with current dates
    $monthsLabels = [];
    $monthsRevenue = [];
    $monthsOrders = [];
    if (!empty($monthlySalesRaw)) {
        foreach ($monthlySalesRaw as $ms) {
            $monthsLabels[] = $ms['month_label'];
            $monthsRevenue[] = (float)$ms['monthly_sales'];
            $monthsOrders[] = (int)$ms['order_count'];
        }
    } else {
        // Fallback default months
        for ($i = 5; $i >= 0; $i--) {
            $dt = new DateTime("-$i months");
            $monthsLabels[] = $dt->format('M Y');
            $monthsRevenue[] = 0;
            $monthsOrders[] = 0;
        }
    }

    // Top 5 Selling Products
    $topSellingStmt = $pdo->query("
        SELECT p.product_id, p.product_name, p.gender, p.main_category, p.subcategory, p.price, p.stock, p.sold_count, p.image,
               (p.sold_count * p.price) as generated_revenue
        FROM products p
        ORDER BY p.sold_count DESC
        LIMIT 5
    ");
    $topSellingProducts = $topSellingStmt->fetchAll();

    // Recent 6 Orders
    $recentStmt = $pdo->query("
        SELECT o.*, u.name AS customer_name, u.email AS customer_email
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        ORDER BY o.order_date DESC
        LIMIT 6
    ");
    $recentOrders = $recentStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Dashboard compilation error: " . $e->getMessage());
    $totalRevenue = $totalOrders = $totalProducts = $totalCustomers = $pendingOrders = $lowStockProducts = 0;
    $topSellingProducts = $recentOrders = [];
    $orderStatusData = [];
    $monthsLabels = $monthsRevenue = $monthsOrders = [];
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Store Executive Dashboard</h1>
    <p>Real-time analytics, revenue tracking, inventory alerts, and recent order activity.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/add-product.php') ?>" class="btn-admin btn-admin-primary">
      <i class="fa-solid fa-plus"></i> Add New Product
    </a>
    <a href="<?= url('admin/orders.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-box-archive"></i> Manage Orders
    </a>
  </div>
</div>

<!-- 6 Dynamic KPI Metric Cards -->
<div class="admin-stats-grid">
  <!-- 1. Total Revenue -->
  <div class="admin-stat-card">
    <div class="admin-stat-info">
      <span class="admin-stat-label">Total Gross Revenue</span>
      <span class="admin-stat-value"><?= format_price($totalRevenue) ?></span>
      <span class="admin-stat-sub positive">
        <i class="fa-solid fa-arrow-trend-up"></i> Active Store Sales
      </span>
    </div>
    <div class="admin-stat-icon purple">
      <i class="fa-solid fa-sack-dollar"></i>
    </div>
  </div>

  <!-- 2. Total Orders -->
  <div class="admin-stat-card">
    <div class="admin-stat-info">
      <span class="admin-stat-label">Total Orders</span>
      <span class="admin-stat-value"><?= number_format($totalOrders) ?></span>
      <span class="admin-stat-sub">
        <i class="fa-solid fa-cart-shopping"></i> Lifetime Placed
      </span>
    </div>
    <div class="admin-stat-icon sky">
      <i class="fa-solid fa-boxes-packing"></i>
    </div>
  </div>

  <!-- 3. Total Products -->
  <div class="admin-stat-card">
    <div class="admin-stat-info">
      <span class="admin-stat-label">Total Products</span>
      <span class="admin-stat-value"><?= number_format($totalProducts) ?></span>
      <span class="admin-stat-sub positive">
        <i class="fa-solid fa-circle-check"></i> <?= $inStockProducts ?> in stock
      </span>
    </div>
    <div class="admin-stat-icon emerald">
      <i class="fa-solid fa-shirt"></i>
    </div>
  </div>

  <!-- 4. Total Customers -->
  <div class="admin-stat-card">
    <div class="admin-stat-info">
      <span class="admin-stat-label">Registered Customers</span>
      <span class="admin-stat-value"><?= number_format($totalCustomers) ?></span>
      <span class="admin-stat-sub">
        <i class="fa-solid fa-user-check"></i> Customer Accounts
      </span>
    </div>
    <div class="admin-stat-icon purple">
      <i class="fa-solid fa-users"></i>
    </div>
  </div>

  <!-- 5. Pending Orders -->
  <div class="admin-stat-card">
    <div class="admin-stat-info">
      <span class="admin-stat-label">Pending Orders</span>
      <span class="admin-stat-value" style="color: <?= $pendingOrders > 0 ? 'var(--admin-secondary)' : 'var(--admin-text-main)' ?>;">
        <?= number_format($pendingOrders) ?>
      </span>
      <span class="admin-stat-sub <?= $pendingOrders > 0 ? 'warning' : 'positive' ?>">
        <?= $pendingOrders > 0 ? '<i class="fa-solid fa-clock"></i> Requires processing' : '<i class="fa-solid fa-check"></i> All orders processed' ?>
      </span>
    </div>
    <div class="admin-stat-icon coral">
      <i class="fa-solid fa-hourglass-half"></i>
    </div>
  </div>

  <!-- 6. Low Stock Alert -->
  <div class="admin-stat-card">
    <div class="admin-stat-info">
      <span class="admin-stat-label">Low Stock Items</span>
      <span class="admin-stat-value" style="color: <?= $lowStockProducts > 0 ? '#F59E0B' : 'var(--admin-text-main)' ?>;">
        <?= number_format($lowStockProducts) ?>
      </span>
      <span class="admin-stat-sub <?= $lowStockProducts > 0 ? 'danger' : 'positive' ?>">
        <?= $lowStockProducts > 0 ? '<i class="fa-solid fa-triangle-exclamation"></i> Stock &le; 5 units' : '<i class="fa-solid fa-shield-check"></i> Healthy inventory' ?>
      </span>
    </div>
    <div class="admin-stat-icon amber">
      <i class="fa-solid fa-triangle-exclamation"></i>
    </div>
  </div>
</div>

<!-- Charts Section: 2 Columns (Monthly Revenue Trend + Order Status Doughnut) -->
<div class="admin-grid-2">
  <!-- Monthly Revenue Trend Chart -->
  <div class="admin-card" style="margin-bottom: 0;">
    <div class="admin-card-header">
      <div class="admin-card-title">
        <i class="fa-solid fa-chart-line"></i>
        <span>Monthly Sales &amp; Revenue Overview</span>
      </div>
      <span style="font-size: 0.78rem; color: var(--admin-text-muted);">Last 6 Months</span>
    </div>
    <div style="height: 280px; position: relative;">
      <canvas id="monthlySalesChart"></canvas>
    </div>
  </div>

  <!-- Order Status Breakdown Doughnut Chart -->
  <div class="admin-card" style="margin-bottom: 0;">
    <div class="admin-card-header">
      <div class="admin-card-title">
        <i class="fa-solid fa-chart-pie"></i>
        <span>Order Statuses</span>
      </div>
      <a href="<?= url('admin/orders.php') ?>" style="font-size: 0.78rem; color: var(--admin-primary); text-decoration: none; font-weight: 600;">
        All Orders &rarr;
      </a>
    </div>
    <div style="height: 240px; position: relative; display: flex; align-items: center; justify-content: center;">
      <canvas id="orderStatusChart"></canvas>
    </div>
  </div>
</div>

<div style="height: 1.5rem;"></div>

<!-- Live Data Tables: Top Selling Products + Recent Orders -->
<div class="admin-grid-2">
  <!-- Left: Recent Orders Table -->
  <div class="admin-card" style="margin-bottom: 0;">
    <div class="admin-card-header">
      <div class="admin-card-title">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <span>Recent Orders</span>
      </div>
      <a href="<?= url('admin/orders.php') ?>" class="btn-admin btn-admin-outline btn-admin-sm">
        View All Orders
      </a>
    </div>

    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Order #</th>
            <th>Customer</th>
            <th>Date</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentOrders)): ?>
            <tr>
              <td colspan="6" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                No orders recorded in the system yet.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($recentOrders as $ord): ?>
              <tr>
                <td>
                  <strong style="color: var(--admin-primary);"><?= e($ord['order_number']) ?></strong>
                </td>
                <td>
                  <div style="font-weight: 600;"><?= e($ord['customer_name'] ?? $ord['shipping_name']) ?></div>
                  <div style="font-size: 0.72rem; color: var(--admin-text-muted);"><?= e($ord['shipping_city']) ?></div>
                </td>
                <td style="white-space: nowrap;">
                  <?= date('M d, Y', strtotime($ord['order_date'])) ?>
                </td>
                <td>
                  <strong><?= format_price($ord['total_amount']) ?></strong>
                </td>
                <td>
                  <span class="status-badge <?= e($ord['status']) ?>">
                    <?= e($ord['status']) ?>
                  </span>
                </td>
                <td>
                  <a href="<?= url('admin/order-details.php?id=' . $ord['order_id']) ?>" class="btn-admin btn-admin-outline btn-admin-sm" title="Inspect Order">
                    <i class="fa-solid fa-eye"></i> Details
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Right: Top Selling Products -->
  <div class="admin-card" style="margin-bottom: 0;">
    <div class="admin-card-header">
      <div class="admin-card-title">
        <i class="fa-solid fa-fire" style="color: #EF4444;"></i>
        <span>Top Selling Products</span>
      </div>
      <a href="<?= url('admin/products.php') ?>" style="font-size: 0.78rem; color: var(--admin-primary); text-decoration: none; font-weight: 600;">
        All Catalog &rarr;
      </a>
    </div>

    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Sold</th>
            <th>Stock</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($topSellingProducts)): ?>
            <tr>
              <td colspan="3" style="text-align: center; color: var(--admin-text-muted); padding: 2rem;">
                No product sales recorded yet.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($topSellingProducts as $tp): ?>
              <tr>
                <td>
                  <div class="table-product-cell">
                    <img src="<?= product_image_url($tp['image']) ?>" alt="<?= e($tp['product_name']) ?>" class="table-product-thumb">
                    <div class="table-product-info">
                      <a href="<?= url('admin/edit-product.php?id=' . $tp['product_id']) ?>" class="table-product-name" style="font-size: 0.8rem;">
                        <?= e(mb_strimwidth($tp['product_name'], 0, 32, '...')) ?>
                      </a>
                      <span class="table-product-meta"><?= format_price($tp['price']) ?></span>
                    </div>
                  </div>
                </td>
                <td>
                  <span style="font-weight: 700; color: var(--admin-primary);"><?= (int)$tp['sold_count'] ?></span>
                </td>
                <td>
                  <span class="status-badge <?= $tp['stock'] <= 5 ? 'low-stock' : 'delivered' ?>" style="font-size: 0.7rem; padding: 1px 6px;">
                    <?= (int)$tp['stock'] ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Chart.js Initialization Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  // 1. Monthly Revenue Line Chart
  const salesCtx = document.getElementById('monthlySalesChart');
  if (salesCtx) {
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: <?= json_encode($monthsLabels) ?>,
        datasets: [{
          label: 'Revenue (₹)',
          data: <?= json_encode($monthsRevenue) ?>,
          borderColor: '#6C4AB6',
          backgroundColor: 'rgba(108, 74, 182, 0.08)',
          fill: true,
          tension: 0.35,
          borderWidth: 3,
          pointBackgroundColor: '#6C4AB6',
          pointRadius: 4,
          pointHoverRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function(context) {
                return ' Revenue: ₹' + Number(context.parsed.y).toLocaleString('en-IN');
              }
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: { color: '#F1F1F7' },
            ticks: {
              callback: function(value) {
                return '₹' + (value >= 1000 ? (value/1000).toFixed(0) + 'k' : value);
              }
            }
          },
          x: {
            grid: { display: false }
          }
        }
      }
    });
  }

  // 2. Order Status Doughnut Chart
  const statusCtx = document.getElementById('orderStatusChart');
  if (statusCtx) {
    const statusData = <?= json_encode($orderStatusData) ?>;
    const labels = Object.keys(statusData).map(s => s.charAt(0).toUpperCase() + s.slice(1));
    const counts = Object.values(statusData);

    new Chart(statusCtx, {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [{
          data: counts,
          backgroundColor: [
            '#F59E0B', // Pending (Amber)
            '#3B82F6', // Confirmed (Blue)
            '#8B5CF6', // Processing (Purple)
            '#06B6D4', // Shipped (Cyan)
            '#10B981', // Delivered (Green)
            '#EF4444'  // Cancelled (Red)
          ],
          borderWidth: 2,
          borderColor: '#FFFFFF'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              boxWidth: 10,
              padding: 12,
              font: { size: 11, family: 'Inter' }
            }
          }
        }
      }
    });
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
