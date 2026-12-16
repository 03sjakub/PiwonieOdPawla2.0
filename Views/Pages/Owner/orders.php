<?php

$selectedStatusOrder = $filters['statusOrder'] ?? '';
$selectedPaymentMethod = $filters['paymentMethod'] ?? '';
$selectedStatusPayment = $filters['statusPayment'] ?? '';
$selectedYear = (string) ($filters['orderYear'] ?? '');
$search = $filters['search'] ?? '';

?>

<div id="filtrowanieDanych">
    <form id="order-filter-form" method="POST" action="">
        <div class="filter-group">
            <label for="statusOrder">
                Filtruj po statusie:
            </label>
            <select name="statusOrder" id="statusOrder">
                <option value="">Wszystkie</option>
                <option value="preparation"<?= $selectedStatusOrder === 'preparation' ? 'selected' : '' ?>>W przygotowaniu</option>
                <option value="shipped"<?= $selectedStatusOrder === 'shipped' ? 'selected' : '' ?>>Wysłane</option>
                <option value="delivered"<?= $selectedStatusOrder === 'delivered' ? 'selected' : '' ?>>Dostarczone</option>
                <option value="packed"<?= $selectedStatusOrder === 'packed' ? 'selected' : '' ?>>Spakowane</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="paymentMethod">
                Pobranie/Konto:
            </label>
            <select name="paymentMethod" id="paymentMethod">
                <option value="">Wszystkie</option>
                <option value="bank_transfer"<?= $selectedPaymentMethod === 'bank_transfer' ? ' selected' : '' ?>>konto</option>
                <option value="cash_on_delivery"<?= $selectedPaymentMethod === 'cash_on_delivery' ? ' selected' : '' ?>>pobranie</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="statusPayment">
                Filtruj po płatności:
            </label>
            <select name="statusPayment" id="statusPayment">
                <option value="">Wszystkie</option>
                <option value="paid"<?= $selectedStatusPayment === 'paid' ? 'selected' : '' ?>>zapłacono</option>
                <option value="unpaid"<?= $selectedStatusPayment === 'unpaid' ? 'selected' : '' ?>>niezapłacono</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="orderYear">
                Filtruj po roku:
            </label>
            <select name="orderYear" id="orderYear" data-default="<?= htmlspecialchars($selectedYear, ENT_QUOTES, 'UTF-8') ?>">
                <option value="">Wszystkie</option>
                <?php foreach ($orderYears as $year): ?>
                    <option value="<?= (int) $year ?>"<?= $selectedYear === (string) $year ? ' selected' : '' ?>><?= 2000 + (int) $year ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="search">
                Szukaj:
            </label>
            <input
                type="text"
                name="search"
                id="search"
                value="<?= htmlspecialchars($search) ?>"
            >
        </div>
        <button type="button" id="reset-order-filters" class="order-filter-reset">
            Wyczyść filtry
        </button>

    </form>

</div>
<div class="bulk-toggle-wrap">
    <span class="orders-count">
        Liczba zamówień dla wybranych filtrów:
        <strong id="orders-count"><?= count($result ?? []) ?></strong>
    </span>

    <button type="button" id="toggle-bulk-mode" class="bulk-mode-button">
        Zmień status zamówień
    </button>

</div>

<form method="POST" action="" id="bulk-form">
    <div id="bulk-bar">
        <select name="bulk_status" class="bulk-status-select">
            <option value="">Wybierz status</option>
            <option value="preparation">W przygotowaniu</option>
            <option value="packed">Spakowane</option>
            <option value="shipped">Wysłane</option>
            <option value="delivered">Dostarczone</option>
        </select>
        <button type="submit" name="bulk_update" class="bulk-save-button">
            Zapisz zmiany
        </button>
        <button type="button" id="cancel-bulk-mode" class="bulk-cancel-button">
            Anuluj
        </button>
    </div>
    <div class="orders-list" id="ordersList">
    <?php
        if ($result) {
            foreach ($result as $order) {
                $orderId =
                    $order['orderId'] .
                    "/" .
                    $order['orderYear'];

                $paymentStatus =
                    $order['paymentStatus'] ?? '';

                $paymentMethod =
                    $order['paymentMethod'] ?? '';

                $orderStatus =
                    $order['orderStatus'] ?? '';

                ?>

        <div class="order-item">
            <div class="bulk-checkbox">
                <input
                    type="checkbox"
                    name="selected_orders[]"
                    value="<?= (int)$order['id'] ?>"
                >
            </div>
            <h3>Numer zamówienia:<?= htmlspecialchars($orderId) ?></h3>
            <p><strong>Data zamówienia:</strong><?= htmlspecialchars($order['orderDate'] ?? '') ?></p>
            <p><strong>Łączna cena:</strong><?= htmlspecialchars($order['totalPrice'] ?? '') ?><?= htmlspecialchars($order['currency'] ?? '') ?></p>
            <p><strong>Metoda płatności:</strong><?= htmlspecialchars($translations['payment_method'][$paymentMethod] ?? $paymentMethod) ?></p>
            <p><strong>Status płatności:</strong><?= htmlspecialchars($translations['payment_status'][$paymentStatus] ?? $paymentStatus) ?></p>
            <p><strong>Status zamówienia:</strong><?= htmlspecialchars($translations['order_status'][$orderStatus] ?? $orderStatus) ?></p>

            <?php if (
                !empty($order['name']) &&
                !empty($order['surname'])
            ): ?>

            <p><strong>Klient:</strong><?= htmlspecialchars($order['name'])?> <?= htmlspecialchars($order['surname']) ?></p>
            <?php else: ?><p><strong>Brak danych klienta lub gościa</strong></p><?php endif; ?>
                <div class="order-actions">
                    <a href="<?= url_with_params('szczegolyZamowieniaOwner', ['id' => $order['id']]) ?>" class="order-details-button">Szczegóły</a>
                    <button type="submit" name="delete_order" value="<?= (int)$order['id'] ?>" class="order-delete-button"
                            data-confirm="Czy na pewno chcesz usunąć to zamówienie?">
                        Usuń
                    </button>
                </div>
            </div>

        <?php
            }
        } else {
            ?>
            <p class="no-orders-message">Brak zamówień.</p>
            <?php
        }
        ?>
    </div>
</form>