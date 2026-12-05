<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\Domain\Store\Cart\CheckoutBlocker;
use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\RedirectResponse;

class CartStepController extends Controller
{
    public function __construct() {}

    public function getCart(): ?Cart
    {
        return StoreHelper::getSessionCart() ?: null;
    }

    /**
     * Send the customer back to the step that lifts the Cart's first Checkout Blocker
     * for $step, or null when the Cart may enter it. No Cart counts as an empty one.
     */
    protected function redirectIfBlocked(?Cart $cart, CheckoutStep $step): ?RedirectResponse
    {
        $blocker = $cart === null ? CheckoutBlocker::EmptyCart : $cart->firstCheckoutBlocker($step);
        if ($blocker === null) {
            return null;
        }
        session()->flash('message', $blocker->message($cart));

        return redirect(url_locale($blocker->redirectPath()));
    }
}
