<?php if (!empty($shippingReport)): ?>
    <div class="shipping-report">
        <?php if (!$shippingReport['configured']): ?>
            <p>Status zmieniony. Przesyłki nie zostały utworzone, bo połączenie z Furgonetką nie jest jeszcze skonfigurowane.</p>
        <?php else: ?>
            <?php if ($shippingReport['sent']): ?>
                <p class="shipping-report-ok">Utworzono przesyłek w Furgonetce: <?= count($shippingReport['sent']) ?>. Etykiety zostały wysłane mailem.</p>
            <?php endif; ?>
            <?php foreach ($shippingReport['failed'] as $number => $message): ?>
                <p class="shipping-report-error">Zamówienie <?= htmlspecialchars((string) $number) ?>: <?= htmlspecialchars((string) $message) ?></p>
            <?php endforeach; ?>
            <?php if (!$shippingReport['sent'] && !$shippingReport['failed']): ?>
                <p>Brak zamówień do wysłania do Furgonetki (tylko paczkomaty InPost bez utworzonej przesyłki).</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>