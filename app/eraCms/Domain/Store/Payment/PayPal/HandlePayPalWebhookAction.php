<?php

namespace App\eraCms\Domain\Store\Payment\PayPal;

use App\eraCms\Domain\Store\Notifications\PayPalCaptureAlarmNotification;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Raise the alarm on PayPal events that need a human: an Orphan Capture, or a
 * capture PayPal denied after the Order was placed as paid. Nothing is updated locally.
 */
class HandlePayPalWebhookAction
{
    /**
     * How long a completed capture may lack its Payment: the PayPal return can still be
     * placing the Order. Past this, the Payment will never come.
     */
    private const int ORPHAN_AFTER_MINUTES = 10;

    /**
     * Returns false when PayPal must deliver the event again later.
     *
     * @param  array<string, mixed>  $event
     */
    public function execute(array $event): bool
    {
        $eventType = data_get($event, 'event_type');
        if (! in_array($eventType, ['PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.DENIED'], true)) {
            return true;
        }

        $capture = data_get($event, 'resource', []);
        $payment = Payment::withTrashed()->with('order')->firstWhere('transaction', data_get($capture, 'id'));

        if ($eventType === 'PAYMENT.CAPTURE.COMPLETED') {
            if ($payment !== null) {
                return true;
            }
            if (Carbon::parse(data_get($capture, 'create_time'))->isAfter(now()->subMinutes(self::ORPHAN_AFTER_MINUTES))) {
                return false;
            }
        }

        $this->raiseAlarm($eventType, $capture, $payment?->order);

        return true;
    }

    /**
     * @param  array<string, mixed>  $capture
     */
    private function raiseAlarm(string $eventType, array $capture, ?Order $order): void
    {
        Log::channel('store')->error("PayPal webhook {$eventType} needs a manual check.", [
            'capture' => data_get($capture, 'id'),
            'paypal_order' => data_get($capture, 'supplementary_data.related_ids.order_id'),
            'cart' => data_get($capture, 'custom_id'),
            'amount' => data_get($capture, 'amount'),
            'order' => $order?->id,
        ]);

        Notification::route('mail', config('eraCms.website.option.app.email_order'))
            ->notify(new PayPalCaptureAlarmNotification($eventType, $capture, $order));
    }
}
