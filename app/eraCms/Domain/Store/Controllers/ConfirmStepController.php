<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\Country;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ConfirmStepController extends CartStepController
{
    public function view(): View|RedirectResponse
    {
        $cart = $this->getCart();
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Summary)) {
            return $redirect;
        }
        $countries = Country::list()->get();
        $payment_methods = StoreHelper::getPaymentMethods();

        return view('eracms_store::cart.step_confirm_order', compact('cart', 'countries', 'payment_methods'));
    }

    public function cancel(Cart $cart): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Summary)) {
            return $redirect;
        }
        $countries = Country::list()->get();
        $payment_methods = StoreHelper::getPaymentMethods();

        return view('eracms_store::cart.step_confirm_order', compact('cart', 'countries', 'payment_methods'));
    }
}
