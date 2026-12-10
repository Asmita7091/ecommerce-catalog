<?php
/**
 * Administrator Store Settings & Security Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'settings';
$pageTitle = 'Settings';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/mailer.php';

$currentAdmin = get_current_admin();

// Load current settings from database
$settings = [];
try {
    $sRows = $pdo->query("SELECT setting_key, setting_value FROM store_settings")->fetchAll();
    foreach ($sRows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    error_log("Settings fetch error: " . $e->getMessage());
}

$pwErrors = [];
$settingsErrors = [];

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();
    $action = $_POST['action'] ?? '';

    // 1. UPDATE STORE SETTINGS
    if ($action === 'update_store_settings') {
        $storeEmailInput = trim($_POST['store_email'] ?? 'smitakumari6205@gmail.com');
        if (!filter_var($storeEmailInput, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Please provide a valid Support Email Address.');
            redirect('admin/settings.php');
        }

        $keys = [
            'store_name'            => trim($_POST['store_name'] ?? 'Wishlist Fashion Store'),
            'store_email'           => $storeEmailInput,
            'store_phone'           => trim($_POST['store_phone'] ?? '+91 98765 43210'),
            'store_currency'        => trim($_POST['store_currency'] ?? 'INR'),
            'currency_symbol'       => trim($_POST['currency_symbol'] ?? '₹'),
            'standard_shipping_fee' => trim($_POST['standard_shipping_fee'] ?? '99'),
            'free_shipping_min'     => trim($_POST['free_shipping_min'] ?? '999'),
            'low_stock_threshold'   => trim($_POST['low_stock_threshold'] ?? '5'),
            'tax_percentage'        => trim($_POST['tax_percentage'] ?? '5.0'),
        ];

        try {
            $upStmt = $pdo->prepare("
                INSERT INTO store_settings (setting_key, setting_value, updated_at)
                VALUES (:key, :val, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");

            foreach ($keys as $k => $v) {
                $upStmt->execute([':key' => $k, ':val' => $v]);
                $settings[$k] = $v;
            }

            set_flash('success', 'Store configuration settings saved successfully!');
            redirect('admin/settings.php');
        } catch (PDOException $e) {
            error_log("Settings save error: " . $e->getMessage());
            set_flash('error', 'Database error saving settings.');
        }
    }

    // 1B. UPDATE GMAIL / SMTP EMAIL SETTINGS
    if ($action === 'update_smtp_settings') {
        $smtpHost = trim($_POST['smtp_host'] ?? 'smtp.gmail.com');
        $smtpPort = (string)max(1, min(65535, (int)($_POST['smtp_port'] ?? 587)));
        $smtpEnc  = strtolower(trim($_POST['smtp_encryption'] ?? 'tls'));
        if (!in_array($smtpEnc, ['tls', 'ssl', 'none'], true)) {
            $smtpEnc = 'tls';
        }
        $smtpUser = trim($_POST['smtp_username'] ?? ($settings['store_email'] ?? 'smitakumari6205@gmail.com'));
        $smtpFromName = trim($_POST['smtp_from_name'] ?? ($settings['store_name'] ?? 'Wishlist Fashion Store'));
        $rawPass = (string)($_POST['smtp_password'] ?? '');
        $clearPass = !empty($_POST['clear_smtp_password']);

        if ($smtpUser !== '' && !filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'SMTP Username must be a valid email address.');
            redirect('admin/settings.php');
        }

        $smtpKeys = [
            'smtp_host'       => $smtpHost !== '' ? $smtpHost : 'smtp.gmail.com',
            'smtp_port'       => $smtpPort,
            'smtp_encryption' => $smtpEnc,
            'smtp_username'   => $smtpUser,
            'smtp_from_name'  => $smtpFromName !== '' ? $smtpFromName : 'Wishlist Fashion Store',
        ];

        if ($clearPass) {
            $smtpKeys['smtp_password'] = '';
        } elseif (trim($rawPass) !== '') {
            // Strip whitespace in case user pastes Google's 16-char code with spaces (xxxx xxxx xxxx xxxx)
            $smtpKeys['smtp_password'] = preg_replace('/\s+/', '', trim($rawPass));
        }

        try {
            $upStmt = $pdo->prepare("
                INSERT INTO store_settings (setting_key, setting_value, updated_at)
                VALUES (:key, :val, NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");
            foreach ($smtpKeys as $k => $v) {
                $upStmt->execute([':key' => $k, ':val' => $v]);
                $settings[$k] = $v;
            }
            set_flash('success', 'Email & Gmail SMTP settings saved successfully! Use "Send Test Email" below to verify delivery.');
            redirect('admin/settings.php');
        } catch (PDOException $e) {
            error_log("SMTP settings save error: " . $e->getMessage());
            set_flash('error', 'Database error saving SMTP settings.');
        }
    }

    // 1C. SEND TEST EMAIL
    if ($action === 'send_test_email') {
        $recipient = trim($_POST['test_recipient'] ?? ($settings['store_email'] ?? 'smitakumari6205@gmail.com'));
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Invalid test recipient email address.');
            redirect('admin/settings.php');
        }

        $storeBrand = $settings['store_name'] ?? 'Wishlist Fashion Store';
        $html = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #E2E8F0;border-radius:10px;">'
              . '<h2 style="margin:0 0 12px;color:#6C4AB6;">SMTP Email Configuration Verified</h2>'
              . '<p style="margin:0 0 12px;color:#334155;">This is a test email from <strong>' . e($storeBrand) . '</strong>.</p>'
              . '<p style="margin:0;color:#475569;">All customer inquiries submitted on your website contact form will now be delivered directly to <strong>' . e($recipient) . '</strong>.</p>'
              . '</div>';
        $text = "SMTP Email Configuration Verified\n\nCustomer inquiries from {$storeBrand} will be delivered to {$recipient}.";

        $result = send_store_email($pdo, $recipient, 'Test Email - ' . $storeBrand, $html, $text);
        if (!empty($result['sent'])) {
            set_flash('success', 'Test email delivered to ' . $recipient . '! Check your inbox (and Spam/Promotions folder).');
        } else {
            set_flash('error', 'Test email failed: ' . ($result['error'] ?? 'Unknown SMTP error.'));
        }
        redirect('admin/settings.php');
    }

    // 2. CHANGE ADMINISTRATOR PASSWORD
    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword)) {
            $pwErrors['current_password'] = 'Please enter your current password.';
        }
        if (mb_strlen($newPassword) < 8) {
            $pwErrors['new_password'] = 'New password must be at least 8 characters long.';
        }
        if ($newPassword !== $confirmPassword) {
            $pwErrors['confirm_password'] = 'Password confirmation does not match.';
        }

        if (empty($pwErrors)) {
            try {
                // Fetch current admin hash from database
                $uStmt = $pdo->prepare("SELECT user_id, password FROM users WHERE user_id = :id AND role = 'admin' LIMIT 1");
                $uStmt->execute([':id' => $currentAdmin['id']]);
                $adminUser = $uStmt->fetch();

                if (!$adminUser || !password_verify($currentPassword, $adminUser['password'])) {
                    $pwErrors['current_password'] = 'The current password you entered is incorrect.';
                } else {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $upPass = $pdo->prepare("UPDATE users SET password = :p WHERE user_id = :id");
                    $upPass->execute([':p' => $newHash, ':id' => $adminUser['user_id']]);

                    set_flash('success', 'Administrator password updated successfully! Please keep your credentials secure.');
                    redirect('admin/settings.php');
                }
            } catch (PDOException $e) {
                error_log("Password update error: " . $e->getMessage());
                $pwErrors['general'] = 'Database error updating password.';
            }
        }
    }
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Store Configuration &amp; Security</h1>
    <p>Manage operational preferences, currency defaults, shipping parameters, and administrator access credentials.</p>
  </div>
</div>

<div class="admin-form-grid">
  <!-- Left Column: Store Configuration -->
  <div class="admin-form-col-main">

    <!-- Store Profile Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-store" style="color:var(--admin-primary); margin-right:8px;"></i> Store Information</h3>
      </div>
      <div class="admin-card-body">
        <form action="<?= url('admin/settings.php') ?>" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_store_settings">

          <div class="admin-form-group">
            <label class="admin-label required" for="store_name">Store Brand Name</label>
            <input 
              type="text" 
              name="store_name" 
              id="store_name" 
              class="admin-input" 
              value="<?= e($settings['store_name'] ?? 'Wishlist Fashion Store') ?>" 
              required
            >
          </div>

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="store_email">Support Email Address</label>
              <input 
                type="email" 
                name="store_email" 
                id="store_email" 
                class="admin-input" 
                value="<?= e($settings['store_email'] ?? 'smitakumari6205@gmail.com') ?>" 
                required
              >
              <span class="admin-help-text">Displayed on Contact Us &amp; Footer; all inquiries are delivered to this inbox.</span>
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="store_phone">Customer Helpline Phone</label>
              <input 
                type="text" 
                name="store_phone" 
                id="store_phone" 
                class="admin-input" 
                value="<?= e($settings['store_phone'] ?? '+91 98765 43210') ?>" 
                required
              >
            </div>
          </div>

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="store_currency">Currency Code</label>
              <input 
                type="text" 
                name="store_currency" 
                id="store_currency" 
                class="admin-input" 
                value="<?= e($settings['store_currency'] ?? 'INR') ?>" 
                required
              >
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="currency_symbol">Currency Symbol</label>
              <input 
                type="text" 
                name="currency_symbol" 
                id="currency_symbol" 
                class="admin-input" 
                value="<?= e($settings['currency_symbol'] ?? '₹') ?>" 
                required
              >
            </div>
          </div>

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="standard_shipping_fee">Standard Delivery Fee (₹)</label>
              <input 
                type="number" 
                step="0.01" 
                min="0" 
                name="standard_shipping_fee" 
                id="standard_shipping_fee" 
                class="admin-input" 
                value="<?= e($settings['standard_shipping_fee'] ?? '99') ?>" 
                required
              >
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="free_shipping_min">Free Shipping Order Threshold (₹)</label>
              <input 
                type="number" 
                step="0.01" 
                min="0" 
                name="free_shipping_min" 
                id="free_shipping_min" 
                class="admin-input" 
                value="<?= e($settings['free_shipping_min'] ?? '999') ?>" 
                required
              >
            </div>
          </div>

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="low_stock_threshold">Low Stock Warning Threshold</label>
              <input 
                type="number" 
                min="1" 
                name="low_stock_threshold" 
                id="low_stock_threshold" 
                class="admin-input" 
                value="<?= e($settings['low_stock_threshold'] ?? '5') ?>" 
                required
              >
              <span class="admin-help-text">Triggers dashboard &amp; sidebar low-stock alerts.</span>
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="tax_percentage">Standard GST / Tax Rate (%)</label>
              <input 
                type="number" 
                step="0.1" 
                min="0" 
                name="tax_percentage" 
                id="tax_percentage" 
                class="admin-input" 
                value="<?= e($settings['tax_percentage'] ?? '5.0') ?>" 
                required
              >
            </div>
          </div>

          <button type="submit" class="btn-admin btn-admin-primary" style="margin-top: 14px; padding: 10px 24px;">
            <i class="fa-solid fa-floppy-disk"></i> Save Store Settings
          </button>
        </form>
      </div>
    </div>

    <!-- Email & Gmail SMTP Delivery Card -->
    <div class="admin-card" id="smtp-settings" style="margin-top: 24px;">
      <div class="admin-card-header" style="justify-content: space-between;">
        <h3><i class="fa-solid fa-envelope-open-text" style="color:var(--admin-primary); margin-right:8px;"></i> Email &amp; Gmail SMTP Delivery</h3>
        <?php if (!empty($settings['smtp_password'])): ?>
          <span class="status-badge active" style="font-size: 0.74rem;">SMTP Configured</span>
        <?php else: ?>
          <span class="status-badge pending" style="font-size: 0.74rem;">App Password Needed</span>
        <?php endif; ?>
      </div>
      <div class="admin-card-body">
        <?php if (empty($settings['smtp_password'])): ?>
          <div style="background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; padding: 14px 16px; border-radius: 8px; font-size: 13px; line-height: 1.6; margin-bottom: 18px;">
            <strong>How to receive website emails directly in <?= e($settings['store_email'] ?? 'smitakumari6205@gmail.com') ?>:</strong>
            <ol style="margin: 6px 0 0 18px; padding: 0;">
              <li>Turn ON <a href="https://myaccount.google.com/signinoptions/twosv" target="_blank" rel="noopener noreferrer" style="color: #B45309; font-weight: 700;">2-Step Verification</a> on <strong><?= e($settings['store_email'] ?? 'smitakumari6205@gmail.com') ?></strong>.</li>
              <li>Open <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" style="color: #B45309; font-weight: 700;">Google App Passwords</a>, type any name (e.g. <em>Wishlist Store</em>), and click <strong>Create</strong>.</li>
              <li>Paste the generated 16-character password below and click <strong>Save SMTP Settings</strong>, then test with <strong>Send Test Email</strong>.</li>
            </ol>
            <div style="margin-top: 8px; font-size: 12px; color: #78350F;">
              Note: Customer inquiries are also saved automatically in <a href="<?= url('admin/messages.php') ?>" style="color: #92400E; font-weight: 700;">Admin &rarr; Customer Messages</a> so no message is ever lost.
            </div>
          </div>
        <?php else: ?>
          <div style="background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; padding: 12px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 18px;">
            <i class="fa-solid fa-circle-check" style="margin-right: 6px;"></i>
            SMTP authentication is active for <strong><?= e($settings['smtp_username'] ?? ($settings['store_email'] ?? 'smitakumari6205@gmail.com')) ?></strong>. Contact form inquiries are emailed directly to <strong><?= e($settings['store_email'] ?? 'smitakumari6205@gmail.com') ?></strong>.
          </div>
        <?php endif; ?>

        <form action="<?= url('admin/settings.php') ?>#smtp-settings" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_smtp_settings">

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="smtp_host">SMTP Server Host</label>
              <input
                type="text"
                name="smtp_host"
                id="smtp_host"
                class="admin-input"
                value="<?= e($settings['smtp_host'] ?? 'smtp.gmail.com') ?>"
                required
              >
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="smtp_port">SMTP Port</label>
              <input
                type="number"
                name="smtp_port"
                id="smtp_port"
                class="admin-input"
                value="<?= e($settings['smtp_port'] ?? '587') ?>"
                required
              >
              <span class="admin-help-text">Use 587 for TLS or 465 for SSL.</span>
            </div>
          </div>

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="smtp_encryption">Encryption</label>
              <?php $curEnc = $settings['smtp_encryption'] ?? 'tls'; ?>
              <select name="smtp_encryption" id="smtp_encryption" class="admin-select">
                <option value="tls" <?= $curEnc === 'tls' ? 'selected' : '' ?>>TLS / STARTTLS (Port 587 - Recommended)</option>
                <option value="ssl" <?= $curEnc === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                <option value="none" <?= $curEnc === 'none' ? 'selected' : '' ?>>None</option>
              </select>
            </div>

            <div class="admin-form-group">
              <label class="admin-label required" for="smtp_from_name">Sender Display Name</label>
              <input
                type="text"
                name="smtp_from_name"
                id="smtp_from_name"
                class="admin-input"
                value="<?= e($settings['smtp_from_name'] ?? ($settings['store_name'] ?? 'Wishlist Fashion Store')) ?>"
                required
              >
            </div>
          </div>

          <div class="admin-form-row">
            <div class="admin-form-group">
              <label class="admin-label required" for="smtp_username">Gmail / SMTP Username</label>
              <input
                type="email"
                name="smtp_username"
                id="smtp_username"
                class="admin-input"
                value="<?= e($settings['smtp_username'] ?? ($settings['store_email'] ?? 'smitakumari6205@gmail.com')) ?>"
                required
              >
            </div>

            <div class="admin-form-group">
              <label class="admin-label" for="smtp_password">Gmail App Password</label>
              <input
                type="password"
                name="smtp_password"
                id="smtp_password"
                class="admin-input"
                autocomplete="new-password"
                placeholder="<?= !empty($settings['smtp_password']) ? 'Saved (leave blank to keep current)' : '16-character Google App Password' ?>"
              >
              <?php if (!empty($settings['smtp_password'])): ?>
                <label style="display: inline-flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 12px; color: var(--admin-text-muted); cursor: pointer;">
                  <input type="checkbox" name="clear_smtp_password" value="1"> Clear saved App Password
                </label>
              <?php endif; ?>
            </div>
          </div>

          <button type="submit" class="btn-admin btn-admin-primary" style="margin-top: 8px; padding: 10px 24px;">
            <i class="fa-solid fa-envelope-circle-check"></i> Save SMTP Settings
          </button>
        </form>

        <hr style="border: none; border-top: 1px solid var(--admin-border); margin: 22px 0;">

        <form action="<?= url('admin/settings.php') ?>#smtp-settings" method="POST" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="send_test_email">
          <div class="admin-form-group" style="flex: 1 1 240px; margin-bottom: 0;">
            <label class="admin-label" for="test_recipient">Send Test Email To</label>
            <input
              type="email"
              name="test_recipient"
              id="test_recipient"
              class="admin-input"
              value="<?= e($settings['store_email'] ?? 'smitakumari6205@gmail.com') ?>"
              required
            >
          </div>
          <button type="submit" class="btn-admin btn-admin-outline" style="padding: 10px 20px;">
            <i class="fa-solid fa-paper-plane"></i> Send Test Email
          </button>
        </form>
      </div>
    </div>

  </div>

  <!-- Right Column: Administrator Security Card -->
  <div class="admin-form-col-side">

    <!-- Administrator Security & Password -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-shield-halved" style="color:var(--admin-primary); margin-right:8px;"></i> Admin Security</h3>
      </div>
      <div class="admin-card-body">
        <div style="background: var(--admin-bg); padding: 14px; border-radius: 8px; margin-bottom: 20px; border: 1px solid var(--admin-border);">
          <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: var(--admin-text-muted); letter-spacing: 0.5px;">Active Account</div>
          <div style="font-weight: 700; color: var(--admin-text-dark); font-size: 15px; margin-top: 4px;"><?= e($currentAdmin['name'] ?? 'Administrator') ?></div>
          <div style="font-size: 13px; color: var(--admin-primary);"><?= e($currentAdmin['email'] ?? 'admin@store.com') ?></div>
        </div>

        <?php if (!empty($pwErrors['general'])): ?>
          <div style="padding: 10px 14px; border-radius: 8px; background: #FEF2F2; color: #991B1B; font-size: 13px; margin-bottom: 16px;">
            <?= e($pwErrors['general']) ?>
          </div>
        <?php endif; ?>

        <form action="<?= url('admin/settings.php') ?>" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="admin-form-group">
            <label class="admin-label required" for="current_password">Current Password</label>
            <input 
              type="password" 
              name="current_password" 
              id="current_password" 
              class="admin-input <?= isset($pwErrors['current_password']) ? 'is-invalid' : '' ?>" 
              required
            >
            <?php if (isset($pwErrors['current_password'])): ?>
              <span class="admin-error-text"><?= e($pwErrors['current_password']) ?></span>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="new_password">New Password</label>
            <input 
              type="password" 
              name="new_password" 
              id="new_password" 
              class="admin-input <?= isset($pwErrors['new_password']) ? 'is-invalid' : '' ?>" 
              placeholder="Minimum 8 characters"
              required
            >
            <?php if (isset($pwErrors['new_password'])): ?>
              <span class="admin-error-text"><?= e($pwErrors['new_password']) ?></span>
            <?php endif; ?>
          </div>

          <div class="admin-form-group">
            <label class="admin-label required" for="confirm_password">Confirm New Password</label>
            <input 
              type="password" 
              name="confirm_password" 
              id="confirm_password" 
              class="admin-input <?= isset($pwErrors['confirm_password']) ? 'is-invalid' : '' ?>" 
              required
            >
            <?php if (isset($pwErrors['confirm_password'])): ?>
              <span class="admin-error-text"><?= e($pwErrors['confirm_password']) ?></span>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn-admin btn-admin-coral" style="width: 100%; justify-content: center; padding: 12px; margin-top: 10px;">
            <i class="fa-solid fa-key"></i> Update Admin Password
          </button>
        </form>
      </div>
    </div>

    <!-- Quick System Diagnostics Card -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h3><i class="fa-solid fa-server" style="color:var(--admin-primary); margin-right:8px;"></i> System Environment</h3>
      </div>
      <div class="admin-card-body" style="font-size: 13px;">
        <div style="display:flex; justify-content:space-between; padding: 6px 0; border-bottom: 1px solid var(--admin-border);">
          <span style="color: var(--admin-text-muted);">PHP Engine:</span>
          <strong>PHP <?= phpversion() ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; padding: 6px 0; border-bottom: 1px solid var(--admin-border);">
          <span style="color: var(--admin-text-muted);">Database:</span>
          <strong>MySQL / MariaDB (PDO)</strong>
        </div>
        <div style="display:flex; justify-content:space-between; padding: 6px 0; border-bottom: 1px solid var(--admin-border);">
          <span style="color: var(--admin-text-muted);">Upload Max:</span>
          <strong><?= ini_get('upload_max_filesize') ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; padding: 6px 0;">
          <span style="color: var(--admin-text-muted);">Session Security:</span>
          <strong style="color: #10B981;"><i class="fa-solid fa-lock"></i> Active (HTTP-Only)</strong>
        </div>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
