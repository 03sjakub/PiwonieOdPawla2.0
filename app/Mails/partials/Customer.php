<div class='order-details'>
    <h3><?= $translations['autoMail']['shippingDetails'] ?></h3>

    <table>
        <tr><th><?= $translations['autoMail']['name'] ?></th><td><?= htmlspecialchars((string) $name) ?></td></tr>
        <tr><th><?= $translations['autoMail']['surname'] ?></th><td><?= htmlspecialchars((string) $surname) ?></td></tr>
        <tr><th><?= $translations['autoMail']['address'] ?></th><td><?= htmlspecialchars((string) $fullAddress) ?></td></tr>
        <tr><th><?= $translations['autoMail']['email'] ?></th><td><?= htmlspecialchars((string) $email) ?></td></tr>
        <tr><th><?= $translations['autoMail']['phoneNumber'] ?></th><td><?= htmlspecialchars((string) $fullPhoneNumber) ?></td></tr>
    </table>
</div>