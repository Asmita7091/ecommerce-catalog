<?php
/**
 * Admin Root Gateway
 * Redirects to the executive dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
redirect('admin/dashboard.php');
