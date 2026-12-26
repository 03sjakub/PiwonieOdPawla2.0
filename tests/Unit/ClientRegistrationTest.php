<?php

namespace Tests\Unit;

use App\Entities\Client;
use App\Helpers\RateLimiter;
use App\Managers\ClientManager;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use PHPUnit\Framework\TestCase;

class ClientRegistrationTest extends TestCase
{
    private object $clients;
    private string $limiterDir;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->limiterDir = sys_get_temp_dir() . '/piwpaw-register-test-' . bin2hex(random_bytes(4));

        $this->clients = new class extends ClientRepository {
            public bool $passwordChangedMeanwhile = false;

            public function withUnchangedPassword(int $userId, ?string $expectedHash, callable $action): bool
            {
                if ($expectedHash === null || $this->passwordChangedMeanwhile) {
                    return false;
                }

                $action();

                return true;
            }

            public array $rows = [];

            public function __construct()
            {
            }

            public function findByLogin(string $login): ?Client
            {
                foreach ($this->rows as $row) {
                    if ($row->getLogin() === $login) {
                        return $row;
                    }
                }
                return null;
            }

            public function findByEmail(string $email): ?int
            {
                foreach ($this->rows as $row) {
                    if (mb_strtolower($row->getEmail()) === mb_strtolower(trim($email))) {
                        return $row->getId();
                    }
                }
                return null;
            }

            public function findByGoogleId(string $googleId): ?Client
            {
                foreach ($this->rows as $row) {
                    if ($row->getGoogleId() === $googleId) {
                        return $row;
                    }
                }
                return null;
            }

            public function accountDataFindById(int $id): ?Client
            {
                return $this->rows[$id] ?? null;
            }

            public function linkGoogleAccount(int $id, string $googleId): bool
            {
                $this->rows[$id]->setGoogleId($googleId);
                return true;
            }

            public function insert(Client $client): int
            {
                $id = count($this->rows) + 1;
                $client->setId($id);
                $this->rows[$id] = $client;
                return $id;
            }
        };
    }

    private function manager(): ClientManager
    {
        $sessions = new class extends LoggedClientsRepository {
            public function __construct()
            {
            }

            public function insertSession($client): bool { return true; }
            public function deleteBySessionId(string $sessionId): bool { return true; }
            public function deleteOlderThan(\DateTime $date): bool { return true; }
            public function deleteSessionByUserId(int $userId): bool { return true; }
        };

        $mail = new class extends MailManager {
            public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void
            {
            }
        };

        return new ClientManager($this->clients, $sessions, $mail, new RateLimiter($this->limiterDir));
    }

    private function form(array $extra = []): array
    {
        return $extra + [
                'name' => 'Adam',
                'surname' => 'Nowak',
                'login' => 'adamnowak',
                'password' => 'Secretpass1',
                'confirmPassword' => 'Secretpass1',
                'email' => 'adam@example.test',
                'country' => 'POL',
                'city' => 'Warszawa',
                'street' => 'Polna',
                'houseNumber' => '1',
                'apartmentNumber' => '',
                'zipCode' => '00-001',
                'countryCode' => '+48',
                'phoneNumber' => '500600700',
            ];
    }

    private function translations(): array
    {
        return ['accountMail' => ['heading' => 'Konto']];
    }

    public function testPostedGoogleIdIsNotStoredOnNormalRegistration(): void
    {
        $result = $this->manager()->registerClient(
            $this->form(['googleId' => '100000000000000000001', 'status' => 2]),
            $this->translations()
        );

        $this->assertTrue($result['success']);
        $stored = $this->clients->rows[1];
        $this->assertSame(null, $stored->getGoogleId());
        $this->assertSame(1, $stored->getStatus());
    }

    public function testGoogleLoginDoesNotLandInAccountWithPostedGoogleId(): void
    {
        $manager = $this->manager();
        $manager->registerClient($this->form(['googleId' => '100000000000000000001']), $this->translations());

        $result = $manager->loginByGoogle('100000000000000000001', 'victim@example.test');

        $this->assertTrue($result['newUser']);
    }

    public function testGoogleRegistrationTakesGoogleIdAndEmailOnlyFromSession(): void
    {
        $_SESSION['googleRegister'] = ['googleId' => 'google-session-id', 'email' => 'real@example.test', 'createdAt' => time()];

        $form = $this->form([
            'googleId' => 'posted-google-id',
            'email' => 'posted@example.test',
            'password' => 'plain-text',
            'status' => 2,
        ]);
        unset($form['login'], $form['confirmPassword']);

        $result = $this->manager()->registerGoogleClient($form, $this->translations());

        $this->assertTrue($result['success']);
        $stored = $this->clients->rows[1];
        $this->assertSame('google-session-id', $stored->getGoogleId());
        $this->assertSame('real@example.test', $stored->getEmail());
        $this->assertSame(null, $stored->getPassword());
        $this->assertSame(1, $stored->getStatus());
    }

    public function testGoogleRegistrationValidatesProfileFields(): void
    {
        $_SESSION['googleRegister'] = ['googleId' => 'google-session-id', 'email' => 'real@example.test', 'createdAt' => time()];

        $result = $this->manager()->registerGoogleClient($this->form(['name' => '<script>']), $this->translations());

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('name', $result['errors']);
        $this->assertCount(0, $this->clients->rows);
    }

    public function testFormErrorsDoNotUseUpTheRegistrationLimit(): void
    {
        $manager = $this->manager();

        for ($i = 0; $i < ClientManager::REGISTER_IP_MAX + 2; $i++) {
            $result = $manager->registerClient($this->form(['confirmPassword' => 'Different1']), $this->translations());
            $this->assertArrayHasKey('passwordMismatch', $result['errors']);
        }

        $this->assertTrue($manager->registerClient($this->form(), $this->translations())['success']);
    }

    public function testTakenEmailCountsAgainstTheRegistrationLimit(): void
    {
        $manager = $this->manager();
        $this->assertTrue($manager->registerClient($this->form(), $this->translations())['success']);

        for ($i = 1; $i < ClientManager::REGISTER_IP_MAX; $i++) {
            $result = $manager->registerClient($this->form(['login' => 'inny' . $i . 'login']), $this->translations());
            $this->assertArrayHasKey('emailExists', $result['errors']);
        }

        $result = $manager->registerClient($this->form(['login' => 'nowylogin', 'email' => 'nowy@example.test']), $this->translations());
        $this->assertArrayHasKey('tooManyRegistrations', $result['errors']);
    }

    public function testLinkingGoogleToExistingAccountSetsNotice(): void
    {
        $manager = $this->manager();
        $manager->registerClient($this->form(), $this->translations());

        $result = $manager->loginByGoogle('100000000000000000009', 'adam@example.test');

        $this->assertSame(false, $result['newUser']);
        $this->assertSame(true, $_SESSION['app']['googleLinked'] ?? null);

        unset($_SESSION['app']['googleLinked']);
        $manager->loginByGoogle('100000000000000000009', 'adam@example.test');

        $this->assertSame(false, isset($_SESSION['app']['googleLinked']));
    }
}