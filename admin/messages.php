<?php
/**
 * Administrator Customer Messages & Contact Inquiries Module
 * Wishlist E-Commerce
 */

declare(strict_types=1);

$activeNav = 'messages';
$pageTitle = 'Customer Messages';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/mailer.php';

$storeEmail = get_store_setting($pdo, 'store_email', 'smitakumari6205@gmail.com');
$smtpConfigured = trim(get_store_setting($pdo, 'smtp_password', '')) !== '';

// Handle POST Actions (status update / delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();
    $action = $_POST['action'] ?? '';
    $messageId = (int)($_POST['message_id'] ?? 0);

    if ($messageId > 0 && $action === 'mark_status') {
        $newStatus = trim($_POST['new_status'] ?? '');
        if (in_array($newStatus, ['unread', 'read', 'replied'], true)) {
            try {
                $stmt = $pdo->prepare('UPDATE contact_messages SET status = :status WHERE message_id = :id');
                $stmt->execute([':status' => $newStatus, ':id' => $messageId]);
                set_flash('success', 'Inquiry #' . $messageId . ' marked as ' . ucfirst($newStatus) . '.');
            } catch (PDOException $e) {
                error_log('Message status update error: ' . $e->getMessage());
                set_flash('error', 'Unable to update message status.');
            }
        }
    } elseif ($messageId > 0 && $action === 'delete_message') {
        try {
            $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE message_id = :id');
            $stmt->execute([':id' => $messageId]);
            set_flash('success', 'Inquiry #' . $messageId . ' deleted permanently.');
        } catch (PDOException $e) {
            error_log('Message delete error: ' . $e->getMessage());
            set_flash('error', 'Unable to delete message.');
        }
    }

    $redirectQuery = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    redirect('admin/messages.php' . $redirectQuery);
}

// Filters & Pagination
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = [];
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, ['unread', 'read', 'replied'], true)) {
    $where[] = 'status = :status';
    $params[':status'] = $statusFilter;
}

