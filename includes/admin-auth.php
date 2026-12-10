<?php
/**
 * Administrator Authorization Guards
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Require active administrator privileges
 * Redirects unauthenticated users to login, and customers to home with 403 Forbidden
 *
 * @return void
 */
function require_admin(): void
{
    if (!is_logged_in()) {
        $target = $_SERVER['REQUEST_URI'] ?? '';
        $query = $target ? '?redirect=' . urlencode($target) : '';
        redirect('admin/login.php' . $query, 'Administrator login required to access this portal.', 'warning');
    }

    if (!is_admin()) {
        http_response_code(403);
        redirect('admin/login.php', 'Access denied. Administrator privileges required.', 'error');
    }
}
