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
                            <p><strong>' . $translations['order_details_labels']['total_price'] . ':</strong> ' . $order->getTotalPrice() . " " . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>
                            <p><strong>' . $translations['order_details_labels']['delivery_cost'] . ':</strong> ' . $order->getDeliveryCost() . " " . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>
                            <p><strong>' . $translations['order_details_labels']['full_price'] . ':</strong> ' . $order->getFullPrice() . " " . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>

                        ' . ($order->getDeposit() > 0 ? '<p><strong>' . $translations['order_details_labels']['deposit'] . ':</strong> ' . $order->getDeposit(). ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>' : '') . '
                        ' . ($order->getDiscount() > 0 ? '<p><strong>' . $translations['order_details_labels']['discount'] . ':</strong> ' . $order->getDiscount() . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8') . '</p>' : '') . '
                        ' . (($order->getDiscount() > 0 || $order->getDeposit() > 0) ? '<p><strong>' . $translations['order_details_labels']['final_price'] . ':</strong> ' .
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

                            ' . ($order->getParcelPointLabel() !== null ? '<div class="parcel-point-line">
                                <p><strong>' . $translations['DoP']['parcel_point'] . ':</strong> ' . htmlspecialchars($order->getParcelPointLabel(), ENT_QUOTES, 'UTF-8') . '</p>
                                ' . ($order->getDeliveryMethod() === 'inpost' && !$shipment?->isSent() ? '<form action="" method="POST" id="parcelPointForm">
                                    <button type="button" id="changeParcelPoint" class="btn" data-api-key="' . htmlspecialchars((string) env('FURGONETKA_MAP_KEY', ''), ENT_QUOTES, 'UTF-8') . '">Zmień paczkomat</button>
                                    <input type="hidden" name="parcelPointCode" value="' . htmlspecialchars((string) $order->getParcelPointCode(), ENT_QUOTES, 'UTF-8') . '">
                                    <input type="hidden" name="parcelPointName" value="' . htmlspecialchars((string) $order->getParcelPointName(), ENT_QUOTES, 'UTF-8') . '">
                                    <input type="hidden" name="action" value="changeParcelPoint">
                                </form>' : '') . '
                            </div>' : '') . '
                            ' . ($shipment !== null ? '<p><strong>Furgonetka:</strong> ' . ($shipment->isPending() || $shipment->isSending()
            ? 'gabaryt ' . htmlspecialchars((string) $shipment->getSize(), ENT_QUOTES, 'UTF-8') . ($shipment->isSending() ? ', trwa wysyłka' : ', jeszcze nie wysłano')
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
                                    ' . htmlspecialchars((string) ($translations['payment_status'][$paymentStatus] ?? $order->getPaymentStatus()), ENT_QUOTES, 'UTF-8') . '
                                </span>
                            </p>
                    <form action="" method="POST" class="order-admin-form">
                        <div class="order-form-row">
                            <label class="order-form-field">Rabat
                                <input type="number" step="1.00" name="discount" placeholder="Kwota rabatu" value="' . htmlspecialchars($order->getDiscount()) . '" class="order-form-control discount-input">
                            </label>
                            <label class="order-form-field">Zaliczka
                                <input type="number" step="1.00" name="deposit" placeholder="Kwota zaliczki" value="' . htmlspecialchars($order->getDeposit()) . '" class="order-form-control deposit-input">
                            </label>
                            <input type="hidden" name="fullPrice" value="' . htmlspecialchars($order->getFullPrice()) . '">
                            <button name="action" value="updateAmounts" class="btn">Aktualizuj kwoty</button>
                        </div>

                        <div class="order-form-row">
                            <select name="status" class="order-form-control status-dropdown">
                                <option value="preparation" ' . ($order->getOrderStatus() == 'preparation' ? 'selected' : '') . '>W przygotowaniu</option>
                                <option value="packed" ' . ($order->getOrderStatus() == 'packed' ? 'selected' : '') . '>Spakowane</option>
                                <option value="shipped" ' . ($order->getOrderStatus() == 'shipped' ? 'selected' : '') . '>Wysłane</option>
                                <option value="delivered" ' . ($order->getOrderStatus() == 'delivered' ? 'selected' : '') . '>Dostarczone</option>
                            </select>
                            <select name="paymentStatus" class="order-form-control paymentStatus-dropdown">
                                <option value="paid" ' . ($order->getPaymentStatus() == 'paid' ? 'selected' : '') . '>Zapłacono</option>
                                <option value="unpaid" ' . ($order->getPaymentStatus() == 'unpaid' ? 'selected' : '') . '>Niezapłacono</option>
                            </select>
                            <button name="action" value="changeStatus" class="btn">Zmień status</button>
                        </div>
                        ' . ($order->getDeliveryMethod() === 'inpost' && !$shipment?->isSent() ? '
                        <div class="order-form-row">
                            <label class="order-form-field">Gabaryt paczkomatu
                                <select name="parcel_size" class="order-form-control parcel-size-dropdown">' . implode('', array_map(fn ($size) => '<option value="' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . '"' . ($size === ($shipment?->getSize() ?? $suggestedSize) ? ' selected' : '') . '>' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . ($size === $suggestedSize ? ' (sugerowany)' : '') . '</option>', $parcelSizes)) . '</select>
                            </label>
                            <button name="action" value="saveParcelSize" class="btn">Zapisz gabaryt</button>
                            ' . ($order->getOrderStatus() === 'packed' && $order->getParcelPointCode() ? '<button name="action" value="sendShipment" class="btn">' . ($shipment && !$shipment->isPending() ? 'Ponów wysyłkę do Furgonetki' : 'Wyślij do Furgonetki') . '</button>' : '') . '
                        </div>' : '') . '
                        <input type="hidden" name="orderId" value="' . $order->getId() . '">
                    </form>
                    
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
                    <div class="product-column product-price">' . number_format($product->getTotalPrice(), 2, '.', '') . " " . htmlspecialchars((string) $product->getCurrency(), ENT_QUOTES, 'UTF-8') . '</div>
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