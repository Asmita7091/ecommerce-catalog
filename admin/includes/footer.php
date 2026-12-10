<?php
/**
 * Admin Panel Footer Layout Component
 */

declare(strict_types=1);
?>
    </main>

    <!-- Admin Footer -->
    <footer class="admin-footer">
      <div>
        &copy; <?= date('Y') ?> <strong>Wishlist Fashion Admin</strong>. All rights reserved.
      </div>
      <div style="display: flex; align-items: center; gap: 1rem;">
        <span>Server Time: <?= date('H:i T') ?></span>
        <span style="color: #CBD5E1;">|</span>
        <span>Version 2.4 Enterprise</span>
      </div>
    </footer>
  </div>
</div>

<!-- Admin Toast Notification Container -->
<div id="admin-toast-container" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 8px;"></div>

<!-- Admin JS File -->
<script src="<?= url('admin/assets/js/admin.js') ?>"></script>
</body>
</html>
