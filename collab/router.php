<?php
/**
 * Router for PHP's built-in development server:
 *   php -S localhost:8080 router.php
 * Serves real files directly and sends everything else to index.php.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . str_ireplace('%20', ' ', $path);

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
