<?php

namespace App\View\Composers;

use Illuminate\View\View;

class CheckoutHeaderComposer
{
    public function compose(View $view): void
    {
        $view->with('steps', [
            1 => __('store.order.addresses'),
            2 => __('store.cart.step.shipping_and_payment'),
            3 => __('store.cart.confirm'),
        ]);
    }
}
