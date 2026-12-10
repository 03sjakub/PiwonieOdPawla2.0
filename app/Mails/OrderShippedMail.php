<?php ob_start(); ?>

    <p><?= $translations['orderShippedMail']['hi'] ?> <?= htmlspecialchars((string)$customerName, ENT_QUOTES, 'UTF-8') ?></p>
<p><?= $translations['orderShippedMail']['firstSentence'] ?></p>

<?php require __DIR__ . '/Partials/Customer.php'; ?>
<?php require __DIR__ . '/Partials/Order.php'; ?>

<p><?= $translations['orderShippedMail']['attachment'] ?></p>

<?php $mailContent = ob_get_clean(); ?>

<?php
$mailTitle = $translations['orderShippedMail']['heading'];
require __DIR__ . '/Partials/Layout.php';