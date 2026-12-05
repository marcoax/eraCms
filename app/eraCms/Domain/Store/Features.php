<?php

namespace App\eraCms\Domain\Store;

use App\eraCms\Domain\Website\Capability;

class Features
{
    public static function enabled(string $feature): bool
    {
        return in_array($feature, config('eraCms.store.features', []));
    }

    public static function optionEnabled(string $feature, string $option): bool
    {
        return static::enabled($feature) &&
            config("eraCms.store.{$feature}.{$option}") === true;
    }

    public static function isStoreEnabled(): bool
    {
        return Capability::Store->enabled();
    }

    public static function hasFreeShipping()
    {
        return config('eraCms.store.shipping.enabled');
    }

    public static function showPrice(): bool
    {
        if (! self::isStoreEnabled()) {
            return false;
        }
        if (config('eraCms.store.private_prices') && ! auth_user()) {
            return false;
        }

        return true;
    }

    public static function hasShopBanner(): bool
    {
        return static::enabled(static::shopBanner());
    }

    public static function shopBanner(): string
    {
        return 'shop_banner';
    }

    public static function hasAdvancedProduct(): bool
    {
        return config('eraCms.store.advanced_product') === true;
    }

    public static function hasMinOrderAmount(): bool
    {
        return config('eraCms.store.has_min_order_amount') == true;
    }

    public static function hasWishlist(): bool
    {
        return config('eraCms.store.wishlist.enabled') == true;
    }

    public static function displayCartQuantity(): bool
    {
        return config('eraCms.store.product_counter') === 'quantity';
    }

    public static function getAdvancedProductTemplate(): string
    {
        return config('eraCms.store.advanced_product_template');
    }

    public static function shopHasTax(): bool
    {
        return config('eraCms.store.vat.apply');
    }
}
