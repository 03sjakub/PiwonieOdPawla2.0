<?php

namespace App\Managers;

use App\Entities\Client;
use App\Entities\LoggedClients;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use App\Validator\ClientValidator;
use App\Helpers\RateLimiter;

class ClientManager
{
    public const LOGIN_MAX_ATTEMPTS = 5;
    public const LOGIN_IP_MAX_ATTEMPTS = 20;
    public const LOGIN_DECAY_SECONDS = 900;
    public const RESET_MAX_MAILS = 3;
    public const RESET_IP_MAX_MAILS = 10;
    public const RESET_DECAY_SECONDS = 3600;
    public const REGISTER_IP_MAX = 5;
    public const REGISTER_DECAY_SECONDS = 3600;
    public const RESET_TOKEN_MINUTES = 60;
    public const EMAIL_TOKEN_MINUTES = 60;
    // Wrong current-password attempts on the account page (email or password change).
    public const ACCOUNT_PASSWORD_MAX_ATTEMPTS = 5;
    public const ACCOUNT_PASSWORD_DECAY_SECONDS = 900;
    public const PROFILE_FIELDS = ['name', 'surname', 'email', 'country', 'city', 'street', 'houseNumber', 'apartmentNumber', 'zipCode', 'countryCode', 'phoneNumber'];
    public const REGISTER_FIELDS = [...self::PROFILE_FIELDS, 'login', 'password'];
    private ClientRepository $clientRepository;
    private LoggedClientsRepository $loggedClientsRepository;
    private MailManager $mailManager;
    private RateLimiter $rateLimiter;

    public function __construct(ClientRepository $clientRepository, LoggedClientsRepository $loggedClientsRepository, MailManager $mailManager, RateLimiter $rateLimiter) {
        $this->clientRepository = $clientRepository;
        $this->loggedClientsRepository = $loggedClientsRepository;
        $this->mailManager = $mailManager;
        $this->rateLimiter = $rateLimiter;
    }

    public function registerSession(int $userId): void {
        $this->loggedClientsRepository->deleteBySessionId(session_id());
        $this->loggedClientsRepository->deleteOlderThan(new \DateTime('-30 days'));

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $sessionId = session_id();
        $loggedClient = new LoggedClients();
        $loggedClient->setSessionId($sessionId);
        $loggedClient->setUserId($userId);
        $loggedClient->setLastUpdate(new \DateTime());

        $this->loggedClientsRepository->insertSession($loggedClient);
    }

    public function login(string $login, string $password): ?Client {
        $loginKey = 'login:' . mb_strtolower(trim($login));
        $ipKey = 'login-ip:' . RateLimiter::clientIp();

        if (
            $this->rateLimiter->tooManyAttempts($loginKey, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_DECAY_SECONDS) ||
            $this->rateLimiter->tooManyAttempts($ipKey, self::LOGIN_IP_MAX_ATTEMPTS, self::LOGIN_DECAY_SECONDS)
        ) {
            $_SESSION['app']['loginError'] = 'blocked';
            return null;
        }

        $client = $this->clientRepository->findByLogin($login);

        if (!$client || !password_verify($password, (string) $client->getPassword())) {
            $this->rateLimiter->hit($loginKey, self::LOGIN_DECAY_SECONDS);
            $this->rateLimiter->hit($ipKey, self::LOGIN_DECAY_SECONDS);
            $_SESSION['app']['loginError'] = 'invalid';
            return null;
        }

        $this->rateLimiter->clear($loginKey);

        unset($_SESSION['user']['isGoogle'], $_SESSION['googleRegister'], $_SESSION['after_google_login']);

        if ($client->getGoogleId()) {
            $_SESSION['user']['isGoogle'] = true;
        }

        $_SESSION['user']["userId"] = $client->getId();
        $_SESSION['user']["userStatus"] = $client->getStatus();
        $_SESSION['user']["zalogowany"] = true;

        $this->registerSession($client->getId());

        return $client;
    }

