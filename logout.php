<?php
/**
 * User Logout & Session Invalidation
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Unset session variables
$_SESSION = [];

// Destroy session cookie in client browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session on server
session_destroy();

// Start a fresh, clean session to store the flash message
session_start();
session_regenerate_id(true);

redirect('login.php', 'You have been signed out successfully.', 'info');
