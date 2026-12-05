<?php

namespace App\eraCms\Domain\Store\Payment\PayPal;

use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Throwable;

class PayPalHelper
{
    public static function payload($cart): array
    {
        $options = self::getPaypalPaymentOptions();
        $data = self::getPaypalPaymentData($cart);

        return [
            'intent' => 'CAPTURE',
            'application_context' => [
                'return_url' => $data['return_url'],
                'cancel_url' => $data['cancel_url'],
            ],
            'purchase_units' => [
                0 => [
                    'description' => $options['BRANDNAME'],
                    'custom_id' => $cart->token,
                    'amount' => [
                        'currency_code' => config('eraCms.store.currency'),
                        'value' => number_format($cart->quote()->total, 2, '.', ''),
                    ],
                ],
            ],
        ];
    }

    public static function getPaypalPaymentOptions(): array
    {
        return [
            'BRANDNAME' => config('eraCms.website.option.app.name'),
            'LOGOIMG' => asset('/website/images/logo.svg'),
            'SOLUTIONTYPE' => 'Sole',
        ];
    }

    public static function getPaypalPaymentData($cart): array
    {
        $data = [];

        $data['return_url'] = url_locale('/order-payment-confirm/'.$cart->token);
        $data['cancel_url'] = url_locale('/order-payment-cancel/'.$cart->token);
        $data['total'] = $cart->quote()->total;

        return $data;
    }

    /**
     * Place the session Cart's Order from the PayPal return, capturing inside the order
     * transaction (ADR-0003). The approved PayPal order must reference the Cart and the
     * store currency; its amount is the Quote total the placement must match.
     *
     * Returns the error message when nothing was charged and the customer can retry: no
     * cart, a Checkout Blocker, or a capture PayPal refused. Throws ValidationException when
     * the PayPal order does not match the Cart or its total changed. A placement failing
     * after a completed capture is logged for a manual refund and rethrown.
     *
     * @param  Request|array<string, mixed>  $request
     *
     * @throws Throwable
     */
    public static function confirmPayment(Request|array $request): Order|string
    {
        $cart = StoreHelper::getSessionCart();
        if (! $cart) {
            return __('store.alerts.cart_invalid');
        }

        $blocker = $cart->firstCheckoutBlocker(CheckoutStep::Placement);
        if ($blocker !== null) {
            return $blocker->message($cart);
        }

        $provider = app(PayPalClient::class);
        $provider->setApiCredentials(config('paypal'));
        $provider->getAccessToken();
        $token = $request['token'];
        $paypalOrder = $provider->showOrderDetails($token);
        if (data_get($paypalOrder, 'status') !== 'APPROVED'
            || data_get($paypalOrder, 'purchase_units.0.custom_id') !== $cart->token
            || data_get($paypalOrder, 'purchase_units.0.amount.currency_code') !== config('eraCms.store.currency')) {
            Log::channel('store')->error($paypalOrder);

            throw ValidationException::withMessages(['payment' => __('store.alerts.payment_fail')]);
        }
        $amount = (float) data_get($paypalOrder, 'purchase_units.0.amount.value');

        $refusalMessage = null;
        $completedCapture = null;
        try {
            return new CreateOrderAction($cart)->execute(
                quotedTotal: $amount,
                capture: function () use ($provider, $token, &$refusalMessage, &$completedCapture): array {
                    $response = $provider->capturePaymentOrder($token);
                    if (data_get($response, 'status') !== 'COMPLETED') {
                        Log::channel('store')->error($response);
                        $refusalMessage = $response['message'] ?? 'Something went wrong.';

                        throw new RuntimeException('PayPal refused the capture.');
                    }
                    Log::channel('store')->info($response);
                    $completedCapture = $response;

                    return [
                        'is_paid' => '1',
                        'transaction' => data_get($response, 'purchase_units.0.payments.captures.0.id'),
                        'gateway_order' => $token,
                        'gateway_payer' => $response['payer']['payer_id'],
                    ];
                },
            );
        } catch (Throwable $exception) {
            if ($refusalMessage !== null) {
                return $refusalMessage;
            }
            if ($completedCapture === null) {
                throw $exception;
            }
            Log::channel('store')->error('PayPal capture completed but the order was not placed: refund it manually.', [
                'cart' => $cart->id,
                'paypal_order' => $token,
                'transaction' => data_get($completedCapture, 'purchase_units.0.payments.captures.0.id'),
                'amount' => data_get($paypalOrder, 'purchase_units.0.amount'),
            ]);

            throw $exception;
        }
    }
}
