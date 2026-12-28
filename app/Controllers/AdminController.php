<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Helpers\HtmlSanitizer;
use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Helpers\Price;
use App\Managers\ClientManager;
use App\Managers\CountryManager;
use App\Managers\DiggingManager;
use App\Validator\DeliveryFormValidator;
use App\Managers\MailDataManager;
use App\Managers\MailManager;
use App\Managers\OrderManager;
use App\Managers\OrderingCustomerManager;
use App\Managers\FurgonetkaManager;
use App\Managers\ShippingManager;
use App\Managers\OrderItemsManager;
use App\Managers\PdfManager;
use App\Managers\StorageManager;

class AdminController extends BaseController
{
    private const DESCRIPTION_MAX_BYTES = 65535;
    private const PRODUCT_NAME_MAX_LENGTH = 40;
    private StorageManager $storageManager;
    private OrderItemsManager $orderItemsManager;
    private OrderingCustomerManager $orderingCustomerManager;
    private OrderManager $orderManager;
    private PdfManager $pdfManager;
    private MailManager $mailManager;
    private MailDataManager $mailDataManager;
    private ClientManager $clientManager;
    private CountryManager $countryManager;
    private DiggingManager $diggingManager;
    private ShippingManager $shippingManager;
    private ?array $shippingReport = null;

    public function __construct(
            \App\Core\Page $page,
            \App\Core\LanguageManager $langManager,
            \App\Core\CurrencyManager $currencyManager,
            StorageManager $storageManager,
            OrderItemsManager $orderItemsManager,
            OrderingCustomerManager $orderingCustomerManager,
            OrderManager $orderManager,
            PdfManager $pdfManager,
            MailManager $mailManager,
            MailDataManager $mailDataManager,
            ClientManager $clientManager,
            CountryManager $countryManager,
            DiggingManager $diggingManager,
            ShippingManager $shippingManager
    ) {
        parent::__construct($page, $langManager, $currencyManager);

        $this->storageManager = $storageManager;
        $this->orderItemsManager = $orderItemsManager;
        $this->orderingCustomerManager = $orderingCustomerManager;
        $this->orderManager = $orderManager;
        $this->pdfManager = $pdfManager;
        $this->mailManager = $mailManager;
        $this->mailDataManager = $mailDataManager;
        $this->clientManager = $clientManager;
        $this->countryManager = $countryManager;
        $this->diggingManager = $diggingManager;
        $this->shippingManager = $shippingManager;
    }
    public function handle(string $action): void
    {
        $this->authorize();

        switch ($action) {
            case 'dodajProdukt':
                $this->addProduct();
                break;
            case 'edytujProdukt':
                $this->EditProduct();
                break;
            case 'edytujUzytkownika':
                $this->editUser();
                break;
            case 'edytujZamowienie':
                $this->editOrder();
                break;
            case 'historiaZamowienOwner':
                $this->showOrderHistoryOwner();
                break;
            case 'orders':
                $this->showOrders();
                break;
            case 'szczegolyZamowieniaOwner':
                $this->showOrderDetailsOwner();
                break;
            case 'digging':
                $this->digging();
                break;
            case 'diggingPdf':
                $this->showDiggingPdf();
                break;
            case 'furgonetka':
                $this->connectFurgonetka();
                break;
            case 'furgonetkaCallback':
                $this->finishFurgonetkaConnection();
                break;
            case 'szybkiKoszyk':
                $this->fastCart();
                break;
            case 'usunProdukt':
                $this->deleteProduct();
                break;
            case 'uzytkownicy':
                $this->showUsers();
                break;
            case 'updateVisibility':
                $this->updateVisibility();
                break;
        }
    }

    private function showOrders(): void
    {
        $this->page->assets()->loadCss("Public/css/ordersOwner.css");
        $this->page->assets()->loadJs("Public/js/ordersOwner.js");


        $filters = [
                'statusOrder'  => $_POST['statusOrder'] ?? '',
                'paymentMethod' => $_POST['paymentMethod'] ?? '',
                'deliveryMethod' => in_array($_POST['deliveryMethod'] ?? '', DeliveryFormValidator::DELIVERY_METHODS, true) ? $_POST['deliveryMethod'] : '',
                'statusPayment' => $_POST['statusPayment'] ?? '',
                'orderYear'     => is_string($_POST['orderYear'] ?? null) ? $_POST['orderYear'] : $this->orderManager->getDefaultOrderYear(),
                'search'        => $_POST['search'] ?? ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['ajax']) && $_POST['ajax'] === 'orders_filter') {

                $result = $this->orderManager->getAllOrders($filters);

                $this->renderOrdersListAjax($result);

                exit;
            }

            if (isset($_POST['delete_order'])) {

                $this->orderManager->deleteOrder(
                        (int)$_POST['delete_order']
                );

                redirect('orders');
            }

