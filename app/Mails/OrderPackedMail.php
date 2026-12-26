<?php ob_start(); ?>

<p><?= $translations['orderPackedMail']['hi'] ?> <?= htmlspecialchars((string)$customerName, ENT_QUOTES, 'UTF-8') ?></p>
<p><?= $translations['orderPackedMail'][$deliveryMethod === 'own_pickup' ? 'pickupSentence' : 'firstSentence'] ?></p>

<?php require __DIR__ . '/Partials/Customer.php'; ?>
<?php require __DIR__ . '/Partials/Order.php'; ?>

<p><?= $translations['orderPackedMail']['attachment'] ?></p>

<?php $mailContent = ob_get_clean(); ?>

<?php
$mailTitle = $translations['orderPackedMail']['heading'];
require __DIR__ . '/Partials/Layout.php';