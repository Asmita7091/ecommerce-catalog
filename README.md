# Wishlist Store — Premium Multi-Category E-Commerce Platform

A complete, production-ready, visually stunning, fully responsive, and database-driven multi-category e-commerce web application named **Wishlist Store**. Built with **Core PHP 8.2+**, **MySQL (PDO with prepared statements)**, **Vanilla HTML5/CSS3/JavaScript**, and **Font Awesome 6**.

Built to the exact specifications of the reference design system featuring:
- **Brand Identity:** Wishlist Store bold black logo with purple circular accent
- **Primary Accent:** Coral Red (`#FF666A` / `#E55559`)
- **Secondary Accent:** Deep Purple (`#443858`)
- **Highlight Accent:** Soft Lavender Purple (`#BDA4FF`)
- **Text & Backgrounds:** Dark Navy (`#1E1B2E`), Pure White (`#FFFFFF`), Light Gray (`#F8F9FA`)
- **Badges & Ratings:** Warm Gold Stars (`#F59E0B`), Purple Discount Badges (`#6C5CE7`)

---

## 📑 Table of Contents

1. [Key Features Overview](#-key-features-overview)
2. [Technology Stack](#-technology-stack)
3. [Project Directory Architecture](#-project-directory-architecture)
4. [Step-by-Step Installation & Setup (XAMPP)](#-step-by-step-installation--setup-xampp)
5. [Default Test Accounts](#-default-test-accounts)
6. [Database Schema & Architecture](#-database-schema--architecture)
7. [Comprehensive Feature Breakdown](#-comprehensive-feature-breakdown)
   - [Header & Utility Navigation](#1-header--utility-navigation)
   - [Department Category Sidebar & Search](#2-department-category-sidebar--search)
   - [Hero Carousel Slider](#3-hero-carousel-slider)
   - [Brand Strip](#4-brand-strip)
   - [Trending Products & Large Promotional Card](#5-trending-products--large-promotional-card)
   - [Featured Products Grid & Category Showcases](#6-featured-products-grid--category-showcases)
   - [Promotional Sale Banners](#7-promotional-sale-banners)
   - [Interactive Quick-View Modal](#8-interactive-quick-view-modal)
   - [Multi-Currency Switcher](#9-multi-currency-switcher)
   - [Persistent Wishlist System](#10-persistent-wishlist-system)
   - [Shopping Cart & Free Shipping Rules](#11-shopping-cart--free-shipping-rules)
   - [Atomic Checkout & Inventory Locking](#12-atomic-checkout--inventory-locking)
   - [Real-Time Order Tracking with Visual Timeline](#13-real-time-order-tracking-with-visual-timeline)
   - [Product Details & Customer Reviews](#14-product-details--customer-reviews)
   - [Customer Account Portal](#15-customer-account-portal)
   - [Executive Administrator Portal](#16-executive-administrator-portal)
8. [Security & Robustness Implementation](#-security--robustness-implementation)
9. [Troubleshooting & FAQ](#-troubleshooting--faq)

---

## 🚀 Key Features Overview

- **100% Real PHP Backend & MySQL Database:** Every product, category count, star rating, cart item, order, and review is loaded dynamically from MySQL using PDO prepared statements.
- **Two-Row Utility Header:** Top utility bar with Blog, Featured, Wishlist, Order Tracking, Currency selector (USD, EUR, GBP, INR), and Language selector. Main navigation with logo, Category Dropdowns, live Wishlist count badge, and live Cart total & item badge.
- **Department Sidebar with Dynamic Counts:** Real-time MySQL product counts for Beauty, Electronics, Women's Fashion, Men's Fashion, Girls' Fashion, Boys' Fashion, Health & Household, Home & Kitchen, Pet Supplies, Sports, and Best Sellers.
- **Hero Carousel Slider:** Auto-rotating high-definition hero slider featuring 3 slides, pause-on-hover accessibility, dot indicators, and next/prev controls.
- **Trending Products Showcase:** Dedicated trending section with large promotional card showing live sold count and progress bar alongside a 2-column compact product card grid.
- **AJAX Quick-View Modal:** Instant preview modal for any product without leaving the homepage or catalog.
- **Multi-Currency Switcher:** Real-time conversion across USD ($), EUR (€), GBP (£), and INR (₹) preserved across customer sessions.
- **Wishlist & Cart Synchronization:** Seamless guest cart & wishlist functionality that automatically merges into the customer's database account upon login or registration.
- **Atomic Checkout & Inventory Integrity:** Transactional checkout with `SELECT ... FOR UPDATE` row locks, verifying stock availability and decrementing inventory atomically upon purchase.
- **Automatic Restock on Cancellation:** Admin cancellation of any order automatically replenishes inventory to prevent lost stock.
- **Visual Order Tracking:** Public tracking timeline supporting lookup by Order Number (or ID) + customer email/phone, illustrating 4 fulfillment stages (`Order Placed` $\rightarrow$ `Confirmed & Packed` $\rightarrow$ `On the Way` $\rightarrow$ `Delivered`).
- **Comprehensive Admin Suite:** Executive dashboard metrics, product management with secure image upload, category taxonomy management, order status fulfillment, and user role management.

---

## 💻 Technology Stack

| Layer | Technologies Used |
|---|---|
| **Frontend** | HTML5, CSS3 (Modern Custom Properties, Flexbox, Grid), Vanilla JavaScript (ES6+), Font Awesome 6 Icons |
| **Backend** | Core PHP 8.2+ (Strict types, PDO object-oriented database layer, secure session management) |
| **Database** | MySQL 8.0+ / MariaDB 10.4+ (InnoDB engine, utf8mb4 encoding, foreign keys with CASCADE/RESTRICT) |
| **Server** | Apache 2.4+ (XAMPP / WampServer / LAMP) |
| **Architecture** | Model-View-Controller inspired modular structure with centralized helpers and CSRF protection |

---

## 📂 Project Directory Architecture

```
d:/PCA_2/
├── ecommerce-catalog/
│   ├── account/                       # Customer account portal
│   │   ├── order-details.php          # Customer invoice & order view
│   │   ├── orders.php                 # Customer order history table
│   │   └── profile.php                # Personal profile & password settings
│   ├── admin/                         # Administrator management portal
│   │   ├── categories.php             # Category taxonomy CRUD
│   │   ├── index.php                  # Executive dashboard metrics & KPI cards
│   │   ├── order-details.php          # Order fulfillment lifecycle & restock
│   │   ├── orders.php                 # Orders list with status & keyword filters
│   │   ├── product-add.php            # Add new product form with image upload
│   │   ├── product-edit.php           # Edit product metadata, stock & pricing
│   │   ├── products.php               # Products inventory list with actions
│   │   └── users.php                  # User accounts & role promotion/demotion
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css              # Complete design system & responsive rules
│   │   ├── images/
│   │   │   └── placeholder.svg        # Scalable SVG fallback image
│   │   └── js/
│   │       └── script.js              # Carousel, modal, AJAX wishlist & cart
│   ├── config/
│   │   └── database.php               # PDO database connection & error handling
│   ├── database/
│   │   └── database.sql               # Complete MySQL schema & 33 seeded products
│   ├── includes/
│   │   ├── admin-auth.php             # Administrator authentication middleware
│   │   ├── auth.php                   # Customer authentication helper functions
│   │   ├── csrf.php                   # CSRF token generation & validation
│   │   ├── footer.php                 # Multi-column footer & Quick-View modal
│   │   ├── functions.php              # Global helpers (currency, cart, ratings)
│   │   └── header.php                 # Two-row header, navigation & mobile drawer
│   ├── uploads/
│   │   └── products/                  # High-quality SVG product illustrations
│   ├── cart.php                       # Shopping cart view with quantity steppers
│   ├── checkout.php                   # Atomic checkout & order placement
│   ├── contact.php                    # Customer support & inquiry page
│   ├── index.php                      # Dynamic database homepage
│   ├── login.php                      # Customer & admin authentication
│   ├── logout.php                     # Secure session termination
│   ├── order-success.php              # Order confirmation receipt & print
│   ├── order-tracking.php             # Public order tracking & visual progression
│   ├── product-details.php            # Product gallery, reviews & recommendations
│   ├── products.php                   # Filterable catalog with search & sorting
│   ├── quick-view.php                 # AJAX endpoint for instant product preview
│   ├── register.php                   # New customer registration & guest merge
│   ├── switch-currency.php            # Multi-currency switcher endpoint
│   └── wishlist.php                   # Saved items wishlist view & actions
├── index.php                          # Root entry point redirecting to catalog
└── README.md                          # Project documentation & run guide
```

---

## 🛠️ Step-by-Step Installation & Setup (XAMPP)

Follow these simple steps to run Wishlist Store on your local machine using XAMPP:

### Step 1: Start XAMPP Control Panel
1. Open **XAMPP Control Panel**.
2. Click **Start** for **Apache**.
3. Click **Start** for **MySQL**.

### Step 2: Configure Workspace Link (Directory Junction or Copy)
The project is located in `D:\PCA_2\ecommerce-catalog`. To access it via Apache:
- **Option A (Symlink / Junction - Recommended):** Open PowerShell as Administrator and run:
  ```powershell
  cmd /c mklink /J "C:\xampp\htdocs\ecommerce-catalog" "D:\PCA_2\ecommerce-catalog"
  ```
- **Option B (Direct Copy):** Copy the `ecommerce-catalog` directory directly into `C:\xampp\htdocs\`.

### Step 3: Import Database
1. Open your browser and navigate to **phpMyAdmin**: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Click **New** in the left sidebar to create a database.
3. Name the database: `ecommerce_catalog` and select collation `utf8mb4_unicode_ci`. Click **Create**.
4. Select `ecommerce_catalog`, click the **Import** tab at the top.
5. Click **Choose File**, select `database/database.sql` from your project folder, and click **Import** (or **Go**).
6. All 8 tables (`users`, `categories`, `products`, `wishlist_items`, `cart_items`, `orders`, `order_items`, `reviews`) will be created and seeded with 33 products, 11 categories, reviews, and test accounts.

### Step 4: Verify Database Connection Settings
Ensure `config/database.php` matches your local MySQL setup (default XAMPP settings):
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_catalog');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');
```

### Step 5: Launch in Browser
Open your browser and navigate to:
```
http://localhost/ecommerce-catalog/
```
The dynamic Wishlist Store homepage will load immediately!

---

## 👥 Default Test Accounts

| Role | Email Address | Password | Permissions |
|---|---|---|---|
| **Administrator** | `admin@example.com` | `Admin123!` | Full control over dashboard, products, categories, orders, and users |
| **Customer** | `customer@example.com` | `Password123!` | Shopping cart, wishlist, checkout, orders history, review submission |

> *Note: You can also register any number of new customer accounts via the `/register.php` page.*

---

## 🗄️ Database Schema & Architecture

The database utilizes strict referential integrity (`InnoDB`), relational foreign keys, cascade triggers, and performance indexes:

1. **`users`:** Stores customer and administrator profiles, encrypted bcrypt password hashes, contact phones, and roles (`customer` or `admin`).
2. **`categories`:** Organizes merchandise into 11 departments with slug URLs, font icons, and sort orders.
3. **`products`:** Contains product names, categories, descriptions, prices, original strikethrough prices, inventory stock counts, historical sold counts, average ratings, review counts, discount badges, and image paths.
4. **`wishlist_items`:** Links customers to their saved products with unique constraints preventing duplicate saves.
5. **`cart_items`:** Persistent shopping basket entries with user IDs, product IDs, and requested quantities.
6. **`orders`:** Holds master order records with unique tracking numbers (`ORD-YYYYMMDD-XXXXXX`), billing/shipping addresses, phone numbers, payment methods, payment statuses (`unpaid`, `paid`, `refunded`), and fulfillment statuses (`pending`, `confirmed`, `shipped`, `delivered`, `cancelled`).
7. **`order_items`:** Line-item records of purchased products, quantities, and historical unit prices at time of order creation.
8. **`reviews`:** Verified product reviews with 1-5 star ratings, feedback comments, and timestamps with automatic recalculation triggers for product ratings.

---

## 🎯 Comprehensive Feature Breakdown

### 1. Header & Utility Navigation
- **Top Utility Bar:** Contains quick links for *Blog*, *Featured Products*, *Wishlist*, *Sign Up*, *My Account*, *Order Tracking*, and real-time **Currency** & **Language** selectors.
- **Main Navigation Bar:**
  - Bold black **Wishlist Store** brand logo with circular purple accent.
  - Links: *Home*, *Shop*, *Women* (interactive dropdown), *Men*, *Sports*.
  - Live Wishlist heart button with dynamic item badge.
  - Live Shopping Cart button with total amount and item count badge.
  - Hamburger toggle button opening a full slide-in mobile navigation drawer.

### 2. Department Category Sidebar & Search
- Prominent full-width search bar queries product titles, categories, and descriptions in real time.
- Left-side Category Departments sidebar featuring all 11 required categories:
  - *Beauty*, *Electronics*, *Women's Fashion*, *Men's Fashion*, *Girls' Fashion*, *Boys' Fashion*, *Health & Household*, *Home & Kitchen*, *Pet Supplies*, *Sports*, and *Best Sellers*.
- Each department displays an icon and a real-time count badge calculated directly from active MySQL products.

### 3. Hero Carousel Slider
- Modern auto-rotating carousel highlighting 3 lifestyle and fashion banners:
  - Slide 1: *"Discover Your Everyday Style — Autumn & Winter Collection"*
  - Slide 2: *"Next-Gen Electronics & Smart Audio — Premium Gear"*
  - Slide 3: *"Home Comfort & Living Essentials — Artisan Craft"*
- Features: Auto-advances every 5 seconds, pauses on mouse hover, slide indicator dots, and previous/next arrows.

### 4. Brand Strip
- Clean logo ribbon beneath the hero showcasing modern lifestyle brands (*UrbanTrend*, *AuraStyle*, *ZenithGear*, *VoguePulse*, *NovaCraft*, *SolaceLiving*).
- Responsively wraps and scrolls seamlessly on mobile viewports.

### 5. Trending Products & Large Promotional Card
- Section header with a purple circular accent and clean divider.
- **Large Promotional Feature Card (Left):** Highlights a flagship product with image, title, rating, current price, original price, real inventory stock, verified sold count, a visual stock progress bar, and an Add to Cart button.
- **Compact Product Cards Grid (Right):** Multi-column grid of trending merchandise with ratings, stock status, discount badges, wishlist toggle, and quick-view actions.

### 6. Featured Products Grid & Category Showcases
- Responsive grid (4 columns on desktop, 2 on tablet, 1-2 on mobile).
- Products feature high-resolution SVG artwork, price strikethroughs, discount percentages, stock indicators, and quick action icons.
- Dedicated showcase sections for *New Arrivals*, *Best Sellers*, *Women's Fashion*, *Men's Fashion*, *Electronics*, and *Home & Kitchen*.

### 7. Promotional Sale Banners
- **Banner A (Living Room & Home):** Modern furniture showcase with headline, supporting text, and a direct *Shop Now* link.
- **Banner B (Fashion & Lifestyle):** Urban collection spotlight with call-to-action button routing to the apparel catalog.

### 8. Interactive Quick-View Modal
- Clicking the eye icon on any product opens an instant AJAX modal popup.
- Displays the product image, title, price, discount badge, full description, stock status, quantity stepper, and Add to Cart button without leaving the current page.

### 9. Multi-Currency Switcher
- Choose between **USD ($)**, **EUR (€)**, **GBP (£)**, and **INR (₹)** via the header dropdown.
- Converts all displayed prices dynamically across the entire website using standard exchange rates.
- Selection is preserved across browser sessions.

### 10. Persistent Wishlist System
- Click the heart icon on any product card to add or remove it from your wishlist.
- Visual toggle provides immediate feedback and synchronizes the header badge count via AJAX.
- Guest visitors can save items; when they log in or create an account, their guest wishlist is automatically merged into their database profile.
- Dedicated `/wishlist.php` page allows moving items directly to the cart or removing them.

### 11. Shopping Cart & Free Shipping Rules
- Accessible via `/cart.php` with itemized merchandise table.
- Interactive `+` and `-` quantity steppers with live subtotal calculation and inventory limit checks.
- Dynamic free shipping calculation: orders of $100 or more receive free shipping; otherwise, a flat $10 shipping fee applies.

### 12. Atomic Checkout & Inventory Locking
- Complete checkout at `/checkout.php` with recipient name, phone, shipping address, city, state, and zip code.
- Uses database transactions with row-level locks (`SELECT stock FROM products ... FOR UPDATE`) to guarantee that two simultaneous shoppers cannot purchase more items than are physically available in stock.
- Deducts stock immediately upon order placement and generates a unique order reference number.

### 13. Real-Time Order Tracking with Visual Timeline
- Public lookup page at `/order-tracking.php`.
- Enter the Order Number (e.g. `ORD-20261017-698092`) and the email or phone number used during checkout.
- Renders an interactive 4-stage visual fulfillment progress timeline:
  1. **Order Placed** — Order received and logged in the system.
  2. **Confirmed & Packed** — Items verified and packed for dispatch.
  3. **On the Way** — Handed over to carrier with active transit.
  4. **Delivered** — Successfully delivered to destination.
- Clear cancellation alert displays if the order was cancelled, confirming that inventory was restocked.

### 14. Product Details & Customer Reviews
- Dedicated `/product-details.php?id=X` page with breadcrumb navigation.
- Product information, stock badges, quantity adjusters, and customer review list.
- **Write a Review Form:** Allows logged-in customers to select a 1-to-5 star rating and post review feedback. Automatically recalculates the product's average rating in MySQL.
- Related products section suggests other merchandise from the same category.

### 15. Customer Account Portal
- `/account/profile.php`: Edit name, phone number, and change account password.
- `/account/orders.php`: View complete history of placed orders with timestamps, total amounts, and status badges.
- `/account/order-details.php`: Itemized digital receipt with a Print Invoice button. Strict security checks ensure users can only view their own orders.

### 16. Executive Administrator Portal
- **Dashboard (`/admin/index.php`):** Live KPI cards for gross revenue, total orders, active products, categories, and registered users. Visual order breakdown and low-stock alerts ($\le 10$ units).
- **Products Inventory (`/admin/products.php`):** Filter by category or stock level. Add new products with secure file uploads, edit details, or safely delete products.
- **Category Management (`/admin/categories.php`):** Create and edit category taxonomies with custom slug and font-awesome icons. Safeguards prevent deleting categories with active products.
- **Orders Fulfillment (`/admin/orders.php` & `/admin/order-details.php`):** Track all customer orders, filter by status, and update fulfillment stages.
- **Automatic Restock:** Cancelling an order automatically restores product stock in MySQL.
- **User Directory (`/admin/users.php`):** Manage customer and admin roles with protections preventing self-demotion or removal of the last administrator.

---

## 🔒 Security & Robustness Implementation

- **Prepared Statements (PDO):** All database operations use parameter binding to eliminate SQL injection risks. Native prepared statement emulation is configured safely.
- **Cross-Site Request Forgery (CSRF):** All POST forms (cart adjustments, checkout, reviews, admin actions) include and validate cryptographically secure CSRF tokens.
- **XSS Prevention:** Output escaping using `htmlspecialchars()` with `ENT_QUOTES` and `UTF-8` on all user-controlled text.
- **Password Security:** Hashes stored using PHP's industry-standard `password_hash()` with `PASSWORD_DEFAULT` (bcrypt).
- **Secure File Uploads:** Validates MIME types via PHP `finfo`, enforces extension matching, validates file sizes ($\le 4\text{MB}$), and generates randomized filenames (`prod_*.ext`).
- **Authorization & Ownership:** Session-based authentication guards admin routes (`require_admin()`) and customer routes (`require_login()`). Strict ownership checks prevent horizontal privilege escalation.

---

## ❓ Troubleshooting & FAQ

**Q: Database connection fails on startup?**  
A: Ensure MySQL is running in XAMPP on port 3306. Check `config/database.php` to confirm `DB_NAME` is set to `ecommerce_catalog`, `DB_USER` is `root`, and `DB_PASS` is empty (default XAMPP setup).

**Q: Images do not show up?**  
A: All seeded product vector illustrations are located in `uploads/products/`. If any image is missing, the application automatically displays `assets/images/placeholder.svg` as a graceful fallback.

**Q: Can guests checkout without an account?**  
A: Guests can browse the catalog, use the currency switcher, add items to cart, and save products to their wishlist. Proceeding to checkout prompts the customer to log in or create an account, automatically synchronizing their guest cart and wishlist seamlessly into their profile!

---

*Wishlist Store — Developed with Passion, Craftsmanship, and Technical Rigor.*
