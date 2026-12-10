<?php
/**
 * Initial Administrator Provisioning Utility
 * E-Commerce Product Catalog System
 * 
 * SECURITY NOTICE:
 * This script is intended solely for initializing the first administrator account.
 * Once an administrator exists in the database, this script permanently locks itself.
 * For production environments, delete or rename this file immediately after setup.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

// Localhost verification safeguard
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal = in_array($clientIp, ['127.0.0.1', '::1', 'localhost'], true) || empty($clientIp);

if (!$isLocal) {
    http_response_code(403);
    die('<h2 style="color:red; font-family:sans-serif;">403 Forbidden: Administrator setup utility can only be executed from localhost.</h2>');
}

// Check if an administrator already exists
$adminCount = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $adminCount = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    die("Database connection failed. Ensure MySQL is running and database/database.sql has been imported.");
}

$isLocked = $adminCount > 0;
$errors = [];
$success = false;

// Handle Provisioning Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLocked) {
    verify_csrf_post();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');

    if (empty($name)) {
        $errors['name'] = 'Administrator name is required.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid administrator email address is required.';
    }

    if (empty($password) || mb_strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            // Check if email already exists
            $chk = $pdo->prepare("SELECT user_id FROM users WHERE email = :email");
            $chk->execute([':email' => $email]);
            $existing = $chk->fetch();

            $hash = password_hash($password, PASSWORD_DEFAULT);

            if ($existing) {
                // Elevate existing user to admin
                $up = $pdo->prepare("UPDATE users SET name = :name, password = :pass, role = 'admin', phone = :phone WHERE user_id = :id");
                $up->execute([
                    ':name'  => $name,
                    ':pass'  => $hash,
                    ':phone' => $phone ?: null,
                    ':id'    => $existing['user_id'],
                ]);
            } else {
                // Insert new admin user
                $ins = $pdo->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (:name, :email, :pass, 'admin', :phone)");
                $ins->execute([
                    ':name'  => $name,
                    ':email' => $email,
                    ':pass'  => $hash,
                    ':phone' => $phone ?: null,
                ]);
            }

            $success = true;
            $isLocked = true;
        } catch (PDOException $e) {
            error_log("Setup admin error: " . $e->getMessage());
            $errors['general'] = 'Failed to provision administrator due to database error.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Provisioning Utility — NovaStore</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body style="background: var(--bg-body); padding: 4rem 1rem;">
  <div class="container container-narrow" style="max-width: 580px;">
    
    <div style="text-align: center; margin-bottom: 2rem;">
      <div class="logo-icon" style="margin: 0 auto 1rem; width: 48px; height: 48px; font-size: 1.4rem;">
        <i class="fa-solid fa-user-shield"></i>
      </div>
      <h1 style="font-size: 1.85rem; font-weight: 800; color: var(--navy-dark); margin-bottom: 0.35rem;">
        Administrator Setup Utility
      </h1>
      <p style="color: var(--text-muted); font-size: 0.92rem;">
        Secure initial administrator account generator for local deployment.
      </p>
    </div>

    <?php if ($success): ?>
      <div class="card" style="box-shadow: var(--shadow-lg); border-color: var(--success-border);">
        <div class="card-body" style="padding: 2.5rem; text-align: center;">
          <div style="width: 60px; height: 60px; background: var(--success-bg); color: var(--success); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 1.25rem;">
            <i class="fa-solid fa-check"></i>
          </div>
          <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--navy-dark); margin-bottom: 0.5rem;">
            Administrator Created Successfully!
          </h2>
          <p style="color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin-bottom: 2rem;">
            The administrator account has been provisioned and the setup utility is now permanently locked. You can now log into the management console.
          </p>
          <div style="display: flex; justify-content: center; gap: 1rem;">
            <a href="<?= url('login.php') ?>" class="btn btn-primary btn-lg">
              <i class="fa-solid fa-arrow-right-to-bracket"></i> Proceed to Login
            </a>
          </div>
        </div>
      </div>

    <?php elseif ($isLocked): ?>
      <div class="card" style="box-shadow: var(--shadow-md); border-color: var(--warning-border);">
        <div class="card-body" style="padding: 2.5rem; text-align: center;">
          <div style="width: 60px; height: 60px; background: var(--warning-bg); color: var(--warning); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 1.25rem;">
            <i class="fa-solid fa-lock"></i>
          </div>
          <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--navy-dark); margin-bottom: 0.5rem;">
            Setup Utility Locked
          </h2>
          <p style="color: var(--text-muted); font-size: 0.92rem; line-height: 1.6; margin-bottom: 1.5rem;">
            An active administrator account already exists in the database (Found: <strong><?= $adminCount ?></strong> admin record(s)). For security, further administrator creations through this tool are disabled.
          </p>
          <div style="background: var(--bg-subtle); padding: 1rem; border-radius: var(--radius-md); font-size: 0.85rem; color: var(--text-muted); text-align: left; margin-bottom: 1.5rem;">
            <strong>Default Demo Credentials:</strong><br>
            Email: <code>admin@example.com</code><br>
            Password: <code>Admin123!</code>
          </div>
          <div style="display: flex; justify-content: center; gap: 1rem;">
            <a href="<?= url('login.php') ?>" class="btn btn-primary">Go to Login</a>
            <a href="<?= url('index.php') ?>" class="btn btn-secondary">Storefront</a>
          </div>
        </div>
      </div>

    <?php else: ?>
      <div class="card" style="box-shadow: var(--shadow-lg);">
        <div class="card-body" style="padding: 2rem;">
          <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
          <?php endif; ?>

          <form action="<?= url('setup-admin.php') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
              <label for="name" class="form-label">Full Administrator Name <span class="required">*</span></label>
              <input type="text" name="name" id="name" class="form-control" value="<?= e($name ?? '') ?>" placeholder="e.g. Lead Administrator" required autofocus>
              <?php if (!empty($errors['name'])): ?><div class="form-error"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
              <label for="email" class="form-label">Admin Email <span class="required">*</span></label>
              <input type="email" name="email" id="email" class="form-control" value="<?= e($email ?? '') ?>" placeholder="admin@store.local" required>
              <?php if (!empty($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
              <label for="phone" class="form-label">Contact Phone</label>
              <input type="tel" name="phone" id="phone" class="form-control" value="<?= e($phone ?? '') ?>" placeholder="+1 (555) 010-0000">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
              <div class="form-group">
                <label for="password" class="form-label">Password <span class="required">*</span></label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Min. 8 characters" required>
                <?php if (!empty($errors['password'])): ?><div class="form-error"><?= e($errors['password']) ?></div><?php endif; ?>
              </div>

              <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm Password <span class="required">*</span></label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" required>
                <?php if (!empty($errors['confirm_password'])): ?><div class="form-error"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1rem;">
              <i class="fa-solid fa-shield-check"></i> Provision Administrator
            </button>
          </form>
        </div>
      </div>
    <?php endif; ?>

  </div>
</body>
</html>
