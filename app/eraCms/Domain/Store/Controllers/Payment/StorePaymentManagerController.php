<?php

namespace App\eraCms\Domain\Store\Controllers\Payment;

use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Controllers\CartStepController;
use App\eraCms\Domain\Store\Payment\BankTransfer;
use App\eraCms\Domain\Store\Payment\CashPayment;
use App\eraCms\Domain\Store\Payment\PayPal\CreatePayPalTransactionAction;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;

class StorePaymentManagerController extends CartStepController
{
    public function handle(Request $request): RedirectResponse
    {
        $cart = $this->getCart();

        if ($redirect = $this->redirectIfBlocked($cart, CheckoutStep::Placement)) {
            return $redirect;
        }

        if ($cart) {
            $quote = $cart->quote();

            $cart->update(['notes' => $request->get('notes')]);

            try {
                $request->validate(['quoted_total' => ['required', 'numeric']]);
                if (round($request->float('quoted_total'), 2) !== $quote->total) {
                    throw ValidationException::withMessages(['quoted_total' => __('store.alerts.total_changed')]);
                }
            } catch (ValidationException) {
                session()->flash('message', __('store.alerts.total_changed'));

                return redirect(url_locale('/cart/'.CheckoutStep::Summary->segment()));
            }

            switch ($cart->payment_method?->code) {
                case PaymentMethod::PAYPAL:
                    $transaction = new CreatePayPalTransactionAction()->handle($cart);
                    if ($transaction['approve_url'] !== null) {
                        return redirect()->away($transaction['approve_url']);
                    }
                    $message = trans('store.alerts.payment_fail');
                    session()->flash('message', $transaction['error'] === null ? $message : $message.': '.$transaction['error']);

                    return redirect(url_locale('/cart/'.CheckoutStep::Address->segment()));

                case PaymentMethod::BANK_TRANSFER:
                    try {
                        $order = new BankTransfer($cart)->placeOrder($quote->total);
                    } catch (ValidationException $exception) {
                        session()->flash('message', $exception->getMessage());

                        return redirect(url_locale('/cart/'.CheckoutStep::Summary->segment()));
                    }

                    return Redirect::to(url_locale('/order-confirm/'.$order->token));

                case PaymentMethod::CASH_ON_DELIVERY:
                    try {
                        $order = new CashPayment($cart)->placeOrder($quote->total);
                    } catch (ValidationException $exception) {
                        session()->flash('message', $exception->getMessage());

                        return redirect(url_locale('/cart/'.CheckoutStep::Summary->segment()));
                    }

                    return Redirect::to(url_locale('/order-confirm/'.$order->token));

                default:
                    session()->flash('message', trans('store.alerts.payment_method_unavailable'));

                    return redirect(url_locale('/cart/'.CheckoutStep::Payment->segment()));
            }
        }

        return redirect(url_locale('/'));
    }
}
