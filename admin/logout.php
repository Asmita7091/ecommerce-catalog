<?php
/**
 * Administrator Sign Out Handler
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/functions.php';

// Unset admin session
unset($_SESSION['user']);
session_destroy();

// Start clean session for flash notification
session_start();
session_regenerate_id(true);

redirect('admin/login.php', 'You have been securely logged out of the administrator portal.', 'success');
