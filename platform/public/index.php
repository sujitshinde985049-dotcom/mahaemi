<?php
/**
 * MAHACRED — Front Controller
 * All requests route through this file via .htaccess rewrite.
 */

// Strict error reporting in dev
error_reporting(E_ALL);

// Define base paths
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', __DIR__);

// Autoload
require_once APP_PATH . '/Core/App.php';

// Boot application
$app = new \App\Core\App();
$app->boot();

// Route the request
$router = $app->getRouter();
$router->dispatch();
