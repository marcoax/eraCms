<?php

use App\eraCms\Domain\Store\Features;

return [

    // show prices to registered users only
    'private_prices' => false,
    'advanced_product' => true,
    'has_min_order_amount' => true,
    'min_order_amount' => 100,
    // define the method to count the items in the cart
    // if product count the number of cart_items
    // if quantity sum the quantity of each cart_items
    'product_counter' => 'product',
    'advanced_product_template' => 'website.advanced-product', // define template for product with variants
    'wishlist' => [
        'enabled' => true,
        'delete_items_after_days' => '180',
    ],
    // vat
    'vat' => [
        'apply' => false,
        'apply_to_products' => false, // TODO
        'apply_to_shipping' => false, // TODO
        'apply_to_payment_fee' => false, // TODO
        'percentage' => 23,
        'provider' => 'flat',
    ],
    'shipping' => [
        'enabled' => true,
    ],
    // ------------//
    // formatting //
    // ------------//
    'cart' => [
        'icon' => 'shopping-cart',
        // order limit of a cart line when neither the product nor its variant sets a maximum
        'max_quantity' => 1000,
    ],
    'formatting' => [
        'decimals' => 2,
        'decimal_separator' => ',',
        'thousands_separator' => '',
        'prepend_currency' => 1,
        'append_currency' => 0,
    ],
    'discount' => [
        'apply_to_shipping' => false,
    ],
    // currency
    'currency' => 'EUR',
    'currency_symbol' => '€',
    'features' => [
        // was Features::showPrice(): always false while this file loads, until the Capabilities loaded first
        false,
        Features::shopBanner(),
        Features::hasMinOrderAmount(),
        Features::hasWishlist(),
    ],
];
