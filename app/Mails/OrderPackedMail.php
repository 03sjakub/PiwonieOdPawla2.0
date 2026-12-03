<?php ob_start(); ?>

<p><?= $translations['orderPackedMail']['hi'] ?> <?= $customerName ?></p>
<p><?= $translations['orderPackedMail']['firstSentence'] ?></p>

<?php require __DIR__ . '/Partials/Customer.php'; ?>
<?php require __DIR__ . '/Partials/Order.php'; ?>

<p><?= $translations['orderPackedMail']['attachment'] ?></p>

<?php $mailContent = ob_get_clean(); ?>

<?php
$mailTitle = $translations['orderPackedMail']['heading'];
require __DIR__ . '/Partials/Layout.php';