if ($search !== '') {
    $where[] = '(sender_name LIKE :search OR sender_email LIKE :search OR subject LIKE :search OR message LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$messages = [];
$totalMessages = 0;
$totalPages = 1;
$counts = ['all' => 0, 'unread' => 0, 'read' => 0, 'replied' => 0];

try {
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages $whereSql");
    $cStmt->execute($params);
    $totalMessages = (int)$cStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalMessages / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare("SELECT * FROM contact_messages $whereSql ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $messages = $stmt->fetchAll();

    $counts['all'] = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
    $counts['unread'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
    $counts['read'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'")->fetchColumn();
    $counts['replied'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'replied'")->fetchColumn();
} catch (PDOException $e) {
    error_log('Fetch contact_messages error: ' . $e->getMessage());
}
?>

<!-- Page Header Row -->
<div class="admin-page-header">
  <div class="admin-page-title">
    <h1>Customer Messages</h1>
    <p>Contact form inquiries forwarded to <strong><?= e($storeEmail) ?></strong>.</p>
  </div>
  <div class="admin-page-actions">
    <a href="<?= url('admin/settings.php') ?>#smtp-settings" class="btn-admin btn-admin-outline">
      <i class="fa-solid fa-envelope-open-text"></i> Email &amp; SMTP Setup
    </a>
  </div>
</div>

<?php if (!$smtpConfigured): ?>
  <div style="background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13px;">
    <div>
      <i class="fa-solid fa-triangle-exclamation" style="margin-right: 6px;"></i>
      <strong>Gmail App Password not added yet:</strong> Messages below are safely stored here, and once you add your Gmail App Password in Settings, new inquiries will also arrive directly in <strong><?= e($storeEmail) ?></strong>.
    </div>
    <a href="<?= url('admin/settings.php') ?>#smtp-settings" class="btn-admin btn-admin-primary" style="padding: 7px 14px; font-size: 12px;">
      Configure Gmail SMTP
    </a>
  </div>
<?php endif; ?>

<!-- Quick Status Filter Pills -->
<div style="display: flex; gap: 10px; margin-bottom: 20px; overflow-x: auto; padding-bottom: 4px;">
  <a href="<?= url('admin/messages.php') ?>" class="btn-admin <?= $statusFilter === '' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    All Messages (<?= $counts['all'] ?>)
  </a>
  <a href="<?= url('admin/messages.php?status=unread') ?>" class="btn-admin <?= $statusFilter === 'unread' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Unread (<?= $counts['unread'] ?>)
  </a>
  <a href="<?= url('admin/messages.php?status=read') ?>" class="btn-admin <?= $statusFilter === 'read' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Read (<?= $counts['read'] ?>)
  </a>
  <a href="<?= url('admin/messages.php?status=replied') ?>" class="btn-admin <?= $statusFilter === 'replied' ? 'btn-admin-primary' : 'btn-admin-outline' ?>" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
    Replied (<?= $counts['replied'] ?>)
  </a>
</div>

<!-- Search Bar -->
<div class="admin-card" style="margin-bottom: 24px;">
  <div class="admin-card-body" style="padding: 16px 24px;">
    <form action="<?= url('admin/messages.php') ?>" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
      <?php if ($statusFilter !== ''): ?>
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <?php endif; ?>
      <div style="flex: 1 1 280px;">
        <input
          type="text"
          name="search"
          class="admin-input"
          placeholder="Search by customer name, email, subject, or message text..."
          value="<?= e($search) ?>"
        >
      </div>
      <div style="display: flex; gap: 8px;">
        <button type="submit" class="btn-admin btn-admin-primary" style="padding: 10px 18px;">
          <i class="fa-solid fa-magnifying-glass"></i> Search
        </button>
        <a href="<?= url('admin/messages.php') ?>" class="btn-admin btn-admin-outline" title="Reset Search" style="padding: 10px 14px;">
          <i class="fa-solid fa-rotate-left"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Inquiries Registry -->
<div class="admin-card">
  <div class="admin-card-header" style="justify-content: space-between;">
    <h3><i class="fa-solid fa-inbox" style="color:var(--admin-primary); margin-right:8px;"></i> Inquiry Inbox (<?= $totalMessages ?>)</h3>
    <span style="font-size: 13px; color: var(--admin-text-muted);">Page <?= $page ?> of <?= $totalPages ?></span>
  </div>
  <div class="admin-card-body" style="padding: 0;">
    <div class="admin-table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Sender</th>
            <th>Subject &amp; Message</th>
            <th>Email Delivery</th>
            <th>Status</th>
            <th>Received</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($messages)): ?>
            <tr>
              <td colspan="6" class="admin-empty-state">
                <i class="fa-regular fa-envelope-open" style="font-size: 32px; color: var(--admin-border); margin-bottom: 12px; display: block;"></i>
                No customer inquiries found matching your filter.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($messages as $msg): ?>
              <?php
                $replySubject = rawurlencode('Re: ' . ($msg['subject'] ?: 'Customer Inquiry'));
                $mailtoHref = 'mailto:' . rawurlencode($msg['sender_email']) . '?subject=' . $replySubject;
                $isUnread = ($msg['status'] ?? 'unread') === 'unread';
              ?>
              <tr style="<?= $isUnread ? 'background-color: #F8FAFC;' : '' ?>">
                <td style="min-width: 190px; vertical-align: top;">
                  <div style="font-weight: 700; color: var(--admin-text-dark);"><?= e($msg['sender_name']) ?></div>
                  <div style="font-size: 12px; color: var(--admin-primary); margin-top: 2px;">
                    <a href="<?= e($mailtoHref) ?>" style="color: inherit; text-decoration: none;"><?= e($msg['sender_email']) ?></a>
                  </div>
                </td>
                <td style="max-width: 420px; vertical-align: top;">
                  <div style="font-weight: 700; color: var(--admin-text-dark); margin-bottom: 4px;"><?= e($msg['subject']) ?></div>
                  <div style="font-size: 13px; color: var(--admin-text-muted); line-height: 1.5; white-space: pre-wrap; word-break: break-word;"><?= e($msg['message']) ?></div>
                </td>
                <td style="vertical-align: top; white-space: nowrap;">
                  <?php if ((int)$msg['mail_sent'] === 1): ?>
                    <span class="status-badge active" title="Delivered to <?= e($storeEmail) ?>">
                      <i class="fa-solid fa-check"></i> Sent to Gmail
                    </span>
                  <?php else: ?>
                    <span class="status-badge pending" title="<?= e($msg['mail_error'] ?? 'Email delivery skipped or failed') ?>">
                      <i class="fa-solid fa-database"></i> Saved Only
                    </span>
                    <?php if (!empty($msg['mail_error'])): ?>
                      <div style="font-size: 11px; color: #92400E; margin-top: 4px; max-width: 180px; white-space: normal;">
                        <?= e(mb_strimwidth((string)$msg['mail_error'], 0, 80, '...')) ?>
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
                <td style="vertical-align: top;">
                  <?php
                    $statusClass = $msg['status'] === 'replied' ? 'active' : ($msg['status'] === 'read' ? 'shipped' : 'pending');
                  ?>
                  <span class="status-badge <?= $statusClass ?>"><?= ucfirst(e($msg['status'])) ?></span>
                </td>
                <td style="vertical-align: top; white-space: nowrap;">
                  <div style="font-size: 13px; font-weight: 500; color: var(--admin-text-dark);"><?= date('M j, Y', strtotime($msg['created_at'])) ?></div>
                  <div style="font-size: 11px; color: var(--admin-text-muted);"><?= date('g:i A', strtotime($msg['created_at'])) ?></div>
                </td>
                <td style="text-align: right; vertical-align: top; white-space: nowrap;">
                  <div style="display: inline-flex; gap: 6px; align-items: center;">
                    <a href="<?= e($mailtoHref) ?>" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px;" title="Reply from your mail client">
                      <i class="fa-solid fa-reply"></i> Reply
                    </a>

                    <?php if ($msg['status'] === 'unread'): ?>
                      <form action="<?= url('admin/messages.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>" method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_status">
                        <input type="hidden" name="message_id" value="<?= (int)$msg['message_id'] ?>">
                        <input type="hidden" name="new_status" value="read">
                        <button type="submit" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px;" title="Mark as Read">
                          <i class="fa-regular fa-eye"></i>
                        </button>
                      </form>
                    <?php endif; ?>

                    <?php if ($msg['status'] !== 'replied'): ?>
                      <form action="<?= url('admin/messages.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>" method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_status">
                        <input type="hidden" name="message_id" value="<?= (int)$msg['message_id'] ?>">
                        <input type="hidden" name="new_status" value="replied">
                        <button type="submit" class="btn-admin btn-admin-primary" style="padding: 6px 10px; font-size: 12px;" title="Mark as Replied">
                          <i class="fa-solid fa-check-double"></i>
                        </button>
                      </form>
                    <?php endif; ?>

                    <form action="<?= url('admin/messages.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Delete this inquiry permanently?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_message">
                      <input type="hidden" name="message_id" value="<?= (int)$msg['message_id'] ?>">
                      <button type="submit" class="btn-admin btn-admin-outline" style="padding: 6px 10px; font-size: 12px; color: #EF4444; border-color: #FCA5A5;" title="Delete Inquiry">
                        <i class="fa-regular fa-trash-can"></i>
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

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
      <div class="admin-pagination">
        <?php if ($page > 1): ?>
          <a href="<?= url('admin/messages.php?' . http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-left"></i>
          </a>
        <?php endif; ?>

        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
          <a href="<?= url('admin/messages.php?' . http_build_query(array_merge($_GET, ['page' => $p]))) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="<?= url('admin/messages.php?' . http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="admin-page-btn">
            <i class="fa-solid fa-angle-right"></i>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
