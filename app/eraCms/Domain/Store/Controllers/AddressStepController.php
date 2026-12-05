<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Cart\Action\UpdateCartAddressAction;
use App\eraCms\Domain\Store\Cart\CheckoutStep;

class AddressStepController extends CartStepController
{
    public function view()
    {
        $cart = $this->getCart();
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Address)) {
            return $redirect;
        }
        $cart->prefillAddressIfPresent();

        $billingAddressIsDifferent = session()->hasOldInput()
            ? (bool) old('shippingAsBilling')
            : $cart->hasBillingAddress();

        return view('eracms_store::cart.step_address', compact('cart', 'billingAddressIsDifferent'));
    }

    /**
     * The AddressFormRequest is resolved, and so validated, only once the Cart may
     * enter the step: a blocked Cart is redirected, not shown validation errors.
     */
    public function store()
    {
        $cart = $this->getCart();
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Address)) {
            return $redirect;
        }
        new UpdateCartAddressAction($cart)->execute(app(AddressFormRequest::class));

        return redirect(url_locale('/cart/payment'));
    }
}
