<?php
/**
 * Customer Account — Profile Overview & Settings Management
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login('account/profile.php');

$userId = current_user_id();
$errors = [];
$passwordErrors = [];

// Fetch fresh user data from database
try {
    $stmt = $pdo->prepare("SELECT user_id, name, email, phone, address, city, state, zip, country, role, created_at FROM users WHERE user_id = :id");
    $stmt->execute([':id' => $userId]);
    $userRecord = $stmt->fetch();

    if (!$userRecord) {
        redirect('logout.php');
    }
} catch (PDOException $e) {
    error_log("Profile load error: " . $e->getMessage());
    die("Database error while loading profile.");
}

// 1. Handle Profile Info Update (Name, Phone, Address, City, State, ZIP)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    verify_csrf_post();

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $country = trim($_POST['country'] ?? 'India');

    if (empty($name)) {
        $errors['name'] = 'Full name is required.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Name cannot exceed 100 characters.';
    }

    if (!empty($phone) && mb_strlen($phone) > 20) {
        $errors['phone'] = 'Phone number is too long.';
    }

    if (empty($errors)) {
        try {
            $upStmt = $pdo->prepare("
                UPDATE users 
                SET name = :name, phone = :phone, address = :address, city = :city, state = :state, zip = :zip, country = :country 
                WHERE user_id = :id
            ");
            $upStmt->execute([
                ':name'    => $name,
                ':phone'   => $phone !== '' ? $phone : null,
                ':address' => $address !== '' ? $address : null,
                ':city'    => $city !== '' ? $city : null,
                ':state'   => $state !== '' ? $state : null,
                ':zip'     => $zip !== '' ? $zip : null,
                ':country' => $country !== '' ? $country : 'India',
                ':id'      => $userId,
            ]);

            // Update session data
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['phone'] = $phone !== '' ? $phone : null;
            $_SESSION['user']['address'] = $address !== '' ? $address : null;
            $_SESSION['user']['city'] = $city !== '' ? $city : null;
            $_SESSION['user']['state'] = $state !== '' ? $state : null;
            $_SESSION['user']['zip'] = $zip !== '' ? $zip : null;
            $_SESSION['user']['country'] = $country !== '' ? $country : 'India';

            $userRecord['name'] = $name;
            $userRecord['phone'] = $phone !== '' ? $phone : null;
            $userRecord['address'] = $address !== '' ? $address : null;
            $userRecord['city'] = $city !== '' ? $city : null;
            $userRecord['state'] = $state !== '' ? $state : null;
            $userRecord['zip'] = $zip !== '' ? $zip : null;
            $userRecord['country'] = $country !== '' ? $country : 'India';

            set_flash('success', 'Your personal profile and address details have been updated.');
            redirect('account/profile.php');
        } catch (PDOException $e) {
            error_log("Profile update error: " . $e->getMessage());
            $errors['general'] = 'Failed to update profile due to a database error.';
        }
    }
}

// 2. Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    verify_csrf_post();

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Verify current password against database hash
    $hashStmt = $pdo->prepare("SELECT password FROM users WHERE user_id = :id");
    $hashStmt->execute([':id' => $userId]);
    $storedHash = $hashStmt->fetchColumn();

    if (!password_verify($currentPassword, (string)$storedHash)) {
        $passwordErrors['current_password'] = 'The current password you entered is incorrect.';
    }

    if (mb_strlen($newPassword) < 8) {
        $passwordErrors['new_password'] = 'New password must be at least 8 characters long.';
    }

    if ($newPassword !== $confirmPassword) {
        $passwordErrors['confirm_password'] = 'New password confirmation does not match.';
    }

    if (empty($passwordErrors)) {
        try {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $passStmt = $pdo->prepare("UPDATE users SET password = :hash WHERE user_id = :id");
            $passStmt->execute([':hash' => $newHash, ':id' => $userId]);

            set_flash('success', 'Your password was changed successfully.');
            redirect('account/profile.php');
        } catch (PDOException $e) {
            error_log("Password update error: " . $e->getMessage());
            $passwordErrors['general'] = 'Failed to change password due to a server error.';
        }
    }
}

$pageTitle = 'My Profile & Account Settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
  <div style="margin-bottom: 2rem;">
    <h1 style="font-size: 2rem; font-weight: 800; color: var(--navy-dark);">My Account</h1>
    <p style="color: var(--text-muted); font-size: 0.95rem;">Manage your contact details, security credentials, and view past purchases.</p>
  </div>

  <div style="display: grid; grid-template-columns: 240px 1fr; gap: 2rem; align-items: start;">
    <!-- Account Sidebar Navigation -->
    <div class="card">
      <div class="card-body" style="padding: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 0.85rem; padding-bottom: 1.25rem; margin-bottom: 1rem; border-bottom: 1px solid var(--border-light);">
          <div class="user-avatar-sm" style="width: 44px; height: 44px; font-size: 1.2rem;">
            <?= strtoupper(substr($userRecord['name'], 0, 1)) ?>
          </div>
          <div>
            <div style="font-weight: 700; color: var(--navy-dark); font-size: 0.95rem;"><?= e($userRecord['name']) ?></div>
            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= e($userRecord['role']) ?></div>
          </div>
        </div>

        <ul class="filter-list" style="gap: 0.4rem;">
          <li>
            <a href="<?= url('account/profile.php') ?>" class="btn btn-secondary btn-block" style="justify-content: flex-start; background: var(--primary-light); color: var(--primary); font-weight: 600; border-color: var(--primary-border);">
              <i class="fa-solid fa-user" style="width: 20px;"></i> Profile Settings
            </a>
          </li>
          <li>
            <a href="<?= url('account/orders.php') ?>" class="btn btn-secondary btn-block" style="justify-content: flex-start;">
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

    <!-- Main Profile Content Area -->
    <div style="display: flex; flex-direction: column; gap: 2rem;">
      <!-- Profile Information Card -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title" style="font-size: 1.15rem;">Personal Information</h2>
        </div>
        <div class="card-body">
          <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
          <?php endif; ?>

          <form action="<?= url('account/profile.php') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="update_profile" value="1">

            <div class="form-group">
              <label for="name" class="form-label">Full Name <span class="required">*</span></label>
              <input 
                type="text" 
                name="name" 
                id="name" 
                class="form-control" 
                value="<?= e($userRecord['name']) ?>" 
                required
              >
              <?php if (!empty($errors['name'])): ?>
                <div class="form-error"><?= e($errors['name']) ?></div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="email" class="form-label">Email Address (Read-Only)</label>
              <input 
                type="email" 
                id="email" 
                class="form-control" 
                value="<?= e($userRecord['email']) ?>" 
                disabled 
                style="background: var(--bg-subtle); cursor: not-allowed;"
              >
              <div class="form-help">Email is permanently bound to your user record and order ledger.</div>
            </div>

            <div class="form-group">
              <label for="phone" class="form-label">Phone Number</label>
              <input 
                type="tel" 
                name="phone" 
                id="phone" 
                class="form-control" 
                value="<?= e($userRecord['phone'] ?? '') ?>" 
                placeholder="+1 (555) 000-0000"
              >
              <?php if (!empty($errors['phone'])): ?>
                <div class="form-error"><?= e($errors['phone']) ?></div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="address" class="form-label">Street Delivery Address</label>
              <textarea 
                name="address" 
                id="address" 
                class="form-control" 
                rows="2" 
                placeholder="Flat / House No., Street, Area, Landmark"
              ><?= e($userRecord['address'] ?? '') ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
              <div class="form-group">
                <label for="city" class="form-label">City</label>
                <input 
                  type="text" 
                  name="city" 
                  id="city" 
                  class="form-control" 
                  value="<?= e($userRecord['city'] ?? '') ?>" 
                  placeholder="e.g. Mumbai"
                >
              </div>

              <div class="form-group">
                <label for="state" class="form-label">State</label>
                <input 
                  type="text" 
                  name="state" 
                  id="state" 
                  class="form-control" 
                  value="<?= e($userRecord['state'] ?? '') ?>" 
                  placeholder="e.g. Maharashtra"
                >
              </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
              <div class="form-group">
                <label for="zip" class="form-label">PIN / Postal Code</label>
                <input 
                  type="text" 
                  name="zip" 
                  id="zip" 
                  class="form-control" 
                  value="<?= e($userRecord['zip'] ?? '') ?>" 
                  placeholder="e.g. 400001"
                >
              </div>

              <div class="form-group">
                <label for="country" class="form-label">Country</label>
                <input 
                  type="text" 
                  name="country" 
                  id="country" 
                  class="form-control" 
                  value="<?= e($userRecord['country'] ?? 'India') ?>" 
                  placeholder="India"
                >
              </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem;">
              <span style="font-size: 0.82rem; color: var(--text-light);">
                Registered: <?= date('M j, Y', strtotime($userRecord['created_at'])) ?>
              </span>
              <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Profile Details
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Password Change Card -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title" style="font-size: 1.15rem;">Change Password</h2>
        </div>
        <div class="card-body">
          <?php if (!empty($passwordErrors['general'])): ?>
            <div class="alert alert-danger"><?= e($passwordErrors['general']) ?></div>
          <?php endif; ?>

          <form action="<?= url('account/profile.php') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="change_password" value="1">

            <div class="form-group">
              <label for="current_password" class="form-label">Current Password <span class="required">*</span></label>
              <input 
                type="password" 
                name="current_password" 
                id="current_password" 
                class="form-control" 
                required
              >
              <?php if (!empty($passwordErrors['current_password'])): ?>
                <div class="form-error"><?= e($passwordErrors['current_password']) ?></div>
              <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
              <div class="form-group">
                <label for="new_password" class="form-label">New Password <span class="required">*</span></label>
                <input 
                  type="password" 
                  name="new_password" 
                  id="new_password" 
                  class="form-control" 
                  placeholder="Min. 8 characters"
                  required
                >
                <?php if (!empty($passwordErrors['new_password'])): ?>
                  <div class="form-error"><?= e($passwordErrors['new_password']) ?></div>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm New Password <span class="required">*</span></label>
                <input 
                  type="password" 
                  name="confirm_password" 
                  id="confirm_password" 
                  class="form-control" 
                  placeholder="Repeat new password"
                  required
                >
                <?php if (!empty($passwordErrors['confirm_password'])): ?>
                  <div class="form-error"><?= e($passwordErrors['confirm_password']) ?></div>
                <?php endif; ?>
              </div>
            </div>

            <div style="text-align: right; margin-top: 1rem;">
              <button type="submit" class="btn btn-secondary">
                <i class="fa-solid fa-key"></i> Update Password
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
