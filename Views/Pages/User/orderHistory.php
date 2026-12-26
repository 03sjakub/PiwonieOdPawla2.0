<?php
if ($orders) {
    $payload = '<div class="order-list">';
    $payload .= '   <h1>' . $translations['orders_history']['your_orders'] . '</h1>';
    foreach ($orders as $row) {
        $id = $row->getId();
        $orderId = $row->getOrderId() . "/" . $row->getOrderYear();
        $orderDate = $row->getOrderDate()->format('Y-m-d H:i:s');
        $totalPrice = number_format($row->getFullPrice(), 2, '.', '');
        $orderStatus = $row->getOrderStatus();
        $paymentStatus = $row->getPaymentStatus();
        $payload .= '
                <a href="'.url_with_params('szczegolyZamowienia', ['id' => $id]).'" class="order-card">
                    <h2>' . $translations['main']['order'] . ' #' . $orderId . '</h2>
                    <p><strong>' . $translations['main']['date'] . ':</strong> '  . $orderDate . '</p>
                    <p><strong>' . $translations['main']['price'] . ':</strong> '  . $totalPrice . ' ' . htmlspecialchars((string) $row->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>
                    <p><strong>' . $translations['order_status']['status'] . ':</strong> '  . $translations['order_status'][$orderStatus] . '</span></p>
                    <p><strong>' . $translations['payment_status']['status'] . ':</strong> '  . $translations['payment_status'][$paymentStatus] . '</span></p>
                </a>
                </a>
            ';
    }

    $payload .= '</div>';
} else {
    $payload = '<p>' . $translations['orders_history']['no_orders'] . '</p>';
}

echo $payload;


