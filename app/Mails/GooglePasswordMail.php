<?php

$message = '
<html>
    <body style="font-family: Arial, sans-serif; line-height: 1.6;">

        <div style="width: 100%;">
            <img src="cid:logo_cid" alt="Logo" style="width: 100%; display:block;">
        </div>

        <div style="background-color: #f8f8f8; padding: 10px; border-radius: 5px;">
            <h1>' . $translations['googlePasswordMail']['heading'] . '</h1>
        </div>

        <div style="padding: 20px;">
            <p>' . $translations['googlePasswordMail']['hello'] . '</p>

            <p>' . $translations['googlePasswordMail']['s1'] . '</p>

            <p>' . $translations['googlePasswordMail']['s2'] . '</p>

            <p>
                ' . $translations['googlePasswordMail']['s3'] . '
            </p>

            <p>' . $translations['googlePasswordMail']['s4'] . '</p>
        </div>

        <div style="font-size: 0.8em; color: #777; text-align: center; margin-top: 20px;">
            <p>---</p>

            <p>
                <a href="https://www.piwonieodpawla.com/regulamin"
                   target="_blank"
                   style="color: #007bff; text-decoration: none;">
                   ' . $translations['autoMail']['regulaminLink'] . '
                </a>
            </p>

            <p>
                [www.piwonieodpawla.com] | [+48-669-468-264] | [support@piwonieodpawla.com]
            </p>
        </div>

    </body>
</html>
';

echo $message;