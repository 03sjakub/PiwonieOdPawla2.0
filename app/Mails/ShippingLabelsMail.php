<?php ob_start(); ?>

    <p>W załącznikach są etykiety przesyłek utworzonych w Furgonetce (<?= (int) count($labelOrders) ?>).</p>

    <ul>
        <?php foreach ($labelOrders as $labelOrder): ?>
            <li>
                Zamówienie <?= htmlspecialchars((string) $labelOrder['number'], ENT_QUOTES, 'UTF-8') ?>
                – <?= htmlspecialchars((string) $labelOrder['receiver'], ENT_QUOTES, 'UTF-8') ?>,
                paczkomat <?= htmlspecialchars((string) $labelOrder['point'], ENT_QUOTES, 'UTF-8') ?>,
                gabaryt <?= htmlspecialchars((string) $labelOrder['size'], ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($labelOrder['tracking'])): ?>
                    (nr przesyłki <?= htmlspecialchars((string) $labelOrder['tracking'], ENT_QUOTES, 'UTF-8') ?>)
                <?php endif; ?>
                <?php if (empty($labelOrder['label'])): ?>
                    – etykieta nie była jeszcze gotowa, pobierz ją z panelu Furgonetki
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

<?php if (!empty($failedOrders)): ?>
    <p>Nie udało się utworzyć przesyłek dla zamówień:</p>
    <ul>
        <?php foreach ($failedOrders as $number => $message): ?>
            <li><?= htmlspecialchars((string) $number, ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php $mailContent = ob_get_clean(); ?>

<?php
$mailTitle = 'Etykiety przesyłek';
require __DIR__ . '/Partials/Layout.php';