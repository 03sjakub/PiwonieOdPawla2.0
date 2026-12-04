<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\LanguageManager;
use App\Managers\ClientManager;
use App\Managers\OrderManager;
use App\Managers\OrderItemsManager;
use App\Managers\PdfManager;

class UserController extends BaseController
{
    private ClientManager $clientManager;
    private OrderManager $orderManager;
    private OrderItemsManager $orderItemsManager;
    private PdfManager $pdfManager;

    public function __construct(
        \App\Core\Page $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        ClientManager $clientManager,
        OrderManager $orderManager,
        OrderItemsManager $orderItemsManager,
        PdfManager $pdfManager,
    ) {
        parent::__construct($page, $langManager, $currencyManager);

        $this->clientManager = $clientManager;
        $this->orderManager = $orderManager;
        $this->orderItemsManager = $orderItemsManager;
        $this->pdfManager = $pdfManager;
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
        }
    }

    private function showAccount() {
        if ($_SESSION['user']['userStatus'] < 1) redirect('glowna');

        if (!isset($_SESSION['user']['userId'])) redirect('logowanie');

        $countries = json_decode(
            file_get_contents(__DIR__ . '/../../Public/data/countries.json'),
            true
        );

        $sessionId = session_id();
        $result = $this->clientManager->findBySessionId($sessionId);

        $userId = $result->getUserId();

        $client = $this->clientManager->getLoggedClient($userId);

        if (!$client) redirect('glowna');

        $this->page->assets()->loadCss('Public/css/account.css');
        $this->page->assets()->loadJs('https://cdn.jsdelivr.net/npm/libphonenumber-js@1.12.27/bundle/libphonenumber-max.js');
        $this->page->assets()->loadJs('Public/js/registrationValidation.js');
        $this->page->assets()->loadJs('Public/js/account.js');
        $this->page->assets()->loadJs('Public/js/passwordChangeValidation.js');

        $formType = 'view';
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
                    }
                }
            } elseif(isset($_POST['editpassword'])) {
                $formType = 'editpassword';
            } elseif(isset($_POST['updatepassword'])) {
                $oldPassword = $_POST['password'];
                $newPassword = $_POST['newpassword'];
                $confirmPassword = $_POST['confirmpassword'];

                $resultUpdatePassword = $this->clientManager->changePassword($userId, $oldPassword, $newPassword, $confirmPassword);

                if ($resultUpdatePassword['success']) {
                    $this->page->assets()->addJsInline('window.passwordconfirm = true;');
                } else {
                    switch ($resultUpdatePassword['error']) {
                        case 'wrongOldPassword':
                            $this->page->assets()->addJsInline('window.wrongPassword = true;');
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

    private function showOrderHistory() {
        if ($_SESSION['user']['userStatus'] < 1) redirect('glowna');

        if (!isset($_SESSION['user']['userId'])) redirect('logowanie');

        $this->page->assets()->loadCss('Public/css/orderHistory.css');

        $sessionId = session_id();
        $result = $this->clientManager->findBySessionId($sessionId);

        $userId = $result->getUserId();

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

        $this->render("Pages/User/orderDetails.php", compact('order', 'productsResult'));
    }

    private function showPdf() {
        ob_start();
        if (!isset($_SESSION['user']['userId'])) redirect('logowanie');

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