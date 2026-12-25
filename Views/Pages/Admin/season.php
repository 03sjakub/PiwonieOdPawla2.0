<?php if ($seasonMessage): ?>
    <p class="home-message <?= $seasonMessage['success'] ? 'home-message-ok' : 'home-message-error' ?>" role="status"><?= htmlspecialchars($seasonMessage['text'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form class="home-form" method="post" action="">
    <div class="home-field season-year">
        <label for="offerYear">Rok oferty w menu i w FAQ</label>
        <input
            type="number"
            id="offerYear"
            name="offerYear"
            min="<?= \App\Managers\SeasonManager::MIN_YEAR ?>"
            max="<?= \App\Managers\SeasonManager::MAX_YEAR ?>"
            placeholder="<?= \App\Managers\SeasonManager::automaticYear() ?>"
            value="<?= $savedOfferYear ?? '' ?>"
        >
    </div>

    <p>Teraz w menu: <strong><?= htmlspecialchars($translations['menu']['offer'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $offerYear ?></strong></p>
    <p>Puste pole: rok zmienia się sam 1 grudnia na następny. Ta zmiana nie wpływa na numery zamówień.</p>

    <button type="submit" name="action" value="SaveSeason" class="btn btn-primary">Zapisz</button>
</form>