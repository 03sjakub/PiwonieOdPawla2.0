<?php

$payload = $message !== '' && $message !== null ? '<p class="add-product-message">' . htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') . '</p>' : '';

$payload .= '
<div class="add-product-header">
    <h2>Dodaj produkt</h2>
</div>

<form id="dodajProduktForm" method="post" enctype="multipart/form-data">

    <div class="form-group">
        <label for="name">Nazwa produktu:</label>
         <input type="text" id="name" name="name" maxlength="40" required>
    </div>

    <div class="form-group">
        <label for="pricePLN">Cena (PLN):</label>
               <input type="number" step="0.01" min="0.01" id="pricePLN" name="pricePLN" required>
    </div>

    <div class="form-group">
        <label for="priceEUR">Cena (EUR):</label>
               <input type="number" step="0.01" min="0.01" id="priceEUR" name="priceEUR" required>
    </div>

    <div class="form-group">
        <label for="height">Szacowana długość (cm):</label>
        <input type="number" id="height" name="height" required>
    </div>

    <div class="form-group">
        <label for="quantity">Ilość:</label>
        <input type="number" id="quantity" name="quantity" required>
    </div>

    <div class="form-group">
        <label for="peonyVariant">Odmiana:</label>
        <input type="text" id="peonyVariant" name="peonyVariant" required>
    </div>

    <div class="form-group">
        <label for="color">Kolor:</label>
        <input type="text" id="color" name="color" required>
    </div>

    <div class="form-group">
        <label for="mainImage">Zdjęcie główne:</label>
        <input type="file" id="mainImage" name="mainImage" accept="image/jpeg,image/png,image/webp" required>
    </div>

    <div class="form-group">
        <label for="galleryImages">Galeria (wiele zdjęć):</label>
         <input type="file" id="galleryImages" name="galleryImages[]" accept="image/jpeg,image/png,image/webp" multiple>
    </div>

    <div class="form-group">
        <label for="editorPL">Opis produktu po Polsku:</label>
        <div id="editorPL"></div>
        <input type="hidden" name="descriptionPL" id="descriptionPL" required>
    </div>

    <div class="form-group">
        <label for="editorEN">Opis produktu po Angielsku:</label>
        <div id="editorEN"></div>
        <input type="hidden" name="descriptionEN" id="descriptionEN" required>
    </div>

    <div class="add-product-form-actions">
        <input type="submit" value="Dodaj produkt">

        <button
            type="button"
            class="add-product-back-button"
            data-href="' . url('zamow') . '"
        >
            Powrót
        </button>
    </div>

</form>';

echo $payload;