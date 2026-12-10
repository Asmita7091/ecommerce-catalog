<?php
/**
 * Administrator Reports & Analytics Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'reports';
$pageTitle = 'Reports & Analytics';

require_once __DIR__ . '/includes/auth.php';
verify_admin_session();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Export CSV handler
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'sales_report_' . date('Y-m-d_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $out = fopen('php://output', 'w');
    // Output BOM for Excel UTF-8 compatibility
    fputs($out, "\xEF\xBB\xBF");
    
    fputcsv($out, ['Order ID', 'Customer Name', 'Customer Email', 'Order Date', 'Items Count', 'Payment Method', 'Payment Status', 'Order Status', 'Total Amount']);

    $stmt = $pdo->query("
        SELECT o.order_id, u.name AS customer_name, u.email AS customer_email, o.order_date,
               COUNT(oi.order_item_id) AS total_items, o.payment_method, o.payment_status, o.status, o.total_amount
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        GROUP BY o.order_id
        ORDER BY o.order_date DESC
    ");
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, [
            $r['order_id'],
            $r['customer_name'],
            $r['customer_email'],
            $r['order_date'],
            $r['total_items'],
            $r['payment_method'],
            $r['payment_status'],
            $r['status'],
            $r['total_amount']
        ]);
    }
    fclose($out);
    exit;
}

require_once __DIR__ . '/includes/header.php';

// Date range filtering
$period = trim($_GET['period'] ?? '30'); // default 30 days
$days = 30;
if ($period === '7') $days = 7;
elseif ($period === '90') $days = 90;
elseif ($period === '365') $days = 365;
elseif ($period === 'all') $days = 3650;

try {
    // 1. Executive Summary Metrics for Selected Period
    $sumStmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(total_amount), 0) AS total_revenue,
            COUNT(*) AS total_orders,
            COALESCE(AVG(total_amount), 0) AS avg_order_value
        FROM orders
        WHERE status != 'cancelled'
          AND order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
    ");
    $sumStmt->bindValue(':days', $days, PDO::PARAM_INT);
    $sumStmt->execute();
    $summary = $sumStmt->fetch();

    $totRev = (float)($summary['total_revenue'] ?? 0);
    $totOrders = (int)($summary['total_orders'] ?? 0);
    $aov = (float)($summary['avg_order_value'] ?? 0);

    // Units sold in period
    $uStmt = $pdo->prepare("
        SELECT COALESCE(SUM(oi.quantity), 0)
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.status != 'cancelled'
          AND o.order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
    ");
    $uStmt->bindValue(':days', $days, PDO::PARAM_INT);
    $uStmt->execute();
    $unitsSold = (int)$uStmt->fetchColumn();

    // 2. Daily Sales Trend for Chart
    $dailyStmt = $pdo->prepare("
        SELECT DATE(order_date) AS odate, 
               COALESCE(SUM(total_amount), 0) AS daily_rev,
               COUNT(*) AS daily_orders
        FROM orders
        WHERE status != 'cancelled'
          AND order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
        GROUP BY DATE(order_date)
        ORDER BY odate ASC
    ");
    $dailyStmt->bindValue(':days', $days, PDO::PARAM_INT);
    $dailyStmt->execute();
    $dailyData = $dailyStmt->fetchAll();

    $chartLabels = [];
    $chartRevenues = [];
    $chartOrders = [];
    foreach ($dailyData as $d) {
        $chartLabels[] = date('M j', strtotime($d['odate']));
        $chartRevenues[] = (float)$d['daily_rev'];
        $chartOrders[] = (int)$d['daily_orders'];
    }

    // 3. Category Sales Distribution
    $deptStmt = $pdo->query("
        SELECT COALESCE(p.gender, 'Unspecified') AS dept, 
               COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS dept_revenue,
               COALESCE(SUM(oi.quantity), 0) AS dept_units
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.status != 'cancelled'
        GROUP BY p.gender
        ORDER BY dept_revenue DESC
    ");
    $deptSales = $deptStmt->fetchAll();

    $deptLabels = [];
    $deptRevenues = [];
    foreach ($deptSales as $ds) {
        $deptLabels[] = $ds['dept'];
        $deptRevenues[] = (float)$ds['dept_revenue'];
    }

    // 4. Top Selling Products Table
    $topStmt = $pdo->query("
        SELECT p.product_id, p.product_name, p.image, p.gender, p.main_category, p.subcategory, p.price,
               COALESCE(SUM(oi.quantity), 0) AS total_units_sold,
               COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_sales_val
        FROM products p
        LEFT JOIN order_items oi ON p.product_id = oi.product_id
        LEFT JOIN orders o ON oi.order_id = o.order_id AND o.status != 'cancelled'
        GROUP BY p.product_id
        ORDER BY total_units_sold DESC, total_sales_val DESC
        LIMIT 10
    ");
    $topProducts = $topStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Analytics query error: " . $e->getMessage());
    $totRev = 0;
    $totOrders = 0;
    $aov = 0;
    $unitsSold = 0;
    $chartLabels = [];
    $chartRevenues = [];
    $chartOrders = [];
    $deptLabels = [];
    $deptRevenues = [];
    $topProducts = [];
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Reports &amp; Sales Analytics</h1>
    <p>Comprehensive sales performance metrics, revenue growth charts, and catalog insights.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/reports.php?export=csv') ?>" class="btn-admin btn-admin-primary">
      <i class="fa-solid fa-file-csv"></i> Export Orders (CSV)
    </a>
  </div>
</div>

<!-- Date Filter Ribbon -->
<div style="display: flex; gap: 8px; margin-bottom: 24px; overflow-x: auto; padding-bottom: 4px;">
  <a href="<?= url('admin/reports.php?period=7') ?>" class="btn-admin <?= $period === '7' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Last 7 Days
  </a>
  <a href="<?= url('admin/reports.php?period=30') ?>" class="btn-admin <?= $period === '30' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Last 30 Days
  </a>
  <a href="<?= url('admin/reports.php?period=90') ?>" class="btn-admin <?= $period === '90' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Last 90 Days
  </a>
  <a href="<?= url('admin/reports.php?period=365') ?>" class="btn-admin <?= $period === '365' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    This Past Year
  </a>
  <a href="<?= url('admin/reports.php?period=all') ?>" class="btn-admin <?= $period === 'all' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    All-Time Records
  </a>
</div>

<!-- Executive Summary Metric Cards -->
<div class="admin-kpi-grid">
  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(108, 74, 182, 0.1); color: var(--admin-primary);">
      <i class="fa-solid fa-indian-rupee-sign"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Gross Revenue</div>
      <div class="admin-kpi-value"><?= format_price($totRev) ?></div>
      <div class="admin-kpi-subtext">Completed orders in period</div>
    </div>
  </div>

  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(232, 106, 106, 0.1); color: var(--admin-coral);">
      <i class="fa-solid fa-receipt"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Total Orders</div>
      <div class="admin-kpi-value"><?= number_format($totOrders) ?></div>
      <div class="admin-kpi-subtext">Excludes cancellations</div>
    </div>
  </div>

  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
      <i class="fa-solid fa-basket-shopping"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Average Order Value</div>
      <div class="admin-kpi-value"><?= format_price($aov) ?></div>
      <div class="admin-kpi-subtext">Per checkout transaction</div>
    </div>
  </div>

  <div class="admin-kpi-card">
    <div class="admin-kpi-icon" style="background: rgba(59, 130, 246, 0.1); color: #3B82F6;">
      <i class="fa-solid fa-shirt"></i>
    </div>
    <div class="admin-kpi-info">
      <div class="admin-kpi-label">Merchandise Units Sold</div>
      <div class="admin-kpi-value"><?= number_format($unitsSold) ?></div>
      <div class="admin-kpi-subtext">Fashion garments fulfilled</div>
    </div>
  </div>
</div>

<!-- Charts Grid -->
<div class="admin-charts-grid" style="margin-top: 24px; margin-bottom: 24px;">
  <!-- Revenue Timeline Chart -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3><i class="fa-solid fa-chart-area" style="color:var(--admin-primary); margin-right:8px;"></i> Revenue Trend</h3>
    </div>
    <div class="admin-card-body">
      <div class="admin-chart-container" style="height: 300px;">
        <canvas id="revenueTrendChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Department Share Chart -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3><i class="fa-solid fa-chart-pie" style="color:var(--admin-primary); margin-right:8px;"></i> Department Sales Share</h3>
    </div>
    <div class="admin-card-body">
      <div class="admin-chart-container" style="height: 300px;">
        <canvas id="departmentShareChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Top Selling Products Table Card -->
<div class="admin-card">
  <div class="admin-card-header">
    <h3><i class="fa-solid fa-trophy" style="color:var(--admin-primary); margin-right:8px;"></i> Top Performing Fashion Items</h3>
  </div>
  <div class="admin-card-body" style="padding: 0;">
    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Rank</th>
            <th>Product Item</th>
            <th>Department &amp; Category</th>
            <th>Price</th>
            <th>Units Sold</th>
            <th>Total Sales Generated</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($topProducts)): ?>
            <tr>
              <td colspan="7" class="admin-empty-state">No sales recorded yet.</td>
            </tr>
          <?php else: ?>
            <?php $rank = 1; foreach ($topProducts as $tp): ?>
              <tr>
                <td>
                  <span style="width: 28px; height: 28px; border-radius: 50%; background: <?= $rank <= 3 ? 'var(--admin-primary)' : 'var(--admin-bg)' ?>; color: <?= $rank <= 3 ? '#FFFFFF' : 'var(--admin-text-dark)' ?>; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px;">
                    <?= $rank ?>
                  </span>
                </td>
                <td>
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <img 
                      src="<?= product_image_url($tp['image'] ?? '') ?>" 
                      alt="<?= e($tp['product_name']) ?>" 
                      style="width: 40px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border);"
                    >
                    <a href="<?= url('admin/edit-product.php?id=' . (int)$tp['product_id']) ?>" style="font-weight: 600; color: var(--admin-text-dark); text-decoration: none;">
                      <?= e(mb_strimwidth($tp['product_name'], 0, 45, '...')) ?>
                    </a>
                  </div>
                </td>
                <td>
                  <div style="font-size: 13px; font-weight: 500; color: var(--admin-text-dark);"><?= e($tp['gender']) ?></div>
                  <div style="font-size: 11px; color: var(--admin-text-muted);"><?= e($tp['main_category']) ?> &gt; <?= e($tp['subcategory']) ?></div>
                </td>
                <td><strong><?= format_price($tp['price']) ?></strong></td>
                <td>
                  <span class="admin-badge admin-badge-info"><?= (int)$tp['total_units_sold'] ?> units</span>
                </td>
                <td>
                  <strong style="color: var(--admin-primary); font-size: 14px;"><?= format_price($tp['total_sales_val']) ?></strong>
                </td>
                <td style="text-align: right;">
                  <a href="<?= url('admin/edit-product.php?id=' . (int)$tp['product_id']) ?>" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px;">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                  </a>
                </td>
              </tr>
            <?php $rank++; endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Revenue Trend Chart
const revCtx = document.getElementById('revenueTrendChart');
if (revCtx) {
  new Chart(revCtx, {
    type: 'line',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [{
        label: 'Revenue (₹)',
        data: <?= json_encode($chartRevenues) ?>,
        borderColor: '#6C4AB6',
        backgroundColor: 'rgba(108, 74, 182, 0.12)',
        fill: true,
        tension: 0.35,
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
              return ' ₹' + Number(context.raw).toLocaleString('en-IN', {minimumFractionDigits: 2});
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(0, 0, 0, 0.05)' },
          ticks: {
            callback: function(value) { return '₹' + Number(value).toLocaleString('en-IN'); }
          }
        },
        x: {
          grid: { display: false }
        }
      }
    }
  });
}

// Department Share Chart
const deptCtx = document.getElementById('departmentShareChart');
if (deptCtx) {
  new Chart(deptCtx, {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($deptLabels) ?>,
      datasets: [{
        data: <?= json_encode($deptRevenues) ?>,
        backgroundColor: ['#6C4AB6', '#E86A6A', '#3B82F6', '#10B981', '#F59E0B'],
        borderWidth: 2,
        borderColor: '#FFFFFF'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' }
      },
      cutout: '65%'
    }
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
