<?php

namespace App\Managers;

use App\Entities\OrderItems;
use App\Repositories\OrderItemsRepository;
use App\Repositories\OrderRepository;
use App\Repositories\StorageRepository;

class OrderItemsManager
{
    private \mysqli $db;
    private OrderItemsRepository $orderItemsRepository;
    private StorageRepository $storageRepository;
    private OrderRepository $orderRepository;

    public function __construct(OrderItemsRepository $orderItemsRepository, StorageRepository $storageRepository, OrderRepository $orderRepository) {
        $this->orderItemsRepository = $orderItemsRepository;
        $this->storageRepository = $storageRepository;
        $this->orderRepository = $orderRepository;
        $this->db = $orderItemsRepository->getConnection();
    }

    public function getOrderItemsByOrderId(int $orderId): array {
        return $this->orderItemsRepository->getOrderItemsByOrderId($orderId);
    }

    public function getItemsWithDetails(int $orderId): array
    {
        return $this->orderItemsRepository->getItemsWithProductData($orderId);
    }

    public function editOrderTransaction(int $orderId, array $toDelete = [], array $toUpdate = [], array $toAdd = []): void
    {
        $this->db->begin_transaction();

        try {
            if (!$this->orderRepository->lockOrder($orderId)) {
                throw new \Exception("Zamówienie nie istnieje");
            }

            if (!empty($toDelete)) {
                $this->deleteItemsAndRestoreStock($orderId, $toDelete);
            }

            if (!empty($toUpdate)) {
                $this->updateQuantities($orderId, $toUpdate);
            }

            if (!empty($toAdd)) {
                foreach ($toAdd as $item) {
                    $this->addProductToOrder($orderId, $item['peonyId'], $item['quantity']);
                }
            }

            $this->updateOrderTotalPrice($orderId);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function addProductToOrder(int $orderId, int $peonyId, int $quantity): void
    {
        if ($quantity < 1) {
            throw new \Exception("Nieprawidłowa ilość produktu");
        }

        if ($this->orderItemsRepository->exists($orderId, $peonyId)) {
            throw new \Exception("Produkt już istnieje w zamówieniu, zmień mu ilość Gruby!");
        }

        $currency = $this->orderRepository->getCurrencyByOrderId($orderId);

        if ($currency === '') {
            throw new \Exception("Zamówienie nie istnieje");
        }

        $product = $this->storageRepository->getById($peonyId);

        if (!$product) {
            throw new \Exception("Produkt nie istnieje");
        }

        if (!$this->storageRepository->decreasePeonyQuantityById($peonyId, $quantity)) {
            throw new \Exception("Brak wystarczającej ilości w magazynie");
        }

        $unitPrice = $currency === 'EUR'
            ? $product['peonyPriceEUR']
            : $product['peonyPricePLN'];

        $totalPrice = $unitPrice * $quantity;

        $item = new OrderItems([
            'orderId' => $orderId,
            'peonyId' => $peonyId,
            'quantity' => $quantity,
            'currency' => $currency,
            'unitPrice' => $unitPrice,
            'totalPrice' => $totalPrice,
            'peonyName' => $product['peonyName']
        ]);

        $this->orderItemsRepository->insertItem($item);
    }

    public function updateQuantities(int $orderId, array $newQuantities): void {
        $oldItems = $this->orderItemsRepository->getQuantityForEachPeonyByOrderId($orderId, true);

        $oldMap = [];
        foreach ($oldItems as $item) {
            $oldMap[(int) $item['peonyId']] = $item;
        }

        $normalized = [];
        foreach ($newQuantities as $key => $data) {
            $peonyId = filter_var($key, FILTER_VALIDATE_INT);

            if ($peonyId === false || isset($normalized[$peonyId])) {
                throw new \Exception("Nieprawidłowy produkt w zamówieniu");
            }

            $normalized[$peonyId] = $data;
        }

        foreach ($normalized as $peonyId => $data) {
            if (!isset($oldMap[$peonyId])) {
                continue;
            }

            $rawQuantity = is_array($data) ? ($data['newQuantity'] ?? null) : null;

            if (!is_scalar($rawQuantity) || filter_var($rawQuantity, FILTER_VALIDATE_INT) === false || (int) $rawQuantity < 1) {
                throw new \Exception("Nieprawidłowa ilość produktu");
            }

            $newQuantity = (int) $rawQuantity;
            $oldQuantity = (int) $oldMap[$peonyId]['quantity'];
            $unitPrice = (float) $oldMap[$peonyId]['unitPrice'];
            $diff = $newQuantity - $oldQuantity;

            if ($diff > 0 && !$this->storageRepository->decreasePeonyQuantityById($peonyId, $diff)) {
                throw new \Exception("Brak wystarczającej ilości w magazynie");
            }

            if ($diff < 0) {
                $this->storageRepository->increasePeonyQuantityById($peonyId, -$diff);
            }

            $this->orderItemsRepository->updateItem($orderId, $peonyId, $newQuantity, $newQuantity * $unitPrice);
            $oldMap[$peonyId]['quantity'] = $newQuantity;
        }
    }

    public function deleteItemsAndRestoreStock(int $orderId, array $peonies): void {
        $items = $this->orderItemsRepository->getQuantityForEachPeonyByOrderId($orderId, true);

        $map = [];
        foreach ($items as $item) {
            $map[(int) $item['peonyId']] = (int) $item['quantity'];
        }


        foreach ($peonies as $peonyId) {
            $peonyId = (int)$peonyId;

            if (!isset($map[$peonyId])) {
                continue;
            }

            $quantity = $map[$peonyId];

            $this->storageRepository->increasePeonyQuantityById($peonyId, $quantity);
            $this->orderItemsRepository->deleteItem($orderId, $peonyId);
            unset($map[$peonyId]);
        }
    }

    public function updateOrderTotalPrice(int $orderId): void
    {
        $totalPrice = $this->orderItemsRepository->getTotalPrice($orderId);
        $this->orderRepository->updateOrderPrices($orderId, $totalPrice);
    }

    public function getAllOrderedPeonies(): array {
        $peoniesToDig = $this->orderItemsRepository->getAllPeoniesOrderedPeoniesInYear();
        $peoniesPSD = $this->orderItemsRepository->getAllPeoniesPSDInYear();

        return [
            'peoniesToDig' => $peoniesToDig,
            'peoniesPSD' => $peoniesPSD
        ];
    }
}