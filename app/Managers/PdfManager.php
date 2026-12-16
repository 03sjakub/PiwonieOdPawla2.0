<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Repositories\OrderingCustomerRepository;
use App\Repositories\OrderItemsRepository;
use App\Repositories\OrderRepository;
class PdfManager
{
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

    private function createPdf(int $fontSize = 8): \TCPDF
    {
        $pdf = new \TCPDF();

        $pdf->AddPage();

        $pdf->SetFont('dejavusans', '', $fontSize);

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        return $pdf;
    }

    public function generate(int $id, bool $save = false): string {
        $order = $this->orderRepository->findOneOrderById($id);
        $orderId = $order->getId();
        $user = $this->orderingCustomerRepository->findByOrderId($orderId);
        $productsResult = $this->orderItemsRepository->getOrderItemsByOrderId($orderId);

        $lang = $this->countryManager->getDocumentLanguage($user->getCountry());

        $translations = $this->languageManager->getTranslationsForLanguage($lang);

        $countryName = $this->countryManager->getCountryName(
            $user->getCountry(),
            $lang
        );

        $bankAccount = bank_account($order->getCurrency());

        $orderNumber = $order->getOrderId();
        if($orderNumber < 10) {
            $orderId= "0" . $order->getOrderId() . "/" . $order->getOrderYear();
        } else {
            $orderId= $order->getOrderId() . "/" . $order->getOrderYear();
        }

        $saveFileOrderId = $order->getOrderId() . "-" . $order->getOrderYear();
        $orderStatus = strtolower($order->getOrderStatus());
        $paymentStatus = strtolower($order->getPaymentStatus());
        $paymentMethod = strtolower($order->getPaymentMethod());
        $deliveryMethod = strtolower($order->getDeliveryMethod());

        $spaceBetweenRows = 6;

        $pdf = $this->createPdf();

        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['title'], 0, 1, 'C');
        $pdf->Ln(5);

        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['client'] . ': ' . $user->getName() . ' ' . $user->getSurname(), 0, 1);

        $currentX = $pdf->GetX();
        $currentY = $pdf->GetY();

        $pdf->Image(dirname(__DIR__, 2) . '/Public/img/plant-passport.png', 140, 12, 60);

        $pdf->SetXY(152.9, 39);
        $pdf->SetFont('helvetica', '', 5.5);
        $pdf->Cell(0, $spaceBetweenRows,  $orderId, 0, 1);

        $pdf->SetXY($currentX, $currentY);
        $pdf->SetFont('dejavusans', '', 8);

        $pdf->Cell(0, $spaceBetweenRows, $translations['form_address_data_labels']['email_label'] . ': ' . $user->getEmail(), 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['form_address_data_labels']['phone_number_label'] . ': ' . $user->getPhoneNumber(), 0, 1);

        $label = $translations['form_address_data_labels']['address'] . ': ';
        $pdf->Cell(
            0,
            $spaceBetweenRows,
        $label .
            ($user->getStreet() ? $user->getStreet() . ' ' : '') .
            $user->getHouseNumber() .
            ($user->getApartmentNumber() ? '/' . $user->getApartmentNumber() : '') .
            ', ',
            0,
            1
        );

        $indent = $pdf->GetStringWidth($label);

        $pdf->SetX($indent + 10);
        $pdf->Cell(0, $spaceBetweenRows, $user->getZipCode() . ' ' . $user->getCity() . ', ' . $countryName, 0, 1);
        $pdf->Ln(2);

        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['order_number'] . ': ' . $orderId, 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['delivery_method'] . ': ' . $translations['delivery_method'][$deliveryMethod], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['payment_method'] . ': ' . $translations['payment_method'][$paymentMethod], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['to_pay'] . ': ' . $order->getFullPrice() . ' ' . $order->getCurrency(), 0, 1);

        if (!empty($order->getDeposit()) && $order->getDeposit() > 0) {
            $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['deposit'] . ': ' . number_format($order->getDeposit(), 2) . ' ' . $order->getCurrency(), 0, 1);
        }

        if (!empty($order->getDiscount()) && $order->getDiscount() > 0) {
            $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['discount'] . ': ' . number_format($order->getDiscount(), 2) . ' ' . $order->getCurrency(), 0, 1);
        }

        if ((!empty($order->getDiscount()) && $order->getDiscount() > 0) || (!empty($order->getDeposit()) && $order->getDeposit() > 0)) {

            $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['final_price'] . ': ' . number_format($order->getEndPrice(), 2) . ' ' . $order->getCurrency(), 0, 1);
        }

        $pdf->Cell(0, $spaceBetweenRows, $translations['order_status']['status'] . ': ' . $translations['order_status'][$orderStatus], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['payment_status']['status'] . ': ' . $translations['payment_status'][$paymentStatus], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['bank_account_number'] . ': ' . $bankAccount, 0, 1);

        $pdf->Ln(5);
        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['products'], 0, 1, 'L');

        $widths = [0.4, 0.2, 0.4];
        $totalWidth = 190;
        $cellWidth = [
            $widths[0] * $totalWidth,
            $widths[1] * $totalWidth,
            $widths[2] * $totalWidth
        ];

        $pdf->Cell($cellWidth[0], $spaceBetweenRows, $translations['main']['product'], 1, 0, 'C');
        $pdf->Cell($cellWidth[1], $spaceBetweenRows, $translations['main']['quantity'], 1, 0, 'C');
        $pdf->Cell($cellWidth[2], $spaceBetweenRows, $translations['main']['price'], 1, 1, 'C');

        if ($productsResult) {
            foreach ($productsResult as $product) {
                $pdf->Cell($cellWidth[0], $spaceBetweenRows, $product->getPeonyName(), 1, 0, 'C');
                $pdf->Cell($cellWidth[1], $spaceBetweenRows, $product->getQuantity(), 1, 0, 'C');
                $pdf->Cell($cellWidth[2], $spaceBetweenRows, $product->getTotalPrice() . ' ' . $product->getCurrency(), 1, 1, 'C');
            }
        } else {
            $pdf->Cell(0, $spaceBetweenRows, $translations['main']['no_products_in_order'], 0, 1);
        }

        if($save) {
            $dir = __DIR__ . '/../AutoPdf';

            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new \RuntimeException('Cannot create directory ' . $dir);
            }

            $filePath = $dir . '/Szczegoly_Zamowienia_' . $saveFileOrderId . '.pdf';

            $pdf->Output($filePath, 'F');
            return $filePath;
        } else {
            $pdf->Output('Szczegoly_Zamowienia_' . $saveFileOrderId . '.pdf', 'I');
            exit;
        }

    }

    public function generateBatch(array $orderIds, array $translations): string
    {
        $pdf = new \TCPDF();
        $pdf->setPrintFooter(false);

        foreach ($orderIds as $id) {
            $this->renderOrderToPdf($pdf, $id, $translations);
        }

        return $pdf->Output("zamowienia_batch.pdf", 'I');
    }

    private function renderOrderToPdf(\TCPDF $pdf, $orderId, $translations)
    {
        $order = $this->orderRepository->findOneOrderById($orderId);
        $user = $this->orderingCustomerRepository->findByOrderId($orderId);
        $productsResult = $this->orderItemsRepository->getOrderItemsByOrderId($orderId);

        $countryName = $this->countryManager->getCountryName($user->getCountry(), $this->languageManager->getLanguage());


        $orderNumber = $order->getOrderId();

        $orderId = $orderNumber < 10
            ? "0{$orderNumber}/{$order->getOrderYear()}"
            : "{$orderNumber}/{$order->getOrderYear()}";

        $orderStatus = strtolower($order->getOrderStatus());
        $paymentStatus = strtolower($order->getPaymentStatus());
        $paymentMethod = strtolower($order->getPaymentMethod());
        $deliveryMethod = strtolower($order->getDeliveryMethod());

        $spaceBetweenRows = 6;

        $pdf->AddPage();

        $pdf->SetFont('dejavusans', '', 8);

        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['title'], 0, 1, 'C');
        $pdf->Ln(5);

        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['client'] . ': ' . $user->getName() . ' ' . $user->getSurname(), 0, 1);

        $currentX = $pdf->GetX();
        $currentY = $pdf->GetY();

        $pdf->Image(dirname(__DIR__, 2) . '/Public/img/plant-passport.png', 140, 12, 60);

        $pdf->SetXY(152.9, 39);
        $pdf->SetFont('helvetica', '', 5.5);
        $pdf->Cell(0, $spaceBetweenRows,  $orderId, 0, 1);

        $pdf->SetXY($currentX, $currentY);
        $pdf->SetFont('dejavusans', '', 8);

        $pdf->Cell(0, $spaceBetweenRows, $translations['form_address_data_labels']['email_label'] . ': ' . $user->getEmail(), 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['form_address_data_labels']['phone_number_label'] . ': ' . $user->getPhoneNumber(), 0, 1);

        $label = $translations['form_address_data_labels']['address'] . ': ';
        $pdf->Cell(
            0,
            $spaceBetweenRows,
            $label .
            ($user->getStreet() ? $user->getStreet() . ' ' : '') .
            $user->getHouseNumber() .
            ($user->getApartmentNumber() ? '/' . $user->getApartmentNumber() : '') .
            ', ',
            0,
            1
        );

        $indent = $pdf->GetStringWidth($label);

        $pdf->SetX($indent + 10);
        $pdf->Cell(0, $spaceBetweenRows, $user->getZipCode() . ' ' . $user->getCity() . ', ' . $countryName, 0, 1);
        $pdf->Ln(2);

        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['order_number'] . ': ' . $orderId, 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['delivery_method'] . ': ' . $translations['delivery_method'][$deliveryMethod], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['payment_method'] . ': ' . $translations['payment_method'][$paymentMethod], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['to_pay'] . ': ' . $order->getFullPrice() . ' ' . $order->getCurrency(), 0, 1);

        if (!empty($order->getDeposit()) && $order->getDeposit() > 0) {
            $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['deposit'] . ': ' . number_format($order->getDeposit(), 2) . ' ' . $order->getCurrency(), 0, 1);
        }

        if (!empty($order->getDiscount()) && $order->getDiscount() > 0) {
            $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['discount'] . ': ' . number_format($order->getDiscount(), 2) . ' ' . $order->getCurrency(), 0, 1);
        }

        if ((!empty($order->getDiscount()) && $order->getDiscount() > 0) || (!empty($order->getDeposit()) && $order->getDeposit() > 0)) {

            $pdf->Cell(0, $spaceBetweenRows, $translations['order_details_labels']['final_price'] . ': ' . number_format($order->getEndPrice(), 2) . ' ' . $order->getCurrency(), 0, 1);
        }

        $pdf->Cell(0, $spaceBetweenRows, $translations['order_status']['status'] . ': ' . $translations['order_status'][$orderStatus], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['payment_status']['status'] . ': ' . $translations['payment_status'][$paymentStatus], 0, 1);
        $pdf->Cell(0, $spaceBetweenRows, $translations['pdf']['bank_account_number'] . ': ' . bank_account($order->getCurrency()), 0, 1);

        $pdf->Ln(5);
        $pdf->Cell(0, $spaceBetweenRows, $translations['main']['no_products_in_order'], 0, 1, 'L');

        $widths = [0.4, 0.2, 0.4];
        $totalWidth = 190;
        $cellWidth = [
            $widths[0] * $totalWidth,
            $widths[1] * $totalWidth,
            $widths[2] * $totalWidth
        ];

        $pdf->Cell($cellWidth[0], $spaceBetweenRows, $translations['main']['product'], 1, 0, 'C');
        $pdf->Cell($cellWidth[1], $spaceBetweenRows, $translations['main']['quantity'], 1, 0, 'C');
        $pdf->Cell($cellWidth[2], $spaceBetweenRows, $translations['main']['price'], 1, 1, 'C');

        foreach ($productsResult as $product) {
            $pdf->Cell($cellWidth[0], $spaceBetweenRows, $product->getPeonyName(), 1, 0, 'C');
            $pdf->Cell($cellWidth[1], $spaceBetweenRows, $product->getQuantity(), 1, 0, 'C');
            $pdf->Cell($cellWidth[2], $spaceBetweenRows, $product->getTotalPrice() . ' ' . $product->getCurrency(), 1, 1, 'C');
        }
    }

    public function generateDiggingPdf(): void
    {
        $peoniesToDig = $this->orderItemsRepository->getAllPeoniesOrderedPeoniesInYear(OrderManager::seasonYear());
        $peoniesPSD = $this->orderItemsRepository->getAllPeoniesPSDInYear(OrderManager::seasonYear());

        $packedMap = [];

        foreach ($peoniesPSD as $psd) {
            $packedMap[$psd['peonyName']] = (int)$psd['packed_quantity'];
        }

        $pdf = $this->createPdf(10);

        $pdf->Cell(0, 10, 'Piwonie - stan realizacji', 0, 1, 'C');

        $pdf->Ln(5);

        $widths = [
            80,
            30,
            35,
            35
        ];

        $pdf->SetFont('dejavusans', 'B', 9);

        $pdf->Cell($widths[0], 8, 'Nazwa', 1, 0, 'C');
        $pdf->Cell($widths[1], 8, 'Zamówione', 1, 0, 'C');
        $pdf->Cell($widths[2], 8, 'SWD', 1, 0, 'C');
        $pdf->Cell($widths[3], 8, 'Do wykopania', 1, 1, 'C');

        $pdf->SetFont('dejavusans', '', 9);

        foreach ($peoniesToDig as $peony) {

            $ordered = (int)$peony['total_quantity'];

            $packed = $packedMap[$peony['peonyName']] ?? 0;

            $toDig = max(0, $ordered - $packed);

            $pdf->Cell(
                $widths[0],
                8,
                $peony['peonyName'],
                1
            );

            $pdf->Cell(
                $widths[1],
                8,
                (string)$ordered,
                1,
                0,
                'C'
            );

            $pdf->Cell(
                $widths[2],
                8,
                (string)$packed,
                1,
                0,
                'C'
            );

            $pdf->Cell(
                $widths[3],
                8,
                (string)$toDig,
                1,
                1,
                'C'
            );
        }

        $pdf->Output(
            'kopanie-piwonie.pdf',
            'I'
        );

        exit;
    }
}