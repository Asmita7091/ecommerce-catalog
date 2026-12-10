<?php
/**
 * Admin Panel Header & Topbar Layout Component
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
verify_admin_session();

$pageTitle = $pageTitle ?? 'Admin Portal — Wishlist Fashion Store';
$activeNav = $activeNav ?? 'dashboard';
$currentAdmin = get_current_admin();

// Fetch notification counts
$unprocessedOrders = 0;
$outOfStockCount = 0;
try {
    if (isset($pdo)) {
        $unprocessedOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
        $outOfStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();
    }
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Wishlist Admin</title>

  <!-- Google Fonts: Inter & Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">

  <!-- FontAwesome 6 Free Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

  <!-- Chart.js 4.4 CDN for dynamic analytical charts -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <!-- Admin Panel Stylesheet -->
  <link rel="stylesheet" href="<?= url('admin/assets/css/admin.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?: '2' ?>">
</head>
<body class="admin-body">

<div class="admin-app">
  <!-- Left Sidebar -->
  <?php require __DIR__ . '/sidebar.php'; ?>

  <!-- Main Wrapper -->
  <div class="admin-wrapper">
    <!-- Topbar Header -->
    <header class="admin-topbar">
      <div class="admin-topbar-left">
        <button type="button" class="admin-sidebar-toggle" id="admin-sidebar-toggle" aria-label="Toggle navigation menu">
          <i class="fa-solid fa-bars-staggered"></i>
        </button>

        <form action="<?= url('admin/products.php') ?>" method="GET" class="admin-search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" class="admin-search-input" placeholder="Search products, orders, SKU..." value="<?= e($_GET['q'] ?? '') ?>">
        </form>
      </div>

      <div class="admin-topbar-right">
        <!-- Live Store Status -->
        <span class="status-badge active" style="font-size: 0.76rem;" title="Database & Storefront Online">
          Live Storefront
        </span>

        <!-- Today's Date -->
        <div class="admin-date-badge">
          <i class="fa-regular fa-calendar" style="color: var(--admin-primary);"></i>
          <span><?= date('D, d M Y') ?></span>
        </div>

        <!-- Quick Store Link -->
        <a href="<?= url('index.php') ?>" target="_blank" class="admin-topbar-link" title="Visit customer website">
          <i class="fa-solid fa-store"></i>
          <span class="d-none-sm">Store</span>
        </a>

        <!-- Notifications Bell -->
        <a href="<?= url('admin/orders.php?status=pending') ?>" class="admin-topbar-link" style="position: relative;" title="<?= $unprocessedOrders ?> Pending Orders">
          <i class="fa-regular fa-bell" style="font-size: 1.05rem;"></i>
          <?php if ($unprocessedOrders > 0): ?>
            <span style="position: absolute; top: 2px; right: 2px; width: 8px; height: 8px; background: var(--admin-secondary); border-radius: 50%;"></span>
          <?php endif; ?>
        </a>

        <!-- Admin Profile Trigger -->
        <div class="admin-topbar-profile" id="admin-profile-trigger">
          <div class="admin-avatar" style="width: 32px; height: 32px; font-size: 0.85rem;">
            <?= strtoupper(substr($currentAdmin['name'] ?? 'A', 0, 1)) ?>
          </div>
          <span style="font-size: 0.84rem; font-weight: 600; color: var(--admin-text-main);">
            <?= e($currentAdmin['name'] ?? 'Admin') ?>
          </span>
          <i class="fa-solid fa-angle-down" style="font-size: 0.72rem; color: #94A3B8;"></i>

          <!-- Dropdown Menu -->
          <div id="admin-profile-menu" style="display: none; position: absolute; right: 0; top: 110%; width: 180px; background: #FFFFFF; border: 1px solid var(--admin-border); border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); padding: 0.5rem 0; z-index: 1000;">
            <a href="<?= url('admin/settings.php') ?>" style="display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; color: var(--admin-text-main); text-decoration: none; font-size: 0.82rem; font-weight: 500;">
              <i class="fa-solid fa-sliders" style="width: 16px; color: var(--admin-primary);"></i> Settings
            </a>
            <div style="border-top: 1px solid var(--admin-border); margin: 0.35rem 0;"></div>
            <a href="<?= url('admin/logout.php') ?>" style="display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; color: #EF4444; text-decoration: none; font-size: 0.82rem; font-weight: 500;">
              <i class="fa-solid fa-arrow-right-from-bracket" style="width: 16px;"></i> Sign Out
            </a>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content Container -->
    <main class="admin-main">
      <!-- Flash Alert Feedback -->
      <?php if (!empty($_SESSION['flash'])): ?>
        <?php 
          $flash = $_SESSION['flash'];
          unset($_SESSION['flash']);
          $alertBg = $flash['type'] === 'error' ? '#FEF2F2' : ($flash['type'] === 'warning' ? '#FFFBEB' : '#ECFDF5');
          $alertColor = $flash['type'] === 'error' ? '#B91C1C' : ($flash['type'] === 'warning' ? '#B45309' : '#047857');
          $alertBorder = $flash['type'] === 'error' ? '#FCA5A5' : ($flash['type'] === 'warning' ? '#FDE68A' : '#A7F3D0');
          $alertIcon = $flash['type'] === 'error' ? 'fa-circle-xmark' : ($flash['type'] === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-check');
        ?>
        <div style="background-color: <?= $alertBg ?>; color: <?= $alertColor ?>; border: 1px solid <?= $alertBorder ?>; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; font-size: 0.88rem; font-weight: 600;">
          <i class="fa-solid <?= $alertIcon ?>"></i>
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>
