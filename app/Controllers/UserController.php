<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\LanguageManager;
use App\Managers\ClientManager;
use App\Managers\OrderManager;
use App\Managers\OrderItemsManager;
use App\Managers\PdfManager;
use App\Managers\ShippingManager;

class UserController extends BaseController
{
    private ClientManager $clientManager;
    private OrderManager $orderManager;
    private OrderItemsManager $orderItemsManager;
    private PdfManager $pdfManager;
    private ShippingManager $shippingManager;

    public function __construct(
        \App\Core\Page $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        ClientManager $clientManager,
        OrderManager $orderManager,
        OrderItemsManager $orderItemsManager,
        PdfManager $pdfManager,
        ShippingManager $shippingManager,
    ) {
        parent::__construct($page, $langManager, $currencyManager);

        $this->clientManager = $clientManager;
        $this->orderManager = $orderManager;
        $this->orderItemsManager = $orderItemsManager;
        $this->pdfManager = $pdfManager;
        $this->shippingManager = $shippingManager;
    }

    public function handle(string $action) {
        switch ($action) {
            case 'konto':
                $this->showAccount();
                break;
            case "historiaZamowien":
                $this->showOrderHistory();
                break;
            case 'szczegolyZamowienia':
                $this->showOrderDetails();
                break;
            case 'generujPdf':
                $this->showPdf();
                break;
            case 'potwierdzEmail':
                $this->confirmEmail();
                break;
            case 'anulujEmail':
                $this->cancelEmail();
                break;
        }
    }

    private function showAccount() {
        if ($_SESSION['user']['userStatus'] < 1) redirect('glowna');

        if (!isset($_SESSION['user']['userId'])) redirect('logowanie');

        $countries = json_decode(
            file_get_contents(__DIR__ . '/../../Public/data/countries.json'),
            true
        );

        $userId = (int) $_SESSION['user']['userId'];

        $client = $this->clientManager->getLoggedClient($userId);

        if (!$client) redirect('glowna');

        $this->page->assets()->loadCss('Public/css/account.css');
        $this->page->assets()->loadJs('Public/vendor/libphonenumber/libphonenumber-max.js');
        $this->page->assets()->loadJs('Public/js/registrationValidation.js');
        $this->page->assets()->loadJs('Public/js/account.js');
        $this->page->assets()->loadJs('Public/js/passwordChangeValidation.js');

        $formType = 'view';

        if (!empty($_SESSION['app']['emailChanged'])) {
            $this->page->assets()->addJsInline('window.emailChanged = true;');
            unset($_SESSION['app']['emailChanged']);
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            if(isset($_POST['edit'])) {
                $formType = 'edit';
            } elseif (isset($_POST['update'])) {
                $postData = $_POST;
                $resultUpdate = $this->clientManager->updateClientData($userId, $postData);
                $client = $this->clientManager->getLoggedClient($userId);

                if ($resultUpdate['success']) {
                    $this->page->assets()->addJsInline('window.aktualizacjadanychT = true;');
                    $formType = 'view';
                } else {
                    $formType = 'edit';

                    if (isset($resultUpdate['errors']['emailExists'])) {
                        $this->page->assets()->addJsInline('window.emailExists = true;');
                    } else {
                        $this->page->assets()->addJsInline('window.aktualizacjadanychF = true;');
                    }
                }
            } elseif (isset($_POST['editemail']) && empty($_SESSION['user']['isGoogle'])) {
                $formType = 'editemail';
            } elseif (isset($_POST['updateemail']) && empty($_SESSION['user']['isGoogle'])) {
                $resultEmail = $this->clientManager->changeEmail(
                    $userId,
                    is_string($_POST['newEmail'] ?? null) ? $_POST['newEmail'] : '',
                    is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
                    $this->langManager->getTranslations()
                );

                if ($resultEmail['success']) {
                    $this->page->assets()->addJsInline('window.emailConfirmSent = true;');
                    $formType = 'view';
                } else {
                    $flag = match ($resultEmail['error']) {
                        'wrongPassword' => 'wrongPassword',
                        'tooManyAttempts' => 'tooManyPasswordAttempts',
                        'tooManyEmailChanges' => 'tooManyEmailChanges',
                        'emailExists' => 'emailTaken',
                        'sameEmail' => 'sameEmail',
                        'mailFailed' => 'mailFailed',
                        default => 'invalidEmail',
                    };
                    $this->page->assets()->addJsInline('window.' . $flag . ' = true;');
                    $formType = 'editemail';
                }
            } elseif(isset($_POST['editpassword'])) {
                $formType = 'editpassword';
            } elseif(isset($_POST['updatepassword'])) {
                $oldPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                $newPassword = is_string($_POST['newpassword'] ?? null) ? $_POST['newpassword'] : '';
                $confirmPassword = is_string($_POST['confirmpassword'] ?? null) ? $_POST['confirmpassword'] : '';

                $resultUpdatePassword = $this->clientManager->changePassword($userId, $oldPassword, $newPassword, $confirmPassword);

                if ($resultUpdatePassword['success']) {
                    $this->page->assets()->addJsInline('window.passwordconfirm = true;');
                } else {
                    switch ($resultUpdatePassword['error']) {
                        case 'wrongOldPassword':
                            $this->page->assets()->addJsInline('window.wrongPassword = true;');
                            break;
                        case 'tooManyAttempts':
                            $this->page->assets()->addJsInline('window.tooManyPasswordAttempts = true;');
                            break;
                        case 'passwordMismatch':
                            $this->page->assets()->addJsInline('window.diffrentpassword = true;');
                            break;
                        case 'weakPassword':
                            $this->page->assets()->addJsInline('window.weakPassword = true;');
                            break;
                    }
                }

                $formType = 'editpassword';
            }
        }

        $isGoogle = $_SESSION['user']['isGoogle'] ?? false;

        $this->page->setTitleKey("account.title");

        $this->render("Pages/User/account.php", compact('formType', 'client', 'countries', 'isGoogle'));
    }

