<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Managers\AdminPanelManager;
use App\Managers\MailPreviewManager;
use App\Managers\StorageManager;

class AdminPanelController extends BaseController
{
    private AdminPanelManager $adminPanelManager;
    private MailPreviewManager $mailPreviewManager;

    public function __construct(
        \App\Core\Page            $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        AdminPanelManager $adminPanelManager,
        MailPreviewManager $mailPreviewManager
    )
    {
        parent::__construct($page, $langManager, $currencyManager);

        $this->adminPanelManager = $adminPanelManager;
        $this->mailPreviewManager = $mailPreviewManager;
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
        }
    }

    private function panel(): void {
        $this->page->assets()->loadCss('Public/css/panel.css');
        $this->page->assets()->loadJs('Public/js/panel.js');
        $this->page->assets()->loadJs('Public/js/mailPreview.js');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            $this->handleRequest();
        }

        $orderYears = $this->adminPanelManager->getOrderYears();

        $mailLabels = $this->mailPreviewManager->getLabels();

        $this->render('Pages/Admin/panel.php', compact('orderYears', 'mailLabels'));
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
        }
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