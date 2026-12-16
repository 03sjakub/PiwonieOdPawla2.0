<?php

$message = '
<html>
    <body style="font-family: Arial, sans-serif; line-height: 1.6;">

        <div style="width: 100%;">
            <img src="cid:logo_cid" alt="Logo" style="width: 100%; display:block;">
        </div>

        <div style="background-color: #f8f8f8; padding: 10px; border-radius: 5px;">
            <h1>' . $translations['emailChangeMail']['request_heading'] . '</h1>
        </div>

        <div style="padding: 20px;">
            <p>' . $translations['emailChangeMail']['hello'] . '</p>

            <p>' . $translations['emailChangeMail']['request_s1'] . ' <strong>' . htmlspecialchars($newEmail, ENT_QUOTES, 'UTF-8') . '</strong></p>

            <p>' . $translations['emailChangeMail']['request_s2'] . '</p>

            <p><a href="' . htmlspecialchars($cancelLink, ENT_QUOTES, 'UTF-8') . '">' . $translations['emailChangeMail']['request_cancel_link'] . '</a></p>

            <p>
                ' . $translations['emailChangeMail']['regards'] . '<br>
                ' . $translations['emailChangeMail']['team'] . '
            </p>
        </div>

        <div style="font-size: 0.8em; color: #777; text-align: center; margin-top: 20px;">
            <p>---</p>
            <p>[www.piwonieodpawla.com] | [+48-669-468-264] | [support@piwonieodpawla.com]</p>
        </div>

    </body>
</html>
';

echo $message;