<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Entities\OrderItems;
use App\Repositories\OrderingCustomerRepository;
use App\Repositories\OrderItemsRepository;
use App\Repositories\OrderRepository;
use Com\Tecnick\Pdf\Tcpdf;

class PdfManager
{
    private const FONT = 'dejavusans';
    private const PASSPORT_IMAGE = '/Public/img/plant-passport.png';

    private OrderRepository $orderRepository;
    private OrderItemsRepository $orderItemsRepository;
    private OrderingCustomerRepository $orderingCustomerRepository;
    private CountryManager $countryManager;
    private LanguageManager $languageManager;

    public function __construct(OrderRepository $orderRepository, OrderItemsRepository $orderItemsRepository,
                                OrderingCustomerRepository $orderingCustomerRepository, LanguageManager $languageManager, CountryManager $countryManager) {
        $this->orderRepository = $orderRepository;
        $this->orderItemsRepository = $orderItemsRepository;
        $this->orderingCustomerRepository = $orderingCustomerRepository;
        $this->languageManager = $languageManager;
        $this->countryManager = $countryManager;
    }

    private static function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    private function createPdf(string $title): Tcpdf
    {
        $imageDir = realpath(self::projectRoot() . '/Public/img') ?: self::projectRoot() . '/Public/img';

        $pdf = new Tcpdf(
            unit: 'mm',
            isunicode: true,
            subsetfont: true,
            compress: true,
            fileOptions: [
                'allowedPaths' => [$imageDir, sys_get_temp_dir()],
            ],
        );

        $pdf->setCreator('Piwonie od Pawła');
        $pdf->setAuthor('Piwonie od Pawła');
        $pdf->setTitle($title);

        return $pdf;
    }

    private function useFont(Tcpdf $pdf, float $size, string $style = '', string $family = self::FONT): void
    {
        $font = $pdf->font->insert($pdf->pon, $family, $style, $size);
        $pdf->page->addContent($font['out']);
    }

    private static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    private static function money(float $amount, string $currency): string
    {
        return number_format($amount, 2, '.', '') . ' ' . $currency;
    }

    private static function formatOrderNumber(Order $order): string
    {
        return sprintf('%02d/%d', $order->getOrderId(), $order->getOrderYear());
    }

    private static function translate(array $translations, string $section, string $key): string
    {
        return (string) ($translations[$section][$key] ?? $key);
    }

    private function loadOrder(int $id): array
    {
        $order = $this->orderRepository->findOneOrderById($id);
        $customer = $order ? $this->orderingCustomerRepository->findByOrderId($order->getId()) : null;

        if (!$order || !$customer) {
            throw new \RuntimeException('Order ' . $id . ' not found');
        }

        return [$order, $customer, $this->orderItemsRepository->getOrderItemsByOrderId($order->getId())];
    }

    private function orderHtml(Order $order, OrderingCustomer $customer, array $items, array $translations, string $countryName): string
    {
        $e = self::e(...);
        $currency = $order->getCurrency();
        $orderNumber = self::formatOrderNumber($order);

        $address = ($customer->getStreet() ? $customer->getStreet() . ' ' : '')
            . $customer->getHouseNumber()
            . ($customer->getApartmentNumber() ? '/' . $customer->getApartmentNumber() : '');

        $lines = [
            $translations['pdf']['client'] . ': ' . $customer->getName() . ' ' . $customer->getSurname(),
            $translations['form_address_data_labels']['email_label'] . ': ' . $customer->getEmail(),
            $translations['form_address_data_labels']['phone_number_label'] . ': ' . $customer->getPhoneNumber(),
            $translations['form_address_data_labels']['address'] . ': ' . $address . ', ' . $customer->getZipCode() . ' ' . $customer->getCity() . ', ' . $countryName,
        ];

        $details = [
            $translations['order_details_labels']['order_number'] . ': ' . $orderNumber,
            $translations['order_details_labels']['delivery_method'] . ': ' . self::translate($translations, 'delivery_method', strtolower($order->getDeliveryMethod())),
            $translations['order_details_labels']['payment_method'] . ': ' . self::translate($translations, 'payment_method', strtolower($order->getPaymentMethod())),
            $translations['order_details_labels']['to_pay'] . ': ' . self::money($order->getFullPrice(), $currency),
        ];

        if ($order->getDeposit() > 0) {
            $details[] = $translations['order_details_labels']['deposit'] . ': ' . self::money($order->getDeposit(), $currency);
        }

        if ($order->getDiscount() > 0) {
            $details[] = $translations['order_details_labels']['discount'] . ': ' . self::money($order->getDiscount(), $currency);
        }

        if ($order->getDeposit() > 0 || $order->getDiscount() > 0) {
            $details[] = $translations['order_details_labels']['final_price'] . ': ' . self::money($order->getEndPrice(), $currency);
        }

        $details[] = $translations['order_status']['status'] . ': ' . self::translate($translations, 'order_status', strtolower($order->getOrderStatus()));
        $details[] = $translations['payment_status']['status'] . ': ' . self::translate($translations, 'payment_status', strtolower($order->getPaymentStatus()));
        $details[] = $translations['pdf']['bank_account_number'] . ': ' . bank_account($currency);

        $html = '<h3 style="text-align:center;">' . $e($translations['pdf']['title']) . '</h3>';

        foreach ($lines as $line) {
            $html .= '<p>' . $e($line) . '</p>';
        }

        $html .= '<br>';

        foreach ($details as $line) {
            $html .= '<p>' . $e($line) . '</p>';
        }

        $html .= '<br><p>' . $e($translations['pdf']['products']) . '</p>';

        if (!$items) {
            return $html . '<p>' . $e($translations['main']['no_products_in_order']) . '</p>';
        }

        $html .= '<table border="1" cellpadding="3" style="width:100%;">'
            . '<tr>'
            . '<th style="width:40%;text-align:center;">' . $e($translations['main']['product']) . '</th>'
            . '<th style="width:20%;text-align:center;">' . $e($translations['main']['quantity']) . '</th>'
            . '<th style="width:40%;text-align:center;">' . $e($translations['main']['price']) . '</th>'
            . '</tr>';

        foreach ($items as $item) {
            $html .= '<tr>'
                . '<td style="text-align:center;">' . $e($item->getPeonyName()) . '</td>'
                . '<td style="text-align:center;">' . $e($item->getQuantity()) . '</td>'
                . '<td style="text-align:center;">' . $e(self::money($item->getTotalPrice(), $item->getCurrency())) . '</td>'
                . '</tr>';
        }

        return $html . '</table>';
    }