            elseif (
                    isset($_POST['bulk_update']) &&
                    !empty($_POST['selected_orders']) &&
                    !empty($_POST['bulk_status'])
            ) {

                $status = $_POST['bulk_status'];
                $packedOrderIds = [];

                foreach ($_POST['selected_orders'] as $orderId) {

                    $orderId = (int)$orderId;

                    $changed = $this->orderManager->updateOrderStatus(
                            $orderId,
                            $status
                    );

                    $order = $this->orderManager->getOrder($orderId);

                    if ($status === 'packed' && $order?->getDeliveryMethod() === 'inpost') {
                        $packedOrderIds[] = $orderId;
                    }

                    if (!$changed) {
                        continue;
                    }

                    $orderingCustomer =
                            $this->orderingCustomerManager
                                    ->getOrderingCustomerByOrderId($orderId);

                    if ($orderingCustomer) {

                        $orderingCustomer->setOrderId($orderId);

                        $this->sendStatusMail(
                                $status,
                                $order,
                                $orderingCustomer
                        );
                    }
                }

                if ($packedOrderIds) {
                    $_SESSION['app']['shippingReport'] = $this->shippingManager->shipOrders(
                            $packedOrderIds,
                            $_POST['parcel_size'] ?? null
                    );
                }

                redirect('orders');
            }
        }

        $result = $this->orderManager->getAllOrders($filters);
        $shipments = $this->shippingManager->getShipments(
                array_map(fn ($order) => $order->getId(), $result)
        );
        $shippingReport = $_SESSION['app']['shippingReport'] ?? null;
        unset($_SESSION['app']['shippingReport']);
        $this->showFailedMails();
        $furgonetkaNotice = $_SESSION['furgonetkaNotice'] ?? null;
        unset($_SESSION['furgonetkaNotice']);
        $furgonetkaConnected = FurgonetkaManager::isConnected();
        $parcelSizes = ShippingManager::PARCEL_SIZES;
        $suggestedSizes = $this->shippingManager->suggestedSizes(
                array_map(fn ($order) => $order->getId(), $result)
        );

        $this->page->setTitle("Wszystkie zamówienia");

        $orderYears = $this->orderManager->getOrderYears();

        $this->render(
                "Pages/Owner/orders.php",
                compact("filters", "result", "orderYears", "shipments", "shippingReport", "parcelSizes", "suggestedSizes", "furgonetkaNotice", "furgonetkaConnected")
        );
    }

    private function renderOrdersListAjax(array $result): void
    {
        $orderIds = array_map(fn ($order) => $order->getId(), $result);
        $shipments = $this->shippingManager->getShipments($orderIds);
        $suggestedSizes = $this->shippingManager->suggestedSizes($orderIds);

        ob_start();

        ?>

        <?php

        if ($result) {

            foreach ($result as $order) {

                $orderId =
                        $order->getOrderId() .
                        "/" .
                        $order->getOrderYear();

                $paymentStatus =
                        $order->getPaymentStatus();

                $paymentMethod =
                        $order->getPaymentMethod();

                $orderStatus =
                        $order->getOrderStatus();

                ?>

                <div class="order-item">
                    <div class="bulk-checkbox">
                        <input type="checkbox" name="selected_orders[]" value="<?= (int)$order->getId() ?>">
                    </div>
                    <h3>Numer zamówienia: <?= htmlspecialchars($orderId) ?></h3>
                    <p><strong>Data zamówienia:</strong>
                        <?= htmlspecialchars($order->getOrderDate()?->format('Y-m-d H:i:s') ?? '') ?>
                    </p>
                    <p><strong>Łączna cena:</strong>
                        <?= htmlspecialchars(number_format($order->getFullPrice(), 2, '.', '')) ?> <?= htmlspecialchars($order->getCurrency()) ?>
                    </p>
                    <p><strong>Dostawa:</strong>
                        <?= htmlspecialchars($this->getHistoryTranslation((string) $order->getDeliveryMethod())) ?>
                    </p>
                    <p><strong>Metoda płatności:</strong>
                        <?= htmlspecialchars($this->getHistoryTranslation($paymentMethod)) ?>
                    </p>
                    <p><strong>Status płatności:</strong>
                        <?= htmlspecialchars($this->getHistoryTranslation($paymentStatus)) ?>
                    </p>
                    <p><strong>Status zamówienia:</strong>
                        <?= htmlspecialchars($this->getHistoryTranslation($orderStatus)) ?></p>

                    <?php require dirname(__DIR__, 2) . '/Views/Pages/Owner/shipmentStatus.php'; ?>

                    <?php if (
                            !empty($order->getCustomerName()) &&
                            !empty($order->getCustomerSurname())
                    ): ?>
                        <p><strong>Klient:</strong>
                            <?= htmlspecialchars($order->getCustomerName()) ?> <?= htmlspecialchars($order->getCustomerSurname()) ?>
                        </p>

                    <?php else: ?>
                        <p><strong>Brak danych klienta lub gościa</strong></p>
                    <?php endif; ?>
                    <div class="order-actions">
                        <a href="<?= url_with_params('szczegolyZamowieniaOwner',
                                ['id' => $order->getId()]) ?>" class="order-details-button">Szczegóły</a>
                        <button
                                type="submit"
                                name="delete_order"
                                value="<?= (int)$order->getId() ?>"
                                class="order-delete-button"
                                data-confirm="Czy na pewno chcesz usunąć to zamówienie?"
                        >
                            Usuń
                        </button>
                    </div>
                </div>
                <?php
            }

        } else {
            echo '<p class="no-orders-message">Brak zamówień.</p>';
        }

        echo ob_get_clean();
    }
    private function getHistoryTranslation(string $key): string
    {
        $translations = $this->langManager->getTranslations();

        foreach (['payment_method', 'payment_status', 'order_status', 'delivery_method'] as $group) {
            if (isset($translations[$group][$key])) {
                return $translations[$group][$key];
            }
        }

        return $key;
    }

    private function showOrderDetailsOwner(): void{
        $this->page->assets()->loadCss("Public/css/orderDetails.css");
        $this->page->assets()->loadJs("https://furgonetka.pl/js/dist/map/map.js");
        $this->page->assets()->loadJs("Public/js/orderDetailsOwner.js");

        $orderId = $this->getOrderId();

        [$order, $items, $orderingCustomer] = $this->loadData($orderId);

        $this->handlePost($order, $orderingCustomer, $orderId);
        $this->showFailedMails();

        $this->page->setTitle('Szczegóły zamówienia');

        $this->render("Pages/Owner/orderDetailsOwner.php", [
                'order' => $order,
                'items' => $items,
                'orderingCustomer' => $orderingCustomer,
                'orderStatus' => htmlspecialchars(strtolower((string) $order->getOrderStatus()), ENT_QUOTES, 'UTF-8'),
                'paymentStatus' => htmlspecialchars(strtolower((string) $order->getPaymentStatus()), ENT_QUOTES, 'UTF-8'),
                'paymentMethod' => htmlspecialchars(strtolower((string) $order->getPaymentMethod()), ENT_QUOTES, 'UTF-8'),
                'deliveryMethod' => htmlspecialchars(strtolower((string) $order->getDeliveryMethod()), ENT_QUOTES, 'UTF-8'),
                'shipment' => $this->shippingManager->getShipment($orderId),
                'shippingReport' => $this->shippingReport,
                'parcelSizes' => ShippingManager::PARCEL_SIZES,
                'suggestedSize' => $this->shippingManager->suggestedSizes([$orderId])[$orderId],
        ]);
    }

    private function editUser(): void{
        $this->page->assets()->loadCss("Public/css/editUser.css");


        $orderId = $this->getOrderId();

        $customer = $this->orderingCustomerManager->getOrderingCustomerByOrderId($orderId);

        if ($customer === null) {
            http_response_code(404);
            die("Nie znaleziono zamówienia.");
        }

        $customer->setOrderId($orderId);

        if (isset($_POST['zapiszDane'])) {
            $customer->setName($_POST['name']);
            $customer->setSurname($_POST['surname']);
            $customer->setEmail(post_string('email'));
            $customer->setPhoneNumber($_POST['phoneNumber']);
            $customer->setCity($_POST['city']);
            $customer->setStreet($_POST['street']);
            $customer->setHouseNumber($_POST['houseNumber']);
            $customer->setApartmentNumber($_POST['apartmentNumber']);
            $customer->setZipCode($_POST['zipCode']);
            $customer->setCountryCode($_POST['countryCode']);

            if ($this->countryManager->getCountry(post_string('country')) !== null) {
                $customer->setCountry(post_string('country'));
            }


            if($this->orderingCustomerManager->updateOrderingCustomer($customer))
            {
                $this->page->assets()->addJsInline('window.customerUpdated = true;');
            }
        }

        $this->page->setTitle('Edytuj użytkownika');

        $countryNames = $this->countryManager->getCountryNames();

        $this->render("Pages/Owner/editUser.php", compact("customer", "countryNames"));
    }

    private function editOrder(): void{
        $this->page->assets()->loadCss("Public/css/editOrder.css");


        $orderId = $this->getOrderId();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edytujZamowienie'])) {
            try {
                $toDelete = is_array($_POST['delete'] ?? null) ? array_map('intval', $_POST['delete']) : [];
                $toUpdate = is_array($_POST['newQuantities'] ?? null) ? $_POST['newQuantities'] : [];

                foreach ($toDelete as $peonyId) {
                    unset($toUpdate[$peonyId]);
                }
                $toAdd = [];

                if (!empty($_POST['newProductId']) && !empty($_POST['newProductQuantity'])) {
                    $toAdd[] = [
                            'peonyId' => (int)$_POST['newProductId'],
                            'quantity' => (int)$_POST['newProductQuantity']
                    ];
                }

                $this->orderItemsManager->editOrderTransaction($orderId, $toDelete, $toUpdate, $toAdd);

                redirect('edytujZamowienie', ['id' => $orderId]);
            } catch (\Exception $e) {
                $this->page->assets()->addJsInline(
                        'window.deleteError = true; window.errorMessage = ' .
                        json_encode($e->getMessage(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . ';'
                );
            }
        }

        $orderItems = $this->orderItemsManager->getItemsWithDetails($orderId);
        $products = $this->storageManager->getAllPeonies();

        $this->page->setTitle('Edytuj zamówienie');

        $this->render("Pages/Owner/editOrder.php", compact("orderId", "orderItems", "products"));
    }

    private function showOrderHistoryOwner(): void
    {
        $this->page->assets()->loadCss("Public/css/orderHistory.css");


        $customer = null;
        $user = null;
        $client = null;
        $orders = [];

        $customerId = $this->getCustomerId();

        $userId = $customerId['userId'];
        $orderingCustomerId = $customerId['customerId'];

        if ($orderingCustomerId) {

            $customer = $this->orderingCustomerManager
                    ->getOrderingCustomerByCustomerId($orderingCustomerId);

            if (!$customer) {
                die("Nie znaleziono danych klienta zamówienia.");
            }

            $clientId = $customer->getClientId();

            if ($clientId) {
                $client = $this->clientManager->getLoggedClient($clientId);

                if ($client) {
                    $orders = $this->orderManager->getAllUserOrders($client->getId());
                }
            } else {
                $singleOrder = $this->orderManager->getOrder(
                        $customer->getOrderId()
                );

                $orders = $singleOrder ? [$singleOrder] : [];
            }

        } elseif ($userId) {

            $user = $this->clientManager->getLoggedClient($userId);

            if (!$user) {
                die("Nie znaleziono użytkownika.");
            }

            $client = $user;
            $customer = $user;

            $orders = $this->orderManager->getAllUserOrders(
                    $user->getId()
            );
        }

        $this->page->setTitle('Historia zamówień użytkownika');

        $this->render(
                "Pages/Owner/orderHistoryOwner.php",
                compact("client", "customer", "orders")
        );
    }
    private function showUsers(): void{
        $this->page->assets()->loadCss("Public/css/usersOwner.css");


        $users = $this->clientManager->getAllUsers();

        $countryNames = [];

        foreach ($users as $user) {
            $countryNames[$user->getId()] = $this->countryManager->getCountryName($user->getCountry(), 'pl');
        }

        $this->page->setTitle("Lista użytkowników");

        $this->render("Pages/Owner/users.php", compact("users", "countryNames"));

    }

    private function fastCart(): void{
        $this->page->assets()->loadCss("Public/css/quickCart.css");


        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $quantities = $_POST['quantity'] ?? [];
            $pricesEUR = $_POST['priceEur'] ?? [];
            $pricesPLN = $_POST['pricePln'] ?? [];

            $token = post_string('requestToken');

            if ($token === '' || DiggingManager::isRequestTokenUsed($token)) {
                redirect('szybkiKoszyk');
            }

            DiggingManager::rememberRequestToken($token);

            $allSaved = $this->storageManager->updateProductsPricesAndQuantities(
                    $quantities, $pricesEUR, $pricesPLN, $_POST['originalQuantity'] ?? []);

            $_SESSION['app']['quickCartMessage'] = $allSaved
                    ? 'Zapisano zmiany.'
                    : 'Część zmian nie została zapisana. Ceny muszą być większe od zera, a ilość nie może być pusta.';

            redirect('szybkiKoszyk');
        }

        $message = $_SESSION['app']['quickCartMessage'] ?? null;
        unset($_SESSION['app']['quickCartMessage']);

        $this->page->setTitle('Szybki koszyk');

        $peonies = $this->storageManager->getAllPeonies();

        $this->render("Pages/Owner/quickCart.php", compact("peonies", "message"));
    }

    private function digging(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
            $this->diggingAjax($_POST['ajax']);
        }

        $this->page->assets()->loadCss("Public/css/digging.css");
        $this->page->assets()->loadJs("Public/js/digging.js");

        $filters = DiggingManager::normalizeFilters($_GET);
        $rows = $this->diggingManager->getReport($filters);
        $years = $this->diggingManager->getYears();

        $this->page->setTitle('Kopanie');

        $this->render("Pages/Owner/digging.php", compact("filters", "rows", "years"));
    }

    private function diggingAjax(mixed $action): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');

        $filters = DiggingManager::normalizeFilters(is_array($_POST['filters'] ?? null) ? $_POST['filters'] : []);

        try {
            $response = match ($action) {
                'list' => $this->diggingListResponse($filters),
                'save' => $this->diggingSaveResponse($filters),
                'delete' => $this->diggingDeleteResponse($filters),
                default => throw new \InvalidArgumentException('Nieznana operacja.'),
            };

            $response = ['success' => true] + $response;
        } catch (\InvalidArgumentException $e) {
            $response = ['success' => false, 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            error_log('Digging ' . (is_string($action) ? $action : '?') . ' failed: ' . $e->getMessage());
            $response = ['success' => false, 'error' => 'Operacja nie powiodła się. Spróbuj ponownie.'];
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function diggingListResponse(array $filters): array
    {
        $rows = $this->diggingManager->getReport($filters);

        return [
                'html' => $this->renderDiggingPartial('diggingList.php', ['rows' => $rows]),
                'count' => count($rows),
                'pdfUrl' => url_with_params('diggingPdf', DiggingManager::filtersToQuery($filters)),
        ];
    }

    private function diggingSaveResponse(array $filters): array
    {
        $token = $_POST['requestToken'] ?? null;

        if (DiggingManager::isRequestTokenUsed($token)) {
            $peonyId = filter_var($_POST['peonyId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            return [
                    'peonyId' => $peonyId ?: 0,
                    'html' => $peonyId ? $this->renderDiggingCard($peonyId, $filters) : '',
                    'message' => 'Ten formularz został już zapisany.',
            ];
        }

        $isUpdate = !empty($_POST['id']);
        $entry = $this->diggingManager->saveEntry($_POST);
        DiggingManager::rememberRequestToken($token);

        $hidden = ($filters['year'] !== null && $filters['year'] !== $entry->getDiggingYear())
                || ($filters['size'] !== null && $filters['size'] !== $entry->getSize())
                || ($filters['purpose'] !== null && $filters['purpose'] !== $entry->getPurpose());

        $message = $isUpdate ? 'Wpis został zaktualizowany.' : 'Wpis został dodany.';

        if ($hidden) {
            $message .= ' Nie pasuje do wybranych filtrów, więc jest teraz ukryty.';
        }

        return [
                'peonyId' => $entry->getPeonyId(),
                'html' => $this->renderDiggingCard($entry->getPeonyId(), $filters),
                'message' => $message,
        ];
    }

    private function diggingDeleteResponse(array $filters): array
    {
        $peonyId = $this->diggingManager->deleteEntry($_POST['id'] ?? null);

        return [
                'peonyId' => $peonyId,
                'html' => $this->renderDiggingCard($peonyId, $filters),
                'message' => 'Wpis został usunięty.',
        ];
    }

    private function renderDiggingCard(int $peonyId, array $filters): string
    {
        $row = $this->diggingManager->getRow($peonyId, $filters);

        return $row ? $this->renderDiggingPartial('diggingCard.php', ['row' => $row]) : '';
    }

    private function renderDiggingPartial(string $view, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include dirname(__DIR__, 2) . '/Views/Pages/Owner/' . $view;

        return (string) ob_get_clean();
    }

    private function showDiggingPdf(): void
    {
        $filters = DiggingManager::normalizeFilters($_GET);
        $rows = DiggingManager::rowsWithQuantities($this->diggingManager->getReport($filters));

        ob_start();
        $this->pdfManager->generateDiggingPdf($rows, DiggingManager::describeFilters($filters));
        ob_end_clean();
    }

    private function addProduct(): void {
        $this->page->assets()->loadCss('Public/vendor/quill/quill.snow.css');
        $this->page->assets()->loadJs('Public/vendor/quill/quill.js');
        $this->page->assets()->loadCss("Public/css/addProduct.css");
        $this->page->assets()->loadJs("Public/js/imageResize.js");
        $this->page->assets()->loadJs("Public/js/addProduct.js");


        $message = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $data = [
                    'name' => $_POST['name'] ?? '',
                    'pricePLN' => Price::parse($_POST['pricePLN'] ?? null),
                    'priceEUR' => Price::parse($_POST['priceEUR'] ?? null),
                    'height' => (int)($_POST['height'] ?? 0),
                    'quantity' => (int)($_POST['quantity'] ?? 0),
                    'peonyVariant' => $_POST['peonyVariant'] ?? '',
                    'color' => $_POST['color'] ?? '',
                    'descriptionPL' => is_string($_POST['descriptionPL'] ?? null) ? $_POST['descriptionPL'] : '',
                    'descriptionEN' => is_string($_POST['descriptionEN'] ?? null) ? $_POST['descriptionEN'] : '',
                    'visibility' => 0
            ];

            try {
                $this->validateDescriptions($data);
                $this->storageManager->addNewProduct($data, $_FILES);
                $message = "Produkt dodany";
            } catch (\Throwable $e) {
                $message = "Błąd: " . $e->getMessage();
            }
        }

        $this->page->setTitle('Dodaj produkt');

        $this->render("Pages/Owner/addProduct.php", compact("message"));
    }

    private function editProduct(): void {
        $this->page->assets()->loadCss('Public/vendor/quill/quill.snow.css');
        $this->page->assets()->loadJs('Public/vendor/quill/quill.js');
        $this->page->assets()->loadCss("Public/css/editProduct.css");
        $this->page->assets()->loadJs("Public/js/imageResize.js");
        $this->page->assets()->loadJs("Public/js/editProduct.js");


        $id = (int)($_GET['id'] ?? 0);

        $result = $this->storageManager->getProductWithImages($id);
        $product = $result['product'] ?? null;

        if (!$product) redirect('zamow');

        $slug = $product->getSlug();
        $images = $result['images'];

        $message = '';

        if (!empty($_GET['success'])) {
            $message = "Zaktualizowano produkt";
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                    'name' => $_POST['peonyName'] ?? '',
                    'pricePLN' => Price::parse($_POST['peonyPricePLN'] ?? null),
                    'priceEUR' => Price::parse($_POST['peonyPriceEUR'] ?? null),
                    'height' => (int)($_POST['peonyHeight'] ?? 0),
                    'quantity' => (int)($_POST['quantity'] ?? 0),
                    'originalQuantity' => (int)($_POST['originalQuantity'] ?? $_POST['quantity'] ?? 0),
                    'peonyVariant' => $_POST['peonyVariant'] ?? '',
                    'color' => $_POST['color'] ?? '',
                    'descriptionPL' => is_string($_POST['descriptionPL'] ?? null) ? $_POST['descriptionPL'] : '',
                    'descriptionEN' => is_string($_POST['descriptionEN'] ?? null) ? $_POST['descriptionEN'] : '',
            ];

            $deleteImages = $_POST['deleteImages'] ?? [];


            try {
                if (DiggingManager::isRequestTokenUsed($_POST['requestToken'] ?? null)) {
                    redirect('edytujProdukt', ['id' => $id, 'success' => true]);
                }

                $this->validateDescriptions($data);
                $this->storageManager->updateProduct(
                        $id,
                        $data,
                        $_FILES,
                        $deleteImages,
                        $slug
                );

                DiggingManager::rememberRequestToken($_POST['requestToken']);

                redirect('edytujProdukt', ['id' => $id, 'success' => true]);
            } catch (\Throwable $e) {
                $message = "Błąd: " . $e->getMessage();
            }
        }

        $this->page->setTitle('Edytuj produkt');

        $this->render("Pages/Owner/editProduct.php", compact("product", "images", "message"));
    }

    private function validateDescriptions(array &$data): void {
        $name = trim((string) $data['name']);

        if ($name === '' || mb_strlen($name) > self::PRODUCT_NAME_MAX_LENGTH) {
            throw new \RuntimeException('Nazwa produktu jest wymagana i może mieć najwyżej ' . self::PRODUCT_NAME_MAX_LENGTH . ' znaków.');
        }

        if ($data['pricePLN'] === null || $data['priceEUR'] === null) {
            throw new \RuntimeException('Obie ceny są wymagane i muszą być większe od zera, np. 49,99.');
        }

        foreach (['descriptionPL' => 'polski', 'descriptionEN' => 'angielski'] as $key => $label) {
            if (stripos($data[$key], 'src="data:') !== false) {
                throw new \RuntimeException("Opis ($label) zawiera wklejone zdjęcie. Usuń je z opisu – zdjęcia produktu dodaje się w polu ze zdjęciami.");
            }

            if (strlen($data[$key]) > self::DESCRIPTION_MAX_BYTES) {
                throw new \RuntimeException("Opis ($label) jest za długi. Skróć go i spróbuj ponownie.");
            }

            $data[$key] = HtmlSanitizer::clean($data[$key]);
        }
    }


    private function deleteProduct(): void {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('zamow');

        $productId = (int)($_POST['product_id'] ?? 0);

        try {
            $this->storageManager->deleteProduct($productId);
            $_SESSION['app']['productDeleted'] = true;
            redirect('zamow');
        } catch (\Throwable $e) {
            $_SESSION['app']['error'] = true;
            $_SESSION['app']['errorMessage'] = $e->getMessage();
            redirect('zamow');
        }
    }

    private function connectFurgonetka(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('orders');
        }

        try {
            $request = FurgonetkaManager::createClient()->oauth()->authorizationUrl();
        } catch (\Throwable $e) {
            error_log('Furgonetka: ' . $e->getMessage());
            $_SESSION['furgonetkaNotice'] = 'Nie można rozpocząć łączenia z Furgonetką. Sprawdź FURGONETKA_CLIENT_ID, FURGONETKA_CLIENT_SECRET i FURGONETKA_REDIRECT_URI w .env.';
            redirect('orders');
        }

        $_SESSION['furgonetkaOAuthState'] = $request->state;

        header('Location: ' . $request->url);
        exit;
    }

    private function finishFurgonetkaConnection(): void
    {
        $expectedState = (string) ($_SESSION['furgonetkaOAuthState'] ?? '');
        unset($_SESSION['furgonetkaOAuthState']);

        $code = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
        $state = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';

        if ($expectedState === '' || $state === '' || !hash_equals($expectedState, $state)) {
            $_SESSION['furgonetkaNotice'] = 'Nieprawidłowa odpowiedź z Furgonetki (brak lub niezgodny parametr state). Kliknij „Połącz z Furgonetką” ponownie.';
            redirect('orders');
        }

        if ($code === '') {
            $reason = is_string($_GET['error_description'] ?? null) ? $_GET['error_description'] : (is_string($_GET['error'] ?? null) ? $_GET['error'] : '');
            $_SESSION['furgonetkaNotice'] = 'Furgonetka nie udzieliła dostępu' . ($reason !== '' ? ': ' . mb_substr($reason, 0, 200) : '') . '. Spróbuj połączyć ponownie.';
            redirect('orders');
        }

        try {
            FurgonetkaManager::createClient()->connectWithAuthorizationCode($code, $state, $expectedState);
            $_SESSION['furgonetkaNotice'] = 'Połączono z Furgonetką.';
        } catch (\Throwable $e) {
            error_log('Furgonetka: ' . $e->getMessage());
            $_SESSION['furgonetkaNotice'] = 'Nie udało się połączyć z Furgonetką: ' . mb_substr($e->getMessage(), 0, 200);
        }

        redirect('orders');
    }

    private function authorize(): void
    {
        if (!isset($_SESSION['user']['userStatus']) || $_SESSION['user']['userStatus'] < 2) redirect('glowna');
    }

    private function getOrderId(): int
    {
        $orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$orderId) {
            die("Niepoprawne ID zamówienia.");
        }

        return $orderId;
    }

    private function getCustomerId(): array
    {
        $customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $userId = filter_input(INPUT_GET, 'userId', FILTER_VALIDATE_INT);

        if (!$customerId && !$userId) {
            die("Niepoprawne ID użytkownika.");
        }

        return [
                'customerId' => $customerId ?? false,
                'userId' => $userId ?? false
        ];
    }

    private function loadData(int $orderId): array
    {
        $order = $this->orderManager->getOrder($orderId);
        $items = $this->orderItemsManager->getOrderItemsByOrderId($orderId);
        $orderingCustomer = $this->orderingCustomerManager->getOrderingCustomerByOrderId($orderId);

        if (!$order || !$orderingCustomer) {
            redirect('orders');
        }

        $orderingCustomer->setOrderId($orderId);

        return [$order, $items, $orderingCustomer];
    }

    private function handlePost($order, $orderingCustomer, int $orderId): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $action = $_POST['action'] ?? null;

        $savesParcelSize = in_array($action, ['saveParcelSize', 'sendShipment'], true)
                || ($action === 'changeStatus' && ($_POST['status'] ?? '') === 'packed');

        if ($savesParcelSize && isset($_POST['parcel_size'])) {
            $this->shippingManager->saveSize($orderId, $_POST['parcel_size']);
        }

        switch ($action) {

            case 'saveParcelSize':
                break;

            case 'changeParcelPoint':
                $this->changeParcelPoint($order, $orderId);
                break;

            case 'updateAmounts':
                $this->updateAmounts($orderId);
                break;

            case 'changeStatus':
                $this->changeOrderStatus(
                        $order,
                        $orderingCustomer
                );
                $this->changePaymentStatus(
                        $order,
                        $orderingCustomer
                );
                break;
            case 'sendShipment':
                $this->shippingReport = $this->shippingManager->shipOrders([$orderId]);
                break;
            case 'SendPaymentStatus':
                $this->sendOrderMail('PaymentStatusMail', 'paymentStatusMail.heading', $orderId, $order, $orderingCustomer);
                break;
        }
    }

    private function changeParcelPoint($order, int $orderId): void
    {
        $point = DeliveryFormValidator::parcelPoint($_POST['parcelPointCode'] ?? null, $_POST['parcelPointName'] ?? null);
        $shipment = $this->shippingManager->getShipment($orderId);

        if ($point === null || $order->getDeliveryMethod() !== 'inpost' || $shipment?->isSent()) {
            return;
        }

        if ($this->orderManager->updateParcelPoint($orderId, $point['code'], $point['name'])) {
            $order->setParcelPoint($point['code'], $point['name']);
        }
    }

    private function updateAmounts(int $orderId): void
    {
        $discount = filter_input(INPUT_POST, 'discount', FILTER_VALIDATE_FLOAT) ?: 0;
        $deposit = filter_input(INPUT_POST, 'deposit', FILTER_VALIDATE_FLOAT) ?: 0;

        if (
                $this->orderManager->updateAmounts(
                        $orderId,
                        $discount,
                        $deposit
                )
        ) {
            redirect('szczegolyZamowieniaOwner', ['id' => $orderId]);
        }

        $this->showError('Kwoty nie zostały zmienione. Rabat i zaliczka nie mogą być ujemne ani razem przekraczać kwoty zamówienia.');
    }

    private function changeOrderStatus(Order $order, OrderingCustomer $orderingCustomer): void {
        $status = $_POST['status'] ?? null;

        if ($status === null || $status === '') { return; }

        $changed = $this->orderManager->updateOrderStatus(
                $order->getId(),
                $status
        );

        if (!$changed) { return; }

        $order->setOrderStatus($status);

        $this->sendStatusMail(
                $status,
                $order,
                $orderingCustomer
        );

        if ($status === 'packed' && $order->getDeliveryMethod() === 'inpost') {
            $this->shippingReport = $this->shippingManager->shipOrders([$order->getId()]);
        }
    }

    private function changePaymentStatus(Order $order, OrderingCustomer $orderingCustomer): void {
        $paymentStatus = $_POST['paymentStatus'] ?? null;

        if ($paymentStatus === null || $paymentStatus === '') { return; }

        $changed = $this->orderManager->updatePaymentStatus(
                $order->getId(),
                $paymentStatus
        );

        if (!$changed) { return; }

        $order->setPaymentStatus($paymentStatus);

        if ($paymentStatus === 'paid') {

            $this->sendOrderMail(
                    'PaymentStatusMail',
                    'paymentStatusMail.heading',
                    $order->getId(),
                    $order,
                    $orderingCustomer
            );
        }
    }

    private function sendOrderMail(string $template, string $subjectKey, int $orderId, Order $order, OrderingCustomer $orderingCustomer): void {
        $pdfPath = null;

        try {
            $documentLanguage = $this->countryManager->getDocumentLanguage($orderingCustomer->getCountry());
            $translations = $this->langManager->getTranslationsForLanguage($documentLanguage);

            $mailData = $this->mailDataManager->buildComplexVariables($order, $orderingCustomer);
            $mailData['translations'] = $translations;

            $pdfPath = $this->pdfManager->generate($orderId, true);

            $this->mailManager->send(
                    $template,
                    $mailData,
                    $orderingCustomer->getEmail(),
                    $this->getTranslationByKey($translations, $subjectKey),
                    $pdfPath
            );
        } catch (\Throwable $e) {
            error_log('Order ' . $order->getOrderNumber() . ': mail ' . $template . ' failed: ' . $e->getMessage());
            $_SESSION['app']['failedMails'][] = $order->getOrderNumber();
        } finally {
            if ($pdfPath && is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }

    private function showFailedMails(): void {
        $failedMails = $_SESSION['app']['failedMails'] ?? [];
        unset($_SESSION['app']['failedMails']);

        if (!$failedMails) {
            return;
        }

        $this->showError('Nie udało się wysłać maila do zamówień: ' . implode(', ', $failedMails) . '. Status został zapisany.');
    }

    private function showError(string $text): void {
        $this->page->assets()->addJsInline(
                'window.deleteError = true; window.errorMessage = ' . json_encode($text, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';'
        );
    }

    private function sendStatusMail(string $status, Order $order, OrderingCustomer $orderingCustomer): void {
        $statusMailMap = [
                'packed'     => ['OrderPackedMail', 'orderPackedMail.title'],
                'shipped'    => ['OrderShippedMail', 'orderShippedMail.title'],
                'delivered'  => ['OrderDeliveredMail', 'orderDeliveredMail.title'],
        ];

        if (!isset($statusMailMap[$status])) { return; }

        [$template, $subject] = $statusMailMap[$status];

        $this->sendOrderMail(
                $template,
                $subject,
                $order->getId(),
                $order,
                $orderingCustomer
        );
    }

    private function getTranslationByKey(array $translations, string $key): string
    {
        $keys = explode('.', $key);

        foreach ($keys as $k) {
            $translations = $translations[$k];
        }

        return $translations;
    }

    private function updateVisibility(): void {
        if (ob_get_level() > 0) {
            ob_clean();
        }

        header('Content-Type: application/json');

        try {
            if (!isset($_POST['peonyId'])) {
                throw new \Exception("Brak ID");
            }

            $peonyId = (int)$_POST['peonyId'];
            $visibility = isset($_POST['visibility']) && $_POST['visibility'] == '1' ? 1 : 0;

            $this->storageManager->updateVisibility($peonyId, $visibility);

            echo json_encode([
                    'success' => true,
                    'visible' => $visibility
            ]);

        } catch (\Throwable $e) {
            echo json_encode([
                    'success' => false,
                    'error' => $e->getMessage()
            ]);
        }

        exit;
    }
}