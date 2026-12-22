<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$languageNames = ['pl' => 'Polski', 'en' => 'Angielski'];
$fieldNames = ['title' => 'Tytuł', 'subtitle' => 'Podtytuł', 'description' => 'Opis'];
?>
<?php if ($homeMessage): ?>
    <p class="home-message <?= $homeMessage['success'] ? 'home-message-ok' : 'home-message-error' ?>" role="status"><?= $e($homeMessage['text']) ?></p>
<?php endif; ?>

    <form class="home-form" method="post" action="" enctype="multipart/form-data" data-resize-images>
        <h2>Slider</h2>

        <ul class="home-slides" id="homeSlides">
            <?php foreach ($homeSlides as $i => $slide): ?>
                <li class="home-slide">
                    <img src="<?= $e(asset($slide)) ?>" alt="Zdjęcie <?= $i + 1 ?>" loading="lazy">
                    <input type="hidden" name="slides[]" value="<?= $e($slide) ?>">
                    <div class="home-slide-actions">
                        <button type="button" class="home-slide-move" data-move="-1" aria-label="Przesuń wcześniej">←</button>
                        <label><input type="checkbox" name="removeSlides[]" value="<?= $e($slide) ?>"> Usuń</label>
                        <button type="button" class="home-slide-move" data-move="1" aria-label="Przesuń dalej">→</button>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="home-field">
            <label for="newSlides">Dodaj zdjęcia (razem najwyżej <?= \App\Managers\HomeContentManager::MAX_SLIDES ?>, najlepiej poziome)</label>
            <label for="newSlides" class="file-button">Wybierz zdjęcia</label>
            <input type="file" class="file-input" id="newSlides" name="newSlides[]" accept="image/jpeg,image/png,image/webp" data-max-size="<?= \App\Managers\HomeContentManager::SLIDE_MAX_SIZE ?>" multiple>
        </div>

        <button type="submit" name="action" value="SaveHomeSlides" class="btn btn-primary">Zapisz slider</button>
    </form>

<?php foreach ($homeSections as $key => $section): ?>
    <form class="home-form" method="post" action="" enctype="multipart/form-data" data-resize-images>
        <h2>Sekcja: <?= $e($section['texts']['pl']['title']) ?></h2>
        <input type="hidden" name="section" value="<?= $e($key) ?>">

        <div class="home-section-image">
            <img src="<?= $e(asset($section['image'])) ?>" alt="Obecne zdjęcie sekcji" loading="lazy">
            <div class="home-field">
                <label for="image-<?= $e($key) ?>">Zmień zdjęcie</label>
                <label for="image-<?= $e($key) ?>" class="file-button">Wybierz zdjęcie</label>
                <input type="file" class="file-input" id="image-<?= $e($key) ?>" name="sectionImage" accept="image/jpeg,image/png,image/webp">
            </div>
        </div>

        <div class="home-languages">
            <?php foreach ($section['texts'] as $lang => $texts): ?>
                <fieldset>
                    <legend><?= $e($languageNames[$lang]) ?></legend>
                    <?php foreach (\App\Managers\HomeContentManager::FIELDS as $field => $maxLength): ?>
                        <?php $id = $key . '-' . $lang . '-' . $field; ?>
                        <div class="home-field">
                            <label for="<?= $e($id) ?>"><?= $e($fieldNames[$field]) ?></label>
                            <?php if ($field === 'description'): ?>
                                <textarea id="<?= $e($id) ?>" name="texts[<?= $e($lang) ?>][<?= $e($field) ?>]" maxlength="<?= $maxLength ?>" rows="5"><?= $e($texts[$field]) ?></textarea>
                            <?php else: ?>
                                <input type="text" id="<?= $e($id) ?>" name="texts[<?= $e($lang) ?>][<?= $e($field) ?>]" maxlength="<?= $maxLength ?>" value="<?= $e($texts[$field]) ?>">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
        </div>

        <p class="home-hint">Puste pole przywraca tekst domyślny.</p>

        <button type="submit" name="action" value="SaveHomeSection" class="btn btn-primary">Zapisz sekcję</button>
    </form>
<?php endforeach; ?>