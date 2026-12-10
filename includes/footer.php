<?php
/**
 * Site Footer Component
 * Wishlist Store
 */

declare(strict_types=1);
?>
  </main>

  <!-- FEATURES VALUE STRIP -->
  <section class="store-features-strip">
    <div class="container">
      <div class="features-grid">
        <div class="feature-item">
          <div class="feature-icon"><i class="fa-solid fa-truck-fast"></i></div>
          <div class="feature-text">
            <h4>Free Express Delivery</h4>
            <p>On all qualifying orders over ₹999</p>
          </div>
        </div>

        <div class="feature-item">
          <div class="feature-icon"><i class="fa-solid fa-headset"></i></div>
          <div class="feature-text">
            <h4>24/7 Customer Care</h4>
            <p>Live assistance whenever you need it</p>
          </div>
        </div>

        <div class="feature-item">
          <div class="feature-icon"><i class="fa-solid fa-rotate-left"></i></div>
          <div class="feature-text">
            <h4>30-Day Easy Returns</h4>
            <p>Hassle-free money back guarantee</p>
          </div>
        </div>

        <div class="feature-item">
          <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
          <div class="feature-text">
            <h4>100% Secure Checkout</h4>
            <p>Protected by end-to-end encryption</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- MULTI-COLUMN SITE FOOTER -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-columns-grid">
        <!-- Col 1: About Wishlist Store -->
        <div class="footer-col">
          <div class="footer-brand">
            Wishlist<span class="brand-purple-dot"></span><span class="brand-store-text">Store</span>
          </div>
          <p class="footer-desc">
            Your premier destination for curated designer clothing, authentic sportswear, iconic footwear, and luxury fashion accessories with express global delivery.
          </p>
          <ul class="footer-contact-info">
            <li><i class="fa-solid fa-location-dot"></i> 100 Premium Plaza, Tech Avenue, NY 10001</li>
            <li><i class="fa-solid fa-phone"></i> +1 (800) 555-0199</li>
            <?php
              $footerStoreEmail = (isset($pdo) && function_exists('get_store_setting'))
                  ? get_store_setting($pdo, 'store_email', 'smitakumari6205@gmail.com')
                  : 'smitakumari6205@gmail.com';
            ?>
            <li><i class="fa-solid fa-envelope"></i> <a href="mailto:<?= htmlspecialchars($footerStoreEmail, ENT_QUOTES, 'UTF-8') ?>" style="color: inherit; text-decoration: none;"><?= htmlspecialchars($footerStoreEmail, ENT_QUOTES, 'UTF-8') ?></a></li>
          </ul>
        </div>

        <!-- Col 2: Shop Collections -->
        <div class="footer-col">
          <h4 class="footer-heading">Shop Collections</h4>
          <ul class="footer-links-list">
            <li><a href="<?= url('products.php?gender=Women') ?>">Women's Fashion</a></li>
            <li><a href="<?= url('products.php?gender=Men') ?>">Men's Fashion</a></li>
            <li><a href="<?= url('products.php?gender=Girls') ?>">Girls' Fashion</a></li>
            <li><a href="<?= url('products.php?gender=Boys') ?>">Boys' Fashion</a></li>
            <li><a href="<?= url('products.php?featured=1') ?>">Featured Deals</a></li>
            <li><a href="<?= url('products.php') ?>">Browse All (204 Products)</a></li>
          </ul>
        </div>

        <!-- Col 3: Customer Care -->
        <div class="footer-col">
          <h4 class="footer-heading">Customer Care</h4>
          <ul class="footer-links-list">
            <li><a href="<?= url('order-tracking.php') ?>">Track Your Order</a></li>
            <li><a href="<?= url('wishlist.php') ?>">My Wishlist</a></li>
            <li><a href="<?= url('cart.php') ?>">Shopping Cart</a></li>
            <li><a href="<?= url('account/profile.php') ?>">My Account</a></li>
            <li><a href="<?= url('contact.php') ?>">Returns &amp; Support</a></li>
            <li><a href="<?= url('contact.php') ?>">Contact Help Desk</a></li>
          </ul>
        </div>

        <!-- Col 4: Quick Links -->
        <div class="footer-col">
          <h4 class="footer-heading">Quick Links</h4>
          <ul class="footer-links-list">
            <li><a href="<?= url('products.php') ?>">All Products Catalog</a></li>
            <li><a href="<?= url('products.php?featured=1') ?>">Featured Deals</a></li>
            <li><a href="<?= url('products.php?sort=newest') ?>">New Arrivals</a></li>
            <li><a href="<?= url('products.php?category=11') ?>">Best Sellers</a></li>
            <li><a href="<?= url('setup-admin.php') ?>">Admin Provisioning</a></li>
            <li><a href="<?= url('contact.php') ?>">Store Locations</a></li>
          </ul>
        </div>

        <!-- Col 5: Newsletter -->
        <div class="footer-col">
          <h4 class="footer-heading">Stay Connected</h4>
          <p class="footer-newsletter-text">
            Subscribe to receive exclusive deals, new arrivals, and special member promotions directly in your inbox.
          </p>
          <form class="footer-newsletter-form" onsubmit="event.preventDefault(); document.getElementById('nl-success').style.display='block'; this.reset();">
            <div class="nl-input-group">
              <input type="email" placeholder="Your email address..." required aria-label="Newsletter email">
              <button type="submit" aria-label="Subscribe to newsletter"><i class="fa-solid fa-paper-plane"></i></button>
            </div>
            <div id="nl-success" style="display: none; color: #34d399; font-size: 0.85rem; margin-top: 0.5rem;">
              <i class="fa-solid fa-check"></i> Thank you! You are now subscribed to Wishlist Store updates.
            </div>
          </form>
        </div>
      </div>

      <!-- CENTERED LOGO AND SOCIAL ICONS BAR -->
      <div class="footer-center-bar">
        <a href="<?= url('index.php') ?>" class="footer-centered-logo">
          Wishlist<span class="brand-purple-dot"></span><span class="brand-store-text">Store</span>
        </a>
        <div class="footer-social-icons">
          <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="https://twitter.com" target="_blank" rel="noopener" aria-label="Twitter"><i class="fa-brands fa-x-twitter"></i></a>
          <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
          <a href="https://pinterest.com" target="_blank" rel="noopener" aria-label="Pinterest"><i class="fa-brands fa-pinterest-p"></i></a>
          <a href="https://youtube.com" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
        </div>
      </div>

      <!-- COPYRIGHT & PAYMENT ICONS -->
      <div class="footer-bottom-bar">
        <p class="copyright-text">
          &copy; <?= date('Y') ?> <strong>Wishlist Store</strong>. All rights reserved. Built with Core PHP 8.2 &amp; MySQL.
        </p>
        <div class="payment-badges-list">
          <span class="pay-badge"><i class="fa-solid fa-money-bill-wave"></i> Cash on Delivery</span>
          <span class="pay-badge"><i class="fa-brands fa-cc-visa"></i> Visa</span>
          <span class="pay-badge"><i class="fa-brands fa-cc-mastercard"></i> Mastercard</span>
          <span class="pay-badge"><i class="fa-brands fa-cc-paypal"></i> PayPal</span>
        </div>
      </div>
    </div>
  </footer>

  <!-- QUICK VIEW MODAL COMPONENT -->
  <div class="quick-view-modal-backdrop" id="quick-view-modal" aria-hidden="true" role="dialog">
    <div class="quick-view-modal-dialog">
      <button type="button" class="modal-close-btn" id="quick-view-close" aria-label="Close modal">&times;</button>
      <div class="quick-view-modal-content" id="quick-view-content">
        <!-- Dynamically populated by JS via quick-view.php -->
        <div class="quick-view-loading">
          <i class="fa-solid fa-circle-notch fa-spin"></i> Loading product details...
        </div>
      </div>
    </div>
  </div>

  <!-- TOAST NOTIFICATION CONTAINER -->
  <div class="toast-container" id="toast-container"></div>

  <!-- MOBILE BOTTOM APP NAVIGATION BAR (Active on mobile screens <= 768px) -->
  <nav class="mobile-bottom-nav" id="mobile-bottom-nav" aria-label="Mobile Navigation">
    <a href="<?= url('index.php') ?>" class="mob-nav-item <?= in_array(basename($_SERVER['PHP_SELF']), ['index.php', '']) ? 'active' : '' ?>">
      <i class="fa-solid fa-house"></i>
      <span>Home</span>
    </a>
    <button type="button" class="mob-nav-item mob-nav-btn" id="mob-bottom-categories-trigger" aria-label="Open Categories Menu">
      <i class="fa-solid fa-layer-group"></i>
      <span>Categories</span>
    </button>
    <a href="<?= url('wishlist.php') ?>" class="mob-nav-item <?= basename($_SERVER['PHP_SELF']) === 'wishlist.php' ? 'active' : '' ?>">
      <div class="mob-nav-icon-wrap">
        <i class="fa-solid fa-heart"></i>
        <span class="mob-nav-badge header-wishlist-count"><?= $currentWishlistCount ?? 0 ?></span>
      </div>
      <span>Wishlist</span>
    </a>
    <a href="<?= url('cart.php') ?>" class="mob-nav-item <?= basename($_SERVER['PHP_SELF']) === 'cart.php' ? 'active' : '' ?>">
      <div class="mob-nav-icon-wrap">
        <i class="fa-solid fa-bag-shopping"></i>
        <span class="mob-nav-badge header-cart-badge"><?= $currentCartCount ?? 0 ?></span>
      </div>
      <span>Cart</span>
    </a>
    <a href="<?= is_logged_in() ? url('account/profile.php') : url('login.php') ?>" class="mob-nav-item <?= in_array(basename($_SERVER['PHP_SELF']), ['profile.php', 'login.php', 'register.php']) ? 'active' : '' ?>">
      <i class="fa-solid fa-user"></i>
      <span><?= is_logged_in() ? 'Account' : 'Sign In' ?></span>
    </a>
  </nav>

  <!-- Main JavaScript File -->
  <script src="<?= asset('js/script.js') ?>"></script>
</body>
</html>
