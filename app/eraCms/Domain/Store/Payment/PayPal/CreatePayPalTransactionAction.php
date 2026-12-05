<?php

namespace App\eraCms\Domain\Store\Payment\PayPal;

use App\Models\Cart;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Srmklive\PayPal\Services\PayPal as PayPalClient;

class CreatePayPalTransactionAction
{
    /**
     * Create a PayPal order for the Cart. Creation succeeds only when PayPal answers
     * `CREATED` with an approval link; any other response is logged and refused, with
     * the PayPal error message when the REST v2 error carries one.
     *
     * @return array{approve_url: string|null, error: string|null}
     */
    public function handle(Cart $cart): array
    {
        $provider = app(PayPalClient::class);
        $provider->getAccessToken();
        $response = $provider->createOrder(PayPalHelper::payload($cart));

        $approveUrl = data_get(Arr::first(data_get($response, 'links') ?? [], fn (mixed $link): bool => data_get($link, 'rel') === 'approve'), 'href');
        if (data_get($response, 'status') === 'CREATED' && is_string($approveUrl)) {
            Log::channel('store')->info($response);

            return ['approve_url' => $approveUrl, 'error' => null];
        }

        Log::channel('store')->error($response);
        $error = data_get($response, 'error.message');

        return ['approve_url' => null, 'error' => is_string($error) ? $error : null];
    }
}
