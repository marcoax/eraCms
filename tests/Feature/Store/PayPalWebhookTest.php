<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Notifications\PayPalCaptureAlarmNotification;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Mockery;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\Test;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Tests\TestCase;

class PayPalWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const string WEBHOOK_ID = 'WH-TEST';

    private OpenSSLAsymmetricKey $signingKey;

    protected function setUp(): void
    {
        parent::setUp();
        config(['paypal.mode' => 'sandbox', 'paypal.sandbox.webhook_id' => self::WEBHOOK_ID]);

        $this->signingKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $certificate = openssl_csr_sign(openssl_csr_new(['commonName' => 'paypal-test'], $this->signingKey), null, $this->signingKey, 1);
        openssl_x509_export($certificate, $pem);

        $client = Mockery::mock(PayPalClient::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $client->shouldReceive('fetchCert')->andReturn($pem);
        $this->app->instance(PayPalClient::class, $client);
    }

    #[Test]
    public function returns_400_and_raises_no_alarm_when_the_event_is_signed_for_another_webhook(): void
    {
        Notification::fake();

        $this->sendWebhook($this->captureEvent('PAYMENT.CAPTURE.DENIED'), webhookId: 'WH-OTHER')->assertStatus(400);

        Notification::assertNothingSent();
    }

    #[Test]
    public function completed_capture_with_its_payment_raises_no_alarm(): void
    {
        $this->paymentForCapture('CAPTURE-1');
        Notification::fake();

        $this->sendWebhook($this->captureEvent('PAYMENT.CAPTURE.COMPLETED', minutesAgo: 30))->assertNoContent();

        Notification::assertNothingSent();
    }

    #[Test]
    public function returns_503_for_a_recent_completed_capture_without_payment(): void
    {
        $this->freezeTime();
        Notification::fake();

        $this->sendWebhook($this->captureEvent('PAYMENT.CAPTURE.COMPLETED', minutesAgo: 9))->assertStatus(503);

        Notification::assertNothingSent();
    }

    #[Test]
    public function completed_capture_without_payment_after_ten_minutes_alerts_the_order_address(): void
    {
        $this->freezeTime();
        Notification::fake();

        $this->sendWebhook($this->captureEvent('PAYMENT.CAPTURE.COMPLETED', minutesAgo: 11))->assertNoContent();

        Notification::assertSentOnDemand(
            PayPalCaptureAlarmNotification::class,
            fn (PayPalCaptureAlarmNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === config('eraCms.website.option.app.email_order')
                && $notification->toMail($notifiable)->subject === config('app.name').' - '.__('store.paypal_alarm.orphan.subject'),
        );
    }

    #[Test]
    public function denied_capture_alerts_the_order_address_with_a_link_to_the_order(): void
    {
        $payment = $this->paymentForCapture('CAPTURE-1');
        Notification::fake();

        $this->sendWebhook($this->captureEvent('PAYMENT.CAPTURE.DENIED'))->assertNoContent();

        Notification::assertSentOnDemand(
            PayPalCaptureAlarmNotification::class,
            fn (PayPalCaptureAlarmNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === config('eraCms.website.option.app.email_order')
                && $notification->toMail($notifiable)->actionUrl === ma_get_admin_edit_url($payment->order),
        );
    }

    private function paymentForCapture(string $captureId): Payment
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($user)->for(Country::factory())->create();
        $order = Order::factory()->for($user)->create([
            'cart_id' => Cart::factory()->for($user)->create()->id,
            'billing_address_id' => $address->id,
            'shipping_address_id' => $address->id,
        ]);

        return Payment::factory()->for($order)->create(['transaction' => $captureId]);
    }

    /**
     * @return array<string, mixed>
     */
    private function captureEvent(string $eventType, int $minutesAgo = 0): array
    {
        return [
            'id' => 'WH-EVENT-1',
            'event_type' => $eventType,
            'resource' => [
                'id' => 'CAPTURE-1',
                'amount' => ['currency_code' => 'EUR', 'value' => '100.50'],
                'custom_id' => 'cart-token',
                'create_time' => now()->subMinutes($minutesAgo)->toIso8601ZuluString(),
                'supplementary_data' => ['related_ids' => ['order_id' => 'PAYPAL-ORDER-1']],
            ],
        ];
    }

    /**
     * POST the event signed the way PayPal signs it, for the given webhook.
     *
     * @param  array<string, mixed>  $event
     */
    private function sendWebhook(array $event, string $webhookId = self::WEBHOOK_ID): TestResponse
    {
        $body = json_encode($event);
        $transmissionTime = now()->toIso8601ZuluString();
        openssl_sign("TRANSMISSION-1|{$transmissionTime}|{$webhookId}|".crc32($body), $signature, $this->signingKey, OPENSSL_ALGO_SHA256);

        return $this->call('POST', route('paypal.webhook'), server: $this->transformHeadersToServerVars([
            'Content-Type' => 'application/json',
            'PAYPAL-TRANSMISSION-ID' => 'TRANSMISSION-1',
            'PAYPAL-TRANSMISSION-TIME' => $transmissionTime,
            'PAYPAL-CERT-URL' => 'https://api.sandbox.paypal.com/v1/notifications/certs/CERT-1',
            'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
            'PAYPAL-TRANSMISSION-SIG' => base64_encode($signature),
        ]), content: $body);
    }
}
