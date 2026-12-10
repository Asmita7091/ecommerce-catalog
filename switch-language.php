<?php
/**
 * Language Switcher Endpoint
 * Wishlist Store
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$lang = $_GET['code'] ?? $_POST['lang'] ?? 'en';
set_current_language($lang);

$referrer = $_SERVER['HTTP_REFERER'] ?? url('index.php');
header('Location: ' . $referrer);
exit;
