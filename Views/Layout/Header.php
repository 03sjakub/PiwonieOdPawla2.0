<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang ?? 'pl', ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "WebSite",
            "name": "Piwonie od Pawła",
             "url": <?= json_encode(env('APP_URL', 'https://piwonieodpawla.com'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        }
    </script>

    <?php if ($structuredData): ?>
        <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <?php endif; ?>

    <meta name="csrf-token" content="<?= htmlspecialchars(\App\Helpers\Csrf::token()) ?>">
    <script nonce="<?= csp_nonce() ?>">window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
    <script src="<?= asset('Public/js/app.js') ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/Public/js/app.js') ?: time() ?>" nonce="<?= csp_nonce() ?>"></script>
    <script nonce="<?= csp_nonce() ?>">
        <?php if (!empty($_SESSION['app']['csrfExpired'])): unset($_SESSION['app']['csrfExpired']); ?>
        window.csrfExpired = true;
        <?php endif; ?>
        window.validationRules = <?= json_encode(\App\Validator\ClientValidator::jsRules(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        window.validationRule = name => new RegExp(window.validationRules[name], 'u');
    </script>

    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <?php if ($canonicalUrl): ?>
        <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <link rel="apple-touch-icon" sizes="180x180" href="<?= asset('Public/img/apple-touch-icon.png') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('Public/img/favicon-32x32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= asset('Public/img/favicon-16x16.png') ?>">
    <?= $css ?>

</head>
<body
        data-lang="<?php echo htmlspecialchars($_SESSION['user']['lang'] ?? 'pl'); ?>"
        data-currency="<?php echo htmlspecialchars($_SESSION['user']['currency'] ?? 'PLN'); ?>"
        data-cart="<?= htmlspecialchars(json_encode($_SESSION['app']['koszyk'] ?? ['items' => [], 'totalPricePLN' => 0, 'totalPriceEUR' => 0]), ENT_QUOTES, 'UTF-8') ?>"
>