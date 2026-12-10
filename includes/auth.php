<?php
/**
 * Customer Authentication Guards & Session Handling
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Require active authenticated user session; redirects to login if unauthenticated
 *
 * @param string|null $returnUrl
 * @return void
 */
function require_login(?string $returnUrl = null): void
{
    if (!is_logged_in()) {
        $target = $returnUrl ?? $_SERVER['REQUEST_URI'] ?? '';
        $query = '';
        if ($target) {
            $query = '?redirect=' . urlencode($target);
        }
        redirect('login.php' . $query, 'Please log in to your account to continue.', 'warning');
    }
}

/**
 * Require guest state; redirects to home if user is already logged in
 *
 * @return void
 */
function require_guest(): void
{
    if (is_logged_in()) {
        if (is_admin()) {
            redirect('admin/index.php');
        } else {
            redirect('index.php');
        }
    }
}
