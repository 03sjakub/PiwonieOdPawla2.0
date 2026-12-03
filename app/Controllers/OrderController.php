<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\MenuInterface;
use App\Core\OrderMenuManager;
use App\Core\ShoppingCartManager;
use App\Helpers\SessionHelper;
use App\Managers\ClientManager;

class OrderController extends BaseController
{
    protected OrderMenuManager $orderMenuManager;
    private ShoppingCartManager $shoppingCartManager;
    private ClientManager $clientManager;

    public function __construct(
        \App\Core\Page $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        ShoppingCartManager $shoppingCartManager,
        OrderMenuManager $menuManager,
        ClientManager $clientManager
    ) {
        parent::__construct($page, $langManager, $currencyManager);

        $this->shoppingCartManager = $shoppingCartManager;
        $this->orderMenuManager = $menuManager;
        $this->clientManager = $clientManager;
    }

    public function handle(string $action): void
    {
        $this->orderMenuManager->setStep($action);
        $isLogged = $_SESSION['user']['zalogowany'] ?? false;

        $this->orderMenuManager->setLoggedIn($isLogged);

        switch ($action) {
            case 'zamowienie':
                $this->showYourOrder();
                break;
            case 'LoR':
                $this->showLoginOrRegisterPage();
                break;
            case 'DoP':
                $this->showDeliveryAndPayments();
                break;
            case 'podsumowanie':
                $this->showSummary();
                break;
            case 'ajaxValidateOrder':
                $this->ajaxValidateOrder();
                break;
            case 'ajaxUpdateCart':
                $this->ajaxUpdateCart();
                break;
            case 'ajaxAddToCart':
                $this->ajaxAddToCart();
                break;
            case 'ajaxClearCart':
                $this->ajaxClearCart();
                break;
        }
    }

    private function showYourOrder(): void
    {
        $this->page->assets()->loadCss('Public/css/yourOrder.css');
        $this->page->assets()->loadJs('Public/js/yourOrder.js');

        if (empty($_SESSION['app']['koszyk']['items'])) {
            redirect('glowna');
        }

        $this->page->setTitleKey('your_order.title');

        $result = $this->shoppingCartManager->validateCart(
            $_SESSION['app']['koszyk'],
            $this->getTranslations()
        );

        $_SESSION['app']['koszyk'] = $result['cart'];

        $items = $result['cart']['items'];
        $totalPLN = $result['cart']['totalPricePLN'];
        $totalEUR = $result['cart']['totalPriceEUR'];

        $komunikaty = $result['messages'] ?? [];

        $isLogged = $_SESSION['user']['zalogowany'] ?? false;

        $this->render(
            "Pages/OrderProcess/yourOrder.php",
            compact('items', 'totalPLN', 'totalEUR', 'isLogged', 'komunikaty')
        );
    }

    private function showLoginOrRegisterPage(): void {
        $this->page->assets()->loadCss('Public/css/loginOrRegister.css');
        $this->page->assets()->loadJs('Public/js/loginValidation.js');

        if ($_SESSION['user']['zalogowany'] ?? false) {
            redirect('DoP');
        }

        if (empty($_SESSION['app']['koszyk']['items'])) redirect('glowna');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgotPassword']) && isset($_POST['email'])) {
            $result = $this->clientManager->requestPasswordReset(
                trim($_POST['email']),
                $this->getTranslations()
            );

            if (!empty($result['googleAccount'])) {
                $this->page->assets()->addJsInline('window.googleAccount = true;');
            } elseif ($result['success']) {
                $this->page->assets()->addJsInline('window.sendMail = true;');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
            $login = $_POST['login'] ?? '';
            $password = $_POST['password'] ?? '';

            $client = $this->clientManager->login($login, $password);
            $error = SessionHelper::getLoginError();

            switch ($error) {
                case 'username':
                    $this->page->assets()->addJsInline('window.wrongLoginUsername = true;');
                    break;
                case 'password':
                    $this->page->assets()->addJsInline('window.wrongLoginPassword = true;');
                    break;
            }

            if ($client) {
                $_SESSION['user']['zalogowany'] = true;
                redirect('DoP');
            }
        }

        $this->page->setTitleKey('LoR.title');

        $this->render("Pages/OrderProcess/loginOrRegister.php");
    }

