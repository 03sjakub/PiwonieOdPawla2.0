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
    private const DIGGING_ROWS_PER_PAGE = 30;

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

    private const LINE_HEIGHT = 5.5;

    private function text(Tcpdf $pdf, string $text, float $x, float $y, float $width, string $halign = 'L'): void
    {
        $pdf->addTextCell(
            txt: $text,
            posx: $x,
            posy: $y,
            width: $width,
            halign: $halign,
            drawcell: false,
        );
    }

    private function orderDetails(Order $order, OrderingCustomer $customer, array $translations, string $countryName): array
    {
        $currency = $order->getCurrency();

        $address = ($customer->getStreet() ? $customer->getStreet() . ' ' : '')
            . $customer->getHouseNumber()
            . ($customer->getApartmentNumber() ? '/' . $customer->getApartmentNumber() : '');

        $client = [
            $translations['pdf']['client'] . ': ' . $customer->getName() . ' ' . $customer->getSurname(),
            $translations['form_address_data_labels']['email_label'] . ': ' . $customer->getEmail(),
            $translations['form_address_data_labels']['phone_number_label'] . ': ' . $customer->getPhoneNumber(),
        ];

        $addressLines = [
            $address,
            $customer->getZipCode() . ' ' . $customer->getCity() . ', ' . $countryName,
        ];

        $details = [
            $translations['order_details_labels']['order_number'] . ': ' . self::formatOrderNumber($order),
            $translations['order_details_labels']['delivery_method'] . ': ' . self::translate($translations, 'delivery_method', strtolower($order->getDeliveryMethod())),
            $translations['order_details_labels']['payment_method'] . ': ' . self::translate($translations, 'payment_method', strtolower($order->getPaymentMethod())),
            $translations['order_details_labels']['to_pay'] . ': ' . self::money($order->getFullPrice(), $currency),
        ];

        if ($order->getParcelPointLabel() !== null) {
            array_splice($details, 2, 0, [$translations['DoP']['parcel_point'] . ': ' . $order->getParcelPointLabel()]);
        }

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
        if ($order->getPaymentMethod() === 'bank_transfer') {
            $details[] = $translations['pdf']['bank_account_number'] . ': ' . bank_account($currency);
        }

        return [$client, $addressLines, $details];
    }

    private function itemsTableHtml(array $items, array $translations): string
    {
        $e = self::e(...);

        $html = '<table border="1" cellpadding="3" style="width:100%;">'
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

    private function writeOrder(Tcpdf $pdf, Order $order, OrderingCustomer $customer, array $items, array $translations, string $countryName): void
    {
        [$client, $addressLines, $details] = $this->orderDetails($order, $customer, $translations, $countryName);

        $left = 10.0;
        $labelWidth = 24.0;
        $textWidth = 128.0;
        $lineHeight = self::LINE_HEIGHT;

        $this->useFont($pdf, 12, 'B');
        $this->text($pdf, $translations['pdf']['title'], $left, 12, 190, 'C');

        $this->useFont($pdf, 8);
        $y = 24.0;

        foreach ($client as $line) {
            $this->text($pdf, $line, $left, $y, $textWidth);
            $y += $lineHeight;
        }

        $this->text($pdf, $translations['form_address_data_labels']['address'] . ':', $left, $y, $labelWidth);

        foreach ($addressLines as $line) {
            $this->text($pdf, $line, $left + $labelWidth, $y, $textWidth - $labelWidth);
            $y += $lineHeight;
        }

        $y += $lineHeight;

        foreach ($details as $line) {
            $this->text($pdf, $line, $left, $y, 190);
            $y += $lineHeight;
        }

        $y += $lineHeight;
        $this->text($pdf, $translations['pdf']['products'], $left, $y, 190);
        $y += $lineHeight + 1;

        if (!$items) {
            $this->text($pdf, $translations['main']['no_products_in_order'], $left, $y, 190);
            return;
        }

        $pdf->addHTMLCell(html: $this->itemsTableHtml($items, $translations), posx: $left, posy: $y, width: 190);
    }

    private function addOrderPage(Tcpdf $pdf, int $id, ?array $translations = null): Order
    {
        [$order, $customer, $items] = $this->loadOrder($id);

        if ($translations === null) {
            $lang = $this->countryManager->getDocumentLanguage($customer->getCountry());
            $translations = $this->languageManager->getTranslationsForLanguage($lang);
        } else {
            $lang = $this->languageManager->getLanguage();
        }

        $countryName = $this->countryManager->getCountryName($customer->getCountry(), $lang);

        $page = $pdf->addPage();

        $this->writeOrder($pdf, $order, $customer, $items, $translations, $countryName);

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
                posx: 153.7,
                posy: 40.7,
                width: 40,
                drawcell: false,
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

            $path = realpath($dir) . DIRECTORY_SEPARATOR . bin2hex(random_bytes(8)) . '_' . $fileName;

            if (file_put_contents($path, $rawPdf, LOCK_EX) === false) {
                throw new \RuntimeException('Cannot write PDF ' . $path);
            }

            return $path;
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

    public function generateDiggingPdf(array $rows, array $filters): void
    {
        $e = self::e(...);
        $center = 'text-align:center;';

        $summaryHeader = '<tr>'
            . '<th style="width:25%;' . $center . '">Nazwa</th>'
            . '<th style="width:10%;' . $center . '">Zamówione</th>'
            . '<th style="width:8%;' . $center . '">SWD</th>'
            . '<th style="width:10%;' . $center . '">Do wykopania</th>'
            . '<th style="width:15%;' . $center . '">Nadwyżka</th>';

        foreach (DiggingManager::PURPOSES as $purposeLabel) {
            $summaryHeader .= '<th style="width:16%;' . $center . '">Wykopane – ' . $e(mb_strtolower($purposeLabel)) . '</th>';
        }

        $summaryHeader .= '</tr>';

        $summaryRows = [];

        foreach ($rows as $row) {
            $surplusLines = DiggingManager::sizeLines($row['surplusBySize'], '+', $row['surplusWithoutSize']);

            $html = '<tr>'
                . '<td>' . $e($row['peonyName']) . '</td>'
                . '<td style="' . $center . '">' . (int) $row['ordered'] . '</td>'
                . '<td style="' . $center . '">' . (int) $row['packed'] . '</td>'
                . '<td style="' . $center . '">' . (int) $row['toDig'] . '</td>'
                . '<td style="' . $center . '">' . ($surplusLines ? implode('<br>', array_map($e, $surplusLines)) : '0') . '</td>';

            foreach (array_keys(DiggingManager::PURPOSES) as $purpose) {
                $lines = DiggingManager::sizeLines($row['dugByPurposeSize'][$purpose] ?? []);
                $html .= '<td style="' . $center . '">' . ($lines ? implode('<br>', array_map($e, $lines)) : '0') . '</td>';
            }

            $summaryRows[] = $html . '</tr>';
        }

        $entriesHeader = '<tr>'
            . '<th style="width:36%;' . $center . '">Piwonia</th>'
            . '<th style="width:12%;' . $center . '">Rok</th>'
            . '<th style="width:14%;' . $center . '">Rozmiar</th>'
            . '<th style="width:14%;' . $center . '">Ilość</th>'
            . '<th style="width:24%;' . $center . '">Przeznaczenie</th>'
            . '</tr>';

        $entryRows = [];

        foreach ($rows as $row) {
            if (!$row['entries']) {
                continue;
            }

            $first = true;

            foreach ($row['entries'] as $entry) {
                $entryRows[] = '<tr>'
                    . '<td style="font-weight:bold;">' . ($first ? $e($row['peonyName']) : '') . '</td>'
                    . '<td style="' . $center . '">' . DiggingManager::fullYear($entry->getDiggingYear()) . '</td>'
                    . '<td style="' . $center . '">' . $e(DiggingManager::SIZES[$entry->getSize()] ?? $entry->getSize()) . '</td>'
                    . '<td style="' . $center . '">' . $entry->getQuantity() . '</td>'
                    . '<td style="' . $center . '">' . $e(DiggingManager::PURPOSES[$entry->getPurpose()] ?? $entry->getPurpose()) . '</td>'
                    . '</tr>';
                $first = false;
            }

            $entryRows[] = '<tr>'
                . '<td></td><td></td>'
                . '<td style="' . $center . 'font-weight:bold;">Razem</td>'
                . '<td style="' . $center . 'font-weight:bold;">' . (int) $row['dugTotal'] . '</td>'
                . '<td></td>'
                . '</tr>';
        }

        $parts = [];

        foreach ($filters as $label => $value) {
            $parts[] = $label . ': ' . $value;
        }

        $parts[] = 'Wygenerowano: ' . date('d.m.Y H:i');
        $subtitle = implode('  |  ', $parts);

        $pdf = $this->createPdf('Kopanie');

        $this->addDiggingTablePages($pdf, 'Piwonie – stan realizacji', $subtitle, $summaryHeader, $summaryRows, 'Brak piwonii z zamówieniami lub wpisami dla wybranych filtrów.');
        $this->addDiggingTablePages($pdf, 'Wykopane partie', $subtitle, $entriesHeader, $entryRows, 'Brak wpisów dla wybranych filtrów.');

        $pdf->setPDFFilename('kopanie-piwonie.pdf');
        $pdf->renderPDF($pdf->getOutPDFString());
        exit;
    }

    private function addDiggingTablePages(Tcpdf $pdf, string $title, string $subtitle, string $headerRow, array $rows, string $emptyText): void
    {
        $e = self::e(...);
        $chunks = $rows ? array_chunk($rows, self::DIGGING_ROWS_PER_PAGE) : [[]];

        foreach ($chunks as $index => $chunk) {
            $pdf->addPage();
            $this->useFont($pdf, 8);

            $html = '<h3 style="text-align:center;">' . $e($title . ($index > 0 ? ' (cd.)' : '')) . '</h3>'
                . '<p>' . $e($subtitle) . '</p>';

            $html .= $chunk
                ? '<table border="1" cellpadding="3" style="width:100%;">' . $headerRow . implode('', $chunk) . '</table>'
                : '<p>' . $e($emptyText) . '</p>';

            $pdf->addHTMLCell(html: $html, posx: 10, posy: 10, width: 190);
        }
    }
}