    public function logout(): void {
        $sessionId = session_id();
        $this->loggedClientsRepository->deleteBySessionId($sessionId);

        $keep = array_filter([
            'lang' => $_SESSION['user']['lang'] ?? null,
            'currency' => $_SESSION['user']['currency'] ?? null,
        ], fn($value) => $value !== null);

        $_SESSION = ['user' => $keep];

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public function getLoggedClient(int $userId): ?Client {
        return $this->clientRepository->accountDataFindById($userId);
    }

    public function getAllUsers(): array {
        return $this->clientRepository->getAllUsers();
    }

    /**
     * Checks the current password on the account page, with a per-account attempt limit,
     * so a stolen session cannot be used to guess the password.
     * Returns null when correct, otherwise 'tooManyAttempts' or 'wrongPassword'.
     */
    private function checkCurrentPassword(int $userId, string $password): ?string {
        $key = 'account-password:' . $userId;

        if ($this->rateLimiter->tooManyAttempts($key, self::ACCOUNT_PASSWORD_MAX_ATTEMPTS, self::ACCOUNT_PASSWORD_DECAY_SECONDS)) {
            return 'tooManyAttempts';
        }

        $hash = $this->clientRepository->findPasswordById($userId);

        // Google accounts have no password.
        if ($hash === null || !password_verify($password, $hash)) {
            $this->rateLimiter->hit($key, self::ACCOUNT_PASSWORD_DECAY_SECONDS);
            return 'wrongPassword';
        }

        return null;
    }

    public function changePassword(int $userId, string $oldPassword, string $newPassword, string $confirmPassword): array {
        $passwordError = $this->checkCurrentPassword($userId, $oldPassword);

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

        $this->clientRepository->updatePasswordById($hashedPassword, $userId);
        $this->loggedClientsRepository->deleteOtherSessions($userId, session_id());

        $this->registerSession($userId);

        return ['success' => true];
    }

    public function requestPasswordReset(string $email, array $translations): array
    {
        $emailKey = 'reset:' . mb_strtolower(trim($email));
        $ipKey = 'reset-ip:' . RateLimiter::clientIp();

        if (!$this->rateLimiter->reserve($ipKey, self::RESET_IP_MAX_MAILS, self::RESET_DECAY_SECONDS)) {
            return [
                'success' => false
            ];
        }

        if (!$this->rateLimiter->reserve($emailKey, self::RESET_MAX_MAILS, self::RESET_DECAY_SECONDS)) {
            return [
                'success' => false
            ];
        }

        $clientId = $this->clientRepository->findByEmail($email);

        if (!$clientId) {
            return [
                'success' => false
            ];
        }

        $client = $this->clientRepository->findById($clientId);

        if (!$client) {
            return [
                'success' => false
            ];
        }

        if (!empty($client->getGoogleId())) {
            $data = [
                'name' => $client->getName() ?? '',
                'translations' => $translations,
            ];

            $this->mailManager->send(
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

        // The token belongs to the account that was found, and the link goes only to the address stored
        // for that account, never to what was typed (which may only look similar, e.g. 'gmáil').
        $this->clientRepository->saveResetToken($client->getId(), $token, self::RESET_TOKEN_MINUTES);

        $reset_link = rtrim(env('APP_URL', ''), '/') . '/resetPassword?' . http_build_query(['token' => $token]);

        $data = [
            'resetLink' => $reset_link,
            'translations' => $translations,
        ];

        $this->mailManager->send(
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
        $client->setResetToken(null, null);

        $this->clientRepository->updatePasswordFromTokenById($client);
        $this->loggedClientsRepository->deleteSessionByUserId($client->getId());

        return [
            'success' => true,
            'client' => $client
        ];
    }

    private static function onlyFields(array $data, array $fields): array {
        return array_intersect_key($data, array_flip($fields));
    }

    public function registerClient(array $data, $translations): array {
        $registerKey = 'register-ip:' . RateLimiter::clientIp();

        // Taken before the checks below and given back if nothing is created (see RateLimiter::reserve).
        if (!$this->rateLimiter->reserve($registerKey, self::REGISTER_IP_MAX, self::REGISTER_DECAY_SECONDS)) {
            return [
                'success' => false,
                'errors' => ['tooManyRegistrations' => true]
            ];
        }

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
            $this->rateLimiter->release($registerKey);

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

        $this->mailManager->send('AccountMail', $mailData, $client->getEmail(), $translations['accountMail']['heading']);
        $client->setId($id);

        $this->login($data['login'], $password);

        return [
            'success' => true,
            'client' => $client
        ];
    }

    public function registerGoogleClient(array $data, $translations): array {
        $googleId = (string) ($_SESSION['googleRegister']['googleId'] ?? '');
        $email = (string) ($_SESSION['googleRegister']['email'] ?? '');

        if ($googleId === '' || $email === '') {
            return [
                'success' => false,
                'errors' => ['googleSession' => true]
            ];
        }

        $data = self::onlyFields($data, self::PROFILE_FIELDS);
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

        $this->mailManager->send('AccountMail', $mailData, $client->getEmail(), $translations['accountMail']['heading']);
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

        $data = self::onlyFields($data, self::PROFILE_FIELDS);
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

    /**
     * Step 1: the current password is checked and a confirmation link is sent to the NEW address.
     * Nothing changes until that link is opened (confirmEmailChange).
     */
    public function changeEmail(int $userId, string $newEmail, string $password, array $translations): array {
        $newEmail = trim($newEmail);

        $passwordError = $this->checkCurrentPassword($userId, $password);

        if ($passwordError !== null) {
            return ['success' => false, 'error' => $passwordError];
        }

        if (mb_strlen($newEmail) > 40 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'invalidEmail'];
        }

        $existingId = $this->clientRepository->findByEmail($newEmail);

        if ($existingId) {
            return ['success' => false, 'error' => $existingId === $userId ? 'sameEmail' : 'emailExists'];
        }

        $token = bin2hex(random_bytes(16));
        $this->clientRepository->savePendingEmail($userId, $newEmail, $token, self::EMAIL_TOKEN_MINUTES);

        $link = rtrim(env('APP_URL', ''), '/') . '/potwierdzEmail?' . http_build_query(['token' => $token]);

        $this->mailManager->send(
            'EmailChangeConfirmMail',
            ['link' => $link, 'newEmail' => $newEmail, 'translations' => $translations],
            $newEmail,
            $translations['emailChangeMail']['confirm_title']
        );

        return ['success' => true];
    }

    /**
     * Step 2: the link from the new mailbox applies the change, logs the account out everywhere else
     * and tells the OLD address what happened.
     */
    public function confirmEmailChange(string $token, array $translations): array {
        $row = $token !== '' ? $this->clientRepository->findByEmailToken($token) : null;

        if (!$row) {
            return ['success' => false, 'error' => 'wrongLink'];
        }

        $userId = (int) $row['id'];
        $oldEmail = (string) $row['email'];
        $newEmail = (string) $row['pendingEmail'];

        $existingId = $this->clientRepository->findByEmail($newEmail);

        if ($existingId && $existingId !== $userId) {
            $this->clientRepository->clearPendingEmail($userId);
            return ['success' => false, 'error' => 'emailExists'];
        }

        $this->clientRepository->confirmPendingEmail($userId);
        $this->loggedClientsRepository->deleteOtherSessions($userId, session_id());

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

    public function loginByGoogle(string $googleId, string $email): array {
        $client = $this->clientRepository->findByGoogleId($googleId);

        if (!$client) {
            $clientId = $this->clientRepository->findByEmail($email);
            $client = $clientId ? $this->clientRepository->accountDataFindById($clientId) : null;

            if ($client) {
                $this->clientRepository->linkGoogleAccount($client->getId(), $googleId);
                $this->loggedClientsRepository->deleteSessionByUserId($client->getId());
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