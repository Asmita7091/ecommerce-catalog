<?php
/**
 * Admin Authentication & Security Guard
 * Private Administrator Portal
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';

/**
 * Enforce that the user is logged in as an administrator
 * Redirects to /admin/login.php if unauthenticated or not an admin
 */
function verify_admin_session(): void
{
    if (!isset($_SESSION['user']) || empty($_SESSION['user']['user_id'])) {
        $target = $_SERVER['REQUEST_URI'] ?? '';
        $query = $target ? '?redirect=' . urlencode($target) : '';
        redirect('admin/login.php' . $query, 'Please sign in to access the Admin Panel.', 'warning');
    }

    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        redirect('admin/login.php', 'Access denied. You do not have administrator permissions.', 'error');
    }
}

/**
 * Get currently authenticated admin details
 */
function get_current_admin(): array
{
    return $_SESSION['user'] ?? [];
}
