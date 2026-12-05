<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\Widget;
use Illuminate\View\View;

class MinOrderAmountBannerComponent extends CartBaseStepComponent
{
    const BANNER_SLUG = 'min-order-amount-banner';

    public $banner;

    public function __construct()
    {
        $this->banner = Widget::firstWhere('code', self::BANNER_SLUG);
    }

    public function render(): View
    {
        return view('eracms_store::cart.min_order_amount_banner');
    }

    public function getLabel(): string
    {
        $cart = StoreHelper::getSessionCart() ?: new Cart;

        return $this->banner->title.' '.$cart->minimumOrderAmount().' '.config('eraCms.store.currency_symbol');
    }

    public function show(): bool
    {
        return $this->banner?->is_active && $this->banner->inDisplayWindow() && StoreFeatures::hasMinOrderAmount();
    }
}
