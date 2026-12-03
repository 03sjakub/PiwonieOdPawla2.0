<div id="kontener">
    <div id="baner">
        <a href="<?= BASE_URL ?>/glowna">
            <div id="nazwa_firmy">
                <img src="<?= asset('Public/img/piw-paw.png') ?>" width="300" height="60">
            </div>
        </a>

        <div id="banerLeft">
            <form method="POST" action="<?= $_SERVER['REQUEST_URI'] ?>" class="lang-form">
                <select name="lang" id="lang" onchange="this.form.submit()" class="menu-select" data-choices>
                    <option value="pl" <?= $lang == "pl" ? 'selected' : '' ?>>PL</option>
                    <option value="en" <?= $lang == "en" ? 'selected' : '' ?>>EN</option>
                </select>
            </form>

            <form method="POST" action="<?= $_SERVER['REQUEST_URI'] ?>" class="money-form">
                <select name="currency" id="currency" onchange="this.form.submit()" class="menu-select" data-choices>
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
