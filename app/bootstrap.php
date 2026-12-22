<?php
declare(strict_types=1);

/**
 * Application bootstrap: constants, autoloader, config, error handling,
 * baseline security headers and session start. Required by public/index.php,
 * CLI scripts and the installer.
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

spl_autoload_register(function (string $class): void {
    $short = (string) substr((string) strrchr($class, '\\'), 1);
    if (strncmp($class, 'App\\Core\\', 9) === 0) {
        if ($short === 'Request' || $short === 'Response') {
            require_once APP_ROOT . '/app/Core/Http.php';
            return;
        }
        if (str_ends_with($short, 'Exception')) {
            require_once APP_ROOT . '/app/Core/Exceptions.php';
            return;
        }
    }
    $map = [
        'App\\Core\\'        => APP_ROOT . '/app/Core/',
        'App\\Models\\'      => APP_ROOT . '/app/Models/',
        'App\\Services\\'    => APP_ROOT . '/app/Services/',
        'App\\Controllers\\' => APP_ROOT . '/app/Controllers/',
        'App\\Middleware\\'  => APP_ROOT . '/app/Middleware/',
        'App\\Validation\\'  => APP_ROOT . '/app/Validation/',
    ];
    foreach ($map as $ns => $dir) {
        if (strncmp($class, $ns, strlen($ns)) === 0) {
            $rel = substr($class, strlen($ns));
            $file = $dir . str_replace('\\', '/', $rel) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require APP_ROOT . '/app/Core/functions.php';

$configFile = APP_ROOT . '/config/config.php';
$config = ['installed' => false, 'env' => 'local', 'debug' => true];
if (is_file($configFile)) {
    $loaded = require $configFile;
    if (is_array($loaded)) {
        $config = array_replace_recursive($config, $loaded);
        $config['installed'] = true;
    }
}
$GLOBALS['app_config'] = $config;

date_default_timezone_set($config['app']['timezone'] ?? 'UTC');
mb_internal_encoding('UTF-8');

$debug = !empty($config['debug']);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

set_exception_handler([App\Core\ErrorHandler::class, 'handle']);
set_error_handler([App\Core\ErrorHandler::class, 'handleError']);

App\Core\Security::sendBaselineHeaders();
App\Core\Session::start();
