<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Helpers\Price;
use App\Core\MenuInterface;
use App\Core\OrderMenuManager;
use App\Core\OrderPricing;
use App\Core\ShoppingCartManager;
use App\Helpers\SessionHelper;
use App\Managers\ClientManager;
use App\Managers\CountryManager;
use App\Validator\DeliveryFormValidator;

class OrderController extends BaseController
{
    public const MAX_CART_QUANTITY = 999;
    protected OrderMenuManager $orderMenuManager;
    private ShoppingCartManager $shoppingCartManager;
    private ClientManager $clientManager;
    private OrderPricing $orderPricing;
    private CountryManager $countryManager;

    public function __construct(
        \App\Core\Page $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        ShoppingCartManager $shoppingCartManager,
        OrderMenuManager $menuManager,
        ClientManager $clientManager,
        OrderPricing $orderPricing,
        CountryManager $countryManager
    ) {
        parent::__construct($page, $langManager, $currencyManager);

        $this->orderPricing = $orderPricing;
        $this->countryManager = $countryManager;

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

        $pendingMessages = $_SESSION['app']['cartMessages'] ?? [];
        unset($_SESSION['app']['cartMessages']);

        if (empty($_SESSION['app']['koszyk']['items']) && empty($pendingMessages)) {
            redirect('glowna');
        }

        $this->page->setTitleKey('your_order.title');

        $result = $this->shoppingCartManager->validateCart(
            $_SESSION['app']['koszyk'] ?? ['items' => []],
            $this->getTranslations()
        );

        $_SESSION['app']['koszyk'] = $result['cart'];

        $items = $result['cart']['items'];
        $totalPLN = $result['cart']['totalPricePLN'];
        $totalEUR = $result['cart']['totalPriceEUR'];

        $komunikaty = array_merge($pendingMessages, $result['messages'] ?? []);

        $isLogged = $_SESSION['user']['zalogowany'] ?? false;

        if (isset($_GET['dalej'])) {
            if ($komunikaty) {
                $_SESSION['app']['cartMessages'] = $komunikaty;
                redirect('zamowienie');
            }

            redirect($isLogged ? 'DoP' : 'LoR');
        }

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
            $this->clientManager->requestPasswordReset(
                trim(post_string('email')),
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
                redirect('DoP');
            }
        }

        $this->page->setTitleKey('LoR.title');

        $this->render("Pages/OrderProcess/loginOrRegister.php");
    }

    private function showDeliveryAndPayments(): void {
        $this->page->assets()->loadCss('Public/css/deliveryPayment.css');
        $this->page->assets()->loadJs('Public/vendor/libphonenumber/libphonenumber-max.js');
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
                'apartmentNumber' => $clientData->getApartmentNumber() ?? '',
                'zipCode' => $clientData->getZipCode(),
                'city' => $clientData->getCity(),
                'email' => $clientData->getEmail(),
                'phoneNumber' => $clientData->getPhoneNumber(),
                'countryCode' => $clientData->getCountryCode() ?: '+48',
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

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dop_form'])) {
            $posted = [];

            foreach (array_keys(DeliveryFormValidator::MAX_LENGTHS) as $field) {
                $posted[$field] = trim((string)($_POST[$field] ?? ''));
            }

            $deliveryMethod = (string)($_POST['deliveryMethod'] ?? '');
            $paymentMethod = (string)($_POST['paymentMethod'] ?? '');
            $parcelPoint = DeliveryFormValidator::parcelPoint($_POST['parcelPointCode'] ?? null, $_POST['parcelPointName'] ?? null);
            $parcelPointValid = $deliveryMethod !== 'inpost' || $parcelPoint !== null;

            if ($parcelPointValid && DeliveryFormValidator::isValid($posted, $deliveryMethod, $paymentMethod)) {
                $_SESSION['app']['dostawa'] = $posted;
                $_SESSION['app']['dostawaOwner'] = (int) ($_SESSION['user']['userId'] ?? 0);
                $_SESSION['app']['deliveryMethod'] = $deliveryMethod;
                $_SESSION['app']['paymentMethod'] = $paymentMethod;

                if ($deliveryMethod === 'inpost') {
                    $_SESSION['app']['parcelPoint'] = $parcelPoint;
                } else {
                    unset($_SESSION['app']['parcelPoint']);
                }

                redirect('podsumowanie');
            }

            $dane = $posted;
            $dane['parcelPoint'] = $parcelPoint;
            $this->page->assets()->addJsInline('window.aktualizacjadanychF = true;');
        }

        $this->page->setTitleKey('DoP.title');

        $this->render("Pages/OrderProcess/deliveryPayment.php", compact('dane'));

    }

    private function showSummary(): void {
        $this->page->assets()->loadCss('Public/css/summary.css');
        $this->page->assets()->loadJs('Public/js/summary.js');

        if (empty($_SESSION['app']['koszyk']['items']) || empty($_SESSION['app']['dostawa'])) redirect('glowna');

        $pricing = $this->orderPricing->calculate($_SESSION);

        $this->orderPricing->storeInSession($pricing);

        if (!empty($_SESSION['app']['orderLimit'])) {
            unset($_SESSION['app']['orderLimit']);
            $this->page->assets()->addJsInline('window.orderLimit = true;');
        }

        if (!empty($_SESSION['app']['totalChanged'])) {
            unset($_SESSION['app']['totalChanged']);
            $this->page->assets()->addJsInline('window.totalChanged = true;');
        }

        if (!empty($_SESSION['app']['orderFailed'])) {
            unset($_SESSION['app']['orderFailed']);
            $this->page->assets()->addJsInline('window.orderFailed = true;');
        }

        $this->page->setTitleKey('summary.title');

        $this->render(
            "Pages/OrderProcess/summary.php",
            [
                'additional_fee' => $pricing['additionalFee'],
                'deliveryCost' => $pricing['deliveryCost'],
                'shownTotal' => Price::shown($pricing['fullPrice'], $pricing['currency']),
                'countryName' => $this->countryManager->getCountryName(
                    $_SESSION['app']['dostawa']['country'],
                    $this->langManager->getLanguage()
                ),
            ]
        );
    }

    public function ajaxAddToCart(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $peonyId = (int)($_POST['peonyId'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);

        if ($peonyId < 1 || $quantity < 1 || $quantity > self::MAX_CART_QUANTITY) {
            echo json_encode(['success' => false]);
            exit;
        }

        $item = [
            'peonyId' => $peonyId,
            'quantity' => $quantity,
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

                $cartItem['quantity'] = min($cartItem['quantity'] + $item['quantity'], self::MAX_CART_QUANTITY);

                $found = true;

                break;
            }
        }
        unset($cartItem);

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
        $quantity = min((int)($_POST['quantity'] ?? 1), self::MAX_CART_QUANTITY);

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

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false]);
            exit;
        }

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

    protected function getMenuManager(): MenuInterface
    {
        return $this->orderMenuManager;
    }

    protected function shouldShowCart(): bool
    {
        return false;
    }
}