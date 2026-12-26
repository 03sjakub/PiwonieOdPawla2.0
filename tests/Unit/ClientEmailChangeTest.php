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
    private object $sessions;
    private object $mail;

    private function manager(?string $passwordHash, ?array $tokenRow = null): ClientManager
    {
        $this->clients = new class($passwordHash, $tokenRow) extends ClientRepository {
            public bool $passwordChangedMeanwhile = false;

            public function withUnchangedPassword(int $userId, ?string $expectedHash, callable $action): bool
            {
                if ($expectedHash === null || $this->passwordChangedMeanwhile) {
                    return false;
                }

                $action();

                return true;
            }

            public array $calls = [];

            public function __construct(private ?string $hash, private ?array $tokenRow)
            {
            }

            public function findPasswordById(int $userId): ?string { return $this->hash; }

            public function findByEmail(string $email): ?int
            {
                return match (mb_strtolower(trim($email))) {
                    'taken@example.test' => 99,
                    'old@example.test' => 5,
                    default => null,
                };
            }

            public function accountDataFindById(int $id): ?Client
            {
                return new Client([
                    'id' => $id, 'name' => 'Adam', 'surname' => 'Nowak', 'email' => 'old@example.test',
                    'country' => 'POL', 'city' => 'Warszawa', 'street' => 'Polna', 'houseNumber' => '1',
                    'apartmentNumber' => '', 'zipCode' => '00-001', 'countryCode' => '+48', 'phoneNumber' => '500600700',
                ]);
            }

            public function savePendingEmail(int $userId, string $email, string $token, string $cancelToken, int $validMinutes): bool
            {
                $this->calls[] = ['pending', $userId, $email];
                $this->cancelToken = $cancelToken;
                return true;
            }

            public ?string $cancelToken = null;

            public function findByEmailCancelToken(string $cancelToken): ?Client
            {
                return $cancelToken === 'cancel-token' && $this->tokenRow ? new Client($this->tokenRow) : null;
            }

            public function cancelPendingEmail(int $userId, string $cancelToken, string $resetToken, int $resetMinutes): bool
            {
                $this->calls[] = ['cancel', $userId];
                return true;
            }

            public function findByEmailToken(string $token): ?Client
            {
                return $token === 'good-token' && $this->tokenRow ? new Client($this->tokenRow) : null;
            }

            public function confirmPendingEmail(int $userId, string $token): bool
            {
                $this->calls[] = ['confirm', $userId, $token];
                return true;
            }

            public function clearPendingEmail(int $userId): bool
            {
                $this->calls[] = ['clear', $userId];
                return true;
            }

            public function updateById(Client $client): bool
            {
                $this->calls[] = ['profile', $client->getId(), $client->getEmail()];
                return true;
            }
        };

        $this->sessions = new class extends LoggedClientsRepository {
            public array $deletedOthers = [];

            public function __construct()
            {
            }

            public function deleteBySessionId(string $sessionId): bool { return true; }
            public function deleteOlderThan(\DateTime $date): bool { return true; }
            public function deleteOtherSessions(int $userId, string $keepSessionId): bool
            {
                $this->deletedOthers[] = $userId;
                return true;
            }

            public array $deletedAll = [];

            public function deleteSessionByUserId(int $userId): bool
            {
                $this->deletedAll[] = $userId;
                return true;
            }
        };

        $this->mail = new class extends MailManager {
            public array $sent = [];

            public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void
            {
                $this->sent[] = [$template, $customerEmail];
            }
        };

        $limiterDir = sys_get_temp_dir() . '/piwpaw-email-test-' . bin2hex(random_bytes(4));

        return new ClientManager($this->clients, $this->sessions, $this->mail, new RateLimiter($limiterDir));
    }

    private function translations(): array
    {
        return ['emailChangeMail' => ['confirm_title' => 'Potwierdź', 'notice_title' => 'Zmieniono', 'request_title' => 'Prośba'], 'resetPasswordMail' => ['title' => 'Reset']];
    }

    public function testEmailChangeNeedsCorrectPassword(): void
    {
        $result = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT))
            ->changeEmail(5, 'new@example.test', 'wrong', $this->translations());

        $this->assertSame('wrongPassword', $result['error']);
        $this->assertCount(0, $this->clients->calls);
        $this->assertCount(0, $this->mail->sent);
    }

    public function testWrongPasswordsAreLimited(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        for ($i = 0; $i < ClientManager::ACCOUNT_PASSWORD_MAX_ATTEMPTS; $i++) {
            $manager->changeEmail(5, 'new@example.test', 'wrong', $this->translations());
        }

        $this->assertSame('tooManyAttempts', $manager->changeEmail(5, 'new@example.test', 'Secretpass1', $this->translations())['error']);
        $this->assertSame('tooManyAttempts', $manager->changePassword(5, 'Secretpass1', 'Newpass123', 'Newpass123')['error']);
    }

    public function testEmailChangeIsRefusedForGoogleAccountWithoutPassword(): void
    {
        $result = $this->manager(null)->changeEmail(5, 'new@example.test', '', $this->translations());

        $this->assertSame('wrongPassword', $result['error']);
    }

    public function testEmailChangeRejectsTakenSameAndInvalidAddresses(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        $this->assertSame('emailExists', $manager->changeEmail(5, 'taken@example.test', 'Secretpass1', $this->translations())['error']);
        $this->assertSame('sameEmail', $manager->changeEmail(5, 'old@example.test', 'Secretpass1', $this->translations())['error']);
        $this->assertSame('invalidEmail', $manager->changeEmail(5, 'not-an-email', 'Secretpass1', $this->translations())['error']);
        $this->assertCount(0, $this->clients->calls);
    }

    public function testEmailChangeOnlySendsConfirmationToNewAddress(): void
    {
        $result = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT))
            ->changeEmail(5, ' new@example.test ', 'Secretpass1', $this->translations());

        $this->assertTrue($result['success']);
        $this->assertSame([['pending', 5, 'new@example.test']], $this->clients->calls);
        $this->assertSame([
            ['EmailChangeConfirmMail', 'new@example.test'],
            ['EmailChangeRequestedMail', 'old@example.test'],
        ], $this->mail->sent);
    }

    public function testConfirmationMailsAreLimitedPerAccount(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        for ($i = 0; $i < ClientManager::EMAIL_CHANGE_MAX_MAILS; $i++) {
            $this->assertTrue($manager->changeEmail(5, "new$i@example.test", 'Secretpass1', $this->translations())['success']);
        }

        $this->assertSame('tooManyEmailChanges', $manager->changeEmail(5, 'more@example.test', 'Secretpass1', $this->translations())['error']);
    }

    public function testTakenAddressesUseUpTheLimit(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        for ($i = 0; $i < ClientManager::EMAIL_CHANGE_MAX_MAILS; $i++) {
            $this->assertSame('emailExists', $manager->changeEmail(5, 'taken@example.test', 'Secretpass1', $this->translations())['error']);
        }

        $this->assertSame('tooManyEmailChanges', $manager->changeEmail(5, 'taken@example.test', 'Secretpass1', $this->translations())['error']);
    }

    public function testMailsToOneAddressAreLimitedAcrossAccounts(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        for ($i = 0; $i < ClientManager::EMAIL_CHANGE_MAX_MAILS; $i++) {
            $this->assertTrue($manager->changeEmail(10 + $i, 'victim@example.test', 'Secretpass1', $this->translations())['success']);
        }

        $this->assertSame('tooManyEmailChanges', $manager->changeEmail(50, 'Victim@example.test', 'Secretpass1', $this->translations())['error']);
    }

    public function testRequestsInProgressStopWhenThePasswordWasResetMeanwhile(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));
        $this->clients->passwordChangedMeanwhile = true;

        $this->assertFalse($manager->changePassword(5, 'Secretpass1', 'Newpass123', 'Newpass123')['success']);
        $this->assertFalse($manager->changeEmail(5, 'new@example.test', 'Secretpass1', $this->translations())['success']);
        $this->assertSame([], $this->mail->sent);
    }

    public function testCorrectPasswordsDoNotUseUpTheAttemptLimit(): void
    {
        $manager = $this->manager(password_hash('Secretpass1', PASSWORD_DEFAULT));

        for ($i = 0; $i < ClientManager::ACCOUNT_PASSWORD_MAX_ATTEMPTS + 2; $i++) {
            $this->assertSame('sameEmail', $manager->changeEmail(5, 'old@example.test', 'Secretpass1', $this->translations())['error']);
        }
    }

    public function testPasswordChangesAndGoogleLinkCancelPendingEmailChange(): void
    {
        $code = file_get_contents(dirname(__DIR__, 2) . '/app/Repositories/ClientRepository.php');

        foreach (['updatePasswordFromTokenById', 'updatePasswordById', 'linkGoogleAccount'] as $method) {
            preg_match('/function ' . $method . '\b.*?\$sql = "([^"]+)"/s', $code, $match);
            $this->assertNotEmpty($match, $method);

            foreach (['pendingEmail = NULL', 'emailToken = NULL', 'emailTokenExpires = NULL'] as $column) {
                $this->assertStringContainsString($column, $match[1], "$method must clear $column");
            }
        }
    }

    public function testConfirmationLinkAppliesChangeLogsOutOtherDevicesAndNotifiesOldAddress(): void
    {
        $manager = $this->manager(null, ['id' => 5, 'email' => 'old@example.test', 'pendingEmail' => 'new@example.test']);

        $result = $manager->confirmEmailChange('good-token', $this->translations());

        $this->assertTrue($result['success']);
        $this->assertSame([['confirm', 5, 'good-token']], $this->clients->calls);
        $this->assertSame([5], $this->sessions->deletedOthers);
        $this->assertSame([['EmailChangedNoticeMail', 'old@example.test']], $this->mail->sent);
    }

    public function testConfirmationPagePreviewDoesNotChangeAnything(): void
    {
        $manager = $this->manager(null, ['id' => 5, 'email' => 'old@example.test', 'pendingEmail' => 'new@example.test']);

        $this->assertSame('new@example.test', $manager->getPendingEmailByToken('good-token'));
        $this->assertSame(null, $manager->getPendingEmailByToken('bad-token'));
        $this->assertCount(0, $this->clients->calls);
    }

    public function testConfirmationWithBadTokenChangesNothing(): void
    {
        $manager = $this->manager(null, ['id' => 5, 'email' => 'old@example.test', 'pendingEmail' => 'new@example.test']);

        $this->assertSame('wrongLink', $manager->confirmEmailChange('bad-token', $this->translations())['error']);
        $this->assertSame('wrongLink', $manager->confirmEmailChange('', $this->translations())['error']);
        $this->assertCount(0, $this->clients->calls);
    }

    public function testConfirmationIsRefusedWhenAddressWasTakenMeanwhile(): void
    {
        $manager = $this->manager(null, ['id' => 5, 'email' => 'old@example.test', 'pendingEmail' => 'taken@example.test']);

        $this->assertSame('emailExists', $manager->confirmEmailChange('good-token', $this->translations())['error']);
        $this->assertSame([['clear', 5]], $this->clients->calls);
    }

    public function testProfileUpdateIgnoresPostedEmail(): void
    {
        $result = $this->manager(null)->updateClientData(5, [
            'name' => 'Adam', 'surname' => 'Nowak', 'email' => 'attacker@example.test',
            'country' => 'POL', 'city' => 'Warszawa', 'street' => 'Polna', 'houseNumber' => '1',
            'apartmentNumber' => '', 'zipCode' => '00-001', 'countryCode' => '+48', 'phoneNumber' => '500600700',
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame([['profile', 5, 'old@example.test']], $this->clients->calls);
    }

    public function testCancelLinkStopsChangeLocksPasswordAndSendsResetToOldAddress(): void
    {
        $manager = $this->manager(null, ['id' => 5, 'email' => 'old@example.test', 'pendingEmail' => 'new@example.test']);

        $this->assertSame(true, $manager->cancelEmailChange('cancel-token', $this->translations()));
        $this->assertSame([['cancel', 5]], $this->clients->calls);
        $this->assertSame([5], $this->sessions->deletedAll);
        $this->assertSame([['ResetPasswordMail', 'old@example.test']], $this->mail->sent);
    }

    public function testCancelWithBadTokenChangesNothing(): void
    {
        $manager = $this->manager(null, ['id' => 5, 'email' => 'old@example.test', 'pendingEmail' => 'new@example.test']);

        $this->assertSame(false, $manager->cancelEmailChange('wrong', $this->translations()));
        $this->assertCount(0, $this->clients->calls);
        $this->assertCount(0, $this->mail->sent);
    }
}