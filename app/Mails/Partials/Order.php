<?php

$accountNumber = bank_account($currency);

$depositRow = '';
if ($deposit>0) {
    $depositRow = "
            <tr>
                <th>".$translations['autoMail']['deposit']."</th>
                <td>".number_format($deposit, 2)." $currency</td>
            </tr>";
}

$discountRow = '';
if ($discount>0) {
    $discountRow = "
            <tr>
                <th>".$translations['autoMail']['discount']."</th>
                <td>".number_format($discount, 2)." $currency</td>
            </tr>";
}

$endPriceRow = '';
if (($deposit > 0 || $discount > 0) && $paymentStatus !== 'paid') {
    $endPriceRow = "
            <tr>
                <th>".$translations['autoMail']['endPrice']."</th>
                <td>".number_format($endPrice, 2)." $currency</td>
            </tr>";
}
?>


<div class='order-details'>
    <h3><?= $translations['autoMail']['orderDetails'] ?></h3>
    <table>
        <tr><th><?= $translations['autoMail']['orderId'] ?></th><td><?= $orderNumber ?></td></tr>
        <tr><th><?= $translations['autoMail']['orderDate'] ?></th><td><?= $orderDate ?></td></tr>
        <tr><th><?= $translations['autoMail']['produktPrice'] ?></th><td><?= $orderAmount ?></td></tr>
        <tr><th><?= $translations['autoMail']['deliveryCost'] ?></th><td><?= $deliveryAmount ?></td></tr>
        <tr><th><?= $translations['autoMail']['price'] ?></th><td><?= $fullAmount ?></td></tr>
        <?= $depositRow ?>
        <?= $discountRow ?>
        <?= $endPriceRow ?>
        <tr><th><?=$translations['autoMail']['paymentMethod']?></th><td><?= htmlspecialchars($translations['autoMail'][$paymentMethod] ?? $translations['payment_method'][$paymentMethod] ?? $paymentMethod, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th><?=$translations['autoMail']['paymentStatus']?></th><td><?= htmlspecialchars($translations['autoMail'][$paymentStatus] ?? $translations['payment_status'][$paymentStatus] ?? $paymentStatus, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th><?=$translations['autoMail']['deliveryMethod']?></th><td><?= htmlspecialchars($translations['autoMail'][$deliveryMethod] ?? $translations['delivery_method'][$deliveryMethod] ?? $deliveryMethod, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <?php if (!empty($parcelPoint)): ?>
            <tr><th><?= htmlspecialchars($translations['DoP']['parcel_point'], ENT_QUOTES, 'UTF-8') ?></th><td><?= htmlspecialchars($parcelPoint, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <?php endif; ?>
        <?php if ($paymentMethod === 'bank_transfer' && $paymentStatus !== 'paid'): ?>
            <tr><th><?=$translations['autoMail']['accountNumber']?></th><td><?= $accountNumber ?></td></tr>
            <tr><th><?=$translations['autoMail']['transferTitle']?></th><td><?= $orderNumber ?></td></tr>
        <?php endif; ?>

    </table>
</div>