    private function showDeliveryAndPayments(): void {
        $this->page->assets()->loadCss('Public/css/deliveryPayment.css');
        $this->page->assets()->loadJs('https://cdn.jsdelivr.net/npm/libphonenumber-js@1.12.27/bundle/libphonenumber-max.js');
        $this->page->assets()->loadJs('Public/js/registrationValidation.js');
        $this->page->assets()->loadJs('https://furgonetka.pl/js/dist/map/map.js');
        $this->page->assets()->loadJs('Public/js/deliveryPayment.js');

        if (empty($_SESSION['app']['koszyk']['items'])) redirect('glowna');

        $userId = $_SESSION['user']['userId'] ?? null;
        if (!empty($_SESSION['app']['dostawa'])) {
            $dane = $_SESSION['app']['dostawa'];
        } elseif ($userId) {
            $clientData = $this->clientManager->getLoggedClient($userId);
            $dane = [
                'name' => $clientData->getName(),
                'surname' => $clientData->getSurname(),
                'country' => $clientData->getCountry(),
                'street' => $clientData->getStreet(),
                'houseNumber' => $clientData->getHouseNumber(),
                'zipCode' => $clientData->getZipCode(),
                'city' => $clientData->getCity(),
                'email' => $clientData->getEmail(),
                'phoneNumber' => $clientData->getPhoneNumber(),
            ];
        } else {
            $dane = [
                'name' => '',
                'surName' => '',
                'country' => '',
                'street' => '',
                'houseNumber' => '',
                'zipCode' => '',
                'city' => '',
                'email' => '',
                'phoneNumber' => ''
            ];
        }

        if (    $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dop_form'])) {
            $_SESSION['app']['dostawa'] = [
                'name' => isset($_POST['name']) ? $_POST['name'] : '',
                'surname' => isset($_POST['surname']) ? $_POST['surname'] : '',
                'country' => isset($_POST['country']) ? $_POST['country'] : '',
                'street' => isset($_POST['street']) ? $_POST['street'] : '',
                'houseNumber' => isset($_POST['houseNumber']) ? $_POST['houseNumber'] : '',
                'apartmentNumber' => isset($_POST['apartmentNumber']) ? $_POST['apartmentNumber'] : '',
                'zipCode' => isset($_POST['zipCode']) ? $_POST['zipCode'] : '',
                'city' => isset($_POST['city']) ? $_POST['city'] : '',
                'email' => isset($_POST['email']) ? $_POST['email'] : '',
                'phoneNumber' => isset($_POST['phoneNumber']) ? $_POST['phoneNumber'] : '',
                'countryCode' => isset($_POST['countryCode']) ? $_POST['countryCode'] : ''
            ];

            $_SESSION['app']['deliveryMethod'] = isset($_POST['deliveryMethod']) ? $_POST['deliveryMethod'] : '';
            $_SESSION['app']['paymentMethod'] = isset($_POST['paymentMethod']) ? $_POST['paymentMethod'] : '';
            redirect('podsumowanie');
        }

        $this->page->setTitleKey('DoP.title');

        $this->render("Pages/OrderProcess/deliveryPayment.php", compact('dane'));

    }

    private function showSummary(): void {
        $this->page->assets()->loadCss('Public/css/summary.css');
        $this->page->assets()->loadJs('Public/js/summary.js');

        if (empty($_SESSION['app']['koszyk']['items']) || empty($_SESSION['app']['dostawa'])) redirect('glowna');

        $pricing = $this->calculatePricing();

        $this->setPageData($pricing);

        $this->page->setTitleKey('summary.title');

        $this->render(
            "Pages/OrderProcess/summary.php",
            [
                'additional_fee' => $pricing['additionalFee'],
                'deliveryCost' => $pricing['deliveryCost'],
            ]
        );
    }

