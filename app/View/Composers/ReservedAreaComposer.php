<?php

namespace App\View\Composers;

use App\eraCms\Domain\Store\Features as StoreFeatures;
use Illuminate\View\View;

class ReservedAreaComposer
{
    public function compose(View $view): void
    {
        $storeEnabled = StoreFeatures::isStoreEnabled();

        $view->with([
            'defaultShowOrders' => $storeEnabled,
            'defaultShowWishlist' => $storeEnabled && StoreFeatures::hasWishlist(),
        ]);
    }
}
