<?php
ob_start();
require __DIR__ . '/shippingReport.php';
$shippingReportHtml = ob_get_clean();

$payload = ' <div class="order-details">' . $shippingReportHtml . '
            <h1>Szczegóły zamówienia</h1>

            <div class="order-info">
                            <a href="'.url_with_params('edytujUzytkownika', ['id' => $order->getId()]) .'"class="btn-data-user">Edytuj dane</a>
                            <p><strong>' . $translations['order_details_labels']['order_number'] . ':</strong> ' . $order->getOrderId() . '/' . $order->getOrderYear() . '</p>
                            <p><strong>' . $translations['order_details_labels']['order_date'] . ':</strong> ' . $order->getOrderDate()->format('Y-m-d H:i:s') . '</p>
                            <p><strong>' . $translations['order_details_labels']['total_price'] . ':</strong> ' . $order->getTotalPrice() . " " . $order->getCurrency() . '</p>
                            <p><strong>' . $translations['order_details_labels']['delivery_cost'] . ':</strong> ' . $order->getDeliveryCost() . " " . $order->getCurrency() . '</p>
                            <p><strong>' . $translations['order_details_labels']['full_price'] . ':</strong> ' . $order->getFullPrice() . " " . $order->getCurrency() . '</p>

                        ' . ($order->getDeposit() > 0 ? '<p><strong>' . $translations['order_details_labels']['deposit'] . ':</strong> ' . $order->getDeposit(). ' ' . $order->getCurrency() . '</p>' : '') . '
                        ' . ($order->getDiscount() > 0 ? '<p><strong>' . $translations['order_details_labels']['discount'] . ':</strong> ' . $order->getDiscount() . ' ' . $order->getCurrency() . '</p>' : '') . '
                        ' . (($order->getDiscount() > 0 || $order->getDeposit() > 0) ? '<p><strong>' . $translations['order_details_labels']['final_price'] . ':</strong> ' .
        number_format($order->getEndPrice(), 2) . ' ' . $order->getCurrency() . '</p>' : '') . '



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
                            ' . ($shipment !== null ? '<p><strong>Furgonetka:</strong> ' . ($shipment->isPending()
            ? 'gabaryt ' . htmlspecialchars((string) $shipment->getSize(), ENT_QUOTES, 'UTF-8') . ', jeszcze nie wysłano'
            : ($shipment->isSent()
                ? 'przesyłka utworzona, gabaryt ' . htmlspecialchars((string) $shipment->getSize(), ENT_QUOTES, 'UTF-8') . ($shipment->getTrackingNumber() ? ', nr ' . ($shipment->getTrackingUrl() ? '<a href="' . htmlspecialchars($shipment->getTrackingUrl(), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' . htmlspecialchars($shipment->getTrackingNumber(), ENT_QUOTES, 'UTF-8') . '</a>' : htmlspecialchars($shipment->getTrackingNumber(), ENT_QUOTES, 'UTF-8')) : '')
                : '<span class="shipment-error-text">błąd: ' . htmlspecialchars((string) $shipment->getError(), ENT_QUOTES, 'UTF-8') . '</span>')) . '</p>' : '') . '

                            <p><strong>' . $translations['order_details_labels']['order_status'] . ':</strong> 
                                <span class="orderStatus' . $orderStatus . '">
                                    ' . ($translations['order_status'][$orderStatus] ?? htmlspecialchars((string) $order->getOrderStatus(), ENT_QUOTES, 'UTF-8')) . '
                                </span>
                            </p>

                            <p><strong>' . $translations['order_details_labels']['payment_status'] . ':</strong> 
                                <span class="paymentStatus ' . $paymentStatus . '">
                                    ' . ($translations['payment_status'][$paymentStatus] ?? $order->getPaymentStatus()) . '
                                </span>
                            </p>
                    <form action="" method="POST">
                        <p>
                        <strong>Rabat: </strong><input type="number" step="1.00" name="discount" placeholder="Kwota rabatu" value="' . htmlspecialchars($order->getDiscount()) . '" class="discount-input">
                        <strong>Zaliczka: </strong><input type="number" step="1.00" name="deposit" placeholder="Kwota zaliczki" value="' . htmlspecialchars($order->getDeposit()) . '" class="deposit-input">
                        <input type="hidden" name="fullPrice" value="' . htmlspecialchars($order->getFullPrice()) . '">
                        <button name="action" value="updateAmounts" class="btn">Aktualizuj kwoty</button>
                        </p>

                        <select name="status" class="status-dropdown">
                            <option value="preparation" ' . ($order->getOrderStatus() == 'preparation' ? 'selected' : '') . '>W przygotowaniu</option>
                            <option value="packed" ' . ($order->getOrderStatus() == 'packed' ? 'selected' : '') . '>Spakowane</option>
                            <option value="shipped" ' . ($order->getOrderStatus() == 'shipped' ? 'selected' : '') . '>Wysłane</option>
                            <option value="delivered" ' . ($order->getOrderStatus() == 'delivered' ? 'selected' : '') . '>Dostarczone</option>
                        </select>
                          <select name="paymentStatus" class="paymentStatus-dropdown">
                            <option value="paid" ' . ($order->getPaymentStatus() == 'paid' ? 'selected' : '') . '>Zapłacono</option>
                            <option value="unpaid" ' . ($order->getPaymentStatus() == 'unpaid' ? 'selected' : '') . '>Niezapłacono</option>
                        </select>
                        ' . ($order->getDeliveryMethod() === 'inpost' && !$shipment?->isSent() ? '<label class="parcel-size-label">Gabaryt paczkomatu
                            <select name="parcel_size" class="parcel-size-dropdown">' . implode('', array_map(fn ($size) => '<option value="' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . '"' . ($size === ($shipment?->getSize() ?? $defaultParcelSize) ? ' selected' : '') . '>' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . '</option>', $parcelSizes)) . '</select>
                        </label>
                        <button name="action" value="saveParcelSize" class="btn">Zapisz gabaryt</button>' : '') . '
                        <input type="hidden" name="orderId" value="' . $order->getId() . '">

                        <button name="action" value="changeStatus" class="btn">Zmień status</button>
                        ' . ($order->getDeliveryMethod() === 'inpost' && $order->getOrderStatus() === 'packed' && $order->getParcelPointCode() && !$shipment?->isSent() ? '<button name="action" value="sendShipment" class="btn">' . ($shipment ? 'Ponów wysyłkę do Furgonetki' : 'Wyślij do Furgonetki') . '</button>' : '') . '
                    </form>
                </p>
            </div>

        <div class="order-products">
        <h2>Produkty w zamówieniu</h2>
            <div class="product-item header">
                <div class="product-column"><strong>Nazwa</strong></div>
                <div class="product-column"><strong>Ilość</strong></div>
                <div class="product-column"><strong>Cena</strong></div>
            </div>';

if ($items) {
    foreach ($items as $product) {
        $payload .= '<div class="product-item">
                    <div class="product-column product-name">' . htmlspecialchars($product->getPeonyName()) . '</div>
                    <div class="product-column product-quantity">' . $product->getQuantity() . '</div>
                    <div class="product-column product-price">' . number_format($product->getTotalPrice(), 2, '.', '') . " " . $product->getCurrency() . '</div>
                  </div>';
    }
} else {
    $payload .= "<p>Brak produktów w zamówieniu.</p>";
}
$payload .= '</div>';

if($orderingCustomer->getId()) {
    $payload .= '<a href='. url_with_params('historiaZamowienOwner', ['id' => $orderingCustomer->getId()]).' class="back-btn">Powrót do historii zamówień</a>';
}

$payload .= '
        <a href='. url('orders') .' class="back-btn">Powrót wszystkich zamówień</a>
        <a href='. url_with_params('generujPdf', ['id' => $order->getId()]).'  target="_blank" class="pdf-btn">Generuj PDF</a>
        <a href='. url_with_params('edytujZamowienie', ['id' => $order->getId()]).' class="pdf-btn">Edytuj zamówienie</a>

        
        
        </div>';

echo $payload;