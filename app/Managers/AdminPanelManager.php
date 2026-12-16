<?php

namespace App\Managers;

use App\Repositories\OrderRepository;

class AdminPanelManager
{
    private OrderRepository $orderRepository;
    private PdfManager $pdfManager;
    public function __construct(OrderRepository $orderRepository, PdfManager $pdfManager) {
        $this->orderRepository = $orderRepository;
        $this->pdfManager = $pdfManager;
    }

    public function getOrderYears(): array {
        $years = $this->orderRepository->getOrderYears();
        $years[] = OrderManager::seasonYear();
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

	public function printOrders(string $action, array $translations): void
	{
	    if ($action === 'paid') {
	        $ordersId = $this->orderRepository->getPaidOrders($action, 0);
	    } elseif ($action === 'cash_on_delivery') {
	        $ordersId = $this->orderRepository->getCashOnDeliveryOrders(0);
	    } else {
	        $ordersId = [];
	    }
	
	    $this->pdfManager->generateBatch($ordersId, $translations);
	
	    $this->orderRepository->updatePrintedStatus($ordersId);
	}

    public function getMoneyInfo(array $filters): array {
        return $this->orderRepository->getMoneyInfo($filters);
    }
}