    private function addOrderPage(Tcpdf $pdf, int $id, ?array $translations = null): Order
    {
        [$order, $customer, $items] = $this->loadOrder($id);

        $lang = $this->countryManager->getDocumentLanguage($customer->getCountry());
        $translations ??= $this->languageManager->getTranslationsForLanguage($lang);
        $countryName = $this->countryManager->getCountryName($customer->getCountry(), $lang);

        $page = $pdf->addPage();

        $this->useFont($pdf, 8);
        $pdf->addHTMLCell(
            html: $this->orderHtml($order, $customer, $items, $translations, $countryName),
            posx: 10,
            posy: 10,
            width: 190,
        );

        $imagePath = self::projectRoot() . self::PASSPORT_IMAGE;
        $size = @getimagesize($imagePath);

        if ($size) {
            $width = 60;
            $height = $width * $size[1] / $size[0];
            $imageId = $pdf->image->add($imagePath);
            $pdf->page->addContent($pdf->image->getSetImage($imageId, 140, 12, $width, $height, $page['height']));

            $this->useFont($pdf, 5.5, '', 'helvetica');
            $pdf->addTextCell(
                txt: self::formatOrderNumber($order),
                posx: 152.9,
                posy: 40.5,
                width: 40,
            );
        }

        return $order;
    }

    private static function fileName(Order $order): string
    {
        return 'Szczegoly_Zamowienia_' . $order->getOrderId() . '-' . $order->getOrderYear() . '.pdf';
    }

    public function generate(int $id, bool $save = false): string
    {
        $pdf = $this->createPdf('Szczegóły zamówienia');
        $order = $this->addOrderPage($pdf, $id);

        $fileName = self::fileName($order);
        $pdf->setPDFFilename($fileName);
        $rawPdf = $pdf->getOutPDFString();

        if ($save) {
            $dir = __DIR__ . '/../AutoPdf';

            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new \RuntimeException('Cannot create directory ' . $dir);
            }

            $pdf->savePDF($dir, $rawPdf);

            return $dir . '/' . $fileName;
        }

        $pdf->renderPDF($rawPdf);
        exit;
    }

    public function generateBatch(array $orderIds, array $translations): string
    {
        $pdf = $this->createPdf('Zamówienia');

        foreach ($orderIds as $id) {
            $this->addOrderPage($pdf, (int) $id, $translations);
        }

        if (!$orderIds) {
            $pdf->addPage();
            $this->useFont($pdf, 10);
            $pdf->addTextCell(txt: 'Brak zamówień do wydruku.', posx: 10, posy: 10, width: 190);
        }

        $pdf->setPDFFilename('zamowienia_batch.pdf');
        $pdf->renderPDF($pdf->getOutPDFString());

        return '';
    }

    public function generateDiggingPdf(): void
    {
        $seasonYear = OrderManager::seasonYear();
        $peoniesToDig = $this->orderItemsRepository->getAllPeoniesOrderedPeoniesInYear($seasonYear);
        $peoniesPSD = $this->orderItemsRepository->getAllPeoniesPSDInYear($seasonYear);

        $packedMap = [];

        foreach ($peoniesPSD as $psd) {
            $packedMap[$psd['peonyName']] = (int) $psd['packed_quantity'];
        }

        $e = self::e(...);

        $html = '<h3 style="text-align:center;">Piwonie - stan realizacji</h3>'
            . '<table border="1" cellpadding="3" style="width:100%;">'
            . '<tr>'
            . '<th style="width:44%;text-align:center;">Nazwa</th>'
            . '<th style="width:18%;text-align:center;">Zamówione</th>'
            . '<th style="width:19%;text-align:center;">SWD</th>'
            . '<th style="width:19%;text-align:center;">Do wykopania</th>'
            . '</tr>';

        foreach ($peoniesToDig as $peony) {
            $ordered = (int) $peony['total_quantity'];
            $packed = $packedMap[$peony['peonyName']] ?? 0;

            $html .= '<tr>'
                . '<td>' . $e($peony['peonyName']) . '</td>'
                . '<td style="text-align:center;">' . $ordered . '</td>'
                . '<td style="text-align:center;">' . $packed . '</td>'
                . '<td style="text-align:center;">' . max(0, $ordered - $packed) . '</td>'
                . '</tr>';
        }

        $html .= '</table>';

        $pdf = $this->createPdf('Kopanie');
        $pdf->addPage();
        $this->useFont($pdf, 9);
        $pdf->addHTMLCell(html: $html, posx: 10, posy: 10, width: 190);

        $pdf->setPDFFilename('kopanie-piwonie.pdf');
        $pdf->renderPDF($pdf->getOutPDFString());
        exit;
    }
}