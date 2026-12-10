<?php
/**
 * Backward compatibility redirect: product-edit.php -> edit-product.php
 */
declare(strict_types=1);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$query = $id > 0 ? ('?id=' . $id) : '';

header('Location: edit-product.php' . $query, true, 301);
exit;
