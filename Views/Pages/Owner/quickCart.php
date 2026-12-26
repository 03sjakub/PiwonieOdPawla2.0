<?php
$productsHTML = '<div class="cart-details-container">';
$productsHTML .= '<form method="POST" action="" id="fast-form">
    <input type="hidden" name="requestToken" value="' . bin2hex(random_bytes(16)) . '">';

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
    $productPrice = ($currency == 'EUR') ? $product->getPeonyPriceEUR() : $product->getPeonyPricePLN();
    $productPriceFormatted = number_format($productPrice, 2, '.', '');
    $productName = htmlspecialchars($product->getPeonyName(), ENT_QUOTES, 'UTF-8');

    $productsHTML .= "<div class='cart-product-item'>
                        <div class='cart-product-column product-name'>{$productName}</div>
                        <div class='cart-product-column product-price'>
                            <label class='cart-field-label'>Cena EUR</label>
                            <input type='number' min='0.01' required name='priceEur[{$product->getPeonyId()}]' 
                                   value='{$product->getPeonyPriceEUR()}' class='price-input' step='0.01'>
                        </div>
                        <div class='cart-product-column product-price'>
                            <label class='cart-field-label'>Cena PLN</label>
                            <input type='number' min='0.01' required name='pricePln[{$product->getPeonyId()}]' 
                                   value='{$product->getPeonyPricePLN()}' class='price-input' step='0.01'>
                        </div>
                        <div class='cart-product-column product-quantity'>
                            <label class='cart-field-label'>Ilość</label>
                            <input type='hidden' name='originalQuantity[{$product->getPeonyId()}]' value='{$product->getQuantity()}'>
                            <input type='number' required name='quantity[{$product->getPeonyId()}]' 
                                   value='{$product->getQuantity()}' class='quantity-input' min='0'>
                        </div>
                      </div>";
}

$productsHTML .= "</div>";

$productsHTML .=    "<div class='cart-submit-button'>
                        <button type='submit' class='update-cart-button'>Aktualizuj koszyk</button>
                        <button type='button' class='back-button' data-back>Powrót</button>
                    </div>";

$productsHTML .= "</form>
    </div>";


if (isset($message)) {
    $productsHTML .= "<div class='message'>$message</div>";
}


echo $productsHTML;