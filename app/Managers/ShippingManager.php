<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Entities\Shipment;
use App\Repositories\ShipmentRepository;
use App\Shipping\ShipmentException;
use App\Shipping\ShipmentGateway;
use App\Shipping\ShipmentRequestData;
use App\Shipping\ShipmentResult;

class ShippingManager
{
    public const PARCEL_SIZES = ['A', 'B', 'C'];
    public const DEFAULT_SIZE = 'B';

    public function __construct(
        private ShipmentRepository $shipmentRepository,
        private ShipmentGateway $gateway,
        private OrderManager $orderManager,
        private MailManager $mailManager,
        private LanguageManager $languageManager,
    ) {
    }

    public static function normalizeSize(mixed $size): string
    {
        $size = is_string($size) ? strtoupper(trim($size)) : '';

        return in_array($size, self::PARCEL_SIZES, true) ? $size : self::DEFAULT_SIZE;
    }

    public function getShipment(int $orderId): ?Shipment
    {
        return $this->shipmentRepository->findByOrderId($orderId);
    }

    public function getShipments(array $orderIds): array
    {
        return $this->shipmentRepository->findByOrderIds($orderIds);
    }

    public function canShip(Order $order, ?Shipment $shipment): bool
    {
        return $order->getDeliveryMethod() === 'inpost'
            && $order->getParcelPointCode() !== null
            && $order->getParcelPointCode() !== ''
            && ($shipment === null || !$shipment->isSent());
    }

    public function shipOrders(array $orderIds, mixed $size): array
    {
        $report = ['sent' => [], 'failed' => [], 'skipped' => 0, 'configured' => $this->gateway->isConfigured()];

        if (!$report['configured']) {
            return $report;
        }

        $size = self::normalizeSize($size);
        $labels = [];
        $labelOrders = [];

        foreach (array_unique(array_map('intval', $orderIds)) as $orderId) {
            $order = $this->orderManager->getOrder($orderId);
            $customer = $order ? $this->orderManager->getOrderingCustomer($orderId) : null;

            if (!$order || !$customer || !$this->canShip($order, $this->shipmentRepository->findByOrderId($orderId))) {
                $report['skipped']++;
                continue;
            }

            $number = $order->getOrderId() . '/' . $order->getOrderYear();

            try {
                $result = $this->gateway->send($this->buildRequest($order, $customer, $size));
            } catch (ShipmentException $e) {
                $this->shipmentRepository->save(Shipment::failed($orderId, 'inpost', $size, $e->getMessage()));
                $report['failed'][$number] = $e->getMessage();
                continue;
            } catch (\Throwable $e) {
                error_log('Furgonetka: ' . $e->getMessage());
                $this->shipmentRepository->save(Shipment::failed($orderId, 'inpost', $size, 'Nieoczekiwany błąd połączenia z Furgonetką.'));
                $report['failed'][$number] = 'Nieoczekiwany błąd połączenia z Furgonetką.';
                continue;
            }

            $this->shipmentRepository->save(
                Shipment::sent($orderId, 'inpost', $size, $result->packageId, $result->trackingNumber)
            );

            $report['sent'][$number] = $result->trackingNumber;

            $labelPath = $this->storeLabel($result, $number);

            if ($labelPath !== null) {
                $labels[$labelPath] = 'etykieta-' . str_replace('/', '-', $number) . '.pdf';
            }

            $labelOrders[] = [
                'number' => $number,
                'receiver' => trim($customer->getName() . ' ' . $customer->getSurname()),
                'point' => $order->getParcelPointCode(),
                'size' => $size,
                'tracking' => $result->trackingNumber,
            ];
        }

        if ($labelOrders || $report['failed']) {
            $this->mailOwner($labelOrders, $report['failed'], $labels);
        }

        return $report;
    }

    public function buildRequest(Order $order, OrderingCustomer $customer, string $size): ShipmentRequestData
    {
        return new ShipmentRequestData(
            reference: $order->getOrderId() . '/' . $order->getOrderYear(),
            carrier: 'inpost',
            size: self::normalizeSize($size),
            receiverName: trim($customer->getName() . ' ' . $customer->getSurname()),
            receiverEmail: $customer->getEmail(),
            receiverPhone: self::nationalPhone($customer->getPhoneNumber()),
            parcelPointCode: (string) $order->getParcelPointCode(),
        );
    }

    public static function nationalPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 11 && str_starts_with($digits, '48')) {
            return substr($digits, 2);
        }

        return $digits;
    }

    private function storeLabel(ShipmentResult $result, string $number): ?string
    {
        if ($result->labelPdf === null || $result->labelPdf === '') {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'label_');

        if ($path === false || file_put_contents($path, $result->labelPdf) === false) {
            error_log('Furgonetka: nie zapisano etykiety ' . $number);
            return null;
        }

        return $path;
    }

    private function mailOwner(array $labelOrders, array $failedOrders, array $labels): void
    {
        $ownerEmail = env('SHOP_OWNER_EMAIL', env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME')));

        try {
            if ($ownerEmail) {
                $this->mailManager->sendWithAttachments(
                    'ShippingLabelsMail',
                    [
                        'labelOrders' => $labelOrders,
                        'failedOrders' => $failedOrders,
                        'translations' => $this->languageManager->getTranslationsForLanguage('pl'),
                    ],
                    $ownerEmail,
                    'Etykiety przesyłek InPost (' . count($labelOrders) . ')',
                    $labels
                );
            }
        } catch (\Throwable $e) {
            error_log('Furgonetka: nie wysłano maila z etykietami: ' . $e->getMessage());
        } finally {
            foreach (array_keys($labels) as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }
}