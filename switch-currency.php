<?php
/**
 * Currency Switcher Endpoint
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$currency = $_GET['code'] ?? $_POST['currency'] ?? 'USD';
set_current_currency($currency);

$referrer = $_SERVER['HTTP_REFERER'] ?? url('index.php');
header('Location: ' . $referrer);
exit;
