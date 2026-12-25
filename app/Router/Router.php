<?php

namespace App\Router;

use App\Core\Container;
use App\Managers\TrafficManager;

class Router
{
    private array $routes = [];
    private Container $container;

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        $this->routes = [

            'glowna' => \App\Controllers\MainController::class,
            'regulamin' => \App\Controllers\MainController::class,
            'FaQ' => \App\Controllers\MainController::class,
            'zamow' => \App\Controllers\MainController::class,
            'kontakt' => \App\Controllers\MainController::class,
            'info' => \App\Controllers\MainController::class,
            'produkt/{slug}' => \App\Controllers\MainController::class,
            'sitemap.xml' => \App\Controllers\MainController::class,

            'logowanie' => \App\Controllers\AuthController::class,
            'rejestracja' => \App\Controllers\AuthController::class,
            'resetPassword' => \App\Controllers\AuthController::class,
            'odblokujLogowanie' => \App\Controllers\AuthController::class,
            'wyloguj' => \App\Controllers\AuthController::class,
            'googleAuth' => \App\Controllers\AuthController::class,
            'googleCallback' => \App\Controllers\AuthController::class,

            'konto' => \App\Controllers\UserController::class,
            'historiaZamowien' => \App\Controllers\UserController::class,
            'szczegolyZamowienia' => \App\Controllers\UserController::class,
            'generujPdf' => \App\Controllers\UserController::class,
            'potwierdzEmail' => \App\Controllers\UserController::class,
            'anulujEmail' => \App\Controllers\UserController::class,

            'zamowienie' => \App\Controllers\OrderController::class,
            'LoR' => \App\Controllers\OrderController::class,
            'DoP' => \App\Controllers\OrderController::class,
            'podsumowanie' => \App\Controllers\OrderController::class,
            'ajaxValidateOrder' => \App\Controllers\OrderController::class,
            'ajaxUpdateCart' => \App\Controllers\OrderController::class,
            'ajaxAddToCart' => \App\Controllers\OrderController::class,
            'ajaxClearCart' => \App\Controllers\OrderController::class,

            'uzytkownicy' => \App\Controllers\AdminController::class,
            'orders' => \App\Controllers\AdminController::class,
            'historiaZamowienOwner' => \App\Controllers\AdminController::class,
            'dodajProdukt' => \App\Controllers\AdminController::class,
            'edytujProdukt' => \App\Controllers\AdminController::class,
            'usunProdukt' => \App\Controllers\AdminController::class,
            'edytujZamowienie' => \App\Controllers\AdminController::class,
            'edytujUzytkownika' => \App\Controllers\AdminController::class,
            'szczegolyZamowieniaOwner' => \App\Controllers\AdminController::class,
            'szybkiKoszyk' => \App\Controllers\AdminController::class,
            'updateVisibility' => \App\Controllers\AdminController::class,
            'digging' => \App\Controllers\AdminController::class,
            'diggingPdf' => \App\Controllers\AdminController::class,
            'furgonetka' => \App\Controllers\AdminController::class,
            'furgonetkaCallback' => \App\Controllers\AdminController::class,

            'panel' => \App\Controllers\AdminPanelController::class,
            'filterCash' => \App\Controllers\AdminPanelController::class,
            'podgladMaila' => \App\Controllers\AdminPanelController::class,
            'ruch' => \App\Controllers\AdminPanelController::class,
        ];
    }

    public function dispatch(string $route): void
    {
        $route = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if (BASE_URL !== '' && str_starts_with($route, BASE_URL)) {
            $route = substr($route, strlen(BASE_URL));
        }

        $route = trim($route, '/');

        if (\App\Helpers\Maintenance::isActive()) {
            $bypassToken = env('MAINTENANCE_BYPASS_TOKEN');

            if ($bypassToken && hash_equals((string) $bypassToken, $route)) {
                $_SESSION['maintenance_bypass'] = true;
                redirect('glowna');
            }

            if (empty($_SESSION['maintenance_bypass'])) {
                http_response_code(503);
                require dirname(__DIR__, 2) . '/Public/maintenance.php';
                $this->recordVisit(TrafficManager::COUNTDOWN);
                return;
            }
        }

        if ($route === '') {
            $route = 'glowna';
        }

        foreach ($this->routes as $pattern => $controllerClass) {

            $regex = preg_replace(
                '#\{[a-zA-Z_]+\}#',
                '([^/]+)',
                $pattern
            );

            $regex = "#^" . $regex . "$#";

            if (preg_match($regex, $route, $matches)) {

                array_shift($matches);

                $params = [];

                if (preg_match_all(
                    '#\{([a-zA-Z_]+)\}#',
                    $pattern,
                    $keys
                )) {
                    foreach ($keys[1] as $index => $key) {
                        $params[$key] = $matches[$index] ?? null;
                    }
                }

                $controller = $this->container->get($controllerClass);

                $controller->handle($route, $params);

                if (http_response_code() === 200) {
                    $this->recordVisit($pattern, $params['slug'] ?? null);
                }

                return;
            }
        }

        if (str_starts_with($route, 'Public/')) {
            http_response_code(404);
            return;
        }

        $this->container->get(\App\Controllers\MainController::class)->handle('notFound', []);
    }

    private function recordVisit(string $page, ?string $slug = null): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        try {
            $this->container->get(TrafficManager::class)->record($page, $slug);
        } catch (\Throwable $e) {
            error_log('Traffic: ' . $e->getMessage());
        }
    }
}