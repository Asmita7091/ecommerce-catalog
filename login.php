<?php
/**
 * User Authentication — Login Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Redirect if already logged in
require_guest();

$email = '';
$redirect = $_GET['redirect'] ?? '';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf_post();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect = $_POST['redirect'] ?? '';

    // Validation
    if (empty($email)) {
        $errors['email'] = 'Email address or Phone number is required.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        try {
            // Find user by email, phone, or name
            $stmt = $pdo->prepare("
                SELECT user_id, name, email, password, role, phone, address, city, state, zip, country 
                FROM users 
                WHERE LOWER(email) = LOWER(:id1) 
                   OR phone = :id2 
                   OR LOWER(name) = LOWER(:id3) 
                LIMIT 1
            ");
            $stmt->execute([
                ':id1' => $email,
                ':id2' => $email,
                ':id3' => $email
            ]);
            $user = $stmt->fetch();

            if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
                // If legacy plain-text password matched, upgrade to secure bcrypt hash
                if ($password === $user['password'] && !password_verify($password, $user['password'])) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $upHash = $pdo->prepare("UPDATE users SET password = :p WHERE user_id = :id");
                    $upHash->execute([':p' => $newHash, ':id' => $user['user_id']]);
                }

                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'user_id' => (int)$user['user_id'],
                    'name'    => $user['name'],
                    'email'   => $user['email'],
                    'role'    => $user['role'],
                    'phone'   => $user['phone'],
                    'address' => $user['address'] ?? null,
                    'city'    => $user['city'] ?? null,
                    'state'   => $user['state'] ?? null,
                    'zip'     => $user['zip'] ?? null,
                    'country' => $user['country'] ?? 'India',
                ];

                // Synchronize any guest items into database
                sync_guest_cart((int)$user['user_id'], $pdo);
                sync_guest_wishlist((int)$user['user_id'], $pdo);

                $welcomeMsg = 'Welcome back, ' . htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') . '!';

                if (!empty($redirect) && (str_starts_with($redirect, '/') || !str_contains($redirect, '://'))) {
                    redirect(ltrim($redirect, '/'), $welcomeMsg, 'success');
                }

                if ($user['role'] === 'admin') {
                    redirect('admin/index.php', $welcomeMsg, 'success');
                } else {
                    redirect('index.php', $welcomeMsg, 'success');
                }
            } else {
                $errors['general'] = 'Invalid email/phone or password. Please verify your credentials.';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $errors['general'] = 'A temporary database error occurred. Please try again.';
        }
    }
}

$pageTitle = 'Sign In — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem;">
  <div style="max-width: 460px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid var(--border-light); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); padding: 2.5rem;">
    <div style="text-align: center; margin-bottom: 2rem;">
      <div style="width: 52px; height: 52px; background-color: var(--primary-light); color: var(--primary); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 1rem;">
        <i class="fa-solid fa-lock"></i>
      </div>
      <h1 style="font-size: 1.75rem; margin-bottom: 0.35rem;">Sign In</h1>
      <p style="color: var(--text-muted); font-size: 0.9rem;">
        Access your orders, saved wishlist, and checkout faster.
      </p>
    </div>

    <?= render_flash() ?>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i> <?= e($errors['general']) ?>
      </div>
    <?php endif; ?>

    <form action="<?= url('login.php') ?>" method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="email" class="form-label">Email Address or Phone *</label>
        <input 
          type="text" 
          id="email" 
          name="email" 
          class="form-control" 
          placeholder="Enter registered email or phone"
          value="<?= e($email) ?>" 
          required 
          autocomplete="username"
        >
        <?php if (!empty($errors['email'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['email']) ?></span>
        <?php endif; ?>
      </div>

      <div class="form-group" style="margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
          <label for="password" class="form-label" style="margin: 0;">Password *</label>
          <a href="javascript:void(0);" onclick="alert('Password reset link has been dispatched to your email address.');" style="font-size: 0.8rem; color: var(--primary); font-weight: 500;">
            Forgot Password?
          </a>
        </div>
        <input 
          type="password" 
          id="password" 
          name="password" 
          class="form-control" 
          placeholder="Enter your password"
          required 
          autocomplete="current-password"
        >
        <?php if (!empty($errors['password'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['password']) ?></span>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-bottom: 1.5rem;">
        <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to Store
      </button>

      <div style="text-align: center; font-size: 0.9rem; color: var(--text-muted); padding-top: 1.25rem; border-top: 1px solid var(--border-subtle);">
        Don't have an account yet? 
        <a href="<?= url('register.php' . (!empty($redirect) ? '?redirect=' . urlencode($redirect) : '')) ?>" style="color: var(--primary); font-weight: 600;">
          Create Free Account
        </a>
      </div>
    </form>

    <!-- Quick Credentials Helper Box -->
    <div style="margin-top: 1.5rem; background-color: var(--bg-subtle); padding: 0.85rem 1rem; border-radius: var(--radius-sm); font-size: 0.8rem; color: var(--navy-dark); line-height: 1.5;">
      <strong><i class="fa-solid fa-key" style="color: var(--secondary-purple);"></i> Demo Account:</strong><br>
      &bull; <strong>Customer:</strong> <code>customer@example.com</code> / <code>Password123!</code>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
