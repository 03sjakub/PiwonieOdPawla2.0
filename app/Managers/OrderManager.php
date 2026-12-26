<?php

namespace App\Managers;

use DateTime;
use App\Entities\Order;
use App\Entities\OrderingCustomer;
use App\Entities\OrderItems;
use App\Repositories\OrderingCustomerRepository;
use App\Repositories\OrderItemsRepository;
use App\Repositories\OrderRepository;
use App\Repositories\StorageRepository;

class OrderManager
{
    public const SEASON_START_MONTH = 12;
    private \mysqli $db;
    private OrderRepository $orderRepository;
    private OrderingCustomerRepository $orderingCustomerRepository;
    private OrderItemsRepository $orderItemsRepository;
    private StorageRepository $storageRepository;

    public function __construct(
        OrderRepository $orderRepository,
        OrderingCustomerRepository $orderingCustomerRepository,
        OrderItemsRepository $orderItemsRepository,
        StorageRepository $storageRepository)
    {
        $this->orderRepository = $orderRepository;
        $this->orderingCustomerRepository = $orderingCustomerRepository;
        $this->orderItemsRepository = $orderItemsRepository;
        $this->storageRepository = $storageRepository;
        $this->db = $storageRepository->getConnection();
    }

    public function getAllUserOrders(int $userId): array {
        return $this->orderRepository->getAllOrdersByUserId($userId);
    }

    public function getOrderingCustomer(int $orderId): ?OrderingCustomer {
        return $this->orderingCustomerRepository->findByOrderId($orderId);
    }

    public function getRootCounts(array $orderIds): array
    {
        return $this->orderItemsRepository->getRootCounts($orderIds);
    }

    public function getOrder(int $id): ?Order {
        return $this->orderRepository->findOneOrderById($id);
    }

