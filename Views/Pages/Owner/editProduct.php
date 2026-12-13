<?php

$payload = '
    <form method="post" id="edytujProduktForm" enctype="multipart/form-data" action="">

        <div class="edit-product-header">
            <h2>Edytuj produkt</h2>
        </div>

        <div class="form-group">
            <label for="peonyName">Nazwa:</label>
            <input
                type="text"
                id="peonyName"
                name="peonyName"
                maxlength="40"
                required
                value="' . htmlspecialchars($product['peonyName']) . '"
            >
        </div>

        <div class="form-group">
            <label for="peonyPricePLN">Cena (PLN):</label>
            <div class="input-with-suffix">
                <input
                    type="text"
                    id="peonyPricePLN"
                    name="peonyPricePLN"
                    value="' . htmlspecialchars($product['peonyPricePLN']) . '"
                >
                <span>zł</span>
            </div>
        </div>

        <div class="form-group">
            <label for="peonyPriceEUR">Cena (EUR):</label>
            <div class="input-with-suffix">
                <input
                    type="text"
                    id="peonyPriceEUR"
                    name="peonyPriceEUR"
                    value="' . htmlspecialchars($product['peonyPriceEUR']) . '"
                >
                <span>€</span>
            </div>
        </div>

        <div class="form-group">
            <label for="peonyHeight">Długość:</label>
            <div class="input-with-suffix">
                <input
                    type="text"
                    id="peonyHeight"
                    name="peonyHeight"
                    value="' . htmlspecialchars($product['peonyHeight']) . '"
                >
                <span>cm</span>
            </div>
        </div>

        <div class="form-group">
            <label for="peonyVariant">Odmiana:</label>
            <input
                type="text"
                id="peonyVariant"
                name="peonyVariant"
                value="' . htmlspecialchars($product['peonyVariant']) . '"
            >
        </div>

        <div class="form-group">
            <label for="quantity">Dostępna ilość:</label>
            <input
                type="text"
                id="quantity"
                name="quantity"
                value="' . htmlspecialchars($product['quantity']) . '"
            >
        </div>

        <div class="form-group">
            <label for="editorPL">Opis po Polsku:</label>
            <div id="editorPL">' . \App\Helpers\HtmlSanitizer::clean($product['descriptionPL']) . '</div>
            <input
                type="hidden"
                name="descriptionPL"
                id="hiddenDescriptionPL"
                required
            >
        </div>

        <div class="form-group">
            <label for="editorEN">Opis po Angielsku:</label>
            <div id="editorEN">' . \App\Helpers\HtmlSanitizer::clean($product['descriptionEN']) . '</div>
            <input
                type="hidden"
                name="descriptionEN"
                id="hiddenDescriptionEN"
                required
            >
        </div>

        <div class="form-group">
            <label>Zdjęcia produktu:</label>
        </div>';

foreach ($images as $img) {

    $isMainChecked = !empty($img['isMain']) ? 'checked' : '';

    $payload .= '
        <div class="gallery-item">

            <div class="gallery-controls">

                <label class="gallery-radio">
                    <input
                        type="radio"
                        name="main_image_id"
                        value="' . $img['id'] . '"
                        ' . $isMainChecked . '
                    >
                    <span>Główne</span>
                </label>

                <label class="gallery-checkbox">
                    <input
                        type="checkbox"
                        name="deleteImages[]"
                        value="' . $img['id'] . '"
                    >
                    <span>Usuń</span>
                </label>

            </div>

            <img
                src="Public/img/thumbnails/' . $product['slug'] . '/' . $img['filename'] . '"
                alt="Zdjęcie produktu"
            >

        </div>
    ';
}

$payload .= '
        <div class="form-group">
            <label for="galleryImages">Dodaj nowe zdjęcia do galerii:</label>
            <input
                type="file"
                id="galleryImages"
                name="galleryImages[]"
                multiple
            >
        </div>

        <div class="edit-product-form-actions">

            <button
                type="submit"
                id="saveChangesBtn"
                class="save-product-button"
            >
                Zapisz zmiany
            </button>

            <button
                type="button"
                class="edit-product-back-button"
                data-back
            >
                Powrót
            </button>

        </div>

    </form>';

echo $payload;