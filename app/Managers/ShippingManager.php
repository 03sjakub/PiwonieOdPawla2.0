<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Entities\Order;
use App\Entities\Shipment;
use App\Repositories\ShipmentRepository;

class ShippingManager
{
    public const PARCEL_SIZES = ['A', 'B', 'C'];
    public const DEFAULT_SIZE = 'B';
    public const LARGE_SIZE = 'C';
    public const MAX_ROOTS_FOR_DEFAULT_SIZE = 2;
    private const CLAIM_STALE_SECONDS = 900;

    public function __construct(
        private ShipmentRepository $shipmentRepository,
        private FurgonetkaManager $furgonetka,
        private OrderManager $orderManager,
        private MailManager $mailManager,
        private LanguageManager $languageManager,
    ) {
    }

    public static function parseSize(mixed $size): ?string
    {
        $size = is_string($size) ? strtoupper(trim($size)) : '';

        return in_array($size, self::PARCEL_SIZES, true) ? $size : null;
    }

    public static function sizeForRoots(int $roots): string
    {
        return $roots > self::MAX_ROOTS_FOR_DEFAULT_SIZE ? self::LARGE_SIZE : self::DEFAULT_SIZE;
    }

    public function suggestedSizes(array $orderIds): array
    {
        $counts = $this->orderManager->getRootCounts($orderIds);
        $sizes = [];

        foreach ($orderIds as $orderId) {
            $sizes[(int) $orderId] = self::sizeForRoots($counts[(int) $orderId] ?? 0);
        }

        return $sizes;
    }

    public function saveSize(int $orderId, mixed $size): void
    {
        $size = self::parseSize($size);
        $order = $size !== null ? $this->orderManager->getOrder($orderId) : null;

        if ($order && $order->getDeliveryMethod() === 'inpost') {
            $this->shipmentRepository->saveSize($orderId, $size);
        }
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
            && ($shipment === null || (!$shipment->isSent() && !$shipment->isSending()));
    }

    public function shipOrders(array $orderIds, mixed $size = null): array
    {
        $report = ['sent' => [], 'failed' => [], 'busy' => [], 'skipped' => 0, 'configured' => $this->furgonetka->isConfigured()];

        if (!$report['configured']) {
            return $report;
        }

        $sizeOverride = self::parseSize($size);
        $suggestedSizes = $this->suggestedSizes($orderIds);
        $batch = [];

        foreach (array_unique(array_map('intval', $orderIds)) as $orderId) {
            $order = $this->orderManager->getOrder($orderId);
            $customer = $order ? $this->orderManager->getOrderingCustomer($orderId) : null;
            $existing = $this->shipmentRepository->findByOrderId($orderId);

            if (!$order || !$customer || $order->getDeliveryMethod() !== 'inpost' || !$order->getParcelPointCode() || $existing?->isSent()) {
                $report['skipped']++;
                continue;
            }

            $orderSize = $sizeOverride ?? $existing?->getSize() ?? $suggestedSizes[$orderId] ?? self::DEFAULT_SIZE;

            if (!$this->shipmentRepository->claim($orderId, $orderSize, self::CLAIM_STALE_SECONDS)) {
                $report['busy'][] = $order->getOrderId() . '/' . $order->getOrderYear();
                continue;
            }

            $batch[$orderId] = [
                'order' => $order,
                'customer' => $customer,
                'size' => $orderSize,
                'previousPackageId' => $existing?->getFurgonetkaPackageId(),
                'previousCommandUuid' => $existing?->getOrderCommandUuid(),
            ];
        }

        if (!$batch) {
            return $report;
        }

        set_time_limit(max(120, 30 + 5 * count($batch)));

        $labels = [];
        $labelOrders = [];
        $finished = [];

        try {
            $results = $this->furgonetka->sendMany(
                $batch,
                fn (int $orderId, string $packageId) => $this->shipmentRepository->save(
                    Shipment::created($orderId, 'inpost', $batch[$orderId]['size'], $packageId)
                ),
                fn (int $orderId, string $uuid) => $this->shipmentRepository->setOrderCommand($orderId, $uuid)
            );

            foreach ($results as $orderId => $result) {
                $order = $batch[$orderId]['order'];
                $customer = $batch[$orderId]['customer'];
                $orderSize = $batch[$orderId]['size'];
                $number = $order->getOrderId() . '/' . $order->getOrderYear();

                if ($result['error'] !== null) {
                    $this->shipmentRepository->save(
                        Shipment::failed($orderId, 'inpost', $orderSize, $result['error'], $result['packageId'], $result['commandUuid'] ?? null)
                    );
                    $finished[$orderId] = true;
                    $report['failed'][$number] = $result['error'];
                    continue;
                }

                $this->shipmentRepository->save(
                    Shipment::sent($orderId, 'inpost', $orderSize, (string) $result['packageId'], $result['trackingNumber'])
                );
                $finished[$orderId] = true;

                $report['sent'][$number] = $result['trackingNumber'];

                $labelPath = $this->storeLabel($result['label'], $number);

                if ($labelPath !== null) {
                    $labels[$labelPath] = 'etykieta-' . str_replace('/', '-', $number) . '.pdf';
                }

                $labelOrders[] = [
                    'number' => $number,
                    'receiver' => trim($customer->getName() . ' ' . $customer->getSurname()),
                    'point' => $order->getParcelPointCode(),
                    'size' => $orderSize,
                    'tracking' => $result['trackingNumber'],
                    'label' => $labelPath !== null,
                ];
            }

            if ($labelOrders || $report['failed']) {
                $this->mailOwner($labelOrders, $report['failed'], $labels);
            }
        } finally {
            foreach (array_keys($batch) as $orderId) {
                if (!isset($finished[$orderId])) {
                    $this->shipmentRepository->releaseClaim($orderId, 'Wysyłka została przerwana. Kliknij „Ponów wysyłkę do Furgonetki”.');
                }
            }

            foreach (array_keys($labels) as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        return $report;
    }

    private function storeLabel(?string $label, string $number): ?string
    {
        if ($label === null || $label === '') {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'label_');

        if ($path === false || file_put_contents($path, $label) === false) {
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
        }
    }
}