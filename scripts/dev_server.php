<?php
declare(strict_types=1);

/**
 * Local development router for PHP's built-in server (not used in production;
 * Apache/Nginx use public/.htaccess / the web server's front controller).
 * Usage: php8.3 -S 127.0.0.1:8099 -t public scripts/dev_server.php
 */
$root = dirname(__DIR__);
$uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = $root . '/public' . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}
require $root . '/public/index.php';
