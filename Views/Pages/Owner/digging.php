<?php

use App\Managers\DiggingManager;
use App\Managers\OrderManager;

$selectedYear = $filters['year'] === null ? '' : (string) $filters['year'];
$formYear = $filters['year'] ?? OrderManager::seasonYear();
?>
<div class="peonies-wrap digging-page">
    <h2>Piwonie – stan realizacji</h2>

    <form
            id="digging-filters"
            class="digging-filters"
            method="get"
            action="<?= htmlspecialchars(url('digging'), ENT_QUOTES, 'UTF-8') ?>"
            data-endpoint="<?= htmlspecialchars(url('digging'), ENT_QUOTES, 'UTF-8') ?>"
    >
        <div class="digging-filter">
            <label for="digging-filter-type">Piwonie</label>
            <select name="type" id="digging-filter-type" data-default="<?= DiggingManager::DEFAULT_TYPE ?>">
                <?php foreach (DiggingManager::TYPES as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $filters['type'] === $value ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="digging-filter">
            <label for="digging-filter-year">Rok</label>
            <select name="year" id="digging-filter-year" data-default="<?= OrderManager::seasonYear() ?>">
                <option value=""<?= $selectedYear === '' ? ' selected' : '' ?>>Wszystkie lata</option>
                <?php foreach ($years as $year): ?>
                    <option value="<?= (int) $year ?>"<?= $selectedYear === (string) $year ? ' selected' : '' ?>><?= DiggingManager::fullYear((int) $year) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="digging-filter">
            <label for="digging-filter-purpose">Przeznaczenie</label>
            <select name="purpose" id="digging-filter-purpose" data-default="">
                <option value=""<?= $filters['purpose'] === null ? ' selected' : '' ?>>Wszystkie</option>
                <?php foreach (DiggingManager::PURPOSES as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $filters['purpose'] === $value ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="digging-filter">
            <label for="digging-filter-size">Rozmiar</label>
            <select name="size" id="digging-filter-size" data-default="">
                <option value=""<?= $filters['size'] === null ? ' selected' : '' ?>>Wszystkie</option>
                <?php foreach (DiggingManager::SIZES as $value => $label): ?>
                    <option value="<?= $value ?>"<?= $filters['size'] === $value ? ' selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="digging-filter-actions">
            <button type="submit" class="digging-btn digging-btn-primary digging-filter-submit">Filtruj</button>
            <button type="button" class="digging-btn digging-btn-secondary" id="digging-filter-reset">Resetuj filtry</button>
        </div>
    </form>

    <p class="digging-hint">
        „Do wykopania” = zamówione − większa z liczb: spakowane/wysłane/dostarczone albo wykopane 3/5 na sprzedaż w wybranym roku. „Nadwyżka” to 3/5 ponad zamówienia oraz wszystkie 2/3 i 1/2 na sprzedaż. Wybór rozmiaru lub przeznaczenia pokazuje tylko piwonie z pasującymi wpisami.
    </p>

    <div class="peonies-list">
        <div class="peonies-header">
            <div>Nazwa</div>
            <div>Zamówione</div>
            <div>Spakowane, Wysłane, Dostarczone</div>
            <div>Do wykopania</div>
            <div class="digging-dug-head">Wykopane</div>
            <div>Nadwyżka</div>
            <div></div>
        </div>

        <div id="digging-list" class="digging-list" aria-live="polite">
            <?php include __DIR__ . '/diggingList.php'; ?>
        </div>

        <a
                id="digging-pdf-link"
                href="<?= htmlspecialchars(url_with_params('diggingPdf', DiggingManager::filtersToQuery($filters)), ENT_QUOTES, 'UTF-8') ?>"
                target="_blank"
                rel="noopener"
                class="pdf-btn"
        >
            Generuj PDF
        </a>
    </div>
</div>

<template id="digging-form-template">
    <form class="digging-form" novalidate>
        <h3 class="digging-form-title">Nowy wpis</h3>

        <fieldset class="digging-choice">
            <legend>Rozmiar</legend>
            <?php foreach (DiggingManager::SIZES as $value => $label): ?>
                <label class="digging-choice-option">
                    <input type="radio" name="size" value="<?= $value ?>">
                    <span><?= htmlspecialchars($label) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="digging-form-row">
            <label class="digging-field">
                <span>Ilość</span>
                <input type="number" name="quantity" min="1" max="<?= DiggingManager::MAX_QUANTITY ?>" step="1" inputmode="numeric" required>
            </label>

            <label class="digging-field">
                <span>Rok</span>
                <select name="year">
                    <?php foreach ($years as $year): ?>
                        <option value="<?= (int) $year ?>"<?= (int) $year === $formYear ? ' selected' : '' ?>><?= DiggingManager::fullYear((int) $year) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <fieldset class="digging-choice">
            <legend>Przeznaczenie</legend>
            <?php foreach (DiggingManager::PURPOSES as $value => $label): ?>
                <label class="digging-choice-option">
                    <input type="radio" name="purpose" value="<?= $value ?>">
                    <span><?= htmlspecialchars($label) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <p class="digging-form-error" role="alert" hidden></p>

        <div class="digging-form-actions">
            <button type="submit" class="digging-btn digging-btn-primary">Zapisz</button>
            <button type="button" class="digging-btn digging-btn-secondary" data-digging-action="cancel">Anuluj</button>
        </div>
    </form>
</template>