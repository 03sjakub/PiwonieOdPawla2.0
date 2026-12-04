<?php
$productsHTML = '';

foreach ($products as $product) {
    $productPrice = ($currency == 'EUR') ? $product['peonyPriceEUR'] : $product['peonyPricePLN'];
    $productPriceFormatted = number_format($productPrice, 2, '.', '');
    $productName = htmlspecialchars($product['peonyName'], ENT_QUOTES, 'UTF-8');

    $productsHTML .= "<div class='product'>";
    $productsHTML .= "<a href='" . url("produkt/{$product['slug']}") . "' class='product-link'>";

    $imagePath = 'Public/img/thumbnails/' . $product['slug'] . "/" . $product['filename'];

    $productsHTML .= "<div class='product-image-container'>";
    $productsHTML .= "<img src='{$imagePath}' alt='{$productName}' loading='lazy'>";
    $productsHTML .= "</div>";

    $productsHTML .= "<p class='product-title'>{$productName}</p>";
    $productsHTML .= "</a>";
    $productsHTML .= "<p class='price-per-piece'>{$translations['product']['price_per_piece']}: {$productPriceFormatted} {$currency}</p>";
    $productsHTML .= "<p class='estimated-length'>{$translations['product']['estimated_length']}: {$product['peonyHeight']} cm</p>";
    $variantKey = $product['peonyVariant'];
    $variantTranslated = $translations['product'][$variantKey] ?? $variantKey;
    $productsHTML .= "<p class='variety-type'>{$translations['product']['variety_type']}: {$variantTranslated}</p>";
    $productsHTML .= "<p class='quantity'>{$translations['product']['quantity']}: {$product['quantity']}</p>";

    $availableStock = (int) $product['quantity'];
    if ($availableStock > 0) {
        $productsHTML .= "<div class='produktDodanieDoKoszyka'>";
        $productsHTML .= "<input 
                                type='number'
                                id='quantity-{$product['peonyId']}'
                                min='1'
                                max='{$availableStock}'
                                value='1'
                                class='cart-quantity-input'
                                data-product-id='{$product['peonyId']}'
                                data-available-stock='{$availableStock}'
                                oninput='limitCartQuantity(this)'
                                onblur='validateCartQuantity(this)'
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
                    htmlspecialchars((string)$product['peonyId'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars(html_entity_decode($productName, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars((string)$product['peonyPricePLN'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars((string)$product['peonyPriceEUR'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($currency, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars((string)$availableStock, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars((string)$product['peonyId'], ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($translations['product']['add_to_cart'], ENT_QUOTES, 'UTF-8')
                );
        $productsHTML .= "</div>";
    } else {
        $productsHTML .= "<p class='out-of-stock'>{$translations['product']['out_of_stock']}</p>";
    }

    if ($_SESSION['user']['userStatus'] >= 2) {
        $productsHTML .= "<div class='product-actions'>";
        $checked = ($product['visibility'] == 1) ? "checked" : "";
        $productsHTML .= "
            <div class='visibility-wrapper'>
                <label class='visibility-label'>
                    <input 
                        type='checkbox'
                        class='visibility-toggle'
                        data-id='{$product['peonyId']}'
                        $checked
                    >
                    Widoczny
                </label>
            </div>
        ";
        $productsHTML .= "<a href=" . url_with_params('edytujProdukt', ['id' => $product['peonyId']]) . " class='edit-button'>Edytuj</a>";
        $productsHTML .= "<form method='post' action='usunProdukt' onsubmit='return confirm(\"Czy na pewno chcesz usunąć ten produkt?\");'>";
        $productsHTML .= "<input type='hidden' name='product_id' value='{$product['peonyId']}'>";
        $productsHTML .= "<input type='hidden' name='peonyName' value='{$product['peonyName']}'>";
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
$filterHTML .= '<button type="button" class="reset-filters-button">' . $translations['offer']['reset-filters'] . '</button>';
$filterHTML .= '</div>';
$filterHTML .= "<div class='price-filter-container'>";
$filterHTML .= "<label for='price_range'>{$translations['offer']['price_range']}:</label>";
$filterHTML .= "<div class='price-wrapper'>";
$filterHTML .= "<span id='min-cena-value'>0</span>";
$filterHTML .= "<div id='price_range'></div>";
$filterHTML .= "<span id='max-cena-value'>1000</span>";
$filterHTML .= "</div></div>";
$filterHTML .= '<input type="hidden" name="min_cena" id="min_cena" value="' . (isset($_POST['min_cena']) ? (float) $_POST['min_cena'] : 0) . '">';
$filterHTML .= '<input type="hidden" name="max_cena" id="max_cena" value="' . (isset($_POST['max_cena']) ? (float) $_POST['max_cena'] : 1000) . '">';
$filterHTML .= '</form>';
if ($_SESSION['user']['userStatus'] >= 2) {
    $filterHTML .= '<div class="add-product-button">';
    $filterHTML .= '<a href='.url("dodajProdukt").' class="addbutton">Dodaj produkt</br></a>';
    $filterHTML .= '<a href='.url("szybkiKoszyk").' class="quick-cart-button">Szybki Koszyk</a>';
    $filterHTML .= '</div>';
}
$filterHTML .= '</div>';

$Inscription = '<h2 class="inscription animated">'.$translations['offer']['inscription'].'</h2>';

$payload = $Inscription;
$payload .= $filterHTML;
$payload .= '<div class="containerZamow">';
$payload .= $productsHTML;
$payload .= '</div>';

echo $payload;
