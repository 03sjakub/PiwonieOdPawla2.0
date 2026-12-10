<?php

namespace Tests\Unit;

use App\Helpers\RateLimiter;
use App\Managers\ClientManager;
use App\Managers\MailManager;
use App\Middleware\UserContextMiddleware;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use PHPUnit\Framework\TestCase;

class SessionLifecycleTest extends TestCase
{
    private function manager(): ClientManager
    {
        $clients = new class extends ClientRepository {
            public function __construct()
            {
            }
        };

        $sessions = new class extends LoggedClientsRepository {
            public function __construct()
            {
            }

            public function deleteBySessionId(string $sessionId): bool { return true; }
        };

        $mail = new class extends MailManager {
            public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void
            {
            }
        };

        return new ClientManager($clients, $sessions, $mail, new RateLimiter(sys_get_temp_dir() . '/piwpaw-session-test'));
    }

    public function testLogoutRemovesCartDeliveryDataAndGoogleLeftovers(): void
    {
        $_SESSION = [
            'user' => ['userId' => 7, 'userStatus' => 1, 'zalogowany' => true, 'isGoogle' => true, 'lang' => 'en', 'currency' => 'EUR'],
            'app' => [
                'koszyk' => ['items' => [['peonyId' => 1, 'quantity' => 2]]],
                'dostawa' => ['name' => 'Anna', 'email' => 'anna@example.test', 'phoneNumber' => '500600700'],
                'deliveryMethod' => 'dpd',
                'paymentMethod' => 'bank_transfer',
            ],
            'googleRegister' => ['googleId' => 'g-1', 'email' => 'anna@example.test'],
            'after_google_login' => 'DoP',
        ];

        $this->manager()->logout();

        $this->assertSame(['user' => ['lang' => 'en', 'currency' => 'EUR']], $_SESSION);
    }

    public function testDeliveryDataOfAnotherAccountIsDropped(): void
    {
        $_SESSION = ['app' => [
            'dostawa' => ['name' => 'Anna'],
            'dostawaOwner' => 7,
            'deliveryMethod' => 'dpd',
            'paymentMethod' => 'bank_transfer',
            'koszyk' => ['items' => []],
        ]];

        UserContextMiddleware::dropForeignDeliveryData(0);

        $this->assertArrayNotHasKey('dostawa', $_SESSION['app']);
        $this->assertArrayNotHasKey('paymentMethod', $_SESSION['app']);
        $this->assertArrayHasKey('koszyk', $_SESSION['app']);
    }

    public function testDeliveryDataStaysForItsOwnerAndForGuestWhoLogsIn(): void
    {
        $_SESSION = ['app' => ['dostawa' => ['name' => 'Anna'], 'dostawaOwner' => 7]];
        UserContextMiddleware::dropForeignDeliveryData(7);
        $this->assertArrayHasKey('dostawa', $_SESSION['app']);

        $_SESSION = ['app' => ['dostawa' => ['name' => 'Gość'], 'dostawaOwner' => 0]];
        UserContextMiddleware::dropForeignDeliveryData(12);
        $this->assertArrayHasKey('dostawa', $_SESSION['app']);

        $_SESSION = [];
    }
}