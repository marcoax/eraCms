<?php

namespace App\eraCms\Domain\Store\Controllers\Payment;

use App\eraCms\Domain\Store\Payment\PayPal\HandlePayPalWebhookAction;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Srmklive\PayPal\Services\PayPal as PayPalClient;

class PayPalWebhookController
{
    /**
     * Answers 400 to an unsigned call and 503 when PayPal must retry the event later.
     */
    public function __invoke(Request $request): Response
    {
        $headers = array_map(fn (array $values): string => (string) ($values[0] ?? ''), $request->headers->all());
        $webhookId = (string) config('paypal.'.config('paypal.mode').'.webhook_id');

        if (! app(PayPalClient::class)->verifyWebHookLocally($headers, $webhookId, $request->getContent())) {
            return response()->noContent(400);
        }

        $isSettled = new HandlePayPalWebhookAction()->execute($request->json()->all());

        return response()->noContent($isSettled ? 204 : 503);
    }
}
