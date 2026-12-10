<?php
/**
 * Site Header Component
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

$pageTitle = $pageTitle ?? 'Wishlist Store — Premium Multi-Category Shopping';
$currentCartCount = get_cart_count($pdo);
$currentCartTotal = get_cart_subtotal($pdo);
$currentWishlistCount = get_wishlist_count($pdo);
$user = current_user();

// Fetch catalog sections (Women, Men, Girls, Boys) and categories
$catalogSections = get_catalog_sections($pdo);
$rootCategories = get_root_categories($pdo);
$headerCategories = $rootCategories;
$currentCurrency = get_current_currency();
$supportedCurrencies = get_supported_currencies();
$currentLanguage = get_current_language();
$supportedLanguages = get_supported_languages();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  
  <!-- Modern Font Stack: Inter & Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  
  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>

  <!-- 1. TOP UTILITY BAR -->
  <div class="top-utility-bar">
    <div class="container top-bar-inner">
      <!-- Utility Links -->
      <div class="top-bar-left">
        <ul class="utility-nav">
          <li><a href="<?= url('products.php?featured=1') ?>">Featured Products</a></li>
          <li><a href="<?= url('wishlist.php') ?>">Wishlist (<span class="header-wishlist-count"><?= $currentWishlistCount ?></span>)</a></li>
          <li><a href="<?= url('order-tracking.php') ?>">Order Tracking</a></li>
          <li><a href="<?= url('contact.php') ?>">Customer Help</a></li>
        </ul>
      </div>

      <!-- Top Bar Right: Language, Currency & Auth Links -->
      <div class="top-bar-right">
        <!-- Language Selector (English & Hindi) -->
        <div class="selector-dropdown" title="Change Language">
          <span class="selector-label">
            <i class="fa-solid fa-globe"></i> <?= e($supportedLanguages[$currentLanguage]['native'] ?? 'English') ?>
            <i class="fa-solid fa-angle-down" style="font-size: 0.7rem; margin-left: 2px;"></i>
          </span>
          <div class="selector-menu">
            <?php foreach ($supportedLanguages as $langCode => $lang): ?>
              <a href="<?= url('switch-language.php?code=' . $langCode) ?>" class="<?= $currentLanguage === $langCode ? 'active' : '' ?>">
                <?php if ($currentLanguage === $langCode): ?><i class="fa-solid fa-check"></i><?php endif; ?>
                <?= e($lang['native']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Currency Selector (INR & USD Only) -->
        <div class="selector-dropdown" title="Change Currency">
          <span class="selector-label">
            <strong><?= e($supportedCurrencies[$currentCurrency]['symbol']) ?> <?= e($currentCurrency) ?></strong>
            <i class="fa-solid fa-angle-down" style="font-size: 0.7rem; margin-left: 2px;"></i>
          </span>
          <div class="selector-menu">
            <?php foreach ($supportedCurrencies as $code => $curr): ?>
              <a href="<?= url('switch-currency.php?code=' . $code) ?>" class="<?= $currentCurrency === $code ? 'active' : '' ?>">
                <?php if ($currentCurrency === $code): ?><i class="fa-solid fa-check"></i><?php endif; ?>
                <?= e($curr['symbol']) ?> <?= e($curr['name']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="top-bar-divider"></div>

        <!-- Account / Sign Up links -->
        <div class="top-bar-auth">
          <?php if (is_logged_in()): ?>
            <a href="<?= url('account/profile.php') ?>" class="top-auth-link">
              <i class="fa-solid fa-user-circle"></i> My Account
            </a>
            <?php if (is_admin()): ?>
              <a href="<?= url('admin/index.php') ?>" class="top-auth-link admin-pill">
                <i class="fa-solid fa-shield-halved"></i> Admin
              </a>
            <?php endif; ?>
            <a href="<?= url('logout.php') ?>" class="top-auth-link">Logout</a>
          <?php else: ?>
            <a href="<?= url('login.php') ?>" class="top-auth-link"><i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In</a>
            <a href="<?= url('register.php') ?>" class="top-auth-link highlight">Create Account</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- 2. MAIN NAVIGATION HEADER -->
  <header class="main-header">
    <div class="container main-header-inner">
      <!-- Mobile Menu Toggle Button -->
      <button type="button" class="mobile-toggle-btn" id="mobile-menu-trigger" aria-label="Open mobile navigation menu">
        <i class="fa-solid fa-bars"></i>
      </button>

      <!-- Brand Logo -->
      <a href="<?= url('index.php') ?>" class="brand-logo" aria-label="Wishlist Store Homepage">
        <span class="brand-text">
          Wishlist<span class="brand-purple-dot"></span><span class="brand-store-text">Store</span>
        </span>
      </a>

      <!-- Desktop Navigation Menu -->
      <nav class="desktop-main-nav" aria-label="Primary Navigation">
        <ul class="main-nav-list">
          <li>
            <a href="<?= url('index.php') ?>" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
              Home
            </a>
          </li>
          <?php foreach ($catalogSections as $sec): 
            $secName = $sec['category_name'];
            $isActive = (isset($_GET['gender']) && strcasecmp($_GET['gender'], $secName) === 0);
          ?>
            <li class="has-mega-menu">
              <a href="<?= url('products.php?gender=' . urlencode($secName)) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
                <?= e($secName) ?> <i class="fa-solid fa-angle-down nav-chevron"></i>
              </a>
              <div class="nav-mega-menu">
                <div class="mega-menu-grid">
                  <?php foreach ($sec['main_categories'] as $mCat): ?>
                    <div class="mega-col">
                      <a href="<?= url('products.php?gender=' . urlencode($secName) . '&cat=' . urlencode($mCat['category_name'])) ?>" class="mega-col-title">
                        <i class="<?= e($mCat['icon']) ?>"></i>
                        <span><?= e($mCat['category_name']) ?></span>
                      </a>
                      <ul class="mega-sub-list">
                        <?php foreach ($mCat['subcategories'] as $sCat): ?>
                          <li>
                            <a href="<?= url('products.php?gender=' . urlencode($secName) . '&cat=' . urlencode($mCat['category_name']) . '&sub=' . urlencode($sCat['category_name'])) ?>">
                              <span><?= e($sCat['category_name']) ?></span>
                              <span class="mega-count"><?= (int)$sCat['product_count'] ?></span>
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                  <?php endforeach; ?>
                </div>
                <div class="mega-menu-footer">
                  <a href="<?= url('products.php?gender=' . urlencode($secName)) ?>" class="mega-view-all">
                    Explore All <?= e($secName) ?>'s Collection (<?= (int)$sec['total_products'] ?> items) <i class="fa-solid fa-arrow-right"></i>
                  </a>
                  <span class="mega-tagline"><?= e($sec['description']) ?></span>
                </div>
              </div>
            </li>
          <?php endforeach; ?>
          <li>
            <a href="<?= url('products.php') ?>" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'products.php' && empty($_GET['gender']) && empty($_GET['category']) ? 'active' : '' ?>">
              Shop All
            </a>
          </li>
          <li>
            <a href="<?= url('contact.php') ?>" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'active' : '' ?>">
              Contact
            </a>
          </li>
        </ul>
      </nav>

      <!-- Header Actions: Wishlist Heart & Shopping Cart with Live Badges -->
      <div class="header-action-group">
        <!-- Wishlist Button -->
        <a href="<?= url('wishlist.php') ?>" class="header-icon-pill" aria-label="Wishlist">
          <div class="icon-wrap">
            <i class="fa-regular fa-heart"></i>
            <span class="count-badge header-wishlist-badge <?= $currentWishlistCount > 0 ? '' : 'badge-empty' ?>">
              <?= $currentWishlistCount ?>
            </span>
          </div>
          <span class="pill-label">Wishlist</span>
        </a>

        <!-- Shopping Cart Button with Live Total -->
        <a href="<?= url('cart.php') ?>" class="header-cart-pill" aria-label="Shopping Cart">
          <div class="icon-wrap">
            <i class="fa-solid fa-cart-shopping"></i>
            <span class="count-badge header-cart-badge" id="header-cart-badge">
              <?= $currentCartCount ?>
            </span>
          </div>
          <div class="cart-pill-meta">
            <span class="cart-title">My Cart</span>
            <span class="cart-amount" id="header-cart-total"><?= format_price($currentCartTotal) ?></span>
          </div>
        </a>
      </div>
    </div>
  </header>

  <!-- 3. DARK PURPLE SEARCH AND CATEGORY BAR -->
  <section class="category-search-bar">
    <div class="container search-bar-inner">
      <!-- Category Department Toggle Button -->
      <div class="department-dropdown-wrap">
        <button type="button" class="department-toggle-btn" id="department-menu-toggle" aria-expanded="false">
          <i class="fa-solid fa-bars-staggered"></i>
          <span>All Departments</span>
          <i class="fa-solid fa-angle-down chevron-icon"></i>
        </button>
      </div>

      <!-- Prominent Search Bar with Category Filter Dropdown -->
      <div class="search-form-wrap">
        <form action="<?= url('products.php') ?>" method="GET" class="site-search-form" role="search">
          <div class="search-category-select">
            <select name="category" aria-label="Filter search by category">
              <option value="">All Categories</option>
              <?php foreach ($catalogSections as $sec): ?>
                <optgroup label="<?= e($sec['category_name']) ?>'s Collection (<?= (int)$sec['total_products'] ?>)">
                  <option value="<?= (int)$sec['category_id'] ?>" <?= (isset($_GET['category']) && (int)$_GET['category'] === (int)$sec['category_id']) ? 'selected' : '' ?>>
                    All <?= e($sec['category_name']) ?> (<?= (int)$sec['total_products'] ?>)
                  </option>
                  <?php foreach ($sec['main_categories'] as $mCat): ?>
                    <option value="<?= (int)$mCat['category_id'] ?>" <?= (isset($_GET['category']) && (int)$_GET['category'] === (int)$mCat['category_id']) ? 'selected' : '' ?>>
                      &nbsp;&nbsp;<?= e($sec['category_name']) ?> &rsaquo; <?= e($mCat['category_name']) ?> (<?= (int)$mCat['total_products'] ?>)
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="search-input-field">
            <input 
              type="text" 
              name="q" 
              placeholder="Search products, brands, or categories..." 
              value="<?= e($_GET['q'] ?? '') ?>"
              aria-label="Search catalog"
              autocomplete="off"
            >
          </div>
          <button type="submit" class="search-submit-btn" aria-label="Execute Search">
            <i class="fa-solid fa-magnifying-glass"></i>
          </button>
        </form>
      </div>

      <!-- Hotline / Delivery Banner -->
      <div class="header-promo-tag">
        <i class="fa-solid fa-truck-fast"></i>
        <div class="tag-content">
          <span class="tag-title">Free Shipping</span>
          <span class="tag-sub">On orders over ₹999</span>
        </div>
      </div>
    </div>
  </section>

  <!-- MOBILE NAVIGATION DRAWER -->
  <div class="mobile-drawer-overlay" id="mobile-drawer-overlay"></div>
  <aside class="mobile-navigation-drawer" id="mobile-navigation-drawer" aria-label="Mobile Navigation Drawer">
    <div class="drawer-header">
      <div class="drawer-logo">
        Wishlist<span class="brand-purple-dot"></span><span class="brand-store-text">Store</span>
      </div>
      <button type="button" class="drawer-close-btn" id="drawer-close-btn" aria-label="Close menu">&times;</button>
    </div>

    <!-- Mobile User Profile Quick Card -->
    <div class="drawer-user-card">
      <div class="drawer-user-avatar">
        <i class="fa-solid <?= is_logged_in() ? 'fa-user-check' : 'fa-circle-user' ?>"></i>
      </div>
      <div class="drawer-user-info">
        <span class="drawer-user-name">
          <?= is_logged_in() ? 'Hello, ' . e($user['first_name'] ?? 'Shopper') : 'Welcome, Guest' ?>
        </span>
        <span class="drawer-user-sub">
          <?= is_logged_in() ? e($user['email'] ?? '') : 'Sign in for best deals & orders' ?>
        </span>
      </div>
    </div>

    <!-- Mobile Language & Currency Switcher -->
    <div class="drawer-section drawer-pref-section">
      <div class="drawer-section-title">Language &amp; Currency</div>
      <div class="drawer-pref-row">
        <div class="drawer-pref-label"><i class="fa-solid fa-globe"></i> Language:</div>
        <div class="drawer-pref-pills">
          <?php foreach ($supportedLanguages as $langCode => $lang): ?>
            <a href="<?= url('switch-language.php?code=' . $langCode) ?>" class="drawer-pref-pill <?= $currentLanguage === $langCode ? 'active' : '' ?>">
              <?= e($lang['native']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="drawer-pref-row">
        <div class="drawer-pref-label"><i class="fa-solid fa-coins"></i> Currency:</div>
        <div class="drawer-pref-pills">
          <?php foreach ($supportedCurrencies as $code => $curr): ?>
            <a href="<?= url('switch-currency.php?code=' . $code) ?>" class="drawer-pref-pill <?= $currentCurrency === $code ? 'active' : '' ?>">
              <strong><?= e($curr['symbol']) ?></strong> <?= e($code) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="drawer-search">
      <form action="<?= url('products.php') ?>" method="GET">
        <input type="text" name="q" placeholder="Search Wishlist Store..." value="<?= e($_GET['q'] ?? '') ?>">
        <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      </form>
    </div>

    <div class="drawer-section">
      <div class="drawer-section-title">Shop by Category</div>
      <?php foreach ($catalogSections as $sec): ?>
        <div class="drawer-acc-card">
          <button type="button" class="drawer-acc-btn" onclick="this.classList.toggle('active'); this.nextElementSibling.classList.toggle('open');">
            <span><i class="<?= e($sec['icon']) ?>" style="margin-right: 0.5rem; color: var(--secondary-purple);"></i> <?= e($sec['category_name']) ?></span>
            <span style="display: flex; align-items: center; gap: 0.5rem;">
              <span class="cat-count-badge"><?= (int)$sec['total_products'] ?></span>
              <i class="fa-solid fa-angle-down acc-chevron"></i>
            </span>
          </button>
          <div class="drawer-acc-body">
            <a href="<?= url('products.php?gender=' . urlencode($sec['category_name'])) ?>" class="drawer-sub-link" style="font-weight: 700; color: var(--primary); margin-bottom: 0.5rem;">
              Explore All <?= e($sec['category_name']) ?>'s Fashion &rarr;
            </a>
            <?php foreach ($sec['main_categories'] as $mCat): ?>
              <div class="drawer-sub-group">
                <a href="<?= url('products.php?gender=' . urlencode($sec['category_name']) . '&cat=' . urlencode($mCat['category_name'])) ?>" class="drawer-sub-title">
                  <i class="<?= e($mCat['icon']) ?>" style="margin-right: 4px;"></i> <?= e($mCat['category_name']) ?>
                </a>
                <ul class="drawer-sub-items">
                  <?php foreach ($mCat['subcategories'] as $sCat): ?>
                    <li>
                      <a href="<?= url('products.php?gender=' . urlencode($sec['category_name']) . '&cat=' . urlencode($mCat['category_name']) . '&sub=' . urlencode($sCat['category_name'])) ?>" class="drawer-sub-link">
                        <span><?= e($sCat['category_name']) ?></span>
                        <span style="font-size: 0.75rem; color: #9CA3AF;"><?= (int)$sCat['product_count'] ?></span>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="drawer-section">
      <div class="drawer-section-title">Navigation &amp; Support</div>
      <ul class="drawer-nav-list">
        <li><a href="<?= url('index.php') ?>"><i class="fa-solid fa-house"></i> Home</a></li>
        <li><a href="<?= url('products.php') ?>"><i class="fa-solid fa-bag-shopping"></i> Full Catalog (204 items)</a></li>
        <li><a href="<?= url('products.php?featured=1') ?>"><i class="fa-solid fa-wand-magic-sparkles"></i> Featured Products</a></li>
        <li><a href="<?= url('wishlist.php') ?>"><i class="fa-solid fa-heart"></i> My Wishlist (<?= $currentWishlistCount ?>)</a></li>
        <li><a href="<?= url('cart.php') ?>"><i class="fa-solid fa-cart-shopping"></i> Shopping Cart (<?= $currentCartCount ?>)</a></li>
        <li><a href="<?= url('order-tracking.php') ?>"><i class="fa-solid fa-truck-fast"></i> Order Tracking</a></li>
        <li><a href="<?= url('contact.php') ?>"><i class="fa-solid fa-headset"></i> Help &amp; Contact</a></li>
      </ul>
    </div>

    <div class="drawer-footer">
      <?php if (is_logged_in()): ?>
        <a href="<?= url('account/profile.php') ?>" class="btn btn-outline btn-block">My Account</a>
        <?php if (is_admin()): ?>
          <a href="<?= url('admin/index.php') ?>" class="btn btn-primary btn-block" style="margin-top: 0.5rem;">Admin Dashboard</a>
        <?php endif; ?>
        <a href="<?= url('logout.php') ?>" class="btn btn-secondary btn-block" style="margin-top: 0.5rem;">Logout</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn btn-primary btn-block">Sign In</a>
        <a href="<?= url('register.php') ?>" class="btn btn-outline btn-block" style="margin-top: 0.5rem;">Create Account</a>
      <?php endif; ?>
    </div>
  </aside>

  <!-- MAIN PAGE CONTENT CONTAINER -->
  <main class="site-main-content">
