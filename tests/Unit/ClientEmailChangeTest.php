<?php

namespace Tests\Unit;

use App\Entities\Client;
use App\Helpers\RateLimiter;
use App\Managers\ClientManager;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use PHPUnit\Framework\TestCase;

class ClientEmailChangeTest extends TestCase
{
    private object $clients;

    private function manager(?string $passwordHash): ClientManager
    {
        $this->clients = new class($passwordHash) extends ClientRepository {
            public array $updates = [];

            public function __construct(private ?string $hash)
            {
            }

            public function findPasswordById(int $userId): ?string { return $this->hash; }

            public function findByEmail(string $email): ?int
            {
                return mb_strtolower(trim($email)) === 'taken@example.test' ? 99 : null;
            }

            public function accountDataFindById(int $id): ?Client
            {
                return new Client([
                    'id' => $id, 'name' => 'Adam', 'surname' => 'Nowak', 'email' => 'old@example.test',
                    'country' => 'POL', 'city' => 'Warszawa', 'street' => 'Polna', 'houseNumber' => '1',
                    'apartmentNumber' => '', 'zipCode' => '00-001', 'countryCode' => '+48', 'phoneNumber' => '500600700',
                ]);
            }

            public function updateEmailById(int $userId, string $email): bool
            {
                $this->updates[] = ['email', $userId, $email];
                return true;
            }

            public function updateById(Client $client): bool
            {
                $this->updates[] = ['profile', $client->getId(), $client->getEmail()];
                return true;
            }
        };

        $sessions = new class extends LoggedClientsRepository {
            public function __construct()
            {
            }
        };

        $mail = new class extends MailManager {
            public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void
            {
            }
        };

        return new ClientManager($this->clients, $sessions, $mail, new RateLimiter(sys_get_temp_dir() . '/piwpaw-email-test'));
    }

    public function testEmailChangeNeedsCorrectPassword(): void
    {
        $result = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT))->changeEmail(5, 'new@example.test', 'wrong');

        $this->assertSame('wrongPassword', $result['error']);
        $this->assertCount(0, $this->clients->updates);
    }

    public function testEmailChangeIsRefusedForGoogleAccountWithoutPassword(): void
    {
        $result = $this->manager(null)->changeEmail(5, 'new@example.test', '');

        $this->assertSame('wrongPassword', $result['error']);
    }

    public function testEmailChangeRejectsTakenAndInvalidAddresses(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        $this->assertSame('emailExists', $manager->changeEmail(5, 'taken@example.test', 'Secretpass1')['error']);
        $this->assertSame('invalidEmail', $manager->changeEmail(5, 'not-an-email', 'Secretpass1')['error']);
        $this->assertCount(0, $this->clients->updates);
    }

    public function testEmailChangeWithPasswordUpdatesAddress(): void
    {
        $result = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT))->changeEmail(5, ' new@example.test ', 'Secretpass1');

        $this->assertTrue($result['success']);
        $this->assertSame([['email', 5, 'new@example.test']], $this->clients->updates);
    }

    public function testProfileUpdateIgnoresPostedEmail(): void
    {
        $result = $this->manager(null)->updateClientData(5, [
            'name' => 'Adam', 'surname' => 'Nowak', 'email' => 'attacker@example.test',
            'country' => 'POL', 'city' => 'Warszawa', 'street' => 'Polna', 'houseNumber' => '1',
            'apartmentNumber' => '', 'zipCode' => '00-001', 'countryCode' => '+48', 'phoneNumber' => '500600700',
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame([['profile', 5, 'old@example.test']], $this->clients->updates);
    }
}