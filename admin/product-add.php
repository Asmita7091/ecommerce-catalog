<?php
/**
 * Backward compatibility redirect: product-add.php -> add-product.php
 */
declare(strict_types=1);

header('Location: add-product.php', true, 301);
exit;
