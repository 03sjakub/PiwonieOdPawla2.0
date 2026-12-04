<!DOCTYPE html>
<html lang="<?= $lang ?? 'pl' ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
        <script type="application/ld+json">
            {
                "@context": "https://schema.org",
                "@type": "WebSite",
                "name": "Piwonie od Pawła",
                "url": <?= json_encode(env('APP_URL', 'https://piwonieodpawla.com')) ?>
            }
        </script>

        <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
        <script>
            window.validationRules = <?= json_encode(\App\Validator\ClientValidator::jsRules(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
            window.validationRule = name => new RegExp(window.validationRules[name], 'u');
        </script>

        <title><?= $title ?></title>

        <link rel="apple-touch-icon" sizes="180x180" href="Public/img/apple-touch-icon.png">
        <link rel="icon" type="image/png" sizes="32x32" href="Public/img/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="Public/img/favicon-16x16.png">
        <?= $css ?>

    </head>
    <body
            data-lang="<?php echo htmlspecialchars($_SESSION['user']['lang'] ?? 'pl'); ?>"
            data-currency="<?php echo htmlspecialchars($_SESSION['user']['currency'] ?? 'PLN'); ?>"
            data-cart="<?= htmlspecialchars(json_encode($_SESSION['app']['koszyk'] ?? ['items' => [], 'totalPricePLN' => 0, 'totalPriceEUR' => 0]), ENT_QUOTES, 'UTF-8') ?>"
    >