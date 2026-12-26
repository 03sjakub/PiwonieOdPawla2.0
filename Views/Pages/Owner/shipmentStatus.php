<?php if ($order->getDeliveryMethod() === 'inpost'): ?>
    <?php $orderShipment = $shipments[$order->getId()] ?? null; ?>
    <p class="shipment-status">
        <strong>Furgonetka:</strong>
        <?php if ($orderShipment === null): ?>
            <span class="shipment-badge shipment-none">nie wysłano (<?= htmlspecialchars($suggestedSizes[$order->getId()] ?? 'B') ?>)</span>
        <?php elseif ($orderShipment->isSending()): ?>
            <span class="shipment-badge shipment-none">trwa wysyłka (<?= htmlspecialchars((string) $orderShipment->getSize()) ?>)</span>
        <?php elseif ($orderShipment->isPending()): ?>
            <span class="shipment-badge shipment-none">nie wysłano (<?= htmlspecialchars((string) $orderShipment->getSize()) ?>)</span>
        <?php elseif ($orderShipment->isSent()): ?>
            <span class="shipment-badge shipment-sent">utworzono (<?= htmlspecialchars((string) $orderShipment->getSize()) ?>)</span>
            <?php if ($orderShipment->getTrackingNumber()): ?>
                <?= htmlspecialchars($orderShipment->getTrackingNumber()) ?>
            <?php endif; ?>
        <?php else: ?>
            <span class="shipment-badge shipment-error" title="<?= htmlspecialchars((string) $orderShipment->getError()) ?>">błąd</span>
        <?php endif; ?>
    </p>
<?php endif; ?>