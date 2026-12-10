<?php
/**
 * Private Administrator Authentication Portal
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

// If already logged in as admin, redirect directly to dashboard
if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
    redirect('admin/dashboard.php');
}

$errors = [];
$email = '';
$redirectUrl = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $redirectUrl = $_POST['redirect'] ?? '';

    if (empty($email)) {
        $errors['email'] = 'Admin email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($password)) {
        $errors['password'] = 'Admin password is required.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT user_id, name, email, password, role FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $adminUser = $stmt->fetch();

            if (!$adminUser || !password_verify($password, $adminUser['password'])) {
                $errors['general'] = 'Invalid email address or password.';
            } elseif ($adminUser['role'] !== 'admin') {
                $errors['general'] = 'Access denied. This account does not possess administrator credentials.';
            } else {
                // Regenerate session id upon successful authentication for security
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'user_id' => (int)$adminUser['user_id'],
                    'name'    => $adminUser['name'],
                    'email'   => $adminUser['email'],
                    'role'    => 'admin',
                ];

                $target = 'admin/dashboard.php';
                if (!empty($redirectUrl) && !str_contains($redirectUrl, '://') && str_starts_with($redirectUrl, '/admin')) {
                    $target = ltrim($redirectUrl, '/');
                }

                redirect($target, 'Welcome back, ' . $adminUser['name'] . '!', 'success');
            }
        } catch (PDOException $e) {
            error_log("Admin login error: " . $e->getMessage());
            $errors['general'] = 'Database authentication service unavailable. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administrator Sign In — Wishlist Store</title>

  <!-- Google Fonts: Inter & Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">

  <!-- FontAwesome 6 Free Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

  <!-- Admin Stylesheet -->
  <link rel="stylesheet" href="<?= url('admin/assets/css/admin.css') ?>">

  <style>
    body.admin-login-body {
      background: linear-gradient(135deg, #18112E 0%, #2A1856 50%, #432185 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
      position: relative;
      overflow: hidden;
    }

    body.admin-login-body::before {
      content: '';
      position: absolute;
      width: 500px;
      height: 500px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(108, 74, 182, 0.3) 0%, rgba(232, 106, 106, 0.15) 70%, transparent 100%);
      top: -150px;
      right: -150px;
      pointer-events: none;
    }

    .admin-login-card {
      background: #FFFFFF;
      border-radius: 16px;
      box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
      width: 100%;
      max-width: 440px;
      padding: 2.5rem;
      position: relative;
      z-index: 10;
    }

    .admin-login-header {
      text-align: center;
      margin-bottom: 2rem;
    }

    .admin-login-logo {
      width: 56px;
      height: 56px;
      margin: 0 auto 1rem;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      font-size: 1.6rem;
      box-shadow: 0 8px 20px rgba(108, 74, 182, 0.4);
    }

    .admin-login-title {
      font-family: var(--admin-font-heading);
      font-size: 1.45rem;
      font-weight: 700;
      color: var(--admin-text-main);
      margin-bottom: 0.35rem;
    }

    .admin-login-subtitle {
      font-size: 0.85rem;
      color: var(--admin-text-muted);
    }

    .admin-input-group {
      position: relative;
      margin-bottom: 1.25rem;
    }

    .admin-input-icon {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #94A3B8;
      font-size: 0.95rem;
    }

    .admin-login-control {
      width: 100%;
      padding: 0.75rem 1rem 0.75rem 2.65rem;
      border: 1px solid var(--admin-border);
      border-radius: 10px;
      font-size: 0.9rem;
      outline: none;
      transition: all 0.2s;
    }

    .admin-login-control:focus {
      border-color: var(--admin-primary);
      box-shadow: 0 0 0 3px rgba(108, 74, 182, 0.15);
    }

    .admin-login-submit {
      width: 100%;
      padding: 0.85rem;
      font-size: 0.95rem;
      font-weight: 700;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--admin-primary) 0%, #563896 100%);
      color: #FFFFFF;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      box-shadow: 0 4px 15px rgba(108, 74, 182, 0.35);
      transition: all 0.2s;
    }

    .admin-login-submit:hover {
      background: linear-gradient(135deg, #5B3AA5 0%, #492E82 100%);
      box-shadow: 0 6px 20px rgba(108, 74, 182, 0.5);
      transform: translateY(-1px);
    }

    .admin-login-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      background: #F1ECFC;
      color: var(--admin-primary);
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 0.65rem;
    }
  </style>
</head>
<body class="admin-login-body">

<div class="admin-login-card">
  <div class="admin-login-header">
    <div class="admin-login-logo">
      <i class="fa-solid fa-shield-halved"></i>
    </div>
    <span class="admin-login-badge">
      <i class="fa-solid fa-lock"></i> Protected Access
    </span>
    <h1 class="admin-login-title">Administrator Portal</h1>
    <p class="admin-login-subtitle">Sign in to manage catalog, orders, and store operations.</p>
  </div>

  <?php if (!empty($errors['general'])): ?>
    <div style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FCA5A5; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span><?= e($errors['general']) ?></span>
    </div>
  <?php endif; ?>

  <form action="<?= url('admin/login.php') ?>" method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="redirect" value="<?= e($redirectUrl) ?>">

    <div class="admin-form-group">
      <label class="admin-form-label" for="admin-email">Admin Email Address</label>
      <div class="admin-input-group">
        <i class="fa-solid fa-envelope admin-input-icon"></i>
        <input 
          type="email" 
          id="admin-email" 
          name="email" 
          class="admin-login-control" 
          placeholder="admin@example.com" 
          value="<?= e($email) ?>" 
          required 
          autocomplete="email"
          autofocus
        >
      </div>
      <?php if (!empty($errors['email'])): ?>
        <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.25rem;"><?= e($errors['email']) ?></p>
      <?php endif; ?>
    </div>

    <div class="admin-form-group">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
        <label class="admin-form-label" for="admin-password" style="margin-bottom: 0;">Password</label>
      </div>
      <div class="admin-input-group">
        <i class="fa-solid fa-key admin-input-icon"></i>
        <input 
          type="password" 
          id="admin-password" 
          name="password" 
          class="admin-login-control" 
          placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" 
          required 
          autocomplete="current-password"
        >
      </div>
      <?php if (!empty($errors['password'])): ?>
        <p style="color: #EF4444; font-size: 0.75rem; margin-top: 0.25rem;"><?= e($errors['password']) ?></p>
      <?php endif; ?>
    </div>

    <button type="submit" class="admin-login-submit" style="margin-top: 1.5rem;">
      <i class="fa-solid fa-right-to-bracket"></i> Sign In to Dashboard
    </button>
  </form>

  <div style="margin-top: 1.5rem; text-align: center; border-top: 1px solid var(--admin-border); padding-top: 1.25rem;">
    <a href="<?= url('index.php') ?>" style="font-size: 0.82rem; color: var(--admin-text-muted); text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 0.4rem;">
      <i class="fa-solid fa-arrow-left"></i> Return to Public Storefront
    </a>
  </div>
</div>

</body>
</html>
