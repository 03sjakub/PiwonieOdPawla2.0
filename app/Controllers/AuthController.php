<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Helpers\SessionHelper;
use App\Managers\ClientManager;
use Google\Client;
use Google\Service\Oauth2;

class AuthController extends BaseController
{
    private ClientManager $clientManager;

    public function __construct(
        \App\Core\Page $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $cart,
        ClientManager $clientManager
    ) {
        parent::__construct($page, $langManager, $cart);

        $this->clientManager = $clientManager;
    }

    public function handle(string $action) {
        switch ($action) {
            case 'rejestracja':
                $this->register();
                break;
            case "logowanie":
                $this->login();
                break;
            case "googleAuth":
                $this->googleAuth();
                break;
            case "googleCallback":
                $this->googleCallback();
                break;
            case 'resetPassword':
                $this->resetPassword();
                break;
            case 'odblokujLogowanie':
                $this->unlockLogin();
                break;
            case 'wyloguj':
                $this->logout();
                break;
        }
    }

    private function register(): void {
        $formData = $_POST;

        if (isset($_SESSION['googleRegister']) && time() - (int) ($_SESSION['googleRegister']['createdAt'] ?? 0) > ClientManager::GOOGLE_REGISTER_SECONDS) {
            unset($_SESSION['googleRegister'], $_SESSION['after_google_login']);
            redirect('logowanie', ['googleExpired' => 1]);
        }

        $isGoogleRegister = isset($_SESSION['googleRegister']);

        if (isset($_GET['orderProcess']) && $_GET['orderProcess'] === '1') {
            $_SESSION['orderProcess'] = true;
        }

        $orderProcess = $_SESSION['orderProcess'] ?? false;

        $redirect = $orderProcess
            ? 'DoP'
            : ($_SESSION['after_google_login'] ?? 'zamow');

        if ($isGoogleRegister && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['formAction'] ?? '') === 'cancelGoogleRegister') {
            $fromCheckout = $orderProcess || ($_SESSION['after_google_login'] ?? '') === 'DoP';

            unset($_SESSION['googleRegister']);
            unset($_SESSION['after_google_login']);
            unset($_SESSION['orderProcess']);

            redirect($fromCheckout ? 'LoR' : 'logowanie');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['formAction'] ?? '') === 'register') {
            $postData = $_POST;

            if ($isGoogleRegister) {
                $postData['googleId'] = $_SESSION['googleRegister']['googleId'];
                $postData['email'] = $_SESSION['googleRegister']['email'];

                $result = $this->clientManager->registerGoogleClient(
                    $postData,
                    $this->getTranslations()
                );

            } else {
                $result = $this->clientManager->registerClient(
                    $postData,
                    $this->getTranslations()
                );
            }

            if ($result['success']) {
                unset($_SESSION['googleRegister']);
                unset($_SESSION['after_google_login']);
                unset($_SESSION['orderProcess']);

                $_SESSION['app']['createAccount'] = true;

                redirect($redirect);
            } else {
                $errors = $result['errors'];

                $jsInline = [];

                if (isset($errors['loginExists'])) {
                    $jsInline[] = 'window.loginExists = true;';
                }

                if (isset($errors['emailExists'])) {
                    $jsInline[] = 'window.emailExists = true;';
                }

                if (isset($errors['tooManyRegistrations'])) {
                    $jsInline[] = 'window.tooManyRegistrations = true;';
                }

                if ($jsInline) {
                    $this->page->assets()->addJsInline(
                        implode("\n", $jsInline)
                    );
                }
            }
        }

        $this->page->assets()->loadCss('Public/css/registration.css');
        $this->page->assets()->loadJs(
            'Public/vendor/libphonenumber/libphonenumber-max.js'
        );
        $this->page->assets()->loadJs('Public/js/registrationValidation.js');
        $this->page->assets()->loadJs('Public/js/registration.js');

        if ($isGoogleRegister) {
            $this->page->setTitleKey("registration.add_account_data");
        } else {
            $this->page->setTitleKey('registration.title');
        }

        $this->render('Pages/Auth/registration.php', [
            'isGoogleRegister' => $isGoogleRegister,
            'googleData' => $_SESSION['googleRegister'] ?? null,
            'formData' => $formData
        ]);
    }
    private function login(): void {
        if(isset($_SESSION['app']['passwordconfirm'])) {
            $this->page->assets()->addJsInline('window.passwordconfirm = true;');
            unset($_SESSION['app']['passwordconfirm']);
        }

        $toasts = ['wrongLink', 'emptytoken', 'sendMail', 'emailChanged', 'emailTaken', 'googleExpired', 'emailChangeCancelled'];
        foreach ($toasts as $key) {
            if (isset($_GET[$key])) {
                $this->page->assets()->addJsInline("window.$key = true;");
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgotPassword']) && isset($_POST['email']))
        {
            $email = trim(post_string('email'));

            $this->clientManager->requestPasswordReset(
                $email,
                $this->getTranslations()
            );

            $this->page->assets()->addJsInline('window.sendMail = true;');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
            $login = post_string('login');
            $password = post_string('password');

            $client = $this->clientManager->login($login, $password, $this->getTranslations());
            $error = SessionHelper::getLoginError();

            if ($error === 'invalid') {
                $this->page->assets()->addJsInline('window.wrongLogin = true;');
            }  elseif ($error === 'blocked') {
                $this->page->assets()->addJsInline('window.tooManyAttempts = true;');
            }  elseif ($error === 'accountBlocked') {
                $this->page->assets()->addJsInline('window.accountBlocked = true;');
            }

            if ($client) {
                $_SESSION['user']['zalogowany'] = true;
                redirect('zamow');
            }
        }

        $this->page->assets()->loadCss('Public/css/login.css');
        $this->page->assets()->loadJs('Public/js/loginValidation.js');
        $this->page->assets()->loadJs('Public/js/resetPassword.js');

        $this->page->setTitleKey("login.title");

        $this->render('Pages/Auth/login.php');
    }

    private function unlockLogin(): void {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';

        if ($token === '') {
            redirect('logowanie', ['wrongLink' => 1]);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unlock'])) {
            if ($this->clientManager->unlockLogin($token)) {
                redirect('zamow');
            }

            redirect('logowanie', ['wrongLink' => 1]);
        }

        $this->page->assets()->loadCss('Public/css/login.css');
        $this->page->setTitleKey('loginUnlock.title');

        $this->render('Pages/Auth/unlockLogin.php');
    }

    private function resetPassword(): void {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';

        if ($token === '') redirect('logowanie', ['emptytoken' => 1]);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgotpassword'])) {
            $newPassword = is_string($_POST['newpassword'] ?? null) ? $_POST['newpassword'] : '';
            $confirmPassword = is_string($_POST['confirmpassword'] ?? null) ? $_POST['confirmpassword'] : '';

            $result = $this->clientManager->resetPasswordByToken($token, $newPassword, $confirmPassword);
            if ($result['success']) {
                $_SESSION['app']['passwordconfirm'] = true;
                redirect('logowanie');
            } else {
                switch ($result['error']) {
                    case 'wrongLink':
                        redirect('logowanie', ['wrongLink' => 1]);
                    case 'googleAccount':
                        redirect('logowanie', ['googleaccount' => 1]);
                    case 'passwordMismatch':
                        $this->page->assets()->addJsInline('window.diffrentpassword = true;');
                        break;
                    case 'weakPassword':
                        $this->page->assets()->addJsInline('window.weakPassword = true;');
                        break;
                }
            }
        }

        $client = $this->clientManager->getClientByResetToken($token);

        if (!$client) {
            redirect('logowanie', ['wrongLink' => 1]);
        }

        if (!empty($client->getGoogleId())) {
            redirect('logowanie', ['googleaccount' => 1]);
        }

        $this->page->assets()->loadCss('Public/css/resetPassword.css');
        $this->page->assets()->loadJs('Public/js/resetPassword.js');

        $this->page->setTitleKey('login.forgot_title');

        $this->render('Pages/Auth/resetPassword.php', compact('token'));

    }

    private function logout(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->clientManager->logout();
        }

        redirect('glowna');
    }

    private function googleAuth(): void
    {
        if (isset($_GET['redirect']) && $_GET['redirect'] === 'checkout') {
            $_SESSION['after_google_login'] = 'DoP';
        } else {
            $_SESSION['after_google_login'] = 'zamow';
        }


        $client = new Client();

        $client->setClientId(getenv("GOOGLE_CLIENT_ID"));
        $client->setClientSecret(getenv("GOOGLE_CLIENT_SECRET"));
        $client->setRedirectUri(getenv("GOOGLE_REDIRECT_URI"));

        $client->addScope('email');
        $client->addScope('profile');

        $state = bin2hex(random_bytes(16));
        $_SESSION['google_oauth_state'] = $state;
        $client->setState($state);

        header('Location: ' . $client->createAuthUrl());
        exit;
    }

    private function googleCallback(): void
    {
        $expectedState = $_SESSION['google_oauth_state'] ?? '';
        unset($_SESSION['google_oauth_state']);

        if (!isset($_GET['code'], $_GET['state']) || $expectedState === '' || !hash_equals($expectedState, (string) $_GET['state'])) {
            redirect('logowanie');
        }

        $client = new \Google\Client();
        $client->setClientId(getenv('GOOGLE_CLIENT_ID'));
        $client->setClientSecret(getenv('GOOGLE_CLIENT_SECRET'));
        $client->setRedirectUri(getenv('GOOGLE_REDIRECT_URI'));

        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

        if (isset($token['error'])) {
            redirect('logowanie');
        }

        $client->setAccessToken($token);

        $oauth = new \Google\Service\Oauth2($client);
        $googleUser = $oauth->userinfo->get();

        if (!$googleUser->getVerifiedEmail()) {
            redirect('logowanie');
        }

        $googleId = $googleUser->id;
        $email = $googleUser->email;

        $result = $this->clientManager->loginByGoogle($googleId, $email);

        if ($result['newUser']) {
            $_SESSION['googleRegister'] = [
                'googleId' => $googleId,
                'email' => $email,
                'createdAt' => time()
            ];

            redirect('rejestracja');

        } else {
            $redirect = $_SESSION['after_google_login'] ?? 'zamow';

            unset($_SESSION['after_google_login']);

            redirect($redirect);
            exit;
        }
    }
}