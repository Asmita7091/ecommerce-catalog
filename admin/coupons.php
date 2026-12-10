<?php
/**
 * Administrator Coupons & Discount Management Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'coupons';
$pageTitle = 'Coupons & Discounts';

require_once __DIR__ . '/includes/header.php';

$editCoupon = null;
$editId = isset($_GET['edit']) && is_numeric($_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editId > 0) {
    $eStmt = $pdo->prepare("SELECT * FROM coupons WHERE coupon_id = :id");
    $eStmt->execute([':id' => $editId]);
    $editCoupon = $eStmt->fetch();
}

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();
    $action = $_POST['action'] ?? '';

    // 1. ADD / CREATE COUPON
    if ($action === 'create') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $discountType = trim($_POST['discount_type'] ?? 'percentage');
        $discountValue = trim($_POST['discount_value'] ?? '0');
        $minOrderAmount = trim($_POST['min_order_amount'] ?? '0');
        $maxDiscountAmount = trim($_POST['max_discount_amount'] ?? '');
        $expiresAt = trim($_POST['expires_at'] ?? '');
        $usageLimit = trim($_POST['usage_limit'] ?? '');
        $status = isset($_POST['status']) ? 1 : 0;

        if (empty($code)) {
            set_flash('error', 'Coupon code is required.');
        } elseif (!preg_match('/^[A-Z0-9_-]{3,20}$/', $code)) {
            set_flash('error', 'Coupon code must be 3-20 uppercase letters, numbers, hyphens, or underscores.');
        } elseif (!is_numeric($discountValue) || (float)$discountValue <= 0) {
            set_flash('error', 'Please enter a valid positive discount amount.');
        } elseif ($discountType === 'percentage' && (float)$discountValue > 100) {
            set_flash('error', 'Percentage discount cannot exceed 100%.');
        } else {
            // Check uniqueness
            $chk = $pdo->prepare("SELECT coupon_id FROM coupons WHERE code = :code");
            $chk->execute([':code' => $code]);
            if ($chk->fetch()) {
                set_flash('error', "Coupon code '{$code}' already exists.");
            } else {
                try {
                    $ins = $pdo->prepare("
                        INSERT INTO coupons (
                            code, discount_type, discount_value, min_order_amount,
                            max_discount_amount, expires_at, usage_limit, used_count, status, created_at, updated_at
                        ) VALUES (
                            :code, :discount_type, :discount_value, :min_order,
                            :max_discount, :expires_at, :usage_limit, 0, :status, NOW(), NOW()
                        )
                    ");
                    $ins->execute([
                        ':code'         => $code,
                        ':discount_type'=> $discountType,
                        ':discount_value'=> (float)$discountValue,
                        ':min_order'    => !empty($minOrderAmount) ? (float)$minOrderAmount : 0.00,
                        ':max_discount' => !empty($maxDiscountAmount) ? (float)$maxDiscountAmount : null,
                        ':expires_at'   => !empty($expiresAt) ? $expiresAt : null,
                        ':usage_limit'  => !empty($usageLimit) ? (int)$usageLimit : null,
                        ':status'       => $status,
                    ]);
                    set_flash('success', "Coupon '{$code}' created successfully!");
                } catch (PDOException $e) {
                    error_log("Coupon create error: " . $e->getMessage());
                    set_flash('error', 'Database error creating coupon: ' . $e->getMessage());
                }
            }
        }
        redirect('admin/coupons.php');
    }

    // 2. UPDATE COUPON
    if ($action === 'update') {
        $couponId = (int)($_POST['coupon_id'] ?? 0);
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $discountType = trim($_POST['discount_type'] ?? 'percentage');
        $discountValue = trim($_POST['discount_value'] ?? '0');
        $minOrderAmount = trim($_POST['min_order_amount'] ?? '0');
        $maxDiscountAmount = trim($_POST['max_discount_amount'] ?? '');
        $expiresAt = trim($_POST['expires_at'] ?? '');
        $usageLimit = trim($_POST['usage_limit'] ?? '');
        $status = isset($_POST['status']) ? 1 : 0;

        if ($couponId <= 0 || empty($code)) {
            set_flash('error', 'Invalid coupon details provided.');
        } else {
            // Check uniqueness except self
            $chk = $pdo->prepare("SELECT coupon_id FROM coupons WHERE code = :code AND coupon_id != :id");
            $chk->execute([':code' => $code, ':id' => $couponId]);
            if ($chk->fetch()) {
                set_flash('error', "Another coupon already uses code '{$code}'.");
            } else {
                try {
                    $up = $pdo->prepare("
                        UPDATE coupons SET
                            code = :code,
                            discount_type = :discount_type,
                            discount_value = :discount_value,
                            min_order_amount = :min_order,
                            max_discount_amount = :max_discount,
                            expires_at = :expires_at,
                            usage_limit = :usage_limit,
                            status = :status,
                            updated_at = NOW()
                        WHERE coupon_id = :id
                    ");
                    $up->execute([
                        ':code'         => $code,
                        ':discount_type'=> $discountType,
                        ':discount_value'=> (float)$discountValue,
                        ':min_order'    => !empty($minOrderAmount) ? (float)$minOrderAmount : 0.00,
                        ':max_discount' => !empty($maxDiscountAmount) ? (float)$maxDiscountAmount : null,
                        ':expires_at'   => !empty($expiresAt) ? $expiresAt : null,
                        ':usage_limit'  => !empty($usageLimit) ? (int)$usageLimit : null,
                        ':status'       => $status,
                        ':id'           => $couponId,
                    ]);
                    set_flash('success', "Coupon '{$code}' updated successfully!");
                } catch (PDOException $e) {
                    error_log("Coupon update error: " . $e->getMessage());
                    set_flash('error', 'Database error updating coupon.');
                }
            }
        }
        redirect('admin/coupons.php');
    }

    // 3. TOGGLE STATUS
    if ($action === 'toggle_status') {
        $couponId = (int)($_POST['coupon_id'] ?? 0);
        if ($couponId > 0) {
            $pdo->prepare("UPDATE coupons SET status = NOT status, updated_at = NOW() WHERE coupon_id = :id")->execute([':id' => $couponId]);
            set_flash('success', 'Coupon status updated.');
        }
        redirect('admin/coupons.php');
    }

    // 4. DELETE COUPON
    if ($action === 'delete') {
        $couponId = (int)($_POST['coupon_id'] ?? 0);
        if ($couponId > 0) {
            $del = $pdo->prepare("DELETE FROM coupons WHERE coupon_id = :id");
            $del->execute([':id' => $couponId]);
            set_flash('success', 'Coupon deleted successfully.');
        }
        redirect('admin/coupons.php');
    }
}

// Fetch all coupons
try {
    $coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
} catch (PDOException $e) {
    error_log("Coupons fetch error: " . $e->getMessage());
    $coupons = [];
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Coupons &amp; Promotional Discounts</h1>
    <p>Create promotional coupon codes, set percentage/fixed discounts, and manage checkout incentives.</p>
  </div>
</div>

<div class="admin-split-grid">
  <!-- Left Column: Add / Edit Form -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3>
        <i class="fa-solid <?= $editCoupon ? 'fa-pen-to-square' : 'fa-ticket' ?>" style="color:var(--admin-primary); margin-right:8px;"></i>
        <?= $editCoupon ? 'Edit Coupon' : 'Create New Coupon' ?>
      </h3>
    </div>
    <div class="admin-card-body">
      <form action="<?= url('admin/coupons.php') ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editCoupon ? 'update' : 'create' ?>">
        <?php if ($editCoupon): ?>
          <input type="hidden" name="coupon_id" value="<?= (int)$editCoupon['coupon_id'] ?>">
        <?php endif; ?>

        <div class="admin-form-group">
          <label class="admin-label required" for="code">Coupon Code</label>
          <input 
            type="text" 
            name="code" 
            id="code" 
            class="admin-input" 
            placeholder="e.g. FESTIVE30" 
            value="<?= e($editCoupon['code'] ?? '') ?>" 
            style="text-transform: uppercase; font-family: monospace; font-weight: 700; letter-spacing: 1px;"
            required
          >
          <span class="admin-help-text">Code entered by customer during checkout.</span>
        </div>

        <div class="admin-form-row">
          <div class="admin-form-group">
            <label class="admin-label required" for="discount_type">Discount Type</label>
            <select name="discount_type" id="discount_type" class="admin-select">
              <option value="percentage" <?= ($editCoupon['discount_type'] ?? '') === 'percentage' ? 'selected' : '' ?>>Percentage (%)</option>
              <option value="fixed" <?= ($editCoupon['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed Amount (₹)</option>
            </select>
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="discount_value">Value</label>
            <input 
              type="number" 
              step="0.01" 
              min="0.01" 
              name="discount_value" 
              id="discount_value" 
              class="admin-input" 
              placeholder="e.g. 20" 
              value="<?= e($editCoupon['discount_value'] ?? '') ?>" 
              required
            >
          </div>
        </div>

        <div class="admin-form-row">
          <div class="admin-form-group">
            <label class="admin-label" for="min_order_amount">Min Order (₹)</label>
            <input 
              type="number" 
              step="0.01" 
              min="0" 
              name="min_order_amount" 
              id="min_order_amount" 
              class="admin-input" 
              placeholder="0.00" 
              value="<?= e($editCoupon['min_order_amount'] ?? '0.00') ?>"
            >
          </div>

          <div class="admin-form-group">
            <label class="admin-label" for="max_discount_amount">Max Cap (₹)</label>
            <input 
              type="number" 
              step="0.01" 
              min="0" 
              name="max_discount_amount" 
              id="max_discount_amount" 
              class="admin-input" 
              placeholder="Optional" 
              value="<?= e($editCoupon['max_discount_amount'] ?? '') ?>"
            >
          </div>
        </div>

        <div class="admin-form-row">
          <div class="admin-form-group">
            <label class="admin-label" for="expires_at">Expiry Date</label>
            <input 
              type="date" 
              name="expires_at" 
              id="expires_at" 
              class="admin-input" 
              value="<?= e($editCoupon['expires_at'] ?? '') ?>"
            >
          </div>

          <div class="admin-form-group">
            <label class="admin-label" for="usage_limit">Usage Limit</label>
            <input 
              type="number" 
              min="1" 
              name="usage_limit" 
              id="usage_limit" 
              class="admin-input" 
              placeholder="Unlimited" 
              value="<?= e($editCoupon['usage_limit'] ?? '') ?>"
            >
          </div>
        </div>

        <div class="admin-form-group" style="margin-top: 14px;">
          <label style="display:flex; align-items:center; gap:8px; font-size:14px; cursor:pointer;">
            <input 
              type="checkbox" 
              name="status" 
              value="1" 
              <?= (!isset($editCoupon) || $editCoupon['status']) ? 'checked' : '' ?> 
              style="accent-color:var(--admin-primary); width:18px; height:18px;"
            >
            <span style="font-weight: 600; color: var(--admin-text-dark);">Active for checkout use</span>
          </label>
        </div>

        <div style="display:flex; gap:10px; margin-top:20px;">
          <button type="submit" class="btn-admin btn-admin-primary" style="flex:1; justify-content:center;">
            <i class="fa-solid fa-floppy-disk"></i> <?= $editCoupon ? 'Save Changes' : 'Create Coupon' ?>
          </button>
          <?php if ($editCoupon): ?>
            <a href="<?= url('admin/coupons.php') ?>" class="btn-admin btn-admin-outline">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Right Column: Coupons Registry Table Card -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3><i class="fa-solid fa-ticket" style="color:var(--admin-primary); margin-right:8px;"></i> Existing Coupons (<?= count($coupons) ?>)</h3>
    </div>
    <div class="admin-card-body" style="padding: 0;">
      <div class="admin-table-responsive">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Discount</th>
              <th>Conditions</th>
              <th>Expiry</th>
              <th>Usage</th>
              <th>Status</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($coupons)): ?>
              <tr>
                <td colspan="7" class="admin-empty-state">
                  <i class="fa-solid fa-ticket-simple" style="font-size: 32px; color: var(--admin-border); margin-bottom: 12px; display: block;"></i>
                  No promotional discount coupons created yet.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($coupons as $cp): 
                $isExpired = !empty($cp['expires_at']) && strtotime($cp['expires_at']) < time();
              ?>
                <tr>
                  <td>
                    <span style="font-family: monospace; font-size: 14px; font-weight: 700; color: var(--admin-primary); background: rgba(108, 74, 182, 0.08); padding: 4px 8px; border-radius: 6px; letter-spacing: 0.5px;">
                      <?= e($cp['code']) ?>
                    </span>
                  </td>
                  <td>
                    <strong style="color: var(--admin-text-dark);">
                      <?php if ($cp['discount_type'] === 'percentage'): ?>
                        <?= (float)$cp['discount_value'] ?>% OFF
                      <?php else: ?>
                        <?= format_price($cp['discount_value']) ?> OFF
                      <?php endif; ?>
                    </strong>
                    <?php if (!empty($cp['max_discount_amount'])): ?>
                      <div style="font-size: 11px; color: var(--admin-text-muted);">
                        Up to <?= format_price($cp['max_discount_amount']) ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div style="font-size: 12px; color: var(--admin-text-dark);">
                      Min: <?= (float)$cp['min_order_amount'] > 0 ? format_price($cp['min_order_amount']) : 'None' ?>
                    </div>
                  </td>
                  <td>
                    <?php if (empty($cp['expires_at'])): ?>
                      <span style="font-size: 12px; color: var(--admin-text-muted);">Never</span>
                    <?php else: ?>
                      <div style="font-size: 12px; color: <?= $isExpired ? '#EF4444' : 'var(--admin-text-dark)' ?>; font-weight: <?= $isExpired ? '600' : 'normal' ?>;">
                        <?= date('M j, Y', strtotime($cp['expires_at'])) ?>
                        <?php if ($isExpired): ?>
                          <span style="display:block; font-size:10px; color:#EF4444;">Expired</span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span style="font-size: 13px; font-weight: 600; color: var(--admin-text-dark);">
                      <?= (int)$cp['used_count'] ?>
                    </span>
                    <span style="font-size: 11px; color: var(--admin-text-muted);">
                      / <?= !empty($cp['usage_limit']) ? (int)$cp['usage_limit'] : '&infin;' ?>
                    </span>
                  </td>
                  <td>
                    <form action="<?= url('admin/coupons.php') ?>" method="POST" style="display:inline;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="coupon_id" value="<?= (int)$cp['coupon_id'] ?>">
                      <button 
                        type="submit" 
                        class="admin-badge <?= $cp['status'] ? 'admin-badge-success' : 'admin-badge-warning' ?>" 
                        style="border:none; cursor:pointer;" 
                        title="Click to toggle"
                      >
                        <?= $cp['status'] ? 'Active' : 'Disabled' ?>
                      </button>
                    </form>
                  </td>
                  <td style="text-align: right;">
                    <div style="display: inline-flex; gap: 6px;">
                      <a href="<?= url('admin/coupons.php?edit=' . (int)$cp['coupon_id']) ?>" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px;" title="Edit Coupon">
                        <i class="fa-solid fa-pen-to-square"></i>
                      </a>

                      <form action="<?= url('admin/coupons.php') ?>" method="POST" style="display:inline;" onsubmit="return confirm('Delete coupon \'<?= addslashes(e($cp['code'])) ?>\'?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="coupon_id" value="<?= (int)$cp['coupon_id'] ?>">
                        <button type="submit" class="btn-admin btn-admin-danger" style="padding: 6px 10px; font-size: 12px;" title="Delete Coupon">
                          <i class="fa-solid fa-trash-can"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
