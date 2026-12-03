<?php
    $tytul = $product["peonyName"];
    $payload = '
<div class="product-detail">
    <div class="product-gallery">
        <div class="image-container">
            <img id="main-image" src="'. asset('Public/img/photos/' . $product['slug'] . '/' . $mainImage['filename']) .'" alt="' . $product["peonyName"] . '" class="main-image">
        </div> 

        <div class="gallery">
            <button id="prev-thumbs">‹</button>
            <div class="thumbnails-container">';
    foreach ($images as $image) {
        $payload .= '<a href="javascript:void(0)" class="gallery-item" data-image="'. asset('Public/img/photos/' . $product['slug'] . '/' . $image['filename']) .'">
                                    <img src="'. asset('Public/img/thumbnails/' . $product['slug'] . '/' . $image['filename']) .'" alt="' . $product["peonyName"] . '" class="gallery-thumb">
                                </a>';
    }
    $payload .= ' </div>
             <button id="next-thumbs">›</button>
        </div>
    </div>
    
    <div class="product-description">';
    $productPrice = ($_SESSION['user']['currency'] === 'PLN') ? $product['peonyPricePLN'] : $product['peonyPriceEUR'];
    $productDescription = ($lang === 'pl') ? $product["descriptionPL"] : $product["descriptionEN"];
    $availableStock = (int) $product['quantity'];

    $variant = $product["peonyVariant"];

$payload .= '   <h1>' . $product["peonyName"] . '</h1>
        <p><strong>'.$translations['product']['price_per_piece'].':</strong> ' . $productPrice . ' ' . $_SESSION['user']['currency'] . '</p>      
        <p><strong>'.$translations['product']['estimated_length'].':</strong> ' . $product["peonyHeight"] . ' cm</p>
        <p><strong>'.$translations['product']['variety_type'].':</strong> ' . $translations['product'][$variant] . '</p>
        <p><strong>'.$translations['product']['quantity'].':</strong> ' . $product["quantity"] . '</p>
        <p> ' . $productDescription . '</p>';
    if ($availableStock > 0) {
        $payload .= '   <input type="number" id="quantity-' . $product['peonyId'] . '" min="1" max="' . $availableStock . '" value="1" class="cart-quantity-input" data-product-id="' . $product['peonyId'] . '" data-available-stock="' . $availableStock . '">
        <button class="addtocartbutton" onclick="addToCart(\'' . $product['peonyId'] . '\', \'' . $product['peonyName'] . '\', ' . $product['peonyPricePLN'] . ', '
            . $product['peonyPriceEUR'] . ', \'' . $_SESSION['user']['currency'] . '\', '
            . 'document.getElementById(\'quantity-' . $product['peonyId'] . '\').value, ' . $availableStock . ')">'.$translations['product']['add_to_cart'].'</button>
        <button class="backbutton" onclick="window.location.href=\'' . url("zamow") . '\'">' . $translations['main']['back'] . '</button>';
    }  else {
        $payload .= '        <button class="backbutton" onclick="window.location.href=\'' . url("zamow") . '\'">' . $translations['main']['back'] . '</button>';
        $payload .= "<p class='out-of-stock'>{$translations['product']['out_of_stock']}</p>";
    }
    $payload .= '  </div>
    <br/><br/>

    </div>';


    echo $payload;