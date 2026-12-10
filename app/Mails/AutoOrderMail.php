<?php ob_start(); ?>

    <p><?= $translations['autoMail']['hi'] ?> <?= htmlspecialchars((string)$customerName, ENT_QUOTES, 'UTF-8') ?></p>
<p><?= $translations['autoMail']['firstSentence'] ?></p>

<?php require __DIR__ . '/Partials/Customer.php'; ?>
<?php require __DIR__ . '/Partials/Order.php'; ?>

<p><?= $translations['autoMail']['secondSentence'] ?></p>
<p><?= $translations['autoMail']['secondSentence2'] ?></p>
<p><?= $translations['autoMail']['thirdSentence'] ?></p>
<p><?= $translations['autoMail']['fourthSentence'] ?></p>

<?php $mailContent = ob_get_clean(); ?>

<?php
$mailTitle = $translations['autoMail']['orderConfirmation'];
require __DIR__ . '/Partials/Layout.php';