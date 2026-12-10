<?php
/**
 * Wishlist Page & Management Handler
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

// Handle AJAX Wishlist Toggle
if ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || !empty($_POST['ajax']) || !empty($_GET['ajax'])) {
    header('Content-Type: application/json');
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0);

    if ($productId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid product.']);
        exit;
    }

    $result = toggle_wishlist($productId, $pdo);
    echo json_encode([
        'success' => true,
        'status' => $result['status'],
        'count' => $result['count'],
        'message' => $result['status'] === 'added' ? 'Product added to your Wishlist!' : 'Product removed from your Wishlist.'
    ]);
    exit;
}

// Handle Traditional POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_post();
    $action = $_POST['action'] ?? '';
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($action === 'toggle' && $productId > 0) {
        $result = toggle_wishlist($productId, $pdo);
        redirect('wishlist.php', $result['status'] === 'added' ? 'Added product to wishlist.' : 'Removed product from wishlist.', 'info');
    }

    if ($action === 'remove' && $productId > 0) {
        if (is_logged_in()) {
            $stmt = $pdo->prepare("DELETE FROM wishlist_items WHERE user_id = :user_id AND product_id = :product_id");
            $stmt->execute([':user_id' => current_user_id(), ':product_id' => $productId]);
        } else {
            if (!empty($_SESSION['guest_wishlist'])) {
                $idx = array_search($productId, $_SESSION['guest_wishlist'], true);
                if ($idx !== false) {
                    unset($_SESSION['guest_wishlist'][$idx]);
                    $_SESSION['guest_wishlist'] = array_values($_SESSION['guest_wishlist']);
                }
            }
        }
        redirect('wishlist.php', 'Item removed from your wishlist.', 'info');
    }

    if ($action === 'move_to_cart' && $productId > 0) {
        // Fetch product stock
        $stmt = $pdo->prepare("SELECT product_id, product_name, price, stock FROM products WHERE product_id = :id");
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();

        if ($product && $product['stock'] > 0) {
            $movedInDb = false;
            if (is_logged_in()) {
                try {
                    $userId = current_user_id();
                    // Check if already in cart
                    $cStmt = $pdo->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE user_id = :user_id AND product_id = :product_id");
                    $cStmt->execute([':user_id' => $userId, ':product_id' => $productId]);
                    $cartItem = $cStmt->fetch();

                    if ($cartItem) {
                        $newQty = min($product['stock'], $cartItem['quantity'] + 1);
                        $upStmt = $pdo->prepare("UPDATE cart_items SET quantity = :quantity WHERE cart_item_id = :id");
                        $upStmt->execute([':quantity' => $newQty, ':id' => $cartItem['cart_item_id']]);
                    } else {
                        $insStmt = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user_id, :product_id, 1)");
                        $insStmt->execute([':user_id' => $userId, ':product_id' => $productId]);
                    }

                    // Remove from wishlist
                    $delW = $pdo->prepare("DELETE FROM wishlist_items WHERE user_id = :user_id AND product_id = :product_id");
                    $delW->execute([':user_id' => $userId, ':product_id' => $productId]);
                    $movedInDb = true;
                } catch (PDOException $eMove) {
                    error_log("Wishlist move_to_cart error: " . $eMove->getMessage());
                    unset($_SESSION['user']);
                    $movedInDb = false;
                }
            }

            if (!$movedInDb) {
                // Guest cart
                if (!isset($_SESSION['guest_cart'])) {
                    $_SESSION['guest_cart'] = [];
                }
                $_SESSION['guest_cart'][$productId] = ($_SESSION['guest_cart'][$productId] ?? 0) + 1;

                // Remove from guest wishlist
                if (!empty($_SESSION['guest_wishlist'])) {
                    $idx = array_search($productId, $_SESSION['guest_wishlist'], true);
                    if ($idx !== false) {
                        unset($_SESSION['guest_wishlist'][$idx]);
                        $_SESSION['guest_wishlist'] = array_values($_SESSION['guest_wishlist']);
                    }
                }
            }

            redirect('cart.php', 'Moved "' . e($product['product_name']) . '" to your cart!', 'success');
        } else {
            redirect('wishlist.php', 'This item is currently out of stock.', 'error');
        }
    }
}

// Fetch Wishlist Products for Display
$wishlistProducts = [];
try {
    if (is_logged_in()) {
        $stmt = $pdo->prepare("
            SELECT p.*, c.category_name, wi.added_at as wishlist_date
            FROM wishlist_items wi
            JOIN products p ON wi.product_id = p.product_id
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE wi.user_id = :user_id
            ORDER BY wi.added_at DESC
        ");
        $stmt->execute([':user_id' => current_user_id()]);
        $wishlistProducts = $stmt->fetchAll();
    } else {
        if (!empty($_SESSION['guest_wishlist'])) {
            $placeholders = implode(',', array_fill(0, count($_SESSION['guest_wishlist']), '?'));
            $stmt = $pdo->prepare("
                SELECT p.*, c.category_name, NOW() as wishlist_date
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE p.product_id IN ($placeholders)
            ");
            $stmt->execute($_SESSION['guest_wishlist']);
            $wishlistProducts = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log("Error loading wishlist: " . $e->getMessage());
    $wishlistProducts = [];
}

$pageTitle = 'My Wishlist (' . count($wishlistProducts) . ') — Wishlist Store';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header-bar">
  <div class="container">
    <div class="breadcrumbs">
      <a href="<?= url('index.php') ?>">Home</a>
      <span class="sep"><i class="fa-solid fa-angle-right"></i></span>
      <span class="current">My Wishlist</span>
    </div>
    <h1 class="page-title">
      <i class="fa-solid fa-heart" style="color: var(--primary); margin-right: 0.5rem;"></i>
      My Saved Wishlist
    </h1>
    <p class="page-subtitle">Save your favorite styles, track stock levels, and move items to cart anytime.</p>
  </div>
</div>

<div class="container" style="padding-top: 2rem; padding-bottom: 4rem;">
  <?= render_flash() ?>

  <?php if (empty($wishlistProducts)): ?>
    <div class="empty-state-card">
      <div class="empty-icon-circle">
        <i class="fa-regular fa-heart"></i>
      </div>
      <h2>Your Wishlist is Empty</h2>
      <p>Explore our catalog, discover trending fashion, electronics, and lifestyle goods, and click the heart icon to save items here.</p>
      <div style="margin-top: 1.5rem; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
        <a href="<?= url('products.php') ?>" class="btn btn-primary btn-lg">
          <i class="fa-solid fa-bag-shopping"></i> Start Shopping
        </a>
        <a href="<?= url('index.php') ?>" class="btn btn-outline btn-lg">
          Return to Homepage
        </a>
      </div>
    </div>
  <?php else: ?>

    <div class="wishlist-table-wrapper">
      <table class="cart-table wishlist-table">
        <thead>
          <tr>
            <th style="width: 100px;">Product</th>
            <th>Details</th>
            <th>Unit Price</th>
            <th>Stock Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($wishlistProducts as $item): ?>
            <tr>
              <td>
                <a href="<?= url('product-details.php?id=' . $item['product_id']) ?>">
                  <img src="<?= product_image_url($item['image']) ?>" alt="<?= e($item['product_name']) ?>" class="cart-item-img">
                </a>
              </td>
              <td>
                <span class="cart-item-category"><?= e($item['category_name'] ?? 'General') ?></span>
                <h3 class="cart-item-title">
                  <a href="<?= url('product-details.php?id=' . $item['product_id']) ?>">
                    <?= e($item['product_name']) ?>
                  </a>
                </h3>
                <div class="item-rating-preview">
                  <?= render_star_rating((float)$item['rating'], (int)$item['review_count'], false) ?>
                </div>
              </td>
              <td>
                <div class="price-stack">
                  <span class="price-current"><?= format_price($item['price']) ?></span>
                  <?php if (!empty($item['original_price']) && $item['original_price'] > $item['price']): ?>
                    <span class="price-original"><?= format_price($item['original_price']) ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <?php if ($item['stock'] > 0): ?>
                  <span class="stock-badge in-stock"><i class="fa-solid fa-check"></i> In Stock (<?= (int)$item['stock'] ?>)</span>
                <?php else: ?>
                  <span class="stock-badge out-stock"><i class="fa-solid fa-xmark"></i> Out of Stock</span>
                <?php endif; ?>
              </td>
              <td style="text-align: right;">
                <div class="wishlist-action-group">
                  <?php if ($item['stock'] > 0): ?>
                    <form action="<?= url('wishlist.php') ?>" method="POST" style="display: inline-block;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="move_to_cart">
                      <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                      <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-cart-plus"></i> Move to Cart
                      </button>
                    </form>
                  <?php endif; ?>

                  <form action="<?= url('wishlist.php') ?>" method="POST" style="display: inline-block;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                    <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Remove from wishlist">
                      <i class="fa-solid fa-trash-can"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <a href="<?= url('products.php') ?>" class="btn btn-secondary">
        <i class="fa-solid fa-arrow-left"></i> Continue Shopping
      </a>
      <a href="<?= url('cart.php') ?>" class="btn btn-primary">
        <i class="fa-solid fa-cart-shopping"></i> View Shopping Cart
      </a>
    </div>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
