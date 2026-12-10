<?php
/**
 * User Authentication — Customer Registration Page
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

require_guest();

$name = '';
$email = '';
$phone = '';
$address = '';
$city = '';
$state = '';
$zip = '';
$country = 'India';
$redirect = $_GET['redirect'] ?? '';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf_post();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $country = trim($_POST['country'] ?? 'India');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $redirect = $_POST['redirect'] ?? '';

    // Validation
    if (empty($name)) {
        $errors['name'] = 'Full name is required.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Name cannot exceed 100 characters.';
    }

    if (empty($email)) {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $chkStmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
        $chkStmt->execute([':email' => $email]);
        if ($chkStmt->fetch()) {
            $errors['email'] = 'An account with this email address already exists. Please log in.';
        }
    }

    if (empty($address)) {
        $errors['address'] = 'Street / Delivery address is required.';
    }

    if (empty($city)) {
        $errors['city'] = 'City is required.';
    }

    if (empty($state)) {
        $errors['state'] = 'State is required.';
    }

    if (empty($zip)) {
        $errors['zip'] = 'PIN / Postal code is required.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (mb_strlen($password) < 4) {
        $errors['password'] = 'Password must be at least 4 characters long.';
    }

    if ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Crucial Security Rule: Role is hardcoded strictly to 'customer'
            $insStmt = $pdo->prepare("
                INSERT INTO users (name, email, password, role, phone, address, city, state, zip, country) 
                VALUES (:name, :email, :password, 'customer', :phone, :address, :city, :state, :zip, :country)
            ");
            $insStmt->execute([
                ':name'     => $name,
                ':email'    => $email,
                ':password' => $passwordHash,
                ':phone'    => $phone !== '' ? $phone : null,
                ':address'  => $address !== '' ? $address : null,
                ':city'     => $city !== '' ? $city : null,
                ':state'    => $state !== '' ? $state : null,
                ':zip'      => $zip !== '' ? $zip : null,
                ':country'  => $country !== '' ? $country : 'India',
            ]);

            $newUserId = (int)$pdo->lastInsertId();

            // Auto-login newly registered customer
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => $newUserId,
                'name'    => $name,
                'email'   => $email,
                'role'    => 'customer',
                'phone'   => $phone !== '' ? $phone : null,
                'address' => $address !== '' ? $address : null,
                'city'    => $city !== '' ? $city : null,
                'state'   => $state !== '' ? $state : null,
                'zip'     => $zip !== '' ? $zip : null,
                'country' => $country !== '' ? $country : 'India',
            ];

            // Synchronize any guest items into database
            sync_guest_cart($newUserId, $pdo);
            sync_guest_wishlist($newUserId, $pdo);

            $welcomeMsg = 'Account created successfully! Welcome to Wishlist Store.';

            if (!empty($redirect) && (str_starts_with($redirect, '/') || !str_contains($redirect, '://'))) {
                redirect(ltrim($redirect, '/'), $welcomeMsg, 'success');
            }

            redirect('index.php', $welcomeMsg, 'success');

        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors['general'] = 'A database error occurred while creating your account. Please try again.';
        }
    }
}

$pageTitle = 'Create Account — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 3.5rem; padding-bottom: 5rem;">
  <div style="max-width: 500px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid var(--border-light); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); padding: 2.5rem;">
    <div style="text-align: center; margin-bottom: 2rem;">
      <div style="width: 52px; height: 52px; background-color: var(--primary-light); color: var(--primary); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 1rem;">
        <i class="fa-solid fa-user-plus"></i>
      </div>
      <h1 style="font-size: 1.75rem; margin-bottom: 0.35rem;">Create Account</h1>
      <p style="color: var(--text-muted); font-size: 0.9rem;">
        Join Wishlist Store to track shipments and save favorite styles.
      </p>
    </div>

    <?= render_flash() ?>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i> <?= e($errors['general']) ?>
      </div>
    <?php endif; ?>

    <form action="<?= url('register.php') ?>" method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="name" class="form-label">Full Name *</label>
        <input 
          type="text" 
          id="name" 
          name="name" 
          class="form-control" 
          placeholder="e.g. Sophia Miller" 
          value="<?= e($name) ?>" 
          required 
          autocomplete="name"
        >
        <?php if (!empty($errors['name'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['name']) ?></span>
        <?php endif; ?>
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="email" class="form-label">Email Address *</label>
        <input 
          type="email" 
          id="email" 
          name="email" 
          class="form-control" 
          placeholder="name@example.com" 
          value="<?= e($email) ?>" 
          required 
          autocomplete="email"
        >
        <?php if (!empty($errors['email'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['email']) ?></span>
        <?php endif; ?>
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="phone" class="form-label">Phone Number (Optional)</label>
        <input 
          type="tel" 
          id="phone" 
          name="phone" 
          class="form-control" 
          placeholder="+1 (555) 019-9234" 
          value="<?= e($phone) ?>" 
          autocomplete="tel"
        >
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="address" class="form-label">Delivery Address *</label>
        <textarea 
          id="address" 
          name="address" 
          class="form-control" 
          rows="2"
          placeholder="House/Flat No., Street, Area, Landmark" 
          required 
          autocomplete="street-address"
        ><?= e($address) ?></textarea>
        <?php if (!empty($errors['address'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['address']) ?></span>
        <?php endif; ?>
      </div>

      <div class="auth-form-row" style="margin-bottom: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
          <label for="city" class="form-label">City *</label>
          <input 
            type="text" 
            id="city" 
            name="city" 
            class="form-control" 
            placeholder="e.g. Mumbai, Delhi" 
            value="<?= e($city) ?>" 
            required 
            autocomplete="address-level2"
          >
          <?php if (!empty($errors['city'])): ?>
            <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['city']) ?></span>
          <?php endif; ?>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="state" class="form-label">State *</label>
          <input 
            type="text" 
            id="state" 
            name="state" 
            class="form-control" 
            placeholder="e.g. Maharashtra" 
            value="<?= e($state) ?>" 
            required 
            autocomplete="address-level1"
          >
          <?php if (!empty($errors['state'])): ?>
            <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['state']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <div class="auth-form-row" style="margin-bottom: 1.25rem;">
        <div class="form-group" style="margin-bottom: 0;">
          <label for="zip" class="form-label">PIN / Postal Code *</label>
          <input 
            type="text" 
            id="zip" 
            name="zip" 
            class="form-control" 
            placeholder="e.g. 400001" 
            value="<?= e($zip) ?>" 
            required 
            autocomplete="postal-code"
          >
          <?php if (!empty($errors['zip'])): ?>
            <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['zip']) ?></span>
          <?php endif; ?>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="country" class="form-label">Country</label>
          <input 
            type="text" 
            id="country" 
            name="country" 
            class="form-control" 
            value="<?= e(!empty($country) ? $country : 'India') ?>" 
            autocomplete="country-name"
          >
        </div>
      </div>

      <div class="form-group" style="margin-bottom: 1.25rem;">
        <label for="password" class="form-label">Password (Min. 4 characters) *</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          class="form-control" 
          placeholder="Choose a password (min. 4 characters)" 
          required 
          autocomplete="new-password"
        >
        <?php if (!empty($errors['password'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['password']) ?></span>
        <?php endif; ?>
      </div>

      <div class="form-group" style="margin-bottom: 1.75rem;">
        <label for="password_confirm" class="form-label">Confirm Password *</label>
        <input 
          type="password" 
          id="password_confirm" 
          name="password_confirm" 
          class="form-control" 
          placeholder="Re-enter your password" 
          required 
          autocomplete="new-password"
        >
        <?php if (!empty($errors['password_confirm'])): ?>
          <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['password_confirm']) ?></span>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-bottom: 1.5rem;">
        <i class="fa-solid fa-check"></i> Register Account
      </button>

      <div style="text-align: center; font-size: 0.9rem; color: var(--text-muted); padding-top: 1.25rem; border-top: 1px solid var(--border-subtle);">
        Already have an account? 
        <a href="<?= url('login.php') ?>" style="color: var(--primary); font-weight: 600;">
          Sign In Here
        </a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
