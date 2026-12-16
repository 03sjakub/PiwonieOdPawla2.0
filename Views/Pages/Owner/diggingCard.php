<?php

use App\Managers\DiggingManager;

?>
<article class="digging-card" data-peony-id="<?= (int) $row['peonyId'] ?>">
    <div class="peonies-row">
        <div class="name">
            <?= htmlspecialchars($row['peonyName']) ?>
            <?php if (!$row['inStorage']): ?>
                <span class="digging-badge">usunięta z magazynu</span>
            <?php endif; ?>
        </div>

        <div data-label="Zamówione"><?= (int) $row['ordered'] ?></div>

        <div data-label="Spakowane, wysłane, dostarczone"><?= (int) $row['packed'] ?></div>

        <div class="todo" data-label="Do wykopania"><?= (int) $row['toDig'] ?></div>

        <div class="digging-dug" data-label="Wykopane">
            <?php foreach (DiggingManager::PURPOSES as $purpose => $purposeLabel): ?>
            <?php $purposeLines = DiggingManager::sizeLines($row['dugByPurposeSize'][$purpose] ?? []); ?>
            <span class="digging-dug-col" data-sub="<?= htmlspecialchars($purposeLabel) ?>">
                    <?php if ($purposeLines): ?>
                        <?php foreach ($purposeLines as $line): ?>
                            <span><?= htmlspecialchars($line) ?></span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span>0</span>
                    <?php endif; ?>
                </span>
            <?php endforeach; ?>
        </div>

        <div data-label="Nadwyżka">
            <?php $surplusLines = DiggingManager::sizeLines($row['surplusBySize'], '+', $row['surplusWithoutSize']); ?>
            <?php if ($surplusLines): ?>
                <span class="digging-lines">
                    <?php foreach ($surplusLines as $line): ?>
                        <span><?= htmlspecialchars($line) ?></span>
                    <?php endforeach; ?>
                </span>
            <?php else: ?>
                0
            <?php endif; ?>
        </div>

        <div class="digging-row-actions">
            <?php if ($row['inStorage']): ?>
                <button type="button" class="digging-btn digging-btn-add" data-digging-action="add">+ Dodaj wpis</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="digging-form-slot"></div>

    <?php if ($row['entries']): ?>
        <div class="digging-entries">
            <table class="digging-entries-table">
                <thead>
                <tr>
                    <th>Rok</th>
                    <th>Rozmiar</th>
                    <th>Ilość</th>
                    <th>Przeznaczenie</th>
                    <th>Akcje</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($row['entries'] as $entry): ?>
                    <tr
                            data-entry-id="<?= $entry->getId() ?>"
                            data-year="<?= $entry->getDiggingYear() ?>"
                            data-size="<?= htmlspecialchars($entry->getSize()) ?>"
                            data-quantity="<?= $entry->getQuantity() ?>"
                            data-purpose="<?= htmlspecialchars($entry->getPurpose()) ?>"
                    >
                        <td data-label="Rok"><?= DiggingManager::fullYear($entry->getDiggingYear()) ?></td>
                        <td data-label="Rozmiar"><?= htmlspecialchars(DiggingManager::SIZES[$entry->getSize()] ?? $entry->getSize()) ?></td>
                        <td data-label="Ilość"><?= $entry->getQuantity() ?></td>
                        <td data-label="Przeznaczenie"><?= htmlspecialchars(DiggingManager::PURPOSES[$entry->getPurpose()] ?? $entry->getPurpose()) ?></td>
                        <td class="digging-entry-actions">
                            <button type="button" class="digging-link" data-digging-action="edit">Edytuj</button>
                            <button type="button" class="digging-link digging-link-danger" data-digging-action="delete">Usuń</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($row['inStorage']): ?>
        <p class="digging-no-entries">Brak wpisów dla wybranych filtrów.</p>
    <?php endif; ?>
</article>