<?php

$orderId= $order->getOrderId() . "/" . $order->getOrderYear();

$orderStatus = strtolower($order->getOrderStatus());
$paymentStatus = strtolower($order->getPaymentStatus());
$paymentMethod = strtolower($order->getPaymentMethod());
$deliveryMethod = strtolower($order->getDeliveryMethod());

$payload =    '
    <div class="order-details">
        <h1>' . $translations['order_details_labels']['order_details'] . '</h1>
        <div class="order-info">
            <p><strong>' . $translations['order_details_labels']['order_number'] . ':</strong> ' . $orderId . '</p>
            <p><strong>' . $translations['order_details_labels']['order_date'] . ':</strong> ' . $order->getOrderDate()->format('Y-m-d H:i:s') . '</p>
            <p><strong>' . $translations['order_details_labels']['total_price'] . ':</strong> ' . $order->getTotalPrice() ." ".  $order->getCurrency() .'</p>

            ' . ($order->getDeposit() > 0 ? '<p><strong>'. $translations['order_details_labels']['deposit'] .':</strong> ' . $order->getDeposit() . ' ' . $order->getCurrency() . '</p>' : '') . '
            ' . ($order->getDiscount() > 0 ? '<p><strong>'. $translations['order_details_labels']['discount'] .':</strong> ' . $order->getDiscount() . ' ' . $order->getCurrency() . '</p>' : '') . '
            ' . (($order->getDiscount() > 0 || $order->getDeposit() > 0) ? '<p><strong>'. $translations['order_details_labels']['final_price'] .':</strong> ' .
        number_format($order->getEndPrice(), 2) . ' ' . $order->getCurrency() . '</p>' : '') . '

            <p><strong>' . $translations['order_details_labels']['payment_method'] . ':</strong> 
                <span class="paymentMethod ' . $paymentMethod . '">
                    ' . ($translations['payment_method'][$paymentMethod] ?? $order->getPaymentMethod()) . '
                </span>
            </p>

            <p><strong>' . $translations['order_details_labels']['delivery_method'] . ':</strong> 
                <span class="deliveryMethod ' . $deliveryMethod . '">
                    ' . ($translations['delivery_method'][$deliveryMethod] ?? $order->getDeliveryMethod()) . '
                </span>
            </p>

            <p><strong>' . $translations['order_details_labels']['order_status'] . ':</strong> 
                <span class="orderStatus ' . $orderStatus . '">
                    ' . ($translations['order_status'][$orderStatus] ?? $order->getOrderStatus()) . '
                </span>
            </p>

            <p><strong>' . $translations['order_details_labels']['payment_status'] . ':</strong> 
                <span class="paymentStatus ' . $paymentStatus . '">
                    ' . ($translations['payment_status'][$paymentStatus] ?? $order->getPaymentStatus()) . '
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
                    <div class="product-column product-name">' . htmlspecialchars($product['peonyName']) . '</div>
                    <div class="product-column product-quantity">' . $product['quantity'] . '</div>
                    <div class="product-column product-price">' . $product['totalPrice'] . " " .  $product['currency']. '</div>
                  </div>';
    }
} else {
    $payload .= '<p>'. $translations['main']['no_products_in_order'] . '</p>';
}

$payload .= '</div>
        <a href="'.url("historiaZamowien").'" class="back-btn">'. $translations['order_details']['back_to_order_history'] .'</a>
        <<a href="'.htmlspecialchars(url_with_params('generujPdf', ['id' => (int) $order->getId()]), ENT_QUOTES, 'UTF-8').'" target="_blank" class="pdf-btn">'  . $translations['order_details']['generate_PDF'] . '</a>
        </div>';

echo $payload;
