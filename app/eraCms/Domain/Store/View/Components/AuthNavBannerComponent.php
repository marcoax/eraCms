<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use Illuminate\View\View;

class AuthNavBannerComponent extends CartBaseStepComponent
{
    const BANNER_SLUG = 'auth-nav-banner';

    public $banner;

    public function __construct() {}

    public function render(): View
    {
        return view('eracms_store::cart.auth_nav_banner');
    }

    public function show(): bool
    {
        return StoreFeatures::isStoreEnabled();
    }
}
