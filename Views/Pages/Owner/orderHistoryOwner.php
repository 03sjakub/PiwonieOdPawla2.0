<?php

if ($client) {
    echo "<h2 class='orders-title'>Zamówienia użytkownika: "
        . htmlspecialchars($client->getName())
        . " "
        . htmlspecialchars($client->getSurname())
        . "</h2>";
} elseif ($customer->getGuestId()) {
    echo "<h2 class='orders-title'>Zamówiono jako gość id: "
        . htmlspecialchars($customer->getGuestId())
        . " "
        . htmlspecialchars($customer->getName())
        . " "
        . htmlspecialchars($customer->getSurname())
        . "</h2>";
} else {
    echo "<h2 class='orders-title'>Zamówienie z usuniętego konta: "
        . htmlspecialchars($customer->getName())
        . " "
        . htmlspecialchars($customer->getSurname())
        . "</h2>";
}

echo "<div class='orders-container'>";

echo '<a href="' . url('uzytkownicy') . '" class="back-btn">← Powrót do wszystkich użytkowników</a>';

if (!empty($orders)) {

    foreach ($orders as $order) {

        $orderNumber = $order->getOrderId() . '/' . $order->getOrderYear();
        $orderDate = $order->getOrderDate()->format('Y-m-d H:i:s');
        $totalPrice = number_format($order->getFullPrice(), 2, '.', '') . ' ' . htmlspecialchars((string) $order->getCurrency(), ENT_QUOTES, 'UTF-8');

        echo "
        <a href='" . url_with_params('szczegolyZamowieniaOwner', [
                'id' => $order->getId()
            ]) . "' class='order-card'>

            <div class='order-card-header'>
                <span class='order-number'>
                    Zamówienie #{$orderNumber}
                </span>

                <span class='order-arrow'>→</span>
            </div>

            <div class='order-card-info'>
                <div class='order-info-item'>
                    <span class='order-info-label'>Data</span>
                    <span class='order-info-value'>{$orderDate}</span>
                </div>

                <div class='order-info-item'>
                    <span class='order-info-label'>Cena</span>
                    <span class='order-info-value order-price'>
                        {$totalPrice}
                    </span>
                </div>
            </div>

        </a>";
    }

} else {

    echo "
    <div class='no-orders'>
        <p>Brak zamówień dla tego użytkownika.</p>
    </div>";
}

echo "</div>";
?>