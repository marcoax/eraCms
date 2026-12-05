<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Cart\CartViewModel;
use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;

class MainStoreController extends Controller
{
    public function __construct() {}

    public function orderSubmit(): RedirectResponse
    {
        if (! auth_user()) {
            return Redirect::to(url_locale('/order-login'));
        }
        $cart = new CartViewModel;

        if ($cart->isEmpty()) {
            session()->flash('error', trans('store.alerts.cart_empty'));

            return back();
        }

        return redirect(url_locale('cart/'.CheckoutStep::Address->segment()));
    }

    public function orderLogin(): View
    {
        $redirectTo = 'cart/'.CheckoutStep::Address->segment();
        $with_register = true;

        return view('eracms_store::login', compact('redirectTo', 'with_register'));
    }
}
