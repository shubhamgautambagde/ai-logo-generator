<?php
declare(strict_types=1);

/**
 * Front controller. All non-file requests are routed here (see .htaccess).
 */
require __DIR__ . '/../app/bootstrap.php';

if (!\App\Core\Config::installed() && !file_exists(APP_ROOT . '/install/.locked')) {
    header('Location: /install.php');
    exit;
}

$router = new App\Core\Router();
(require APP_ROOT . '/routes/web.php')($router);
(require APP_ROOT . '/routes/api.php')($router);
$router->dispatch(App\Core\Request::capture());
