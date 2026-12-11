<?php

namespace Tests\Unit;

use App\Entities\Client;
use App\Helpers\RateLimiter;
use App\Managers\ClientManager;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use PHPUnit\Framework\TestCase;

class PasswordResetRequestTest extends TestCase
{
    private object $clients;
    private object $mail;

    private function manager(?string $googleId = null): ClientManager
    {
        $this->clients = new class($googleId) extends ClientRepository {
            public array $tokens = [];

            public function __construct(private ?string $googleId)
            {
            }

            // Stands in for the database collation, which treats 'gmáil' and 'gmail' as equal.
            public function findByEmail(string $email): ?int
            {
                $folded = strtr(mb_strtolower(trim($email)), ['á' => 'a']);
                return $folded === 'jan@gmail.example' ? 7 : null;
            }

            public function findById(int $id): ?Client
            {
                return new Client(['id' => $id, 'name' => 'Jan', 'email' => 'jan@gmail.example', 'googleId' => $this->googleId]);
            }

            public function saveResetToken(int $clientId, string $token, int $validMinutes): bool
            {
                $this->tokens[] = $clientId;
                return true;
            }
        };

        $sessions = new class extends LoggedClientsRepository {
            public function __construct()
            {
            }
        };

        $this->mail = new class extends MailManager {
            public array $sent = [];

            public function send(string $template, array $data, string $customerEmail, string $subject, ?string $pdfPath = null): void
            {
                $this->sent[] = [$template, $customerEmail];
            }
        };

        $limiter = new RateLimiter(sys_get_temp_dir() . '/piwpaw-reset-test-' . bin2hex(random_bytes(4)));

        return new ClientManager($this->clients, $sessions, $this->mail, $limiter);
    }

    private function translations(): array
    {
        return ['resetPasswordMail' => ['title' => 'Reset'], 'googlePasswordMail' => ['title' => 'Google']];
    }

    public function testResetLinkGoesToStoredAddressNotToTypedLookalike(): void
    {
        $this->manager()->requestPasswordReset('jan@gmáil.example', $this->translations());

        $this->assertSame([7], $this->clients->tokens);
        $this->assertSame([['ResetPasswordMail', 'jan@gmail.example']], $this->mail->sent);
    }

    public function testGoogleAccountNoticeAlsoGoesToStoredAddress(): void
    {
        $this->manager('google-1')->requestPasswordReset('JAN@gmáil.example ', $this->translations());

        $this->assertSame([], $this->clients->tokens);
        $this->assertSame([['GooglePasswordMail', 'jan@gmail.example']], $this->mail->sent);
    }

    public function testUnknownAddressSendsNothing(): void
    {
        $this->manager()->requestPasswordReset('nobody@example.test', $this->translations());

        $this->assertSame([], $this->mail->sent);
    }

    public function testAccentSpellingsOfOneAddressShareTheAccountLimit(): void
    {
        $manager = $this->manager();

        foreach (['jan@gmail.example', 'jan@gmáil.example', 'JAN@gmail.example', 'jan@gmáil.example ', 'Jan@Gmáil.example'] as $spelling) {
            $manager->requestPasswordReset($spelling, $this->translations());
        }

        $this->assertCount(ClientManager::RESET_MAX_MAILS, $this->mail->sent);
    }
}