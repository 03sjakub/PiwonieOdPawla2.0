<?php ob_start(); ?>

<p><?= $translations['paymentStatusMail']['hi'] ?> <?= htmlspecialchars((string)$customerName, ENT_QUOTES, 'UTF-8') ?></p>
<p><?= $translations['paymentStatusMail']['firstSentence'] ?></p>

<?php require __DIR__ . '/Partials/Customer.php'; ?>
<?php require __DIR__ . '/Partials/Order.php'; ?>

<p><?= $translations['paymentStatusMail']['attachment'] ?></p>

<?php $mailContent = ob_get_clean(); ?>

<?php
$mailTitle = $translations['paymentStatusMail']['paymentConfirmation'];
require __DIR__ . '/Partials/Layout.php';