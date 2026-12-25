<?php

namespace Tests\Unit;

use App\Controllers\AdminController;
use App\Controllers\AdminPanelController;
use App\Controllers\AuthController;
use App\Controllers\MainController;
use App\Controllers\OrderController;
use App\Controllers\UserController;
use App\Core\Container;
use App\Router\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase
{
    private \ArrayObject $calls;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->calls = new \ArrayObject();
        putenv('MAINTENANCE_MODE');
        putenv('MAINTENANCE_UNTIL');
        unset($_ENV['MAINTENANCE_MODE'], $_ENV['MAINTENANCE_UNTIL']);
        putenv('MAINTENANCE_BYPASS_TOKEN');
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_SERVER['REQUEST_URI'] = '/';
        putenv('MAINTENANCE_MODE');
        putenv('MAINTENANCE_UNTIL');
        unset($_ENV['MAINTENANCE_MODE'], $_ENV['MAINTENANCE_UNTIL']);
        putenv('MAINTENANCE_BYPASS_TOKEN');
    }

    private function dispatch(string $uri): void
    {
        $container = new Container();

        $controllers = [
            MainController::class,
            AuthController::class,
            UserController::class,
            OrderController::class,
            AdminController::class,
            AdminPanelController::class,
        ];

        foreach ($controllers as $class) {
            $calls = $this->calls;

            $container->bind($class, function () use ($class, $calls) {
                return new class($class, $calls) {
                    public function __construct(private string $class, private \ArrayObject $calls)
                    {
                    }

                    public function handle(string $route, array $params = []): void
                    {
                        $this->calls[] = [$this->class, $route, $params];
                    }
                };
            });
        }

        $_SERVER['REQUEST_URI'] = $uri;

        (new Router($container))->dispatch('');
    }

    public static function routes(): array
    {
        return [
            'home' => ['/', MainController::class, 'glowna'],
            'offer' => ['/zamow', MainController::class, 'zamow'],
            'trailing slash' => ['/kontakt/', MainController::class, 'kontakt'],
            'query string ignored' => ['/zamow?name=bartzella&color=yellow', MainController::class, 'zamow'],
            'login' => ['/logowanie', AuthController::class, 'logowanie'],
            'registration' => ['/rejestracja', AuthController::class, 'rejestracja'],
            'account' => ['/konto', UserController::class, 'konto'],
            'cart' => ['/zamowienie', OrderController::class, 'zamowienie'],
            'login or register' => ['/LoR', OrderController::class, 'LoR'],
            'delivery and payment' => ['/DoP', OrderController::class, 'DoP'],
            'summary' => ['/podsumowanie', OrderController::class, 'podsumowanie'],
            'owner orders' => ['/orders', AdminController::class, 'orders'],
            'admin panel' => ['/panel', AdminPanelController::class, 'panel'],
        ];
    }

    #[DataProvider('routes')]
    public function testRouteIsHandledByController(string $uri, string $controller, string $route): void
    {
        $this->dispatch($uri);

        $this->assertCount(1, $this->calls);
        $this->assertSame($controller, $this->calls[0][0]);
        $this->assertSame($route, $this->calls[0][1]);
    }

    public function testProductSlugIsPassedAsParameter(): void
    {
        $this->dispatch('/produkt/bartzella');

        $this->assertSame(MainController::class, $this->calls[0][0]);
        $this->assertSame('produkt/bartzella', $this->calls[0][1]);
        $this->assertSame(['slug' => 'bartzella'], $this->calls[0][2]);
    }

    public function testUnknownAddressShowsNotFoundPage(): void
    {
        $this->dispatch('/nie-ma-takiej-strony');

        $this->assertSame([MainController::class, 'notFound', []], $this->calls[0]);
    }

    public function testMissingPublicFileDoesNotRenderPage(): void
    {
        $this->dispatch('/Public/img/brak.jpg');

        $this->assertCount(0, $this->calls);
    }

    public function testMaintenanceModeShowsMaintenancePage(): void
    {
        putenv('MAINTENANCE_MODE=true');

        ob_start();
        $this->dispatch('/zamow');
        $output = ob_get_clean();

        $this->assertCount(0, $this->calls);
        $this->assertNotSame('', trim($output));
    }

    public function testMaintenanceModeCanBeBypassed(): void
    {
        putenv('MAINTENANCE_MODE=true');
        $_SESSION['maintenance_bypass'] = true;

        $this->dispatch('/zamow');

        $this->assertCount(1, $this->calls);
        $this->assertSame('zamow', $this->calls[0][1]);
    }

    public function testMaintenanceModeOffDoesNotBlock(): void
    {
        putenv('MAINTENANCE_MODE=false');

        $this->dispatch('/kontakt');

        $this->assertCount(1, $this->calls);
    }
}