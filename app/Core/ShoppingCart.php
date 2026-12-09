<?php

namespace App\Core;


class ShoppingCart
{
    protected LanguageManager $lang;

    public function __construct(LanguageManager $lang)
    {
        $this->lang = $lang;
    }

    public function render(): string
    {
        $translations = $this->lang->getTranslations();

        return '<div id="shopping-cart">
            <img src=' . asset('Public/img/shopping-cart1.png') . ' width="36" height="40" alt="">
            <span id="total-price">0</span>
            <div id="cart-dropdown">
                <ul id="cart-items-list"></ul>
                <button id="checkout-button">'.$translations['shopping_cart']['checkout'].'</button>
                <button id="clear-cart-button">'.$translations['shopping_cart']['clear_cart'].'</button>
            </div>
        </div>';
    }
}