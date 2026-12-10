<?php
/**
 * Backward compatibility redirect: users.php -> customers.php
 */
declare(strict_types=1);

$query = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
header('Location: customers.php' . $query, true, 301);
exit;
