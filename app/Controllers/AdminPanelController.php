<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Managers\AdminPanelManager;
use App\Managers\HomeContentManager;
use App\Managers\MailPreviewManager;
use App\Managers\SeasonManager;
use App\Managers\StorageManager;
use App\Managers\TrafficManager;

class AdminPanelController extends BaseController
{
    private AdminPanelManager $adminPanelManager;
    private MailPreviewManager $mailPreviewManager;
    private HomeContentManager $homeContentManager;
    private SeasonManager $seasonManager;
    private TrafficManager $trafficManager;

    public function __construct(
        \App\Core\Page            $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        AdminPanelManager $adminPanelManager,
        MailPreviewManager $mailPreviewManager,
        HomeContentManager $homeContentManager,
        SeasonManager $seasonManager,
        TrafficManager $trafficManager
    )
    {
        parent::__construct($page, $langManager, $currencyManager);

        $this->adminPanelManager = $adminPanelManager;
        $this->mailPreviewManager = $mailPreviewManager;
        $this->homeContentManager = $homeContentManager;
        $this->seasonManager = $seasonManager;
        $this->trafficManager = $trafficManager;
    }

    public function handle(string $action): void {
        $this->authorize();

        switch ($action) {
            case 'panel':
                $this->panel();
                break;
            case 'filterCash':
                $this->filterCash();
                break;
            case 'podgladMaila':
                $this->previewMail();
                break;
            case 'ruch':
                $this->showTraffic();
                break;
        }
    }

    private function panel(): void {
        $this->page->assets()->loadCss('Public/css/panel.css');
        $this->page->assets()->loadJs('Public/js/panel.js');
        $this->page->assets()->loadJs('Public/js/mailPreview.js');
        $this->page->assets()->loadJs('Public/js/imageResize.js');
        $this->page->assets()->loadJs('Public/js/homeContent.js');
        $this->page->assets()->loadJs('Public/js/traffic.js');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            $this->handleRequest();
        }

        $orderYears = $this->adminPanelManager->getOrderYears();

        $mailLabels = $this->mailPreviewManager->getLabels();

        $homeSlides = $this->homeContentManager->getSlides();
        $homeSections = $this->homeContentManager->getEditableSections();
        $homeMessage = $_SESSION['app']['homeMessage'] ?? null;
        $seasonMessage = $_SESSION['app']['seasonMessage'] ?? null;
        unset($_SESSION['app']['homeMessage'], $_SESSION['app']['seasonMessage']);

        $savedOfferYear = $this->seasonManager->getSavedYear();

        $this->render('Pages/Admin/panel.php', compact('orderYears', 'mailLabels', 'homeSlides', 'homeSections', 'homeMessage', 'seasonMessage', 'savedOfferYear'));
    }


    private function authorize(): void {
        if (!isset($_SESSION['user']['userStatus']) || $_SESSION['user']['userStatus'] < 2) redirect('glowna');
    }

    private function handleRequest(): void {
        $action = $_POST['action'] ?? null;

        if (!$action) {
            return;
        }

        switch ($_POST['action']) {

            case 'PrintPaidOrders':
                $this->adminPanelManager->printOrders('paid', $this->getTranslations());
                break;

            case 'PrintCashOnDelivery':
                $this->adminPanelManager->printOrders('cash_on_delivery',  $this->getTranslations());
                break;

            case 'SaveHomeSlides':
                $this->saveHome(fn() => $this->homeContentManager->saveSlides(
                    (array) ($_POST['slides'] ?? []),
                    (array) ($_POST['removeSlides'] ?? []),
                    $_FILES['newSlides'] ?? []
                ));
                break;

            case 'SaveHomeSection':
                $this->saveHome(fn() => $this->homeContentManager->saveSection(
                    post_string('section'),
                    (array) ($_POST['texts'] ?? []),
                    $_FILES['sectionImage'] ?? []
                ));
                break;

            case 'SaveSeason':
                $this->saveSeason();
                break;
        }
    }

    private function saveHome(callable $save): void
    {
        try {
            $save();
            $message = ['success' => true, 'text' => 'Zapisano zmiany na stronie głównej.'];
        } catch (\DomainException $e) {
            $message = ['success' => false, 'text' => $e->getMessage()];
        } catch (\Throwable $e) {
            error_log('Home content: ' . $e->getMessage());
            $message = ['success' => false, 'text' => 'Nie udało się zapisać zmian. Zdjęcia muszą być w formacie JPG, PNG lub WebP.'];
        }

        $_SESSION['app']['homeMessage'] = $message;

        redirect('panel#glowna');
    }

    private function saveSeason(): void
    {
        try {
            $this->seasonManager->saveOfferYear(post_string('offerYear'));
            $message = ['success' => true, 'text' => 'Zapisano rok oferty.'];
        } catch (\DomainException $e) {
            $message = ['success' => false, 'text' => $e->getMessage()];
        } catch (\Throwable $e) {
            error_log('Season: ' . $e->getMessage());
            $message = ['success' => false, 'text' => 'Nie udało się zapisać roku oferty.'];
        }

        $_SESSION['app']['seasonMessage'] = $message;

        redirect('panel#sezon');
    }

    private function showTraffic(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            echo json_encode($this->trafficManager->stats(), JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['error' => true]);
        }

        exit;
    }

    private function previewMail(): void
    {
        $template = is_string($_GET['template'] ?? null) ? $_GET['template'] : '';
        $lang = is_string($_GET['lang'] ?? null) ? $_GET['lang'] : 'pl';

        $preview = $this->mailPreviewManager->preview($template, $lang);

        if ($preview === null) {
            http_response_code(404);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($preview, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function filterCash(): void
    {

        header('Content-Type: application/json; charset=utf-8');

        $filters = [
            'currency' => $_POST['currencyPanel'] ?? 'PLN',
            'paymentStatus' => $_POST['paymentStatus'] ?? 'paid',
            'paymentMethod' => $_POST['paymentMethod'] ?? 'bank_transfer',
            'includeDeliveryCost' => ($_POST['includeDeliveryCost'] ?? '0') === '1',
            'includeDiscount' => ($_POST['includeDiscount'] ?? '1') === '1',
            'orderYear' => (int) ($_POST['orderYear'] ?? \App\Managers\OrderManager::seasonYear()),
        ];

        $data = $this->adminPanelManager->getMoneyInfo($filters);
        $cashValue = $data['cashValue'] ?? 0;
        $discountValue = $data['discountValue'] ?? 0;

        echo json_encode(['cashValue' => $cashValue, 'discountValue' => $discountValue]);
        exit;
    }


}