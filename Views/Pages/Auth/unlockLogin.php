<?php

$payload = '
<form id="login-form" method="POST">
    <h2>' . $translations['loginUnlock']['title'] . '</h2>
    <p>' . $translations['loginUnlock']['text'] . '</p>
    <input type="hidden" name="csrf_token" value="' . htmlspecialchars(\App\Helpers\Csrf::token(), ENT_QUOTES, 'UTF-8') . '">
    <button type="submit" name="unlock">' . $translations['loginUnlock']['button'] . '</button>
</form>
';

echo $payload;