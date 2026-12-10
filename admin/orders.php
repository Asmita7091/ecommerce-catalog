<?php
/**
 * Administrator Order Management Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'orders';
$pageTitle = 'Order Management';

require_once __DIR__ . '/includes/header.php';

// Quick inline status change handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_status') {
    verify_csrf_post();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['new_status'] ?? '');
    $allowedStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];

    if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true)) {
        try {
            $pdo->beginTransaction();

            // Fetch current status
            $cStmt = $pdo->prepare("SELECT status FROM orders WHERE order_id = :id FOR UPDATE");
            $cStmt->execute([':id' => $orderId]);
            $currentStatus = $cStmt->fetchColumn();

            if ($currentStatus && $currentStatus !== $newStatus) {
                // If cancelling, restore stock
                if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
                    $itemStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = :id");
                    $itemStmt->execute([':id' => $orderId]);
                    $items = $itemStmt->fetchAll();

                    $restockStmt = $pdo->prepare("UPDATE products SET stock = stock + :qty WHERE product_id = :pid");
                    foreach ($items as $item) {
                        if (!empty($item['product_id'])) {
                            $restockStmt->execute([
                                ':qty' => (int)$item['quantity'],
                                ':pid' => (int)$item['product_id']
                            ]);
                        }
                    }
                }

                $upStmt = $pdo->prepare("UPDATE orders SET status = :status, updated_at = NOW() WHERE order_id = :id");
                $upStmt->execute([':status' => $newStatus, ':id' => $orderId]);
                $pdo->commit();

                set_flash('success', "Order #{$orderId} status updated to " . ucfirst($newStatus) . ".");
            } else {
                $pdo->rollBack();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Quick status update error: " . $e->getMessage());
            set_flash('error', "Could not update order #{$orderId}: " . $e->getMessage());
        }
    }
    redirect('admin/orders.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

// Search & Filtering
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$paymentFilter = trim($_GET['payment_status'] ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate = trim($_GET['to_date'] ?? '');
$sort = trim($_GET['sort'] ?? 'date_desc');

$where = [];
$params = [];

if ($search !== '') {
    if (is_numeric($search)) {
        $where[] = "(o.order_id = :search_id OR o.shipping_phone LIKE :search_str OR u.name LIKE :search_str)";
        $params[':search_id'] = (int)$search;
        $params[':search_str'] = '%' . $search . '%';
    } else {
        $where[] = "(u.name LIKE :search OR u.email LIKE :search OR o.shipping_name LIKE :search OR o.shipping_city LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
}

if ($statusFilter !== '' && in_array($statusFilter, ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
    $where[] = "o.status = :status";
    $params[':status'] = $statusFilter;
}

if ($paymentFilter !== '' && in_array($paymentFilter, ['paid', 'unpaid', 'refunded'], true)) {
    $where[] = "o.payment_status = :payment_status";
    $params[':payment_status'] = $paymentFilter;
}

if ($fromDate !== '') {
    $where[] = "DATE(o.order_date) >= :from_date";
    $params[':from_date'] = $fromDate;
}

if ($toDate !== '') {
    $where[] = "DATE(o.order_date) <= :to_date";
    $params[':to_date'] = $toDate;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$orderBy = "o.order_date DESC";
if ($sort === 'date_asc') $orderBy = "o.order_date ASC";
if ($sort === 'amount_desc') $orderBy = "o.total_amount DESC";
if ($sort === 'amount_asc') $orderBy = "o.total_amount ASC";

// Pagination
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalOrders = 0;

try {
    $countSql = "
        SELECT COUNT(DISTINCT o.order_id)
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        $whereSql
    ";
    $cStmt = $pdo->prepare($countSql);
    $cStmt->execute($params);
    $totalOrders = (int)$cStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalOrders / $perPage));
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT o.*, u.name AS customer_name, u.email AS customer_email,
               COUNT(oi.order_item_id) AS total_items
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        $whereSql
        GROUP BY o.order_id
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll();

    // Summary counts for tabs
    $statusCounts = [
        'all'        => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'pending'    => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
        'processing' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'processing'")->fetchColumn(),
        'shipped'    => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'shipped'")->fetchColumn(),
        'delivered'  => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn(),
        'cancelled'  => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn(),
    ];
} catch (PDOException $e) {
    error_log("Admin orders fetch error: " . $e->getMessage());
    $orders = [];
    $totalPages = 1;
    $statusCounts = ['all' => 0, 'pending' => 0, 'processing' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0];
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Order Management</h1>
    <p>Track, fulfill, and manage customer orders across all lifecycle stages.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/reports.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-chart-line"></i> Sales Analytics
    </a>
  </div>
</div>

<!-- Lifecycle Status Quick Filter Pills -->
<div style="display: flex; gap: 10px; margin-bottom: 20px; overflow-x: auto; padding-bottom: 4px;">
  <a href="<?= url('admin/orders.php') ?>" class="btn-admin <?= empty($statusFilter) ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    All Orders (<?= $statusCounts['all'] ?>)
  </a>
  <a href="<?= url('admin/orders.php?status=pending') ?>" class="btn-admin <?= $statusFilter === 'pending' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Pending (<?= $statusCounts['pending'] ?>)
  </a>
  <a href="<?= url('admin/orders.php?status=processing') ?>" class="btn-admin <?= $statusFilter === 'processing' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Processing (<?= $statusCounts['processing'] ?>)
  </a>
  <a href="<?= url('admin/orders.php?status=shipped') ?>" class="btn-admin <?= $statusFilter === 'shipped' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Shipped (<?= $statusCounts['shipped'] ?>)
  </a>
  <a href="<?= url('admin/orders.php?status=delivered') ?>" class="btn-admin <?= $statusFilter === 'delivered' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Delivered (<?= $statusCounts['delivered'] ?>)
  </a>
  <a href="<?= url('admin/orders.php?status=cancelled') ?>" class="btn-admin <?= $statusFilter === 'cancelled' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Cancelled (<?= $statusCounts['cancelled'] ?>)
  </a>
</div>

<!-- Advanced Search & Filter Bar -->
<div class="admin-card" style="margin-bottom: 24px;">
  <div class="admin-card-body" style="padding: 18px 24px;">
    <form action="<?= url('admin/orders.php') ?>" method="GET" class="admin-filter-grid">
      <?php if (!empty($statusFilter)): ?>
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <?php endif; ?>

      <div class="admin-form-group admin-filter-search" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Search Order</label>
        <input 
          type="text" 
          name="search" 
          class="admin-input" 
          placeholder="Order ID, Customer, Phone, City..." 
          value="<?= e($search) ?>"
        >
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Payment</label>
        <select name="payment_status" class="admin-select">
          <option value="">All Payments</option>
          <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
          <option value="unpaid" <?= $paymentFilter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
          <option value="refunded" <?= $paymentFilter === 'refunded' ? 'selected' : '' ?>>Refunded</option>
        </select>
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">From Date</label>
        <input type="date" name="from_date" class="admin-input" value="<?= e($fromDate) ?>">
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">To Date</label>
        <input type="date" name="to_date" class="admin-input" value="<?= e($toDate) ?>">
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Sort</label>
        <select name="sort" class="admin-select">
          <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Newest First</option>
          <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Oldest First</option>
          <option value="amount_desc" <?= $sort === 'amount_desc' ? 'selected' : '' ?>>Highest Total</option>
          <option value="amount_asc" <?= $sort === 'amount_asc' ? 'selected' : '' ?>>Lowest Total</option>
        </select>
      </div>

      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn-admin btn-admin-primary" style="padding:10px 16px;">
          <i class="fa-solid fa-filter"></i> Apply
        </button>
        <a href="<?= url('admin/orders.php') ?>" class="btn-admin btn-admin-outline" title="Reset Filters" style="padding:10px 14px;">
          <i class="fa-solid fa-rotate-left"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Orders Registry Card -->
<div class="admin-card">
  <div class="admin-card-header" style="justify-content: space-between;">
    <h3><i class="fa-solid fa-box-archive" style="color:var(--admin-primary); margin-right:8px;"></i> Orders Registry (<?= $totalOrders ?>)</h3>
    <span style="font-size: 13px; color: var(--admin-text-muted);">Page <?= $page ?> of <?= $totalPages ?></span>
  </div>
  <div class="admin-card-body" style="padding: 0;">
    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Date</th>
            <th>Items</th>
            <th>Total Amount</th>
            <th>Payment</th>
            <th>Status</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($orders)): ?>
            <tr>
              <td colspan="8" class="admin-empty-state">
                <i class="fa-solid fa-box-open" style="font-size: 32px; color: var(--admin-border); margin-bottom: 12px; display: block;"></i>
                No customer orders match the current filter criteria.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($orders as $ord): ?>
              <tr>
                <td>
                  <a href="<?= url('admin/order-details.php?id=' . (int)$ord['order_id']) ?>" style="font-weight: 700; color: var(--admin-primary); text-decoration: none;">
                    #<?= (int)$ord['order_id'] ?>
                  </a>
                </td>
                <td>
                  <div style="font-weight: 600; color: var(--admin-text-dark);"><?= e($ord['customer_name']) ?></div>
                  <div style="font-size: 12px; color: var(--admin-text-muted);"><?= e($ord['customer_email']) ?></div>
                </td>
                <td>
                  <div style="font-size: 13px; font-weight: 500; color: var(--admin-text-dark);"><?= date('M j, Y', strtotime($ord['order_date'])) ?></div>
                  <div style="font-size: 11px; color: var(--admin-text-muted);"><?= date('g:i A', strtotime($ord['order_date'])) ?></div>
                </td>
                <td>
                  <span class="admin-badge admin-badge-info"><?= (int)$ord['total_items'] ?> item(s)</span>
                </td>
                <td>
                  <strong style="color: var(--admin-text-dark); font-size: 14px;"><?= format_price($ord['total_amount']) ?></strong>
                </td>
                <td>
                  <?php if ($ord['payment_status'] === 'paid'): ?>
                    <span class="admin-badge admin-badge-success"><i class="fa-solid fa-circle-check" style="font-size:10px;"></i> Paid</span>
                  <?php elseif ($ord['payment_status'] === 'refunded'): ?>
                    <span class="admin-badge admin-badge-danger">Refunded</span>
                  <?php else: ?>
                    <span class="admin-badge admin-badge-warning"><i class="fa-solid fa-clock" style="font-size:10px;"></i> Unpaid</span>
                  <?php endif; ?>
                  <div style="font-size: 11px; color: var(--admin-text-muted); margin-top: 2px;">
                    <?= strtoupper(e($ord['payment_method'] ?? 'COD')) ?>
                  </div>
                </td>
                <td>
                  <?php
                    $st = strtolower($ord['status']);
                    $stBadgeClass = 'admin-badge-warning';
                    if ($st === 'delivered') $stBadgeClass = 'admin-badge-success';
                    elseif ($st === 'shipped') $stBadgeClass = 'admin-badge-info';
                    elseif ($st === 'processing' || $st === 'confirmed') $stBadgeClass = 'admin-badge-primary';
                    elseif ($st === 'cancelled') $stBadgeClass = 'admin-badge-danger';
                  ?>
                  <span class="admin-badge <?= $stBadgeClass ?>" style="font-weight:600;">
                    <?= ucfirst($st) ?>
                  </span>
                </td>
                <td style="text-align: right;">
                  <a href="<?= url('admin/order-details.php?id=' . (int)$ord['order_id']) ?>" class="btn-admin btn-admin-outline" style="padding: 6px 12px; font-size: 12px;">
                    <i class="fa-solid fa-eye"></i> Details
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
      <div class="admin-pagination">
        <?php if ($page > 1): ?>
          <a href="<?= url('admin/orders.php?' . http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-left"></i>
          </a>
        <?php endif; ?>

        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
          <a href="<?= url('admin/orders.php?' . http_build_query(array_merge($_GET, ['page' => $p]))) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="<?= url('admin/orders.php?' . http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-right"></i>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
