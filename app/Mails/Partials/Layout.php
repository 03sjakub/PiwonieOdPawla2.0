<html>
    <body style="font-family: Arial; line-height:1.6;">

    <div>
        <img src="cid:logo_cid" style="width:100%;">
    </div>

    <div style="background:#f8f8f8; padding:10px; border-radius: 5px;">
        <h1><?= $mailTitle ?></h1>
    </div>

    <div style="width:80%; margin: 0 auto; padding:20px; text-align:left;">
        <?= $mailContent ?>

        <p><?= $translations['autoMail']['sixthSentence'] ?>
            <a href='mailto:support@piwonieodpawla.com'>support@piwonieodpawla.com</a><?= $translations['autoMail']['seventhSentence'] ?></p>

        <p><?=$translations['autoMail']['bestGreads']?>,
            <br><?=$translations['autoMail']['team']?></p>
    </div>

    <div style="font-size: 0.8em; color:#777; text-align:center; margin-top: 20px;">
        <p>---</p>
        <p><a style="color: #007bff; text-decoration: none;" href='https://www.piwonieodpawla.com/regulamin' target='_blank'><?= $translations['autoMail']['regulaminLink'] ?></a></p>
        <p> [www.piwonieodpawla.com] | [+48-669-468-264] | [support@piwonieodpawla.com]</p>
    </div>

    </body>
</html>