<?php

namespace App\Managers;

use App\Entities\Client;
use App\Entities\LoggedClients;
use App\Managers\MailManager;
use App\Repositories\ClientRepository;
use App\Repositories\LoggedClientsRepository;
use App\Validator\ClientValidator;

class ClientManager
{
    private ClientRepository $clientRepository;
    private LoggedClientsRepository $loggedClientsRepository;
    private MailManager $mailManager;

    public function __construct(ClientRepository $clientRepository, LoggedClientsRepository $loggedClientsRepository, MailManager $mailManager) {
        $this->clientRepository = $clientRepository;
        $this->loggedClientsRepository = $loggedClientsRepository;
        $this->mailManager = $mailManager;
    }

    public function findBySessionId($sessionId): ?LoggedClients {
        return $this->loggedClientsRepository->findBySessionId($sessionId);
    }

    public function registerSession(int $userId): void {
        $this->loggedClientsRepository->deleteSessionByUserId($userId);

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
        $client = $this->clientRepository->findByLogin($login);

        if (!$client) {
            $_SESSION['app']['loginError'] = 'invalid';
            return null;
        }

        if (!password_verify($password, $client->getPassword())) {
            $_SESSION['app']['loginError'] = 'invalid';
            return null;
        }

        $googleId = $client->getGoogleId();

        if ($googleId) {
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

        unset($_SESSION['user']['userId']);
        unset($_SESSION['user']['userStatus']);
        unset($_SESSION['user']['zalogowany']);
        unset($_SESSION['user']['isGoogle']);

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

    public function changePassword(int $userId, string $oldPassword, string $newPassword, string $confirmPassword): array {
        $password = $this->clientRepository->findPasswordById($userId);
        if(!password_verify($oldPassword, $password)) {
            return ['success' => false, 'error' => 'wrongOldPassword'];
        }

        if($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'passwordMismatch'];
        }

        if (!ClientValidator::isStrongPassword($newPassword)) {
            return ['success' => false, 'error' => 'weakPassword'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $this->clientRepository->updatePasswordById($hashedPassword, $userId);

        return ['success' => true];
    }

    public function requestPasswordReset(string $email, array $translations): array
    {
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
                $email,
                $translations['googlePasswordMail']['title']
            );

            return [
                'success' => true,
                'googleAccount' => true
            ];
        }

        $token = bin2hex(random_bytes(16));
        $expires = date("Y-m-d H:i:s", time() + 3600);

        $this->clientRepository->saveResetToken($email, $token, $expires);

        $reset_link = rtrim(env('APP_URL', ''), '/') . '/resetPassword?' . http_build_query(['token' => $token]);

        $data = [
            'resetLink' => $reset_link,
            'translations' => $translations,
        ];

        $this->mailManager->send(
            'ResetPasswordMail',
            $data,
            $email,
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

        return [
            'success' => true,
            'client' => $client
        ];
    }

    public function registerClient(array $data, $translations): array {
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
            return [
                'success' => false,
                'errors' => $errors
            ];
        }

        $password = $data['password'];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $data['password'] = $hashedPassword;

        $client = new Client($data);

        $id = $this->clientRepository->insert($client);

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
        $errors = [];

        if($this->clientRepository->findByEmail($data['email'])) {
            $errors['emailExists'] = true;
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors
            ];
        }

        $client = new Client($data);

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
        $existingId = $this->clientRepository->findByEmail($data['email']);

        if (!$client) {
            return ['success' => false, 'error' => 'userNotFound'];
        }

        $validator = new ClientValidator('update');
        $errors = [];

        if(!$validator->validate($data)) {
            $errors = array_merge($errors, $validator->getErrors());
        }

        if ($existingId && $existingId !== $userId) {
            $errors['emailExists'] = true;
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $client->setId($userId);
        $client->setName($data['name']);
        $client->setSurname($data['surname']);
        $client->setEmail($data['email']);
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

    public function loginByGoogle(string $googleId, string $email): array {
        $client = $this->clientRepository->findByGoogleId($googleId);

if ($client) {
    $this->clientRepository->updateGoogleId(
        $client->getId(),
        $googleId
    );

    $this->registerSession($client->getId());
    $this->loginSession($client);

    return [
        'newUser' => false,
        'client' => $client
    ];
}

        $clientId = $this->clientRepository->findByEmail($email);

		
        if ($clientId) {
            $client = $this->clientRepository->accountDataFindById($clientId);
        }

if ($client) {
    $this->clientRepository->updateGoogleId(
        $client->getId(),
        $googleId
    );

    $this->registerSession($client->getId());
    $this->loginSession($client);

    return [
        'newUser' => false,
        'client' => $client
    ];
}

        return [
            'newUser' => true,
            'googleId' => $googleId,
            'email' => $email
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