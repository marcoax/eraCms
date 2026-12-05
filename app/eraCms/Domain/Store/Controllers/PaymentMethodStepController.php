<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Country;

class PaymentMethodStepController extends CartStepController
{
    public function view()
    {
        $cart = $this->getCart();
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Payment)) {
            return $redirect;
        }
        $countries = Country::list()->get();
        $payment_methods = StoreHelper::getPaymentMethods();

        return view('eracms_store::cart.step_payment_and_shipping_methods', compact('cart', 'countries', 'payment_methods'));
    }

    /**
     * The PaymentMethodFormRequest is resolved, and so validated, only once the Cart
     * may enter the step: a blocked Cart is redirected, not shown validation errors.
     */
    public function store()
    {
        $cart = $this->getCart();
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Payment)) {
            return $redirect;
        }
        $request = app(PaymentMethodFormRequest::class);
        $cart->add_payment_and_shipment($request->only('shipping_method_id', 'shipping_notes', 'payment_method_id'));

        return redirect(url_locale('/cart/resume'));
    }
}
