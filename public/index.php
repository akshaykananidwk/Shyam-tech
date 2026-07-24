<?php
/**
 * Front controller — every storefront and admin request is routed through here
 * by public/.htaccess. Nothing else in /public is directly executable.
 */

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\App;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/Autoloader.php';

$autoloader = new Autoloader();
$autoloader->addNamespace('App\\Core', BASE_PATH . '/app/Core');
$autoloader->addNamespace('App\\Models', BASE_PATH . '/app/Models');
$autoloader->addNamespace('App\\Controllers', BASE_PATH . '/app/Controllers');
$autoloader->addNamespace('App\\Services', BASE_PATH . '/app/Services');
$autoloader->register();

require BASE_PATH . '/app/Core/helpers.php';

$app = new App(BASE_PATH);
$app->boot();

// Register routes.
$router = $app->router();
require BASE_PATH . '/config/routes.php';

$app->run();