    public function ajaxAddToCart(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $item = [
            'peonyId' => $_POST['peonyId'],
            'title' => $_POST['title'],
            'pricePLN' => (float)$_POST['pricePLN'],
            'priceEUR' => (float)$_POST['priceEUR'],
            'quantity' => (int)$_POST['quantity'],
            'availableStock' => (int)$_POST['availableStock'],
            'imagePath' => $_POST['imagePath']
        ];

        if (!isset($_SESSION['app']['koszyk'])) {

            $_SESSION['app']['koszyk'] = [
                'items' => [],
                'totalPricePLN' => 0,
                'totalPriceEUR' => 0
            ];
        }

        $found = false;

        foreach ($_SESSION['app']['koszyk']['items'] as &$cartItem) {

            if ($cartItem['peonyId'] == $item['peonyId']) {

                $cartItem['quantity'] += $item['quantity'];

                $found = true;

                break;
            }
        }

        if (!$found) {

            $_SESSION['app']['koszyk']['items'][] = $item;
        }

        $result = $this->shoppingCartManager->validateCart(
            $_SESSION['app']['koszyk'],
            $this->getTranslations()
        );

        $_SESSION['app']['koszyk'] = $result['cart'];

        echo json_encode([
            'success' => true,
            'cart' => $result['cart']
        ]);

        exit;
    }

