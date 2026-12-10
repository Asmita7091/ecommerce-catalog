<?php
/**
 * Administrator Customer Management Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'customers';
$pageTitle = 'Customer Management';

require_once __DIR__ . '/includes/header.php';

// Search and filter parameters
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$viewCustomerId = isset($_GET['view']) && is_numeric($_GET['view']) ? (int)$_GET['view'] : 0;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($roleFilter !== '' && in_array($roleFilter, ['customer', 'admin'], true)) {
    $where[] = "u.role = :role";
    $params[':role'] = $roleFilter;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Pagination
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalCustomers = 0;

try {
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM users u $whereSql");
    $cStmt->execute($params);
    $totalCustomers = (int)$cStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalCustomers / $perPage));
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT u.user_id, u.name, u.email, u.role, u.phone, u.created_at,
               COUNT(o.order_id) AS total_orders,
               COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON u.user_id = o.user_id
        $whereSql
        GROUP BY u.user_id
        ORDER BY u.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $customers = $stmt->fetchAll();

    // Customer Detail View if requested
    $selectedCustomer = null;
    $customerOrders = [];
    if ($viewCustomerId > 0) {
        $uStmt = $pdo->prepare("SELECT user_id, name, email, phone, role, created_at FROM users WHERE user_id = :id");
        $uStmt->execute([':id' => $viewCustomerId]);
        $selectedCustomer = $uStmt->fetch();

        if ($selectedCustomer) {
            $oStmt = $pdo->prepare("
                SELECT order_id, order_date, total_amount, status, payment_status, payment_method, shipping_city
                FROM orders 
                WHERE user_id = :id 
                ORDER BY order_date DESC
            ");
            $oStmt->execute([':id' => $viewCustomerId]);
            $customerOrders = $oStmt->fetchAll();
        }
    }

} catch (PDOException $e) {
    error_log("Customers list query error: " . $e->getMessage());
    $customers = [];
    $totalPages = 1;
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Customer Management</h1>
    <p>View registered customer profiles, track lifetime value, and inspect purchase histories.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/orders.php') ?>" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-box-archive"></i> All Orders
    </a>
  </div>
</div>

<!-- Customer Profile Modal / Detail View if selected -->
<?php if ($selectedCustomer): ?>
  <div class="admin-card" style="margin-bottom: 24px; border-left: 4px solid var(--admin-primary);">
    <div class="admin-card-header" style="justify-content: space-between;">
      <div style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--admin-primary); color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px;">
          <?= strtoupper(substr($selectedCustomer['name'], 0, 1)) ?>
        </div>
        <div>
          <h3 style="margin: 0; font-size: 18px;"><?= e($selectedCustomer['name']) ?></h3>
          <span style="font-size: 13px; color: var(--admin-text-muted);">
            Customer ID: #<?= (int)$selectedCustomer['user_id'] ?> &bull; Joined <?= date('M j, Y', strtotime($selectedCustomer['created_at'])) ?>
          </span>
        </div>
      </div>
      <a href="<?= url('admin/customers.php') ?>" class="btn-admin btn-admin-outline" style="padding: 6px 12px; font-size: 13px;">
        <i class="fa-solid fa-xmark"></i> Close Details
      </a>
    </div>
    <div class="admin-card-body">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px;">
        <div style="background: var(--admin-bg); padding: 14px; border-radius: 8px;">
          <span style="font-size: 12px; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">Email Address</span>
          <strong style="color: var(--admin-text-dark);"><?= e($selectedCustomer['email']) ?></strong>
        </div>
        <div style="background: var(--admin-bg); padding: 14px; border-radius: 8px;">
          <span style="font-size: 12px; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">Phone Number</span>
          <strong style="color: var(--admin-text-dark);"><?= e($selectedCustomer['phone'] ?: 'Not Provided') ?></strong>
        </div>
        <div style="background: var(--admin-bg); padding: 14px; border-radius: 8px;">
          <span style="font-size: 12px; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">Account Role</span>
          <span class="admin-badge <?= $selectedCustomer['role'] === 'admin' ? 'admin-badge-coral' : 'admin-badge-primary' ?>">
            <?= ucfirst(e($selectedCustomer['role'])) ?>
          </span>
        </div>
        <div style="background: var(--admin-bg); padding: 14px; border-radius: 8px;">
          <span style="font-size: 12px; color: var(--admin-text-muted); display: block; margin-bottom: 4px;">Total Lifetime Orders</span>
          <strong style="color: var(--admin-primary); font-size: 16px;"><?= count($customerOrders) ?></strong>
        </div>
      </div>

      <!-- Customer's Past Orders -->
      <h4 style="font-size: 14px; font-weight: 700; color: var(--admin-text-dark); margin-bottom: 12px;">Order History (<?= count($customerOrders) ?>)</h4>
      <?php if (empty($customerOrders)): ?>
        <p style="font-size: 13px; color: var(--admin-text-muted);">This customer has not placed any orders yet.</p>
      <?php else: ?>
        <div class="admin-table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Order ID</th>
                <th>Order Date</th>
                <th>City</th>
                <th>Amount</th>
                <th>Payment</th>
                <th>Status</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($customerOrders as $co): ?>
                <tr>
                  <td>
                    <a href="<?= url('admin/order-details.php?id=' . (int)$co['order_id']) ?>" style="font-weight: 700; color: var(--admin-primary); text-decoration: none;">
                      #<?= (int)$co['order_id'] ?>
                    </a>
                  </td>
                  <td><?= date('M j, Y, g:i A', strtotime($co['order_date'])) ?></td>
                  <td><?= e($co['shipping_city'] ?: '-') ?></td>
                  <td><strong><?= format_price($co['total_amount']) ?></strong></td>
                  <td>
                    <span class="admin-badge <?= $co['payment_status'] === 'paid' ? 'admin-badge-success' : 'admin-badge-warning' ?>">
                      <?= ucfirst(e($co['payment_status'])) ?>
                    </span>
                  </td>
                  <td>
                    <?php
                      $cst = strtolower($co['status']);
                      $cstClass = 'admin-badge-warning';
                      if ($cst === 'delivered') $cstClass = 'admin-badge-success';
                      elseif ($cst === 'shipped') $cstClass = 'admin-badge-info';
                      elseif ($cst === 'cancelled') $cstClass = 'admin-badge-danger';
                    ?>
                    <span class="admin-badge <?= $cstClass ?>"><?= ucfirst($cst) ?></span>
                  </td>
                  <td style="text-align: right;">
                    <a href="<?= url('admin/order-details.php?id=' . (int)$co['order_id']) ?>" class="btn-admin btn-admin-outline" style="padding: 4px 10px; font-size: 12px;">
                      View Details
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
<?php endif; ?>

<!-- Filter & Search Bar -->
<div class="admin-card" style="margin-bottom: 24px;">
  <div class="admin-card-body" style="padding: 18px 24px;">
    <form action="<?= url('admin/customers.php') ?>" method="GET" class="admin-filter-grid">
      <div class="admin-form-group admin-filter-search" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Search Customers</label>
        <input 
          type="text" 
          name="search" 
          class="admin-input" 
          placeholder="Search by customer name, email address, or phone..." 
          value="<?= e($search) ?>"
        >
      </div>

      <div class="admin-form-group" style="margin-bottom: 0;">
        <label class="admin-label" style="font-size: 12px;">Account Role</label>
        <select name="role" class="admin-select">
          <option value="">All Account Types</option>
          <option value="customer" <?= $roleFilter === 'customer' ? 'selected' : '' ?>>Customer</option>
          <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
        </select>
      </div>

      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn-admin btn-admin-primary">
          <i class="fa-solid fa-magnifying-glass"></i> Search
        </button>
        <a href="<?= url('admin/customers.php') ?>" class="btn-admin btn-admin-outline" title="Reset Filters">
          <i class="fa-solid fa-rotate-left"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Customers Directory Table Card -->
<div class="admin-card">
  <div class="admin-card-header" style="justify-content: space-between;">
    <h3><i class="fa-solid fa-users" style="color:var(--admin-primary); margin-right:8px;"></i> Registered Customer Directory (<?= $totalCustomers ?>)</h3>
    <span style="font-size: 13px; color: var(--admin-text-muted);">Page <?= $page ?> of <?= $totalPages ?></span>
  </div>
  <div class="admin-card-body" style="padding: 0;">
    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Customer</th>
            <th>Contact Details</th>
            <th>Role</th>
            <th>Orders</th>
            <th>Total Spent</th>
            <th>Registered On</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($customers)): ?>
            <tr>
              <td colspan="7" class="admin-empty-state">
                <i class="fa-solid fa-user-slash" style="font-size: 32px; color: var(--admin-border); margin-bottom: 12px; display: block;"></i>
                No customer profiles match your search criteria.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($customers as $cust): ?>
              <tr>
                <td>
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(108, 74, 182, 0.1); color: var(--admin-primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                      <?= strtoupper(substr($cust['name'], 0, 1)) ?>
                    </div>
                    <div>
                      <div style="font-weight: 600; color: var(--admin-text-dark);"><?= e($cust['name']) ?></div>
                      <div style="font-size: 11px; color: var(--admin-text-muted);">ID #<?= (int)$cust['user_id'] ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="font-size: 13px; color: var(--admin-text-dark);"><?= e($cust['email']) ?></div>
                  <div style="font-size: 11px; color: var(--admin-text-muted); margin-top: 2px;">
                    <?= e($cust['phone'] ?: 'No phone') ?>
                  </div>
                </td>
                <td>
                  <span class="admin-badge <?= $cust['role'] === 'admin' ? 'admin-badge-coral' : 'admin-badge-primary' ?>">
                    <?= ucfirst(e($cust['role'])) ?>
                  </span>
                </td>
                <td>
                  <span class="admin-badge admin-badge-info">
                    <?= (int)$cust['total_orders'] ?> orders
                  </span>
                </td>
                <td>
                  <strong style="color: var(--admin-text-dark); font-size: 13px;">
                    <?= format_price($cust['total_spent']) ?>
                  </strong>
                </td>
                <td>
                  <div style="font-size: 13px; color: var(--admin-text-dark);"><?= date('M j, Y', strtotime($cust['created_at'])) ?></div>
                  <div style="font-size: 11px; color: var(--admin-text-muted);"><?= date('g:i A', strtotime($cust['created_at'])) ?></div>
                </td>
                <td style="text-align: right;">
                  <a href="<?= url('admin/customers.php?view=' . (int)$cust['user_id'] . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>" class="btn-admin btn-admin-outline" style="padding: 6px 12px; font-size: 12px;">
                    <i class="fa-solid fa-folder-open"></i> Orders &amp; Profile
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
          <a href="<?= url('admin/customers.php?' . http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-left"></i>
          </a>
        <?php endif; ?>

        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
          <a href="<?= url('admin/customers.php?' . http_build_query(array_merge($_GET, ['page' => $p]))) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="<?= url('admin/customers.php?' . http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-right"></i>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
