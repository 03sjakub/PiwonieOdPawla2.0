<?php

$orderId= $order->getOrderId() . "/" . $order->getOrderYear();

$orderStatus = htmlspecialchars(strtolower((string) $order->getOrderStatus()), ENT_QUOTES, 'UTF-8');
$paymentStatus = strtolower($order->getPaymentStatus());
$paymentMethod = htmlspecialchars(strtolower((string) $order->getPaymentMethod()), ENT_QUOTES, 'UTF-8');
$deliveryMethod = htmlspecialchars(strtolower((string) $order->getDeliveryMethod()), ENT_QUOTES, 'UTF-8');

$payload =    '
    <div class="order-details">
        <h1>' . $translations['order_details_labels']['order_details'] . '</h1>
        <div class="order-info">
            <p><strong>' . $translations['order_details_labels']['order_number'] . ':</strong> ' . $orderId . '</p>
            <p><strong>' . $translations['order_details_labels']['order_date'] . ':</strong> ' . $order->getOrderDate()->format('Y-m-d H:i:s') . '</p>
            <p><strong>' . $translations['order_details_labels']['total_price'] . ':</strong> ' . $order->getTotalPrice() ." ".  htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') .'</p>
            <p><strong>' . $translations['order_details_labels']['delivery_cost'] . ':</strong> ' . $order->getDeliveryCost() . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>
            <p><strong>' . $translations['order_details_labels']['full_price'] . ':</strong> ' . $order->getFullPrice() . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>

            ' . ($order->getDeposit() > 0 ? '<p><strong>'. $translations['order_details_labels']['deposit'] .':</strong> ' . $order->getDeposit() . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>' : '') . '
            ' . ($order->getDiscount() > 0 ? '<p><strong>'. $translations['order_details_labels']['discount'] .':</strong> ' . $order->getDiscount() . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>' : '') . '
            ' . (($order->getDiscount() > 0 || $order->getDeposit() > 0) ? '<p><strong>'. $translations['order_details_labels']['final_price'] .':</strong> ' .
        number_format($order->getEndPrice(), 2) . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>' : '') . '

            <p><strong>' . $translations['order_details_labels']['payment_method'] . ':</strong> 
                <span class="paymentMethod ' . $paymentMethod . '">
                    ' . ($translations['payment_method'][$paymentMethod] ?? htmlspecialchars((string) $order->getPaymentMethod(), ENT_QUOTES, 'UTF-8')) . '
                </span>
            </p>

            <p><strong>' . $translations['order_details_labels']['delivery_method'] . ':</strong> 
                <span class="deliveryMethod ' . $deliveryMethod . '">
                    ' . ($translations['delivery_method'][$deliveryMethod] ?? htmlspecialchars((string) $order->getDeliveryMethod(), ENT_QUOTES, 'UTF-8')) . '
                </span>
            </p>

            ' . ($order->getParcelPointLabel() !== null ? '<p><strong>' . $translations['DoP']['parcel_point'] . ':</strong> ' . htmlspecialchars($order->getParcelPointLabel(), ENT_QUOTES, 'UTF-8') . '</p>' : '') . '
            ' . (isset($shipment) && $shipment?->isSent() && $shipment->getTrackingNumber() ? '<p><strong>' . $translations['order_details_labels']['tracking_number'] . ':</strong> ' . ($shipment->getTrackingUrl() ? '<a href="' . htmlspecialchars($shipment->getTrackingUrl(), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' . htmlspecialchars($shipment->getTrackingNumber(), ENT_QUOTES, 'UTF-8') . '</a>' : htmlspecialchars($shipment->getTrackingNumber(), ENT_QUOTES, 'UTF-8')) . '</p>' : '') . '

            <p><strong>' . $translations['order_details_labels']['order_status'] . ':</strong> 
                <span class="orderStatus ' . $orderStatus . '">
                    ' . ($translations['order_status'][$orderStatus] ?? htmlspecialchars((string) $order->getOrderStatus(), ENT_QUOTES, 'UTF-8')) . '
                </span>
            </p>

            <p><strong>' . $translations['order_details_labels']['payment_status'] . ':</strong> 
                <span class="paymentStatus ' . $paymentStatus . '">
                    ' . htmlspecialchars((string) ($translations['payment_status'][$paymentStatus] ?? $order->getPaymentStatus()), ENT_QUOTES, 'UTF-8') . '
                </span>
            </p>
        </div>

        <div class="order-products">
        <h2>' . $translations['order_details_labels']['products_in_order'] . '</h2>
            <div class="product-item header">
                <div class="product-column"><strong>' . $translations['main']['name'] . '</strong></div>
                <div class="product-column"><strong>' . $translations['main']['quantity'] . '</strong></div>
                <div class="product-column"><strong>' . $translations['main']['price'] . '</strong></div>
        </div>';

if ($productsResult) {
    foreach ($productsResult as $product) {
        $payload .= '<div class="product-item">
                    <div class="product-column product-name">' . htmlspecialchars($product->getPeonyName()) . '</div>
                    <div class="product-column product-quantity">' . $product->getQuantity() . '</div>
                    <div class="product-column product-price">' . number_format($product->getTotalPrice(), 2, '.', '') . " " . htmlspecialchars((string) $product->getCurrency(), ENT_QUOTES, 'UTF-8'). '</div>
                  </div>';
    }
} else {
    $payload .= '<p>'. $translations['main']['no_products_in_order'] . '</p>';
}

$payload .= '</div>
        <a href="'.url("historiaZamowien").'" class="back-btn">'. $translations['order_details']['back_to_order_history'] .'</a>
        <a href="'.htmlspecialchars(url_with_params('generujPdf', ['id' => (int) $order->getId()]), ENT_QUOTES, 'UTF-8').'" target="_blank" class="pdf-btn">'  . $translations['order_details']['generate_PDF'] . '</a>
        </div>';

echo $payload;