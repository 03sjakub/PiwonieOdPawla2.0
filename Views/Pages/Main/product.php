<?php
$tytul = $product->getPeonyName();
$payload = '<nav class="product-nav" data-product="' . $product->getPeonyId() . '">';
foreach ($neighbours as $direction => $neighbour) {
    $payload .= '<a class="product-nav-' . $direction . '" rel="' . $direction . '"'
        . ' href="' . ($neighbour ? url(\App\Helpers\Seo::productPath($neighbour)) : '') . '"'
        . ' aria-label="' . $translations['product'][$direction] . '"' . ($neighbour ? '' : ' hidden') . '>'
        . '<span>' . htmlspecialchars($neighbour?->getPeonyName() ?? '', ENT_QUOTES, 'UTF-8') . '</span></a>';
}
$payload .= '</nav>';

$payload .= '
<div class="product-detail">
    <div class="product-gallery">
        <div class="image-container">
            <img id="main-image" src="'. asset('Public/img/photos/' . $product->getSlug() . '/' . ($mainImage?->getFilename() ?? '')) .'" alt="' . htmlspecialchars($product->getPeonyName()) . '" class="main-image">
        </div> 

        <div class="gallery">
            <button id="prev-thumbs">‹</button>
            <div class="thumbnails-container">';
foreach ($images as $image) {
    $payload .= '<a href="#" class="gallery-item" data-image="'. asset('Public/img/photos/' . $product->getSlug() . '/' . $image->getFilename()) .'">
                        <img src="'. asset('Public/img/thumbnails/' . $product->getSlug() . '/' . $image->getFilename()) .'" alt="' .
        htmlspecialchars($product->getPeonyName(), ENT_QUOTES, 'UTF-8') . '" class="gallery-thumb">                                
                    </a>';
}
$payload .= ' </div>
             <button id="next-thumbs">›</button>
        </div>
    </div>
    
    <div class="product-description">';
$productPrice = ($_SESSION['user']['currency'] === 'PLN') ? $product->getPeonyPricePLN() : $product->getPeonyPriceEUR();
$productDescription = \App\Helpers\HtmlSanitizer::clean(($lang === 'pl') ? $product->getDescriptionPL() : $product->getDescriptionEN());
$availableStock = (int) $product->getQuantity();

$variant = $product->getPeonyVariant();

$payload .= '   <h1>' . htmlspecialchars($product->getPeonyName(), ENT_QUOTES, 'UTF-8') . '</h1>
        <p><strong>'.$translations['product']['price_per_piece'].':</strong> ' . $productPrice . ' ' . $_SESSION['user']['currency'] . '</p>      
        <p><strong>'.$translations['product']['estimated_length'].':</strong> ' . htmlspecialchars((string) $product->getPeonyHeight(), ENT_QUOTES, 'UTF-8') . ' cm</p>
        <p><strong>'.$translations['product']['variety_type'].':</strong> ' . htmlspecialchars((string) ($translations['product'][$variant] ?? $variant), ENT_QUOTES, 'UTF-8') . '</p>
        <p><strong>'.$translations['product']['quantity'].':</strong> ' . $product->getQuantity() . '</p>
        <div class="product-description-text">' . $productDescription . '</div>';
if ($availableStock > 0) {
    $payload .= '   <input type="number" id="quantity-' . $product->getPeonyId() . '" min="1" max="' . $availableStock . '" value="1" class="cart-quantity-input" data-product-id="' . $product->getPeonyId() . '" data-available-stock="' . $availableStock . '">
        <button class="addtocartbutton add-to-cart-button" data-peony-id="' . (int) $product->getPeonyId() . '" data-quantity-id="quantity-' . (int) $product->getPeonyId() . '">' . $translations['product']['add_to_cart'] . '</button>
        <button class="backbutton" data-href="' . url("zamow") . '">' . $translations['main']['back'] . '</button>';
}  else {
    $payload .= '<button class="backbutton" data-href="' . url("zamow") . '">' . $translations['main']['back'] . '</button>';
    $payload .= "<p class='out-of-stock'>{$translations['product']['out_of_stock']}</p>";
}
$payload .= '  </div>
    <br/><br/>

    </div>';


echo $payload;