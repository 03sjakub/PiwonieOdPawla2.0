<?php
$productsHTML = '<div class="cart-details-container">';
$productsHTML .= '<form method="POST" action="" id="fast-form">';

$productsHTML .= "<div class='cart-products-header'>
                    <h2>Szybki koszyk</h2>
                    <div class='cart-product-item header'>
                        <div class='cart-product-column'><strong>Nazwa piwonii</strong></div>
                        <div class='cart-product-column'><strong>Cena EUR</strong></div>
                        <div class='cart-product-column'><strong>Cena PLN</strong></div>
                        <div class='cart-product-column'><strong>Ilość</strong></div>
                    </div>";

foreach ($peonies as $product) {
    $currency = $_SESSION['user']['currency'] ?? 'PLN';
    $productPrice = ($currency == 'EUR') ? $product['peonyPriceEUR'] : $product['peonyPricePLN'];
    $productPriceFormatted = number_format($productPrice, 2, '.', '');
    $productName = htmlspecialchars($product['peonyName'], ENT_QUOTES, 'UTF-8');

    $productsHTML .= "<div class='cart-product-item'>
                        <div class='cart-product-column product-name'>{$productName}</div>
                        <div class='cart-product-column product-price'>
                            <input type='number' name='priceEur[{$product['peonyId']}]' 
                                   value='{$product['peonyPriceEUR']}' class='price-input' step='0.01'>
                        </div>
                        <div class='cart-product-column product-price'>
                            <input type='number' name='pricePln[{$product['peonyId']}]' 
                                   value='{$product['peonyPricePLN']}' class='price-input' step='0.01'>
                        </div>
                        <div class='cart-product-column product-quantity'>
                            <input type='number' name='quantity[{$product['peonyId']}]' 
                                   value='{$product['quantity']}' class='quantity-input' min='0'>
                        </div>
                      </div>";
}

$productsHTML .= "</div>";

$productsHTML .=    "<div class='cart-submit-button'>
                        <button type='submit' class='update-cart-button'>Aktualizuj koszyk</button>
                        <button type='button' class='back-button' onclick='history.back()'>Powrót</button>
                    </div>";

$productsHTML .= "</form>
    </div>";


if (isset($message)) {
    $productsHTML .= "<div class='message'>$message</div>";
}


echo $productsHTML;
