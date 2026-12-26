<?php
$productsHTML = '';

foreach ($products as $product) {
    $productPrice = ($currency == 'EUR') ? $product->getPeonyPriceEUR() : $product->getPeonyPricePLN();
    $productPriceFormatted = number_format($productPrice, 2, '.', '');
    $productName = htmlspecialchars($product->getPeonyName(), ENT_QUOTES, 'UTF-8');

    $productsHTML .= "<div class='product' data-product='{$product->getPeonyId()}'>";
    $productsHTML .= "<a href='" . url("produkt/{$product->getSlug()}") . "' class='product-link'>";

    $imagePath = 'Public/img/thumbnails/' . $product->getSlug() . "/" . $product->getMainImage();

    $productsHTML .= "<div class='product-image-container'>";
    $productsHTML .= "<img src='{$imagePath}' alt='{$productName}' loading='lazy'>";
    $productsHTML .= "</div>";

    $productsHTML .= "<p class='product-title'>{$productName}</p>";
    $productsHTML .= "</a>";
    $productsHTML .= "<p class='price-per-piece'>{$translations['product']['price_per_piece']}: {$productPriceFormatted} {$currency}</p>";
    $productsHTML .= "<p class='estimated-length'>{$translations['product']['estimated_length']}: " . htmlspecialchars((string) $product->getPeonyHeight(), ENT_QUOTES, 'UTF-8') . " cm</p>";
    $variantKey = $product->getPeonyVariant();
    $variantTranslated = htmlspecialchars((string) ($translations['product'][$variantKey] ?? $variantKey), ENT_QUOTES, 'UTF-8');
    $productsHTML .= "<p class='variety-type'>{$translations['product']['variety_type']}: {$variantTranslated}</p>";
    $productsHTML .= "<p class='quantity'>{$translations['product']['quantity']}: {$product->getQuantity()}</p>";

    $availableStock = (int) $product->getQuantity();
    if ($availableStock > 0) {
        $productsHTML .= "<div class='produktDodanieDoKoszyka'>";
        $productsHTML .= "<input 
                                type='number'
                                id='quantity-{$product->getPeonyId()}'
                                min='1'
                                max='{$availableStock}'
                                value='1'
                                class='cart-quantity-input'
                                data-product-id='{$product->getPeonyId()}'
                                data-available-stock='{$availableStock}'
                                data-on-input='limitCartQuantity'
                                data-on-blur='validateCartQuantity'
                            >";
        $productsHTML .= sprintf(
            '<button class="add-to-cart-button"
                data-peony-id="%s"
                data-title="%s"
                data-price-pln="%s"
                data-price-eur="%s"
                data-currency="%s"
                data-stock="%s"
                data-image="%s"
                data-quantity-id="quantity-%s">
                %s
            </button>',
            htmlspecialchars((string)$product->getPeonyId(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(html_entity_decode($productName, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$product->getPeonyPricePLN(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$product->getPeonyPriceEUR(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($currency, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$availableStock, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars((string)$product->getPeonyId(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($translations['product']['add_to_cart'], ENT_QUOTES, 'UTF-8')
        );
        $productsHTML .= "</div>";
    } else {
        $productsHTML .= "<p class='out-of-stock'>{$translations['product']['out_of_stock']}</p>";
    }

    if ($_SESSION['user']['userStatus'] >= 2) {
        $productsHTML .= "<div class='product-actions'>";
        $checked = $product->isVisible() ? "checked" : "";
        $productsHTML .= "
            <div class='visibility-wrapper'>
                <label class='visibility-label'>
                    <input 
                        type='checkbox'
                        class='visibility-toggle'
                        data-id='{$product->getPeonyId()}'
                        $checked
                    >
                    Widoczny
                </label>
            </div>
        ";
        $productsHTML .= "<a href=" . url_with_params('edytujProdukt', ['id' => $product->getPeonyId()]) . " class='edit-button'>Edytuj</a>";
        $productsHTML .= "<form method='post' action='usunProdukt' data-confirm='Czy na pewno chcesz usunąć ten produkt?'>";
        $productsHTML .= "<input type='hidden' name='product_id' value='{$product->getPeonyId()}'>";
        $productsHTML .= "<input type='hidden' name='peonyName' value='{$productName}'>";
        $productsHTML .= "<button type='submit' class='delete-button'>Usuń</button>";
        $productsHTML .= "</form>";
        $productsHTML .= "</div>";
    }

    $productsHTML .= "</div>";
}

$filterHTML = '<div id="filtrowanieDanychZamow">';
$filterHTML .= '<form id="product-filter-form" method="post" action="">';
$filterHTML .= '<div class="filters-row">';
$filterHTML .= '<input type="text" name="name" placeholder="' . $translations['offer']['search_by_name'] . '" value="' . htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') . '">';
$filterHTML .= '<select name="color">';
$filterHTML .= '<option value="">' . $translations['offer']['select_variant'] . '</option>';
$filterHTML .= '<option value="różowy" ' . (isset($_POST['color']) && $_POST['color'] == 'różowy' ? 'selected' : '') . '>' . $translations['offer']['pink'] . '</option>';
$filterHTML .= '<option value="biały" ' . (isset($_POST['color']) && $_POST['color'] == 'biały' ? 'selected' : '') . '>' . $translations['offer']['white'] . '</option>';
$filterHTML .= '<option value="czerwony" ' . (isset($_POST['color']) && $_POST['color'] == 'czerwony' ? 'selected' : '') . '>' . $translations['offer']['red'] . '</option>';
$filterHTML .= '<option value="żółty" ' . (isset($_POST['color']) && $_POST['color'] == 'żółty' ? 'selected' : '') . '>' . $translations['offer']['yellow'] . '</option>';
$filterHTML .= '</select>';
if ($_SESSION['user']['userStatus'] >= 2) {
    $filterHTML .= '<select name="availability" aria-label="Dostępność">';
    foreach (['' => 'Wszystkie', 'available' => 'Dostępne', 'sold_out' => 'Niedostępne', 'hidden' => 'Niewidoczne'] as $value => $label) {
        $filterHTML .= '<option value="' . $value . '"' . (($filters['availability'] ?? '') === $value ? ' selected' : '') . '>' . $label . '</option>';
    }
    $filterHTML .= '</select>';
}
$filterHTML .= '<button type="button" class="reset-filters-button">' . $translations['offer']['reset-filters'] . '</button>';
$filterHTML .= '</div>';
$filterHTML .= "<div class='price-filter-container'>";
$filterHTML .= "<label for='price_range'>{$translations['offer']['price_range']}:</label>";
$filterHTML .= "<div class='price-wrapper'>";
$filterHTML .= "<span id='min-cena-value'>0</span>";
$filterHTML .= "<div id='price_range'></div>";
$filterHTML .= "<span id='max-cena-value'>5000</span>";
$filterHTML .= "</div></div>";
$filterHTML .= '<input type="hidden" name="min_cena" id="min_cena" value="' . (isset($_POST['min_cena']) ? (float) $_POST['min_cena'] : 0) . '">';
$filterHTML .= '<input type="hidden" name="max_cena" id="max_cena" value="' . (isset($_POST['max_cena']) ? (float) $_POST['max_cena'] : 5000) . '">';
$filterHTML .= '</form>';
if ($_SESSION['user']['userStatus'] >= 2) {
    $filterHTML .= '<div class="add-product-button">';
    $filterHTML .= '<a href='.url("dodajProdukt").' class="addbutton">Dodaj produkt</br></a>';
    $filterHTML .= '<a href='.url("szybkiKoszyk").' class="quick-cart-button">Szybki Koszyk</a>';
    $filterHTML .= '</div>';
}
$filterHTML .= '</div>';

if (!$products) {
    $productsHTML = '<p class="no-products">' . $translations['offer']['no_results'] . '</p>';
}

$Inscription = '<h1 class="inscription animated">'.$translations['offer']['inscription'].'</h1>';

$payload = $Inscription;
$payload .= $filterHTML;
$payload .= '<div class="containerZamow">';
$payload .= $productsHTML;
$payload .= '</div>';

echo $payload;