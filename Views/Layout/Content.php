<?php if ($showSplash): ?>
    <?php include __DIR__ . "/Splash.php"; ?>
<?php endif; ?>
<div id="kontener">
    <div id="baner">
        <a href="<?= BASE_URL ?>/glowna">
            <div id="nazwa_firmy">
                <img src="<?= asset('Public/img/piw-paw.png') ?>" width="300" height="60" alt="Piwonie od Pawła">
            </div>
        </a>

        <div id="banerLeft">
            <form method="POST" action="<?= htmlspecialchars(current_path_for_form(), ENT_QUOTES, 'UTF-8') ?>" class="lang-form">
                <select name="lang" id="lang" data-autosubmit class="menu-select" data-choices>
                    <option value="pl" <?= $lang == "pl" ? 'selected' : '' ?>>PL</option>
                    <option value="en" <?= $lang == "en" ? 'selected' : '' ?>>EN</option>
                </select>
            </form>

            <form method="POST" action="<?= htmlspecialchars(current_path_for_form(), ENT_QUOTES, 'UTF-8') ?>" class="money-form">
                <select name="currency" id="currency" data-autosubmit class="menu-select" data-choices>
                    <option value="PLN" <?= $currency == "PLN" ? 'selected' : '' ?>>PLN</option>
                    <option value="EUR" <?= $currency == "EUR" ? 'selected' : '' ?>>EUR</option>
                </select>
            </form>

        </div>

        <div id="banerRight">
            <?= $cartHtml ?>

            <div id="menu">
                <?php
                $buttons = $menuButtons ?? [];
                include __DIR__ . "/Menu.php";
                ?>
            </div>

        </div>
    </div>

    <div id="notifier"></div>

    <div id="main">
        <?= $content ?>
    </div>
