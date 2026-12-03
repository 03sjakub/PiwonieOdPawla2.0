<?php

$loginInfo = '';

if (empty($data['googleRegister'])) {
    $loginInfo = "
        <div class='order-details'>
            <h3>".$translations['accountMail']['logininfo']."</h3>
            <table>
                <tr>
                    <th>".$translations['accountMail']['infologin']."</th>
                    <td>".htmlspecialchars($data['login'])."</td>
                </tr>
            </table>
        </div>
    ";
}

$message = "
<!DOCTYPE html>
<html lang='pl'>
<head>
    <meta charset='UTF-8'>
    <title>".$translations['accountMail']['heading']."</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }
        .content {
            width: 80%;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #f8f8f8;
            padding: 10px;
            border-radius: 5px;
        }
        .footer {
            font-size: 0.8em;
            color: #777;
            text-align: center;
            margin-top: 20px;
        }
        .footer a {
            color: #007bff;
            text-decoration: none;
        }
        .order-details {
            margin-top: 20px;
        }
        .order-details td {
            padding: 8px;
        }
        .order-details th {
            text-align: left;
            padding-right: 15px;
        }
    </style>
</head>
<body>
    <div class='content'>

        <div class='logo'> 
            <img src='cid:logo_cid' alt='Logo' style='width: 100%;'>
        </div>

        <div class='header'>
            <h1>".$translations['accountMail']['accountInfo']."</h1>
        </div>

        <p>".$translations['autoMail']['hi']."</p>

        <p>".$translations['accountMail']['sentence']."</p>

        ".$loginInfo."

        <p>".$translations['accountMail']['info']."</p>

        <p>".$translations['autoMail']['sixthSentence']."
            <a href='mailto:support@piwonieodpawla.com'>
                support@piwonieodpawla.com
            </a>
            ".$translations['autoMail']['seventhSentence']."
        </p>

        <p>".$translations['autoMail']['bestGreads'].",
        <br>".$translations['autoMail']['team']."</p>

        <div class='footer'>
            <p>---</p>
            <p>
                <a href='https://www.piwonieodpawla.com/regulamin' target='_blank'>
                    ".$translations['autoMail']['regulaminLink']."
                </a>
            </p>
            <p>
                [www.piwonieodpawla.com] |
                [+48-669-468-264] |
                [support@piwonieodpawla.com]
            </p>
        </div>

    </div>
</body>
</html>
";

echo $message;