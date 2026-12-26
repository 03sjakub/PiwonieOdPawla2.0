<?php

namespace App\Managers;

use App\Entities\Client;
use App\Entities\LoggedClients;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use App\Validator\ClientValidator;
use App\Helpers\RateLimiter;
use App\Helpers\TrustedDevice;

class ClientManager
{
    public const LOGIN_MAX_ATTEMPTS = 5;
    public const LOGIN_ACCOUNT_MAX_ATTEMPTS = 50;
    public const LOGIN_IP_MAX_ATTEMPTS = 20;
    public const LOGIN_DECAY_SECONDS = 900;
    public const UNLOCK_MAX_MAILS = 3;
    public const UNLOCK_MAIL_DECAY_SECONDS = 3600;
    public const RESET_MAX_MAILS = 3;
    public const RESET_IP_MAX_MAILS = 10;
    public const RESET_DECAY_SECONDS = 3600;
    public const REGISTER_IP_MAX = 20;
    public const REGISTER_DECAY_SECONDS = 3600;
    public const RESET_TOKEN_MINUTES = 60;
    public const GOOGLE_REGISTER_SECONDS = 900;
    public const EMAIL_TOKEN_MINUTES = 60;
    public const EMAIL_CHANGE_MAX_MAILS = 3;
    public const EMAIL_CHANGE_DECAY_SECONDS = 3600;
    public const ACCOUNT_PASSWORD_MAX_ATTEMPTS = 5;
    public const ACCOUNT_PASSWORD_DECAY_SECONDS = 900;
    public const PROFILE_FIELDS = ['name', 'surname', 'email', 'country', 'city', 'street', 'houseNumber', 'apartmentNumber', 'zipCode', 'countryCode', 'phoneNumber'];
    public const REGISTER_FIELDS = [...self::PROFILE_FIELDS, 'login', 'password'];
    private ClientRepository $clientRepository;
    private LoggedClientsRepository $loggedClientsRepository;
    private MailManager $mailManager;
    private RateLimiter $rateLimiter;
    private TrustedDevice $trustedDevice;

    public function __construct(ClientRepository $clientRepository, LoggedClientsRepository $loggedClientsRepository, MailManager $mailManager, RateLimiter $rateLimiter, ?TrustedDevice $trustedDevice = null) {
        $this->clientRepository = $clientRepository;
        $this->loggedClientsRepository = $loggedClientsRepository;
        $this->mailManager = $mailManager;
        $this->rateLimiter = $rateLimiter;
        $this->trustedDevice = $trustedDevice ?? new TrustedDevice();
    }

    public function registerSession(int $userId): void {
        $this->prepareSession();
        $this->insertSession($userId);
    }

    private function prepareSession(): void {
        $this->loggedClientsRepository->deleteBySessionId(session_id());
        $this->loggedClientsRepository->deleteOlderThan(new \DateTime('-' . \App\Middleware\UserContextMiddleware::IDLE_SECONDS . ' seconds'));

        self::regenerateSessionId();

        unset($_SESSION['csrf_token']);
    }

    private function insertSession(int $userId): void {
        $loggedClient = new LoggedClients();
        $loggedClient->setSessionId(session_id());
        $loggedClient->setUserId($userId);
        $loggedClient->setLastUpdate(new \DateTime());

        $this->loggedClientsRepository->insertSession($loggedClient);
    }

    private static function regenerateSessionId(): void {
        if (session_status() !== PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
            return;
        }

        if (headers_sent() || !session_regenerate_id(true)) {
            throw new \RuntimeException('Session id could not be regenerated');
        }
    }

    public static function loginKeys(int $clientId): array {
        return [
            'login-account:' . $clientId . ':' . RateLimiter::clientIp(),
            'login-account-all:' . $clientId,
        ];
    }

