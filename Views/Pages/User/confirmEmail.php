<?php
$payload = '
        <form id="forgot-password-Form" method="POST">
            <input type="hidden" name="csrf_token" value="' . htmlspecialchars(\App\Helpers\Csrf::token(), ENT_QUOTES, 'UTF-8') . '">
            <input type="hidden" name="token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">
            <h2>' . $translations['emailChangeMail']['confirm_heading'] . '</h2>
            <p>' . $translations['emailChangeMail']['page_text'] . ' <strong>' . htmlspecialchars($pendingEmail, ENT_QUOTES, 'UTF-8') . '</strong></p>
            <button type="submit" name="confirmEmail" value="1">' . $translations['emailChangeMail']['page_button'] . '</button>
        </form>';

echo $payload;