<?php

namespace App\eraCms\Domain\Store\Controllers\Order;

use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Controllers\CartStepController;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Models\Cart;
use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;

use function session;
use function trans;
use function url_locale;
use function view;

class OrderPaymentController extends CartStepController
{
    /**
     * @return RedirectResponse
     */
    public function orderPaymentConfirm(Request $request)
    {
        try {
            $response = StoreHelper::confirmPayment('paypal', $request);
        } catch (ValidationException $exception) {
            session()->flash('message', $exception->getMessage());

            return Redirect::to(url_locale('/cart/resume'));
        }
        if (! is_object($response)) {
            $cart = $this->getCart();
            if ($cart && $redirect = $this->redirectIfBlocked($cart, CheckoutStep::Placement)) {
                return $redirect;
            }
            session()->flash('error', $response);
            if (! $cart) {
                return Redirect::to(url_locale('/cart'));
            }

            return Redirect::to(url_locale('/order-payment-cancel/'.$cart->token));
        }

        session()->flash('success', trans('store.alerts.payment_success'));

        return Redirect::to(url_locale('/order-confirm/'.$response->token));
    }

    public function cancel(Cart $cart)
    {
        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Summary)) {
            return $redirect;
        }
        session()->flash('message', trans('store.alerts.payment_cancel'));
        $countries = Country::list()->get();
        $payment_methods = StoreHelper::getPaymentMethods();

        return view('eracms_store::cart.step_confirm_order', compact('cart', 'countries', 'payment_methods'));
    }
}