    public function createOrder(array $session): array
    {
        try {
            $this->orderRepository->lockOrderNumbers();
        } catch (\Throwable $e) {
            error_log('Order not saved: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }

        try {
            return $this->saveOrder($session);
        } finally {
            $this->orderRepository->unlockOrderNumbers();
        }
    }

    private function saveOrder(array $session): array
    {
        $this->db->begin_transaction();

        try {

            if (empty($session['app']['koszyk']['items']) || !is_array($session['app']['koszyk']['items'])) {
                throw new \Exception('Pusty koszyk');
            }

            $clientId = $session['user']['userId'] ?? null;
            $guestId = $clientId ? null : uniqid('guest_');

            $year = self::seasonYear();
            $nextNumber = $this->orderRepository->getNextOrderNumber($year);

            $currency = $session['user']['currency'] ?? 'PLN';

            if ($currency === 'PLN') {
                $fullPrice = $session['app']['fullPricePLN'] ?? 0;
            } else {
                $fullPrice = $session['app']['fullPriceEUR'] ?? 0;
            }

            $totalPrice = $session['app']['totalProductsPrice'] ?? 0;
            $deliveryCost = $session['app']['deliveryCost'] ?? 0;

            $order = new Order([
                'orderId' => $nextNumber,
                'clientId' => $clientId,
                'guestId' => $guestId,
                'orderYear' => $year,
                'deliveryCost' => $deliveryCost,
                'fullPrice' => $fullPrice,
                'totalPrice' => $totalPrice,
                'currency' => $currency,
                'orderStatus' => 'preparation',
                'paymentStatus' => 'unpaid',
                'paymentMethod' => $session['app']['paymentMethod'],
                'deliveryMethod' => $session['app']['deliveryMethod'],
                'orderDate' => date('Y-m-d H:i:s'),
                'deposit' => 0,
                'discount' => 0,
                'endPrice' => $fullPrice,
                'printed' => 0
            ]);

            $parcelPoint = $session['app']['parcelPoint'] ?? null;

            if ($session['app']['deliveryMethod'] === 'inpost') {
                if (!is_array($parcelPoint) || empty($parcelPoint['code'])) {
                    throw new \Exception('Brak wybranego paczkomatu');
                }

                $order->setParcelPoint((string) $parcelPoint['code'], (string) ($parcelPoint['name'] ?? ''));
            }

            $orderId = $this->orderRepository->insertOrder($order);

            if (!$orderId) {
                throw new \Exception('Błąd zapisu zamówienia');
            }

            $userData = $session['app']['dostawa'];

            $orderingCustomer = new OrderingCustomer([
                'clientId' => $clientId,
                'orderId' => $orderId,
                'name' => $userData['name'],
                'surname' => $userData['surname'],
                'email' => $userData['email'],
                'country' => $userData['country'],
                'city' => $userData['city'],
                'street' => $userData['street'],
                'houseNumber' => $userData['houseNumber'],
                'apartmentNumber' => $userData['apartmentNumber'],
                'zipCode' => $userData['zipCode'],
                'countryCode' => $userData['countryCode'],
                'phoneNumber' => $userData['phoneNumber'],
                'date' => date('Y-m-d H:i:s'),
                'guestId' => $guestId
            ]);

            $this->orderingCustomerRepository
                ->insertOrderingCustomer($orderingCustomer);

            foreach ($session['app']['koszyk']['items'] ?? [] as $product) {

                $quantity = $product['quantity'];

                $unitPrice =
                    ($currency === 'EUR')
                        ? $product['priceEUR']
                        : $product['pricePLN'];

                $totalItemPrice = $quantity * $unitPrice;

                $item = new OrderItems([
                    'orderId' => $orderId,
                    'peonyId' => $product['peonyId'],
                    'quantity' => $quantity,
                    'currency' => $currency,
                    'unitPrice' => $unitPrice,
                    'totalPrice' => $totalItemPrice,
                    'peonyName' => $product['title']
                ]);

                $this->orderItemsRepository->insertItem($item);

                $success = $this->storageRepository
                    ->decreasePeonyQuantityById(
                        $product['peonyId'],
                        $quantity
                    );

                if (!$success) {
                    throw new \Exception(
                        'Brak produktu na stanie: ' . $product['title']
                    );
                }
            }

            $this->db->commit();

            return [
                'success' => true,
                'orderId' => $orderId,
                'orderNumber' => $nextNumber . '/' . $year,
            ];

        } catch (\Throwable $e) {

            $this->db->rollBack();

            error_log('Order not saved: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public static function seasonYear(?DateTime $date = null): int {
        $date ??= new DateTime();
        $year = (int) $date->format('y');

        return (int) $date->format('n') >= self::SEASON_START_MONTH ? ($year + 1) % 100 : $year;
    }

    public function getOrderYears(): array {
        $years = $this->orderRepository->getOrderYears();
        $years[] = self::seasonYear();
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    public function getDefaultOrderYear(): string {
        return (string) self::seasonYear();
    }

    public function deleteOrder(int $id): array {
        $this->orderRepository->lockOrderNumbers();

        try {
            return $this->removeOrder($id);
        } finally {
            $this->orderRepository->unlockOrderNumbers();
        }
    }

    private function removeOrder(int $id): array {
        $this->db->begin_transaction();

        try {
            if (!$this->orderRepository->lockOrder($id)) {
                $this->db->rollback();

                return [
                    'success' => false,
                    'message' => 'order does not exist'
                ];
            }

            $order = $this->orderItemsRepository->getQuantityForEachPeonyByOrderId($id, true);

            foreach ($order as $orderItem) {
                $this->storageRepository->increasePeonyQuantityById($orderItem->getPeonyId(), $orderItem->getQuantity());
            }

            $this->orderRepository->deleteOrderById($id);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        return [
            'success' => true
        ];
    }

    public function getAllOrders(array $filters): array {
        return $this->orderRepository->getAllOrders($filters);
    }

    public function updateAmounts(int $orderId, float $discount, float $deposit): bool {
        $order = $this->getOrder($orderId);

        if (!$order || $discount < 0 || $deposit < 0 || round($discount + $deposit, 2) > round($order->getTotalPrice() + $order->getDeliveryCost(), 2)) {
            return false;
        }

        return $this->orderRepository->updateOrderAmounts($discount, $deposit, $orderId);
    }

    public function updateParcelPoint(int $orderId, string $code, string $name): bool
    {
        return $this->orderRepository->updateParcelPoint($orderId, $code, $name);
    }

    public function updatePaymentStatus(int $orderId, string $paymentStatus): bool {

        $validStatuses = [
            'paid',
            'unpaid'
        ];

        if (!in_array($paymentStatus, $validStatuses, true)) {
            throw new \InvalidArgumentException('Nieprawidłowy status płatności.');
        }

        return $this->orderRepository->updatePaymentStatus(
            $orderId,
            $paymentStatus
        );
    }

    public function updateOrderStatus(int $orderId, string $status): bool
    {
        $allowedStatuses = [
            'preparation',
            'packed',
            'shipped',
            'delivered'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException('Nieprawidłowy status.');
        }

        return $this->orderRepository->updateOrderStatus(
            $orderId,
            $status
        );
    }
}