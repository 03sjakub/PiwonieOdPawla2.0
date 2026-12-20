<?php

use App\Core\Container;
use App\Managers\ClientManager;
use App\Repositories\ClientRepository;
use Config\Database;

require_once __DIR__ . '/vendor/autoload.php';
require_once 'configure.php';

$container = new Container();

$container->bind(\App\Core\Container::class, function () use ($container) {
    return $container;
});

$container->bind(\Config\Database::class, function () {
    return new \Config\Database(
        env('DB_HOST', 'localhost'),
        env('DB_USER', ''),
        env('DB_PASS', ''),
        env('DB_NAME', ''),
        (int) env('DB_PORT', 3306)
    );
});

$container->bind(\App\Shipping\ShipmentGateway::class, function () {
    return new \App\Shipping\FurgonetkaGateway();
});

$page = $container->get(\App\Core\Page::class);
$kernel = $container->get(\App\Core\Kernel::class);

$kernel->addMiddleware($container->get(\App\Middleware\RequestMiddleware::class));
$kernel->addMiddleware($container->get(\App\Middleware\LanguageMiddleware::class));
$kernel->addMiddleware($container->get(\App\Middleware\CurrencyMiddleware::class));
$kernel->addMiddleware($container->get(\App\Middleware\UserContextMiddleware::class));

$router = $container->get(\App\Router\Router::class);

$route = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

$route = rtrim($route, '/');

if ($route === '') {
    $route = 'glowna';
}

$kernel->handle(function () use ($router, $route) {
    $router->dispatch($route);
});