<?php

namespace Tests\Unit;

use App\Entities\Client;
use App\Helpers\RateLimiter;
use App\Helpers\TrustedDevice;
use App\Managers\ClientManager;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use PHPUnit\Framework\TestCase;

class LoginLimitTest extends TestCase
{
    private string $dir;
    private static ?string $hash = null;

    private static function client(): Client
    {
        self::$hash ??= password_hash('Secretpass1', PASSWORD_BCRYPT, ['cost' => 4]);

        return new Client(['id' => 7, 'login' => 'jan', 'password' => self::$hash, 'status' => 1]);
    }

    private function device(): TrustedDevice
    {
        return new TrustedDevice($this->dir . '/keys/device.key');
    }

    private function manager(): ClientManager
    {
        $clients = new class extends ClientRepository {
            public function __construct()
            {
            }

            public function findByLogin(string $login): ?Client
            {
                return in_array($login, ['jan', 'ján', 'JÄN', 'jàn'], true) ? LoginLimitTest::sharedClient() : null;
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

        return new ClientManager($clients, $sessions, $mail, new RateLimiter($this->dir), $this->device());
    }

    public static function sharedClient(): Client
    {
        return self::client();
    }

    protected function setUp(): void
    {
        $_SESSION = [];
        unset($_COOKIE[TrustedDevice::COOKIE]);
        unset($_SERVER['REMOTE_ADDR']);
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

    public function testWrongPasswordsFromOneAddressDoNotBlockTheOwnerElsewhere(): void
    {
        $manager = $this->manager();
        $_SERVER['REMOTE_ADDR'] = '203.0.113.10';

        for ($i = 0; $i < ClientManager::LOGIN_MAX_ATTEMPTS + 3; $i++) {
            $manager->login('jan', 'wrong');
        }

        $this->assertSame('blocked', $_SESSION['app']['loginError']);

        $_SERVER['REMOTE_ADDR'] = '198.51.100.20';
        $this->assertTrue($manager->login('jan', 'Secretpass1') instanceof Client);
    }

    public function testRefusedAccountAttemptsStillCountAgainstTheIpLimit(): void
    {
        $manager = $this->manager();
        $_SERVER['REMOTE_ADDR'] = '203.0.113.11';

        for ($i = 0; $i < ClientManager::LOGIN_IP_MAX_ATTEMPTS; $i++) {
            $manager->login('jan', 'wrong');
        }

        $this->assertSame(null, $manager->login('nobody', 'wrong'));
        $this->assertSame('blocked', $_SESSION['app']['loginError']);
    }

    public function testManyAddressesHitTheAccountWideLimit(): void
    {
        $manager = $this->manager();

        for ($i = 0; $i < ClientManager::LOGIN_ACCOUNT_MAX_ATTEMPTS; $i++) {
            $_SERVER['REMOTE_ADDR'] = '10.0.' . intdiv($i, 4) . '.' . ($i % 4 + 1);
            $manager->login('jan', 'wrong');
        }

        $_SERVER['REMOTE_ADDR'] = '198.51.100.99';
        $this->assertSame(null, $manager->login('jan', 'Secretpass1'));
        $this->assertSame('blocked', $_SESSION['app']['loginError']);
    }

    private function exhaustAccountWideLimit(ClientManager $manager): void
    {
        for ($i = 0; $i < ClientManager::LOGIN_ACCOUNT_MAX_ATTEMPTS; $i++) {
            $_SERVER['REMOTE_ADDR'] = '2001:db8:' . intdiv($i, ClientManager::LOGIN_MAX_ATTEMPTS) . '::1';
            $manager->login('jan', 'wrong');
        }

        $_SERVER['REMOTE_ADDR'] = '198.51.100.99';
    }

    public function testTrustedDeviceStillLogsInWhenTheAccountWideLimitIsFull(): void
    {
        $manager = $this->manager();
        $_COOKIE[TrustedDevice::COOKIE] = $this->device()->issue(self::client());
        $this->exhaustAccountWideLimit($manager);

        $this->assertTrue($manager->login('jan', 'Secretpass1') instanceof Client);
    }

    public function testTrustedDeviceDoesNotBypassAWrongPassword(): void
    {
        $manager = $this->manager();
        $_COOKIE[TrustedDevice::COOKIE] = $this->device()->issue(self::client());
        $this->exhaustAccountWideLimit($manager);

        $this->assertSame(null, $manager->login('jan', 'wrong'));
        $this->assertSame('invalid', $_SESSION['app']['loginError']);
    }

    public function testForgedOrForeignDeviceTokensAreRejected(): void
    {
        $manager = $this->manager();
        $this->exhaustAccountWideLimit($manager);
        $valid = $this->device()->issue(self::client());
        [$id, $expires, $nonce] = explode('.', $valid);

        $other = new Client(['id' => 8, 'login' => 'ola', 'password' => self::client()->getPassword(), 'status' => 1]);
        $changed = new Client(['id' => 7, 'login' => 'jan', 'password' => password_hash('Newpass123', PASSWORD_BCRYPT, ['cost' => 4]), 'status' => 1]);

        $tokens = [
            $id . '.' . $expires . '.' . $nonce . '.' . str_repeat('0', 64),
            $id . '.' . ($expires + 1) . '.' . $nonce . '.' . explode('.', $valid)[3],
            $this->device()->issue($other),
            $this->device()->issue($changed),
            (new TrustedDevice($this->dir . '/other-keys/device.key'))->issue(self::client()),
            'garbage',
        ];

        foreach ($tokens as $token) {
            $_COOKIE[TrustedDevice::COOKIE] = $token;
            $_SESSION = [];
            $this->assertSame(null, $manager->login('jan', 'Secretpass1'));
            $this->assertSame('blocked', $_SESSION['app']['loginError']);
        }
    }

    public function testExpiredDeviceTokenIsRejected(): void
    {
        $device = $this->device();
        $valid = $device->issue(self::client());
        [$id, , $nonce] = explode('.', $valid);
        $_COOKIE[TrustedDevice::COOKIE] = $id . '.' . (time() - 1) . '.' . $nonce . '.' . explode('.', $valid)[3];

        $this->assertFalse($device->isTrusted(self::client()));
    }
}