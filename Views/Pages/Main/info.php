<?php
$payload = '
<div id="potwierdzona">
<h1>' . $translations['info']['confirm_order'] . '</h1>
<h2>' . $translations['info']['order_accepted'] . '</h2>
<h3>' . $translations['info']['order_id'] . ': ' .  $_SESSION['app']['orderNumber'] . '</h3>
<a href="zamow" class="btn">' . $translations['info']['order_again'] . '</a>
</div>';

echo $payload;