    public function login(string $login, string $password, array $translations = []): ?Client {
        $ipKey = 'login-ip:' . RateLimiter::clientIp();

        if (!$this->rateLimiter->reserve($ipKey, self::LOGIN_IP_MAX_ATTEMPTS, self::LOGIN_DECAY_SECONDS)) {
            $_SESSION['app']['loginError'] = 'blocked';
            return null;
        }

        $client = $this->clientRepository->findByLogin($login);

        if (!$client) {
            $_SESSION['app']['loginError'] = 'invalid';
            return null;
        }

        [$accountKey, $accountAllKey] = self::loginKeys($client->getId());

        if (!$this->rateLimiter->reserve($accountKey, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_DECAY_SECONDS)) {
            $_SESSION['app']['loginError'] = 'blocked';
            return null;
        }

        $accountAllReserved = $this->rateLimiter->reserve($accountAllKey, self::LOGIN_ACCOUNT_MAX_ATTEMPTS, self::LOGIN_DECAY_SECONDS);

        if (!$accountAllReserved && !$this->trustedDevice->isTrusted($client)) {
            $this->rateLimiter->release($accountKey);

            if (password_verify($password, (string) $client->getPassword())) {
                $this->sendLoginUnlockLink($client, $translations);
            }

            $_SESSION['app']['loginError'] = 'accountBlocked';
            return null;
        }

        if (!password_verify($password, (string) $client->getPassword())) {
            $_SESSION['app']['loginError'] = 'invalid';
            return null;
        }

        $this->rateLimiter->clear($accountKey);

        if ($accountAllReserved) {
            $this->rateLimiter->release($accountAllKey);
        }

        $this->rateLimiter->release($ipKey);

        return $this->completePasswordLogin($client);
    }

    public function unlockLogin(string $token): ?Client {
        $clientId = TrustedDevice::tokenClientId($token);
        $client = $clientId !== null ? $this->clientRepository->findById($clientId) : null;
        $nonce = $client ? $this->trustedDevice->verifyUnlockToken($token, $client) : null;

        if ($nonce === null || !$this->rateLimiter->reserve('login-unlock-used:' . $nonce, 1, TrustedDevice::UNLOCK_SECONDS)) {
            return null;
        }

        $this->rateLimiter->clear(self::loginKeys($client->getId())[0]);

        return $this->completePasswordLogin($client);
    }

    private function completePasswordLogin(Client $client): ?Client {
        $this->prepareSession();

        $registered = $this->clientRepository->withUnchangedPassword(
            $client->getId(),
            $client->getPassword(),
            fn () => $this->insertSession($client->getId())
        );

        if (!$registered) {
            $_SESSION['app']['loginError'] = 'invalid';

            return null;
        }

        $this->trustedDevice->remember($client);

        unset($_SESSION['user']['isGoogle'], $_SESSION['googleRegister'], $_SESSION['after_google_login']);

        if ($client->getGoogleId()) {
            $_SESSION['user']['isGoogle'] = true;
        }

        $_SESSION['user']["userId"] = $client->getId();
        $_SESSION['user']["userStatus"] = $client->getStatus();
        $_SESSION['user']["zalogowany"] = true;

        return $client;
    }

    private function sendLoginUnlockLink(Client $client, array $translations): void {
        if (!$translations || !$this->rateLimiter->reserve('login-unlock-mail:' . $client->getId(), self::UNLOCK_MAX_MAILS, self::UNLOCK_MAIL_DECAY_SECONDS)) {
            return;
        }

        $token = $this->trustedDevice->issueUnlockToken($client);

        if ($token === null) {
            return;
        }

        try {
            $this->mailManager->send(
                'LoginUnlockMail',
                [
                    'unlockLink' => rtrim(env('APP_URL', ''), '/') . '/odblokujLogowanie?' . http_build_query(['token' => $token]),
                    'translations' => $translations,
                ],
                $client->getEmail(),
                $translations['loginUnlockMail']['title']
            );
        } catch (\Throwable $e) {
            error_log('Login unlock mail: ' . $e->getMessage());
        }
    }

    public function logout(): void {
        $sessionId = session_id();
        $this->loggedClientsRepository->deleteBySessionId($sessionId);

        $keep = array_filter([
            'lang' => $_SESSION['user']['lang'] ?? null,
            'currency' => $_SESSION['user']['currency'] ?? null,
        ], fn($value) => $value !== null);

        $_SESSION = ['user' => $keep];

        self::regenerateSessionId();

        unset($_SESSION['csrf_token']);
    }

    public function getLoggedClient(int $userId): ?Client {
        return $this->clientRepository->accountDataFindById($userId);
    }

    public function getAllUsers(): array {
        return $this->clientRepository->getAllUsers();
    }

