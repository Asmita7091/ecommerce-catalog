<?php
/**
 * CSRF Protection Utilities
 * E-Commerce Product Catalog System
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate or retrieve the existing CSRF token
 *
 * @return string
 */
function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Convenient alias for generate_csrf_token
 * 
 * @return string
 */
function csrf_token(): string
{
    return generate_csrf_token();
}

/**
 * Render a hidden CSRF token input field for HTML forms
 *
 * @return string HTML input element
 */
function csrf_field(): string
{
    $token = htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validate a submitted CSRF token
 *
 * @param string|null $token
 * @return bool
 */
function validate_csrf_token(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verify CSRF token on POST requests; aborts request with HTTP 403 on failure
 *
 * @return void
 */
function verify_csrf_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!validate_csrf_token($token)) {
            http_response_code(403);
            die(
                '<div style="font-family: sans-serif; max-width: 500px; margin: 60px auto; padding: 25px; border: 1px solid #fca5a5; background: #fff1f2; border-radius: 8px;">' .
                '<h2 style="color: #991b1b; margin-top: 0;">403 Forbidden - Security Token Invalid</h2>' .
                '<p style="color: #374151;">Your session has expired or the request security token is invalid. Please go back, refresh the page, and try again.</p>' .
                '<p><a href="javascript:history.back()" style="color: #2563eb; text-decoration: underline;">&larr; Return to previous page</a></p>' .
                '</div>'
            );
        }
    }
}
