<?php

namespace Tests\Unit;

use App\Entities\Client;
use App\Helpers\RateLimiter;
use App\Managers\ClientManager;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use PHPUnit\Framework\TestCase;

class LoginLimitTest extends TestCase
{
    private string $dir;

    private function manager(): ClientManager
    {
        $clients = new class extends ClientRepository {
            public function __construct()
            {
            }

            public function findByLogin(string $login): ?Client
            {
                return in_array($login, ['jan', 'ján', 'JÄN', 'jàn'], true)
                    ? new Client(['id' => 7, 'login' => 'jan', 'password' => password_hash('Secretpass1', PASSWORD_DEFAULT), 'status' => 1])
                    : null;
            }
        };

        $sessions = new class extends LoggedClientsRepository {
            public function __construct()
            {
            }

            public function deleteBySessionId(string $sessionId): bool { return true; }
            public function insertSession($client): bool { return true; }
            public function deleteOlderThan(\DateTime $date): bool { return true; }
        };

        $mail = new class extends MailManager {
            public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void
            {
            }
        };

        return new ClientManager($clients, $sessions, $mail, new RateLimiter($this->dir));
    }

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->dir = sys_get_temp_dir() . '/piwpaw-login-test-' . bin2hex(random_bytes(4));
    }

    public function testFiveWrongPasswordsBlockEvenTheCorrectOne(): void
    {
        $manager = $this->manager();

        for ($i = 0; $i < ClientManager::LOGIN_MAX_ATTEMPTS; $i++) {
            $this->assertSame(null, $manager->login('jan', 'wrong'));
        }

        $this->assertSame(null, $manager->login('jan', 'Secretpass1'));
        $this->assertSame('blocked', $_SESSION['app']['loginError']);
    }

    public function testSuccessfulLoginsDoNotUseUpTheLimits(): void
    {
        $manager = $this->manager();

        for ($i = 0; $i < ClientManager::LOGIN_IP_MAX_ATTEMPTS + 2; $i++) {
            $_SESSION = [];
            $this->assertTrue($manager->login('jan', 'Secretpass1') instanceof Client);
        }

        $_SESSION = [];
    }

    public function testAccentedSpellingsShareTheAccountLimit(): void
    {
        $manager = $this->manager();
        $spellings = ['jan', 'ján', 'JÄN', 'jàn'];

        for ($i = 0; $i < ClientManager::LOGIN_MAX_ATTEMPTS; $i++) {
            $manager->login($spellings[$i % count($spellings)], 'wrong');
            $this->assertSame('invalid', $_SESSION['app']['loginError']);
        }

        foreach ($spellings as $spelling) {
            $this->assertSame(null, $manager->login($spelling, 'wrong'));
            $this->assertSame('blocked', $_SESSION['app']['loginError']);
        }
    }

    public function testUnknownLoginsDoNotCreateFilesPerLogin(): void
    {
        $manager = $this->manager();

        for ($i = 0; $i < 15; $i++) {
            $manager->login('nobody' . $i, 'wrong');
        }

        $this->assertSame(1, count(glob($this->dir . '/*.json') ?: []));
    }

    public function testUnknownLoginsCountAgainstTheIpLimit(): void
    {
        $manager = $this->manager();

        for ($i = 0; $i < ClientManager::LOGIN_IP_MAX_ATTEMPTS; $i++) {
            $manager->login('nobody' . $i, 'wrong');
        }

        $this->assertSame(null, $manager->login('jan', 'Secretpass1'));
        $this->assertSame('blocked', $_SESSION['app']['loginError']);
    }
}