    private function checkCurrentPassword(int $userId, string $password, ?string &$hash = null): ?string {
        $key = 'account-password:' . $userId;

        if (!$this->rateLimiter->reserve($key, self::ACCOUNT_PASSWORD_MAX_ATTEMPTS, self::ACCOUNT_PASSWORD_DECAY_SECONDS)) {
            return 'tooManyAttempts';
        }

        $hash = $this->clientRepository->findPasswordById($userId);

        if ($hash === null || !password_verify($password, $hash)) {
            return 'wrongPassword';
        }

        $this->rateLimiter->release($key);

        return null;
    }

    public function changePassword(int $userId, string $oldPassword, string $newPassword, string $confirmPassword): array {
        $passwordError = $this->checkCurrentPassword($userId, $oldPassword, $currentHash);

        if ($passwordError !== null) {
            return ['success' => false, 'error' => $passwordError === 'wrongPassword' ? 'wrongOldPassword' : $passwordError];
        }

        if($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'passwordMismatch'];
        }

        if (!ClientValidator::isStrongPassword($newPassword)) {
            return ['success' => false, 'error' => 'weakPassword'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $this->prepareSession();

        $changed = $this->clientRepository->withUnchangedPassword($userId, $currentHash, function () use ($userId, $hashedPassword) {
            $this->clientRepository->updatePasswordById($hashedPassword, $userId);
            $this->insertSession($userId);
        });

        if (!$changed) {
            return ['success' => false, 'error' => 'wrongOldPassword'];
        }

        $this->loggedClientsRepository->deleteOtherSessions($userId, session_id());

        return ['success' => true];
    }

    public function requestPasswordReset(string $email, array $translations): array
    {
        $ipKey = 'reset-ip:' . RateLimiter::clientIp();

        if (!$this->rateLimiter->reserve($ipKey, self::RESET_IP_MAX_MAILS, self::RESET_DECAY_SECONDS)) {
            return [
                'success' => false
            ];
        }

        $clientId = $this->clientRepository->findByEmail($email);
        $client = $clientId ? $this->clientRepository->findById($clientId) : null;

        if (!$client) {
            return [
                'success' => false
            ];
        }

        if (!$this->rateLimiter->reserve('reset-account:' . $client->getId(), self::RESET_MAX_MAILS, self::RESET_DECAY_SECONDS)) {
            $this->rateLimiter->release($ipKey);

            return [
                'success' => false
            ];
        }

        if (!empty($client->getGoogleId())) {
            $data = [
                'name' => $client->getName() ?? '',
                'translations' => $translations,
            ];

            $this->sendMail(
                'GooglePasswordMail',
                $data,
                $client->getEmail(),
                $translations['googlePasswordMail']['title']
            );

            return [
                'success' => true,
                'googleAccount' => true
            ];
        }

        $token = bin2hex(random_bytes(16));

        $this->clientRepository->saveResetToken($client->getId(), $token, self::RESET_TOKEN_MINUTES);

        $reset_link = rtrim(env('APP_URL', ''), '/') . '/resetPassword?' . http_build_query(['token' => $token]);

        $data = [
            'resetLink' => $reset_link,
            'translations' => $translations,
        ];

        $this->sendMail(
            'ResetPasswordMail',
            $data,
            $client->getEmail(),
            $translations['resetPasswordMail']['title']
        );

        return [
            'success' => true,
            'googleAccount' => false
        ];
    }

    public function resetPasswordByToken(string $token, string $newPassword, string $confirmPassword): array {
        $client = $this->clientRepository->findByResetToken($token);

        if(!$client) {
            return [
                'success' => false,
                'error' => 'wrongLink'
            ];
        }

        if (!empty($client->getGoogleId())) {
            return [
                'success' => false,
                'error' => 'googleAccount'
            ];
        }

        if ($newPassword !== $confirmPassword) {
            return [
                'success' => false,
                'error' => 'passwordMismatch'
            ];
        }

        if (!ClientValidator::isStrongPassword($newPassword)) {
            return [
                'success' => false,
                'error' => 'weakPassword'
            ];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $client->setPassword($hashedPassword);
        $client->clearResetToken();

        if (!$this->clientRepository->updatePasswordFromTokenById($client, $token)) {
            return [
                'success' => false,
                'error' => 'wrongLink'
            ];
        }

        $this->loggedClientsRepository->deleteSessionByUserId($client->getId());
        $this->rateLimiter->clear(self::loginKeys($client->getId())[0]);
        $this->rateLimiter->clear('login-account-all:' . $client->getId());

        return [
            'success' => true,
            'client' => $client
        ];
    }

    private static function trimFields(array $data): array {
        foreach ($data as $field => $value) {
            if (is_string($value) && !in_array($field, ['password', 'confirmPassword'], true)) {
                $data[$field] = trim($value);
            }
        }

        return $data;
    }

    private function sendMail(string $template, array $data, string $email, string $subject): bool {
        try {
            $this->mailManager->send($template, $data, $email, $subject);

            return true;
        } catch (\Throwable $e) {
            error_log($template . ' not sent: ' . $e->getMessage());

            return false;
        }
    }

    private static function onlyFields(array $data, array $fields): array {
        return array_intersect_key($data, array_flip($fields));
    }

    public function registerClient(array $data, $translations): array {
        $registerKey = 'register-ip:' . RateLimiter::clientIp();

        if (!$this->rateLimiter->reserve($registerKey, self::REGISTER_IP_MAX, self::REGISTER_DECAY_SECONDS)) {
            return [
                'success' => false,
                'errors' => ['tooManyRegistrations' => true]
            ];
        }

        $data = self::trimFields($data);
        $validator = new ClientValidator('register');
        $errors = [];

        if(!$validator->validate($data)) {
            $errors = array_merge($errors, $validator->getErrors());
        }

        if($data['password'] !== $data['confirmPassword']) {
            $errors['passwordMismatch'] = true;
        }

        if($this->clientRepository->findByLogin($data['login'])) {
            $errors['loginExists'] = true;
        }

        if($this->clientRepository->findByEmail($data['email'])) {
            $errors['emailExists'] = true;
        }

        if (!empty($errors)) {
            if (empty($errors['loginExists']) && empty($errors['emailExists'])) {
                $this->rateLimiter->release($registerKey);
            }

            return [
                'success' => false,
                'errors' => $errors
            ];
        }

        $password = $data['password'];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $data['password'] = $hashedPassword;

        $client = new Client(self::onlyFields($data, self::REGISTER_FIELDS));

        try {
            $id = $this->clientRepository->insert($client);
        } catch (\Throwable $e) {
            $this->rateLimiter->release($registerKey);
            throw $e;
        }

        $mailData = [
            'login' => $client->getLogin(),
            'translations' => $translations
        ];

        $this->sendMail('AccountMail', $mailData, $client->getEmail(), $translations['accountMail']['heading']);
        $client->setId($id);

        $this->login($data['login'], $password);

        return [
            'success' => true,
            'client' => $client
        ];
    }

    public function registerGoogleClient(array $data, $translations): array {
        if (time() - (int) ($_SESSION['googleRegister']['createdAt'] ?? 0) > self::GOOGLE_REGISTER_SECONDS) {
            unset($_SESSION['googleRegister']);

            return [
                'success' => false,
                'errors' => ['googleExpired' => true]
            ];
        }

        $googleId = (string) ($_SESSION['googleRegister']['googleId'] ?? '');
        $email = (string) ($_SESSION['googleRegister']['email'] ?? '');

        if ($googleId === '' || $email === '') {
            return [
                'success' => false,
                'errors' => ['googleSession' => true]
            ];
        }

        $data = self::trimFields(self::onlyFields($data, self::PROFILE_FIELDS));
        $data['email'] = $email;

        $validator = new ClientValidator('update');

        $errors = [];

        if (!$validator->validate($data)) {
            $errors = array_merge($errors, $validator->getErrors());
        }

        if($this->clientRepository->findByEmail($email)) {
            $errors['emailExists'] = true;
        }

        if ($this->clientRepository->findByGoogleId($googleId)) {
            $errors['emailExists'] = true;
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors
            ];
        }

        $client = new Client($data);
        $client->setGoogleId($googleId);

        $id = $this->clientRepository->insert($client);

        $mailData = [
            'login' => $client->getLogin(),
            'translations' => $translations,
            'googleRegister' => true,
        ];

        $this->sendMail('AccountMail', $mailData, $client->getEmail(), $translations['accountMail']['heading']);
        $client->setId($id);

        $this->registerSession($client->getId());
        $this->loginSession($client);

        return [
            'success' => true,
            'client' => $client
        ];
    }

    public function getClientByResetToken(string $token): ?Client {
        return $this->clientRepository->findByResetToken($token);
    }

    public function updateClientData(int $userId, array $data): array {
        $client = $this->clientRepository->accountDataFindById($userId);

        if (!$client) {
            return ['success' => false, 'error' => 'userNotFound'];
        }

        $data = self::trimFields(self::onlyFields($data, self::PROFILE_FIELDS));
        $data['email'] = $client->getEmail();

        $validator = new ClientValidator('update');
        $errors = [];

        if(!$validator->validate($data)) {
            $errors = array_merge($errors, $validator->getErrors());
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $client->setId($userId);
        $client->setName($data['name']);
        $client->setSurname($data['surname']);
        $client->setCountry($data['country']);
        $client->setCity($data['city']);
        $client->setStreet($data['street']);
        $client->setHouseNumber($data['houseNumber']);
        $client->setApartmentNumber($data['apartmentNumber']);
        $client->setZipCode($data['zipCode']);
        $client->setCountryCode($data['countryCode']);
        $client->setPhoneNumber($data['phoneNumber']);

        $this->clientRepository->updateById($client);

        return ['success' => true];
    }

    public function changeEmail(int $userId, string $newEmail, string $password, array $translations): array {
        $newEmail = trim($newEmail);

        $passwordError = $this->checkCurrentPassword($userId, $password, $currentHash);

        if ($passwordError !== null) {
            return ['success' => false, 'error' => $passwordError];
        }

        if (mb_strlen($newEmail) > ClientValidator::EMAIL_MAX_LENGTH || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'invalidEmail'];
        }

        $currentEmail = $this->clientRepository->accountDataFindById($userId)?->getEmail();

        if ($currentEmail !== null && mb_strtolower($currentEmail) === mb_strtolower($newEmail)) {
            return ['success' => false, 'error' => 'sameEmail'];
        }

        $accountKey = 'email-change:' . $userId;

        if (!$this->rateLimiter->reserve($accountKey, self::EMAIL_CHANGE_MAX_MAILS, self::EMAIL_CHANGE_DECAY_SECONDS)) {
            return ['success' => false, 'error' => 'tooManyEmailChanges'];
        }

        if ($this->clientRepository->findByEmail($newEmail)) {
            return ['success' => false, 'error' => 'emailExists'];
        }

        $recipientKey = 'email-change-to:' . hash('sha256', mb_strtolower($newEmail));

        if (!$this->rateLimiter->reserve($recipientKey, self::EMAIL_CHANGE_MAX_MAILS, self::EMAIL_CHANGE_DECAY_SECONDS)) {
            $this->rateLimiter->release($accountKey);

            return ['success' => false, 'error' => 'tooManyEmailChanges'];
        }

        $token = bin2hex(random_bytes(16));
        $cancelToken = bin2hex(random_bytes(16));
        $saved = $this->clientRepository->withUnchangedPassword(
            $userId,
            $currentHash,
            fn () => $this->clientRepository->savePendingEmail($userId, $newEmail, $token, $cancelToken, self::EMAIL_TOKEN_MINUTES)
        );

        if (!$saved) {
            return ['success' => false, 'error' => 'wrongPassword'];
        }

        $link = rtrim(env('APP_URL', ''), '/') . '/potwierdzEmail?' . http_build_query(['token' => $token]);

        $sent = $this->sendMail(
            'EmailChangeConfirmMail',
            ['link' => $link, 'newEmail' => $newEmail, 'translations' => $translations],
            $newEmail,
            $translations['emailChangeMail']['confirm_title']
        );

        if (!$sent) {
            $this->clientRepository->clearPendingEmail($userId);
            $this->rateLimiter->release($accountKey);
            $this->rateLimiter->release($recipientKey);

            return ['success' => false, 'error' => 'mailFailed'];
        }

        if ($currentEmail) {
            try {
                $this->mailManager->send(
                    'EmailChangeRequestedMail',
                    [
                        'newEmail' => $newEmail,
                        'cancelLink' => rtrim(env('APP_URL', ''), '/') . '/anulujEmail?' . http_build_query(['token' => $cancelToken]),
                        'translations' => $translations
                    ],
                    $currentEmail,
                    $translations['emailChangeMail']['request_title']
                );
            } catch (\Throwable $e) {
                error_log('Email change request notice to the current address failed: ' . $e->getMessage());
            }
        }

        return ['success' => true];
    }

    public function getPendingEmailByToken(string $token): ?string {
        $row = $token !== '' ? $this->clientRepository->findByEmailToken($token) : null;

        return $row?->getPendingEmail();
    }

    public function confirmEmailChange(string $token, array $translations): array {
        $row = $token !== '' ? $this->clientRepository->findByEmailToken($token) : null;

        if (!$row) {
            return ['success' => false, 'error' => 'wrongLink'];
        }

        $userId = $row->getId();
        $oldEmail = $row->getEmail();
        $newEmail = (string) $row->getPendingEmail();

        $existingId = $this->clientRepository->findByEmail($newEmail);

        if ($existingId && $existingId !== $userId) {
            $this->clientRepository->clearPendingEmail($userId);
            return ['success' => false, 'error' => 'emailExists'];
        }

        if (!$this->clientRepository->confirmPendingEmail($userId, $token)) {
            return ['success' => false, 'error' => 'wrongLink'];
        }

        $this->loggedClientsRepository->deleteOtherSessions($userId, session_id());

        if ((int) ($_SESSION['user']['userId'] ?? 0) === $userId) {
            $this->registerSession($userId);
        }

        try {
            $this->mailManager->send(
                'EmailChangedNoticeMail',
                ['newEmail' => $newEmail, 'translations' => $translations],
                $oldEmail,
                $translations['emailChangeMail']['notice_title']
            );
        } catch (\Throwable $e) {
            error_log('Email change notice to the old address failed: ' . $e->getMessage());
        }

        return ['success' => true, 'userId' => $userId];
    }

    public function getCancelEmailRequest(string $cancelToken): ?Client {
        return $cancelToken !== '' ? $this->clientRepository->findByEmailCancelToken($cancelToken) : null;
    }

    public function cancelEmailChange(string $cancelToken, array $translations): bool {
        $row = $this->getCancelEmailRequest($cancelToken);

        if (!$row) {
            return false;
        }

        $userId = $row->getId();
        $resetToken = bin2hex(random_bytes(16));

        if (!$this->clientRepository->cancelPendingEmail($userId, $cancelToken, $resetToken, self::RESET_TOKEN_MINUTES)) {
            return false;
        }

        $this->loggedClientsRepository->deleteSessionByUserId($userId);
        $this->rateLimiter->clear('login-account-all:' . $userId);

        if ((int) ($_SESSION['user']['userId'] ?? 0) === $userId) {
            $this->logout();
        }

        try {
            $this->mailManager->send(
                'ResetPasswordMail',
                [
                    'resetLink' => rtrim(env('APP_URL', ''), '/') . '/resetPassword?' . http_build_query(['token' => $resetToken]),
                    'translations' => $translations,
                ],
                $row->getEmail(),
                $translations['resetPasswordMail']['title']
            );
        } catch (\Throwable $e) {
            error_log('Reset mail after email change cancel failed: ' . $e->getMessage());
        }

        return true;
    }

    public function loginByGoogle(string $googleId, string $email): array {
        $client = $this->clientRepository->findByGoogleId($googleId);
        $linked = false;

        if (!$client) {
            $clientId = $this->clientRepository->findByEmail($email);
            $client = $clientId ? $this->clientRepository->accountDataFindById($clientId) : null;

            if ($client && mb_strtolower($client->getEmail()) !== mb_strtolower($email)) {
                $client = null;
            }

            if ($client) {
                $this->clientRepository->linkGoogleAccount($client->getId(), $googleId);
                $this->loggedClientsRepository->deleteSessionByUserId($client->getId());
                $linked = true;
            }
        }

        if (!$client) {
            return [
                'newUser' => true,
                'googleId' => $googleId,
                'email' => $email
            ];
        }

        $this->registerSession($client->getId());
        $this->loginSession($client);
        $this->trustedDevice->remember($client);

        if ($linked) {
            $_SESSION['app']['googleLinked'] = true;
        }

        return [
            'newUser' => false,
            'client' => $client
        ];
    }
    private function loginSession($client): void
    {
        $_SESSION['user']['zalogowany'] = true;
        $_SESSION['user']["userId"] = $client->getId();
        $_SESSION['user']["userStatus"] = $client->getStatus();
        $_SESSION['user']["isGoogle"] = true;
    }
}