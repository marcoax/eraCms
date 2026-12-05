<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\Models\Widget;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ShopBannerComponent extends CartBaseStepComponent
{
    const SHOP_BANNER_SLUG = 'shop-banner';

    public $banner;

    public function __construct()
    {
        $this->banner = Cache::store('file')->remember(Widget::cachedKey(self::SHOP_BANNER_SLUG), config('cache.ttl', 3600), function () {
            return Widget::firstWhere('code', self::SHOP_BANNER_SLUG);
        });
    }

    public function render(): View
    {
        return view('eracms_store::cart.shop_banner');
    }

    public function show(): bool
    {
        return $this->banner !== null && $this->banner->is_active && $this->banner->inDisplayWindow() && StoreFeatures::hasShopBanner();
    }
}