    private function confirmEmail(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
            $pendingEmail = $this->clientManager->getPendingEmailByToken($token);

            if ($pendingEmail === null) {
                redirect('logowanie', ['wrongLink' => 1]);
            }

            $this->page->assets()->loadCss('Public/css/resetPassword.css');
            $this->page->setTitleKey('emailChangeMail.confirm_heading');
            $this->render('Pages/User/confirmEmail.php', compact('token', 'pendingEmail'));
            return;
        }

        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
        $result = $this->clientManager->confirmEmailChange($token, $this->langManager->getTranslations());

        if (!$result['success']) {
            redirect('logowanie', [$result['error'] === 'emailExists' ? 'emailTaken' : 'wrongLink' => 1]);
        }

        if ((int) ($_SESSION['user']['userId'] ?? 0) === $result['userId']) {
            $_SESSION['app']['emailChanged'] = true;
            redirect('konto');
        }

        redirect('logowanie', ['emailChanged' => 1]);
    }

    private function cancelEmail(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
            $request = $this->clientManager->getCancelEmailRequest($token);

            if ($request === null) {
                redirect('logowanie', ['wrongLink' => 1]);
            }

            $pendingEmail = (string) $request->getPendingEmail();

            $this->page->assets()->loadCss('Public/css/resetPassword.css');
            $this->page->setTitleKey('emailChangeMail.cancel_heading');
            $this->render('Pages/User/cancelEmail.php', compact('token', 'pendingEmail'));
            return;
        }

        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';

        if (!$this->clientManager->cancelEmailChange($token, $this->langManager->getTranslations())) {
            redirect('logowanie', ['wrongLink' => 1]);
        }

        redirect('logowanie', ['emailChangeCancelled' => 1]);
    }

    private function showOrderHistory() {
        if ($_SESSION['user']['userStatus'] < 1) redirect('glowna');

        if (!isset($_SESSION['user']['userId'])) redirect('logowanie');

        $this->page->assets()->loadCss('Public/css/orderHistory.css');

        $userId = (int) $_SESSION['user']['userId'];

        $orders = $this->orderManager->getAllUserOrders($userId);

        $this->page->setTitleKey("orders_history.title");

        $this->render("Pages/User/orderHistory.php", compact('orders'));
    }

    private function showOrderDetails() {
        if ($_SESSION['user']['userStatus'] < 1) redirect('glowna');

        if (!isset($_SESSION['user']['userId'])) redirect('logowanie');


        $order = $this->findOwnOrder();

        $this->page->assets()->loadCss('Public/css/orderDetails.css');

        $productsResult = $this->orderItemsManager->getOrderItemsByOrderId($order->getId());

        $this->page->setTitleKey("order_details.title");

        $shipment = $this->shippingManager->getShipment($order->getId());

        $this->render("Pages/User/orderDetails.php", compact('order', 'productsResult', 'shipment'));
    }

    private function showPdf() {
        ob_start();
        if (!isset($_SESSION['user']['userId']) || ($_SESSION['user']['userStatus'] ?? 0) < 1) redirect('logowanie');

        $order = $this->findOwnOrder();

        $this->pdfManager->generate($order->getId());
        ob_end_clean();
    }

    private function findOwnOrder(): \App\Entities\Order
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $order = $id ? $this->orderManager->getOrder($id) : null;

        $isAdmin = ($_SESSION['user']['userStatus'] ?? 0) >= 2;

        if (!$order) {
            redirect($isAdmin ? 'orders' : 'historiaZamowien');
        }

        if (!$isAdmin && $order->getClientId() !== (int) $_SESSION['user']['userId']) {
            redirect('historiaZamowien');
        }

        return $order;
    }
}