<?php
$deadline = class_exists(\App\Helpers\Maintenance::class) ? \App\Helpers\Maintenance::until() : null;
$remaining = $deadline ? $deadline->getTimestamp() - time() : 0;
$countdown = $remaining > 0;
$nonce = function_exists('csp_nonce') ? csp_nonce() : '';
$homeUrl = (defined('BASE_URL') ? BASE_URL : '') . '/';

if ($countdown && !empty($_COOKIE['splashShown']) && !headers_sent()) {
    setcookie('splashShown', '', ['expires' => 1, 'path' => '/']);
}

$lang = ($_SESSION['user']['lang'] ?? 'pl') === 'en' ? 'en' : 'pl';
$texts = [
        'pl' => [
                'heading' => 'Oferta na rok 2027 dostępna za',
                'date' => 'Zapraszamy 28 grudnia 2026 o godzinie 18:00.',
                'units' => ['days' => 'dni', 'hours' => 'godz.', 'minutes' => 'min', 'seconds' => 'sek.'],
                'serviceHeading' => 'Trwają prace serwisowe',
                'serviceText' => 'Wkrótce wracamy. Dziękujemy za cierpliwość.',
        ],
        'en' => [
                'heading' => 'The 2027 offer will be available in',
                'date' => 'See you on 28 December 2026 at 6 p.m. Polish time.',
                'units' => ['days' => 'days', 'hours' => 'hrs', 'minutes' => 'min', 'seconds' => 'sec'],
                'serviceHeading' => 'Maintenance in progress',
                'serviceText' => 'We will be back soon. Thank you for your patience.',
        ],
][$lang];
$values = [
        'days' => intdiv(max($remaining, 0), 86400),
        'hours' => intdiv(max($remaining, 0) % 86400, 3600),
        'minutes' => intdiv(max($remaining, 0) % 3600, 60),
        'seconds' => max($remaining, 0) % 60,
];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Piwonie od Pawła</title>

    <style>
        body {
            margin: 0;
            min-height: 100vh;

            display: flex;
            align-items: center;
            justify-content: center;

            font-family: Arial, sans-serif;
            background: #f7f3ee;
            color: #740000;
        }

        .maintenance {
            text-align: center;
            padding: 40px 20px;
        }

        .logo {
            display: block;
            width: min(560px, 100%);
            height: auto;
            margin: 0 auto 50px;
        }

        .maintenance h1 {
            margin-bottom: 15px;
            font-size: 36px;
        }

        .maintenance p {
            margin: 0;
            color: #555;
            font-size: 18px;
        }

        .countdown {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 30px 0;
        }

        .countdown div {
            width: 110px;
            padding: 20px 0;
            border-radius: 12px;
            background: #ecd7be;
        }

        .countdown strong {
            display: block;
            font-size: 48px;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .countdown span {
            color: #555;
            font-size: 16px;
        }

        .languages {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 35px;
        }

        .languages button {
            padding: 10px 16px;
            border: 1px solid #740000;
            border-radius: 8px;
            background: transparent;
            color: #740000;
            font: inherit;
            font-size: 15px;
            cursor: pointer;
        }

        .languages button:disabled {
            background: #740000;
            color: #fff;
            cursor: default;
        }

        @media (max-width: 560px) {
            .logo {
                margin-bottom: 35px;
            }

            .maintenance h1 {
                font-size: 28px;
            }

            .countdown {
                gap: 8px;
            }

            .countdown div {
                width: 72px;
                padding: 14px 0;
            }

            .countdown strong {
                font-size: 32px;
            }

            .countdown span {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

<div class="maintenance">
    <img class="logo" src="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>Public/img/piw-paw.png" width="1362" height="152" alt="Piwonie od Pawła">

    <?php if ($countdown): ?>
        <h1><?= $texts['heading'] ?></h1>

        <div class="countdown" id="countdown" data-remaining="<?= $remaining ?>" data-home="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>" role="timer">
            <?php foreach ($texts['units'] as $unit => $label): ?>
                <div>
                    <strong data-unit="<?= $unit ?>"><?= str_pad((string) $values[$unit], 2, '0', STR_PAD_LEFT) ?></strong>
                    <span><?= $label ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <p><?= $texts['date'] ?></p>
    <?php else: ?>
        <h1><?= $texts['serviceHeading'] ?></h1>
        <p><?= $texts['serviceText'] ?></p>
    <?php endif; ?>

    <?php if (class_exists(\App\Helpers\Csrf::class)): ?>
        <form method="post" action="" class="languages">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Helpers\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" name="lang" value="pl" lang="pl"<?= $lang === 'pl' ? ' disabled' : '' ?>>Polski</button>
            <button type="submit" name="lang" value="en" lang="en"<?= $lang === 'en' ? ' disabled' : '' ?>>English</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($countdown): ?>
    <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">
        const countdown = document.getElementById("countdown");
        const end = Date.now() + Number(countdown.dataset.remaining) * 1000;

        function show(unit, value) {
            countdown.querySelector(`[data-unit="${unit}"]`).textContent = String(value).padStart(2, "0");
        }

        function tick() {
            const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));

            show("days", Math.floor(left / 86400));
            show("hours", Math.floor(left % 86400 / 3600));
            show("minutes", Math.floor(left % 3600 / 60));
            show("seconds", left % 60);

            if (left === 0) {
                clearInterval(timer);
                setTimeout(() => window.location.replace(countdown.dataset.home), 1500);
            }
        }

        const timer = setInterval(tick, 250);
    </script>
<?php endif; ?>

</body>
</html>