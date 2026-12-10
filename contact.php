<?php
/**
 * Contact Support Page & Inquiry Form
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/mailer.php';

$storeEmail = get_store_setting($pdo, 'store_email', 'smitakumari6205@gmail.com');

$name = current_user()['name'] ?? '';
$email = current_user()['email'] ?? '';
$subject = '';
$message = '';
$errors = [];
$successMessage = '';
$warningMessage = '';
$warningDetail = '';
$fallbackMailto = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validation
    if (empty($name)) {
        $errors['name'] = 'Your name is required.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Name is too long.';
    }

    if (empty($email)) {
        $errors['email'] = 'Your email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($subject)) {
        $errors['subject'] = 'Please specify a subject for your inquiry.';
    }

    if (empty($message)) {
        $errors['message'] = 'Message content cannot be empty.';
    } elseif (mb_strlen($message) < 10) {
        $errors['message'] = 'Please provide more details in your message (minimum 10 characters).';
    }

    if (empty($errors)) {
        $mailResult = send_contact_inquiry_email($pdo, $name, $email, $subject, $message);
        $mailSentFlag = !empty($mailResult['sent']) ? 1 : 0;
        $mailErrorMsg = $mailSentFlag ? null : substr((string)($mailResult['error'] ?? ''), 0, 500);
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $insertStmt = $pdo->prepare(
                'INSERT INTO contact_messages (sender_name, sender_email, subject, message, mail_sent, mail_error, status, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertStmt->execute([
                $name,
                $email,
                $subject,
                $message,
                $mailSentFlag,
                $mailErrorMsg,
                'unread',
                $clientIp,
            ]);
        } catch (PDOException $e) {
            error_log('Contact message DB insert error: ' . $e->getMessage());
        }

        if ($mailSentFlag) {
            $successMessage = 'Thank you! Your message has been emailed directly to ' . $storeEmail . ' and saved with our support team. We will respond within 24 hours.';
        } else {
            $warningMessage = 'Your inquiry was saved in the Website Admin Inbox, but it was NOT delivered to ' . $storeEmail . '\'s Gmail mailbox yet.';
            $fallbackMailto = 'mailto:' . rawurlencode($storeEmail)
                . '?subject=' . rawurlencode('[Wishlist Store Inquiry] ' . $subject)
                . '&body=' . rawurlencode("From: {$name} ({$email})\n\n{$message}");
            $isLocalOrAdmin = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
                || ((current_user()['role'] ?? '') === 'admin')
                || !empty($_SESSION['admin_id']);
            if ($isLocalOrAdmin) {
                $warningDetail = $mailErrorMsg ?: 'Gmail SMTP App Password is not configured yet in Admin Panel -> Settings.';
            }
        }
        $subject = '';
        $message = '';
    }
}

$pageTitle = 'Contact Us — Wishlist Store Support';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div class="container">
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <span class="current">Contact Help Desk</span>
    </div>
    <h1 class="page-title">
      <i class="fa-solid fa-headset" style="color: var(--primary); margin-right: 0.5rem;"></i>
      Contact Wishlist Store
    </h1>
    <p class="page-subtitle">Have questions regarding orders, product specifications, or delivery? We are here 24/7.</p>
  </div>
</div>

<div class="container" style="padding-bottom: 5rem;">
  <?= render_flash() ?>

  <?php if (!empty($successMessage)): ?>
    <div class="alert alert-success" style="margin-bottom: 2rem;">
      <i class="fa-solid fa-circle-check"></i> <?= e($successMessage) ?>
    </div>
  <?php elseif (!empty($warningMessage)): ?>
    <div style="background: #FFFBEB; border: 1px solid #F59E0B; color: #92400E; border-radius: var(--radius-md); padding: 1.15rem 1.35rem; margin-bottom: 2rem; font-size: 0.95rem; line-height: 1.55;">
      <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <i class="fa-solid fa-triangle-exclamation" style="color: #D97706; margin-top: 0.2rem; font-size: 1.1rem;"></i>
        <div style="flex: 1;">
          <strong style="display: block; color: #78350F; margin-bottom: 0.25rem;"><?= e($warningMessage) ?></strong>
          <?php if (!empty($warningDetail)): ?>
            <div style="font-size: 0.88rem; color: #92400E; margin-bottom: 0.75rem;">
              <strong>Reason:</strong> <?= e($warningDetail) ?>
            </div>
          <?php endif; ?>
          <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; align-items: center;">
            <?php if (!empty($fallbackMailto)): ?>
              <a href="<?= e($fallbackMailto) ?>" class="btn btn-primary" style="padding: 0.45rem 0.95rem; font-size: 0.85rem;">
                <i class="fa-solid fa-paper-plane"></i> Send via Your Email App
              </a>
            <?php endif; ?>
            <?php if (!empty($warningDetail)): ?>
              <a href="<?= url('admin/settings.php') ?>#smtp-settings" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.95rem; font-size: 0.85rem; background: #FFFFFF; border: 1px solid #F59E0B; color: #92400E; border-radius: 6px; font-weight: 600; text-decoration: none;">
                <i class="fa-solid fa-key"></i> Add Gmail App Password in Admin Settings
              </a>
              <a href="<?= url('admin/messages.php') ?>" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.95rem; font-size: 0.85rem; color: #78350F; font-weight: 600; text-decoration: underline;">
                View Saved Message in Admin Inbox
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="contact-layout-grid">
    <!-- Contact Info Cards -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
      <div style="background-color: #FFFFFF; border: 1px solid var(--border-light); border-radius: var(--radius-lg); padding: 2rem; box-shadow: var(--shadow-sm);">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem; color: var(--navy-dark);">
          Store Information
        </h3>

        <div style="display: flex; flex-direction: column; gap: 1.25rem; font-size: 0.95rem;">
          <div style="display: flex; gap: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.2rem;">
              <i class="fa-solid fa-location-dot"></i>
            </div>
            <div>
              <strong style="color: var(--navy-dark); display: block;">Store Headquarters</strong>
              <span style="color: var(--text-muted);">100 Premium Plaza, Tech Avenue, NY 10001</span>
            </div>
          </div>

          <div style="display: flex; gap: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--success-bg); color: var(--success); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.2rem;">
              <i class="fa-solid fa-phone"></i>
            </div>
            <div>
              <strong style="color: var(--navy-dark); display: block;">Toll-Free Phone</strong>
              <span style="color: var(--text-muted);">+1 (800) 555-0199 (24/7 Hotline)</span>
            </div>
          </div>

          <div style="display: flex; gap: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--info-bg); color: var(--info); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.2rem;">
              <i class="fa-solid fa-envelope"></i>
            </div>
            <div>
              <strong style="color: var(--navy-dark); display: block;">Email Support</strong>
              <a href="mailto:<?= e($storeEmail) ?>" style="color: var(--primary); font-weight: 600; text-decoration: none; word-break: break-all;">
                <?= e($storeEmail) ?>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Links Card -->
      <div style="background-color: var(--secondary-purple); color: #FFFFFF; border-radius: var(--radius-lg); padding: 2rem;">
        <h3 style="color: #FFFFFF; font-size: 1.2rem; margin-bottom: 0.75rem;">Need to track an order?</h3>
        <p style="color: #CBD5E1; font-size: 0.9rem; margin-bottom: 1.25rem;">
          Enter your Order Number and phone number to instantly see current fulfillment status and tracking milestones.
        </p>
        <a href="<?= url('order-tracking.php') ?>" class="btn btn-primary">
          <i class="fa-solid fa-truck-fast"></i> Open Order Tracking
        </a>
      </div>
    </div>

    <!-- Contact Form -->
    <div style="background-color: #FFFFFF; border: 1px solid var(--border-light); border-radius: var(--radius-lg); padding: 2.5rem; box-shadow: var(--shadow-sm);">
      <h2 style="font-size: 1.45rem; margin-bottom: 0.5rem;">Send Us a Message</h2>
      <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.75rem;">
        Fill out the inquiry form below and our customer support representatives will assist you promptly.
      </p>

      <form action="<?= url('contact.php') ?>" method="POST">
        <?= csrf_field() ?>

        <div class="contact-form-row" style="margin-bottom: 1.25rem;">
          <div class="form-group">
            <label for="name" class="form-label">Your Name *</label>
            <input 
              type="text" 
              id="name" 
              name="name" 
              class="form-control" 
              placeholder="e.g. Alex Morgan" 
              value="<?= e($name) ?>" 
              required
            >
            <?php if (isset($errors['name'])): ?>
              <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['name']) ?></span>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="email" class="form-label">Email Address *</label>
            <input 
              type="email" 
              id="email" 
              name="email" 
              class="form-control" 
              placeholder="alex@example.com" 
              value="<?= e($email) ?>" 
              required
            >
            <?php if (isset($errors['email'])): ?>
              <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['email']) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group" style="margin-bottom: 1.25rem;">
          <label for="subject" class="form-label">Subject *</label>
          <input 
            type="text" 
            id="subject" 
            name="subject" 
            class="form-control" 
            placeholder="e.g. Question about order delivery or product size" 
            value="<?= e($subject) ?>" 
            required
          >
          <?php if (isset($errors['subject'])): ?>
            <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['subject']) ?></span>
          <?php endif; ?>
        </div>

        <div class="form-group" style="margin-bottom: 1.75rem;">
          <label for="message" class="form-label">Your Message *</label>
          <textarea 
            id="message" 
            name="message" 
            rows="5" 
            class="form-control" 
            placeholder="Please detail your inquiry here..." 
            required
          ><?= e($message) ?></textarea>
          <?php if (isset($errors['message'])): ?>
            <span style="color: var(--danger); font-size: 0.8rem;"><?= e($errors['message']) ?></span>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-paper-plane"></i> Send Inquiry
        </button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
