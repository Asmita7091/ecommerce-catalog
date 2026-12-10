<?php
/**
 * XAMPP Database Connection & Live Storage Status Dashboard
 * Access via browser: http://localhost/ecommerce-catalog/db-status.php
 */
declare(strict_types=1);

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'ecommerce_catalog';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$isConnected = false;
$errorMessage = null;
$tablesInfo = [];
$totalRows = 0;
$mysqlVersion = '';

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $mysqlVersion = $pdo->query("SELECT VERSION()")->fetchColumn() ?: 'MySQL Server';

    // Check if database exists
    $dbs = $pdo->query("SHOW DATABASES LIKE '{$dbName}'")->fetchAll();
    if (empty($dbs)) {
        throw new Exception("Database '{$dbName}' abhi tak MySQL me create nahi hui hai. Kripya niche 'Setup Database' button par click karein.");
    }

    $pdo->exec("USE `{$dbName}`");
    $isConnected = true;

    // Fetch all tables and counts
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        $tablesInfo[] = [
            'name' => $t,
            'count' => $count,
        ];
        $totalRows += $count;
    }

} catch (Throwable $e) {
    $isConnected = false;
    $errorMessage = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="hi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>XAMPP Database Status — Wishlist Store</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background: #0f172a;
      color: #f8fafc;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 40px 20px;
    }
    .status-card {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 16px;
      max-width: 820px;
      width: 100%;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
      overflow: hidden;
    }
    .card-header {
      padding: 24px 30px;
      background: #0f172a;
      border-bottom: 1px solid #334155;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }
    .brand-title {
      font-size: 20px;
      font-weight: 800;
      display: flex;
      align-items: center;
      gap: 10px;
      color: #fff;
    }
    .brand-title i { color: #f43f5e; font-size: 22px; }
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      border-radius: 9999px;
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.3px;
    }
    .badge-success {
      background: rgba(16, 185, 129, 0.18);
      color: #34d399;
      border: 1px solid rgba(16, 185, 129, 0.4);
    }
    .badge-error {
      background: rgba(239, 68, 68, 0.18);
      color: #f87171;
      border: 1px solid rgba(239, 68, 68, 0.4);
    }
    .card-body { padding: 30px; }
    
    .hero-banner {
      padding: 18px 20px;
      border-radius: 12px;
      margin-bottom: 24px;
      display: flex;
      align-items: flex-start;
      gap: 14px;
      font-size: 14px;
      line-height: 1.6;
    }
    .hero-banner.success {
      background: rgba(16, 185, 129, 0.1);
      border: 1px solid rgba(16, 185, 129, 0.3);
      color: #a7f3d0;
    }
    .hero-banner.error {
      background: rgba(239, 68, 68, 0.1);
      border: 1px solid rgba(239, 68, 68, 0.3);
      color: #fecaca;
    }
    .hero-banner i { font-size: 20px; margin-top: 2px; }

    .grid-info {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 26px;
    }
    .info-box {
      background: #0f172a;
      border: 1px solid #334155;
      padding: 16px;
      border-radius: 10px;
    }
    .info-label {
      font-size: 12px;
      text-transform: uppercase;
      font-weight: 700;
      color: #94a3b8;
      margin-bottom: 6px;
      letter-spacing: 0.5px;
    }
    .info-val {
      font-size: 15px;
      font-weight: 700;
      color: #f1f5f9;
      word-break: break-all;
    }
    .info-val code {
      color: #38bdf8;
      background: rgba(56, 189, 248, 0.1);
      padding: 2px 6px;
      border-radius: 4px;
      font-size: 14px;
    }

    .table-section-title {
      font-size: 15px;
      font-weight: 700;
      color: #e2e8f0;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .table-section-title i { color: #38bdf8; }

    .data-table {
      width: 100%;
      border-collapse: collapse;
      border-radius: 10px;
      overflow: hidden;
      margin-bottom: 26px;
      border: 1px solid #334155;
      font-size: 14px;
    }
    .data-table th, .data-table td {
      padding: 12px 16px;
      text-align: left;
    }
    .data-table th {
      background: #0f172a;
      color: #94a3b8;
      font-size: 12px;
      text-transform: uppercase;
      font-weight: 700;
      border-bottom: 1px solid #334155;
    }
    .data-table tr {
      background: #1e293b;
      border-bottom: 1px solid #334155;
    }
    .data-table tr:last-child { border-bottom: none; }
    .data-table tr:hover { background: #273549; }
    .row-pill {
      background: rgba(56, 189, 248, 0.15);
      color: #38bdf8;
      padding: 2px 8px;
      border-radius: 6px;
      font-weight: 700;
      font-size: 12px;
    }

    .btn-group {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-top: 10px;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
      transition: all 0.2s;
      border: none;
    }
    .btn-primary { background: #f43f5e; color: #fff; }
    .btn-primary:hover { background: #e11d48; }
    .btn-secondary { background: #334155; color: #f8fafc; }
    .btn-secondary:hover { background: #475569; }
    .btn-success { background: #059669; color: #fff; }
    .btn-success:hover { background: #047857; }

    .help-steps {
      background: #0f172a;
      border: 1px solid #334155;
      padding: 20px;
      border-radius: 12px;
      margin-top: 20px;
    }
    .help-steps h4 {
      font-size: 14px;
      color: #38bdf8;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .help-steps ol {
      padding-left: 20px;
      font-size: 13.5px;
      color: #cbd5e1;
      line-height: 1.8;
    }
    .help-steps code {
      background: #1e293b;
      color: #f43f5e;
      padding: 2px 6px;
      border-radius: 4px;
    }
  </style>
</head>
<body>

  <div class="status-card">
    <div class="card-header">
      <div class="brand-title">
        <i class="fa-solid fa-database"></i> XAMPP MySQL Database Status
      </div>
      <div>
        <?php if ($isConnected): ?>
          <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> CONNECTED &amp; ACTIVE</span>
        <?php else: ?>
          <span class="badge badge-error"><i class="fa-solid fa-circle-xmark"></i> DISCONNECTED (MySQL Stopped)</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="card-body">
      <?php if ($isConnected): ?>
        <div class="hero-banner success">
          <i class="fa-solid fa-circle-check"></i>
          <div>
            <strong>Aapka E-commerce Store XAMPP MySQL se successfully CONNECTED hai!</strong><br>
            Aap jo bhi naya account banayenge, cart me item add karenge, order place karenge, ya review likhenge, woh sabhi data neeche diye gaye XAMPP Database me turant store hota hai.
          </div>
        </div>

        <div class="grid-info">
          <div class="info-box">
            <div class="info-label">MySQL Server Host &amp; Port</div>
            <div class="info-val"><code><?= htmlspecialchars($dbHost) ?>:<?= htmlspecialchars($dbPort) ?></code></div>
          </div>
          <div class="info-box">
            <div class="info-label">Database Name</div>
            <div class="info-val"><code><?= htmlspecialchars($dbName) ?></code></div>
          </div>
          <div class="info-box">
            <div class="info-label">MySQL User</div>
            <div class="info-val"><code><?= htmlspecialchars($dbUser) ?></code> (Default XAMPP)</div>
          </div>
          <div class="info-box">
            <div class="info-label">XAMPP Storage Path</div>
            <div class="info-val"><code style="font-size:12px;">C:\xampp\mysql\data\<?= htmlspecialchars($dbName) ?>\</code></div>
          </div>
        </div>

        <div class="table-section-title">
          <i class="fa-solid fa-table-cells"></i> Database Tables &amp; Stored Records (Total Records: <?= $totalRows ?>)
        </div>

        <table class="data-table">
          <thead>
            <tr>
              <th>Table Name</th>
              <th>Kis Data Ke Liye Hai</th>
              <th style="text-align: right;">Total Records</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tablesInfo as $t): ?>
              <tr>
                <td><strong><code><?= htmlspecialchars($t['name']) ?></code></strong></td>
                <td style="color: #94a3b8; font-size: 13px;">
                  <?php
                    echo match($t['name']) {
                      'users' => 'Customer &amp; Admin login accounts, profile information',
                      'products' => 'Branded clothing, footwear &amp; accessories catalog',
                      'categories' => 'Men, Women, Unisex, Footwear, Fashion Accessories',
                      'orders' => 'Completed checkout customer orders &amp; addresses',
                      'order_items' => 'Purchased products with size, color &amp; price per order',
                      'cart_items' => 'Items added to shopping cart with selected variants',
                      'reviews' => 'Customer ratings, product reviews &amp; comments',
                      'wishlist_items' => 'Products saved to customer wishlists',
                      default => 'Database storage table'
                    };
                  ?>
                </td>
                <td style="text-align: right;">
                  <span class="row-pill"><?= $t['count'] ?> rows</span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div class="btn-group">
          <a href="index.php" class="btn btn-primary"><i class="fa-solid fa-store"></i> Open Website Home</a>
          <a href="http://localhost/phpmyadmin/index.php?route=/database/structure&db=ecommerce_catalog" target="_blank" class="btn btn-secondary">
            <i class="fa-solid fa-server"></i> Open in phpMyAdmin
          </a>
          <a href="setup-fashion.php" class="btn btn-success"><i class="fa-solid fa-arrows-rotate"></i> Re-sync Database Seed</a>
        </div>

      <?php else: ?>
        <div class="hero-banner error">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <div>
            <strong>MySQL Server se connect nahi ho paya!</strong><br>
            <?= htmlspecialchars($errorMessage ?? 'XAMPP me MySQL server start nahi hai.') ?>
          </div>
        </div>

        <div class="help-steps">
          <h4><i class="fa-solid fa-wrench"></i> XAMPP me MySQL Connect Karne Ke Simple Steps:</h4>
          <ol>
            <li>Apne computer me <strong>XAMPP Control Panel</strong> open karein.</li>
            <li><strong>Apache</strong> ke aage <span style="color:#34d399;font-weight:700;">Start</span> button par click karein.</li>
            <li><strong>MySQL</strong> ke aage <span style="color:#34d399;font-weight:700;">Start</span> button par click karein (Port <code>3306</code> green ho jayega).</li>
            <li>Is page ko browser me refresh karein: <code>http://localhost/ecommerce-catalog/db-status.php</code></li>
            <li>Agar database empty ho, toh <code>setup-fashion.php</code> run karke tables load kar lein.</li>
          </ol>
        </div>

        <div class="btn-group" style="margin-top:20px;">
          <a href="db-status.php" class="btn btn-primary"><i class="fa-solid fa-arrows-rotate"></i> Refresh Page (Retry Connection)</a>
          <a href="setup-fashion.php" class="btn btn-secondary"><i class="fa-solid fa-gear"></i> Run Setup Script</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

</body>
</html>