    public function ajaxUpdateCart(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SESSION['app']['koszyk'])) {
            echo json_encode([
                'success' => false,
                'message' => 'No cart'
            ]);
            exit;
        }

        $peonyId = $_POST['peonyId'] ?? null;
        $quantity = (int)($_POST['quantity'] ?? 1);

        if ($peonyId === null) {
            echo json_encode(['success' => false]);
            exit;
        }

        $koszyk = $_SESSION['app']['koszyk'];

        foreach ($koszyk['items'] as $key => &$item) {

            if ($item['peonyId'] == $peonyId) {

                if ($quantity <= 0) {

                    unset($koszyk['items'][$key]);

                } else {

                    $item['quantity'] = $quantity;
                }

                break;
            }
        }

        $koszyk['items'] = array_values($koszyk['items']);

        if (empty($koszyk['items'])) {

            $_SESSION['app']['koszyk'] = [
                'items' => [],
                'totalPricePLN' => 0,
                'totalPriceEUR' => 0
            ];

            echo json_encode([
                'success' => true,
                'cart' => $_SESSION['app']['koszyk'],
                'totalPLN' => 0,
                'totalEUR' => 0
            ]);

            exit;
        }

        $result = $this->shoppingCartManager->validateCart(
            $koszyk,
            $this->getTranslations()
        );

        $_SESSION['app']['koszyk'] = $result['cart'];

        echo json_encode([
            'success' => true,
            'cart' => $result['cart'],
            'messages' => $result['messages'] ?? [],
            'totalPLN' => $result['cart']['totalPricePLN'],
            'totalEUR' => $result['cart']['totalPriceEUR']
        ]);

        exit;
    }

    public function ajaxClearCart(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $_SESSION['app']['koszyk'] = [
            'items' => [],
            'totalPricePLN' => 0,
            'totalPriceEUR' => 0
        ];

        echo json_encode([
            'success' => true,
            'cart' => $_SESSION['app']['koszyk']
        ]);

        exit;
    }

    public function ajaxValidateOrder(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SESSION['app']['koszyk'])) {
            echo json_encode([
                'success' => false
            ]);
            exit;
        }

        $forceOrder = isset($_POST['forceOrder']);

        if ($forceOrder) {
            echo json_encode([
                'success' => true
            ]);
            exit;
        }

        $result = $this->shoppingCartManager->validateCart(
            $_SESSION['app']['koszyk'],
            $this->getTranslations()
        );

        $_SESSION['app']['koszyk'] = $result['cart'];

        echo json_encode([
            'success' => true,
            'hasChanges' => !empty($result['messages']),
            'messages' => $result['messages'],
            'cart' => $result['cart']
        ]);

        exit;
    }

    private function calculatePricing(): array
    {
        $deliveryCost = $this->getDeliveryCost();
        $additionalFee = $this->getAdditionalFee();

        $currency = $_SESSION['user']['currency'];
        $cart = $_SESSION['app']['koszyk'];

        if ($currency === 'PLN') {
            $productsPrice = $cart['totalPricePLN'];
            $fullPrice = $productsPrice + $deliveryCost + $additionalFee;

            return [
                'currency' => 'PLN',
                'productsPrice' => $productsPrice,
                'deliveryCost' => $deliveryCost,
                'additionalFee' => $additionalFee,
                'fullPrice' => $fullPrice
            ];
        }

        $productsPrice = $cart['totalPriceEUR'];
        $fullPrice = $productsPrice + $deliveryCost + $additionalFee;

        return [
            'currency' => 'EUR',
            'productsPrice' => $productsPrice,
            'deliveryCost' => $deliveryCost,
            'additionalFee' => $additionalFee,
            'fullPrice' => $fullPrice
        ];
    }

    private function getDeliveryCost(): int
    {
        if (!isset(
            $_SESSION['app']['deliveryMethod'],
            $_SESSION['user']['currency'],
            $_SESSION['app']['dostawa']['country']
        )) {
            return 0;
        }

        $delivery = $_SESSION['app']['deliveryMethod'];
        $currency = $_SESSION['user']['currency'];
        $country = $_SESSION['app']['dostawa']['country'];

        if ($delivery === 'own_pickup') {
            return 0;
        }

        if ($currency === 'PLN') {
            return $country === 'PL' ? 22 : 85;
        }

        if ($currency === 'EUR') {
            return $country === 'PL' ? 6 : 20;
        }

        return 0;
    }

    private function getAdditionalFee(): int
    {
        if (!isset(
            $_SESSION['app']['paymentMethod'],
            $_SESSION['app']['deliveryMethod'],
            $_SESSION['app']['dostawa']['country'],
            $_SESSION['user']['currency']
        )) {
            return 0;
        }

        $payment = $_SESSION['app']['paymentMethod'];
        $delivery = $_SESSION['app']['deliveryMethod'];
        $country = $_SESSION['app']['dostawa']['country'];
        $currency = $_SESSION['user']['currency'];

        if (
            $payment === 'cash_on_delivery' &&
            $delivery === 'dpd' &&
            $country === 'PL'
        ) {
            return $currency === 'PLN' ? 8 : 2;
        }

        return 0;
    }

    private function setPageData(array $pricing): void
    {
        $_SESSION['app']['deliveryCost'] = $pricing['deliveryCost'] + $pricing['additionalFee'];
        $_SESSION['app']['totalProductsPrice'] = $pricing['productsPrice'];

        if ($pricing['currency'] === 'PLN') {
            $_SESSION['app']['fullPricePLN'] = $pricing['fullPrice'];
        } else {
            $_SESSION['app']['fullPriceEUR'] = $pricing['fullPrice'];
        }
    }

    private function updateQuantity(): void
    {
        if (!isset($_POST['produkt_index'])) return;

        $index = (int)$_POST['produkt_index'];

        if(isset($_SESSION['app']['koszyk']['items'][$index])) {
            $newQuantity = $_POST['newQuantity'] === 'custom' ? (int)$_POST['customQuantity'] : (int)$_POST['newQuantity'];

            if ($newQuantity >= 1) {
                $_SESSION['app']['koszyk']['items'][$index]['quantity'] = $newQuantity;
            } else {
                unset($_SESSION['app']['koszyk']['items'][$index]);
                $_SESSION['app']['koszyk']['items'] = array_values($_SESSION['app']['koszyk']['items']);
            }

            $totalPricePLN = 0;
            $totalPriceEUR = 0;
            foreach ($_SESSION['app']['koszyk']['items'] as $produkt) {
                $totalPricePLN += $produkt['pricePLN'] * $produkt['quantity'];
                $totalPriceEUR += $produkt['priceEUR'] * $produkt['quantity'];
            }
            $_SESSION['app']['koszyk']['totalPricePLN'] = $totalPricePLN;
            $_SESSION['app']['koszyk']['totalPriceEUR'] = $totalPriceEUR;

            redirect('zamowienie');
        }
    }

    protected function getMenuManager(): MenuInterface
    {
        return $this->orderMenuManager;
    }

    protected function shouldShowCart(): bool
    {
        return false;
    }
}