<div class="peonies-wrap">
    <h2>Piwonie – stan realizacji</h2>

    <div class="peonies-list">

        <div class="peonies-header">
            <div>Nazwa</div>
            <div>Zamówione</div>
            <div>Spakowane, Wysłane, Dostarczone</div>
            <div>Do wykopania</div>
        </div>

        <?php foreach ($peoniesToDig as $peony): ?>

            <?php
            $ordered = (int)$peony['total_quantity'];

            $packed = 0;

            foreach ($peoniesPSD as $psd) {
                if ($psd['peonyName'] === $peony['peonyName']) {
                    $packed = (int)$psd['packed_quantity'];
                    break;
                }
            }

            $toDig = $ordered - $packed;
            ?>

            <div class="peonies-row">
                <div class="name">
                    <?= htmlspecialchars($peony['peonyName']) ?>
                </div>

                <div><?= $ordered ?></div>

                <div><?= $packed ?></div>

                <div class="todo">
                    <?= $toDig ?>
                </div>
            </div>

        <?php endforeach; ?>
        <a href="<?= url('diggingPdf') ?>"
           target="_blank"
           class="pdf-btn">
            Generuj PDF
        </a>
    </div>
</div>