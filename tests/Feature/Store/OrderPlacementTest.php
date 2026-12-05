<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Cart\CartStatus;
use App\eraCms\Domain\Store\Contracts\ShippingRate;
use App\eraCms\Domain\Store\Notifications\NewOrderNotification;
use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\eraCms\Domain\Store\Payment\BankTransfer;
use App\eraCms\Domain\Store\Payment\CashPayment;
use App\eraCms\Domain\Store\Payment\PayPal\PayPalHelper;
use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Resources\CartResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Country;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Logger;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Tests\Support\CartHelper;
use Tests\Support\FakeShippingModule;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class OrderPlacementTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.store.min_order_amount' => 0]);
    }

    #[Test]
    #[TestWith([PaymentMethod::PAYPAL, 'GET', null])]
    #[TestWith([PaymentMethod::BANK_TRANSFER, 'GET', null])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY, 'GET', null])]
    #[TestWith([PaymentMethod::PAYPAL, 'POST', null])]
    #[TestWith([PaymentMethod::BANK_TRANSFER, 'POST', null])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY, 'POST', null])]
    #[TestWith([PaymentMethod::PAYPAL, 'POST', 'invalid-token'])]
    #[TestWith([PaymentMethod::BANK_TRANSFER, 'POST', 'invalid-token'])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY, 'POST', 'invalid-token'])]
    public function unsafe_checkout_requests_cannot_change_the_cart_or_initiate_payment(string $paymentMethod, string $method, ?string $token): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart($paymentMethod);
        $cart->update(['notes' => 'Original notes']);
        $originalCart = $cart->fresh()->getAttributes();
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $client->shouldNotReceive('createOrder');
        $this->app->instance(PayPalClient::class, $client);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $this->app['env'] = 'production';
        $this->withSession(['_token' => 'checkout-token']);

        $response = $this->call($method, route('store.order.send'), [
            '_token' => $token,
            'notes' => 'Unwanted changes',
        ]);

        if ($method === 'POST') {
            $response->assertStatus(419);
        } else {
            $response->assertRedirect('/');
        }
        $this->assertSame($originalCart, $cart->fresh()->getAttributes());
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertTrue(session()->has('cart'));
    }

    #[Test]
    public function checkout_post_starts_paypal_for_the_quote_total_under_the_shop_name_and_preserves_notes(): void
    {
        config(['eraCms.website.option.app.name' => 'Era Shop']);
        $cart = $this->cartWithDerivedShipping(PaymentMethod::PAYPAL);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldReceive('getAccessToken')->once();
        $client->shouldReceive('createOrder')->once()->with(Mockery::on(fn (array $payload): bool => $payload['intent'] === 'CAPTURE'
            && $payload['application_context']['return_url'] === url_locale('/order-payment-confirm/'.$cart->token)
            && $payload['purchase_units'][0] === [
                'description' => 'Era Shop',
                'custom_id' => $cart->token,
                'amount' => ['currency_code' => 'EUR', 'value' => '80.00'],
            ]
        ))->andReturn([
            'status' => 'CREATED',
            'links' => [['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=TEST']],
        ]);
        $this->app->instance(PayPalClient::class, $client);
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'checkout-token'])->post(route('store.order.send'), [
            '_token' => 'checkout-token',
            'notes' => 'Please ring the bell.',
            'quoted_total' => $cart->quote()->total,
        ])->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=TEST');

        $this->assertSame('Please ring the bell.', $cart->fresh()->notes);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(CartStatus::New->value, $cart->fresh()->status);
    }

    #[Test]
    public function a_paypal_order_creation_refused_by_paypal_returns_to_the_address_step_without_placing_an_order(): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart();
        $this->mockPayPalCreation(['error' => [
            'name' => 'UNPROCESSABLE_ENTITY',
            'message' => 'The requested action could not be performed.',
        ]]);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $response->assertRedirect(url_locale('/cart/address'));
        $response->assertSessionHas('message', __('store.alerts.payment_fail').': The requested action could not be performed.');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    #[TestWith([[]])]
    #[TestWith([null])]
    #[TestWith([[['href' => 'https://www.sandbox.paypal.com/checkoutnow?token=TEST']]])]
    public function a_created_paypal_order_without_an_approval_link_returns_to_the_address_step_without_placing_an_order(?array $links): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart();
        $this->mockPayPalCreation(['id' => 'paypal-token', 'status' => 'CREATED', 'links' => $links]);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $response->assertRedirect(url_locale('/cart/address'));
        $response->assertSessionHas('message', __('store.alerts.payment_fail'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function confirmation_form_submits_notes_with_post_and_a_csrf_token(): void
    {
        $cart = $this->checkoutCart();
        $cart->update(['notes' => 'Please ring the bell.']);
        $this->withSession(['_token' => 'checkout-token']);

        $this->setStoreStatus();
        config(['eraCms.store.shipping.enabled' => false]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $html = $this->get(route('store.cart.resume'));
        $html->assertOk();

        $this->assertSame(1, preg_match('/<form[^>]*id="order_confirm"[^>]*>.*?<\/form>/s', $html->getContent(), $form));
        $this->assertStringContainsString('method="POST"', $form[0]);
        $this->assertStringContainsString('action="'.route('store.order.send').'"', $form[0]);
        $this->assertStringContainsString('name="_token" value="checkout-token"', $form[0]);
        $this->assertStringContainsString('Please ring the bell.', $form[0]);
        $this->assertStringContainsString('name="quoted_total" value="'.$cart->quote()->total.'"', $form[0]);
        $this->assertSame(1, substr_count($html->getContent(), 'form="order_confirm"'));
    }

    #[Test]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function checkout_post_places_an_order_and_preserves_notes(string $paymentMethod): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart($paymentMethod);
        $this->app['env'] = 'production';

        $response = $this->withSession(['_token' => 'checkout-token'])->post(route('store.order.send'), [
            '_token' => 'checkout-token',
            'notes' => 'Please ring the bell.',
            'quoted_total' => $cart->quote()->total,
        ]);

        $response->assertRedirect();
        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'payment_method_id' => $cart->payment_method_id]);
        $this->assertSame('Please ring the bell.', $cart->fresh()->notes);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::Sent->value]);
    }

    #[Test]
    public function paypal_is_chosen_by_its_code_whatever_its_id(): void
    {
        $this->setStoreStatus();
        $this->occupyTheHistoricalPaymentMethodIds();
        $cart = $this->checkoutCart(PaymentMethod::PAYPAL);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldReceive('getAccessToken')->once();
        $client->shouldReceive('createOrder')->once()->andReturn([
            'status' => 'CREATED',
            'links' => [['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=TEST']],
        ]);
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $this->assertNotContains($cart->payment_method_id, [1, 2, 3]);
        $response->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=TEST');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function an_offline_method_places_the_order_by_its_code_whatever_its_id(string $paymentMethod): void
    {
        $this->setStoreStatus();
        $this->occupyTheHistoricalPaymentMethodIds();
        $cart = $this->checkoutCart($paymentMethod);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $this->assertNotContains($cart->payment_method_id, [1, 2, 3]);
        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'payment_method_id' => $cart->payment_method_id]);
    }

    #[Test]
    public function an_unknown_payment_method_code_returns_to_the_payment_step_without_placing_an_order(): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart('unknown_method');
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $response->assertRedirect(url_locale('/cart/payment'));
        $response->assertSessionHas('message', __('store.alerts.payment_method_unavailable'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function placing_an_order_sends_the_new_order_mail_once(): void
    {
        Notification::fake();
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $placedAt = $this->freezeSecond();

        new BankTransfer($cart)->placeOrder();
        $this->travel(1)->hours();
        $order = new BankTransfer($cart)->placeOrder();

        Notification::assertSentToTimes($cart->user, NewOrderNotification::class, 1);
        Notification::assertSentTo($cart->user, NewOrderNotification::class, fn (NewOrderNotification $notification): bool => $notification->notifyToAdmin);
        $this->assertEquals($placedAt, $order->fresh()->notified_at);
    }

    #[Test]
    public function visiting_the_confirmation_page_sends_no_mail(): void
    {
        $cart = $this->cartWithDerivedShipping(PaymentMethod::BANK_TRANSFER);
        $order = new BankTransfer($cart)->placeOrder();
        Notification::fake();

        $this->get(route('store.order.confirm.success', $order->token))->assertOk();
        $this->get(route('store.order.confirm.success', $order->token))->assertOk();

        Notification::assertNothingSent();
    }

    #[Test]
    public function the_customer_can_resend_the_new_order_mail_without_the_admin_copy(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $order = new BankTransfer($cart)->placeOrder();
        $order->forceFill(['notified_at' => null])->save();
        Notification::fake();

        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $this->get(route('store.order.resend-notification', $order->token))->assertOk();

        Notification::assertSentToTimes($cart->user, NewOrderNotification::class, 1);
        Notification::assertSentTo($cart->user, NewOrderNotification::class, fn (NewOrderNotification $notification): bool => ! $notification->notifyToAdmin);
        $this->assertNull($order->fresh()->notified_at);
    }

    #[Test]
    #[TestWith([PaymentMethod::BANK_TRANSFER, true])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY, false])]
    #[TestWith([PaymentMethod::PAYPAL, false])]
    public function the_new_order_mail_shows_the_payment_instructions_only_for_bank_transfer(string $paymentMethod, bool $showsInstructions): void
    {
        Notification::fake();
        $this->occupyTheHistoricalPaymentMethodIds();
        $cart = $this->checkoutCart($paymentMethod);
        $this->assertNotContains($cart->payment_method_id, [1, 2, 3]);
        $cart->payment_method->translateOrNew(app()->getLocale())->description = 'Wire the total to IBAN IT00X';
        $cart->payment_method->save();

        $order = new CreateOrderAction($cart)->execute([]);

        $html = new NewOrderNotification($order)->toMail($cart->user)->render();
        $this->assertSame($showsInstructions, str_contains($html, 'Wire the total to IBAN IT00X'));
    }

    #[Test]
    public function the_new_order_mail_renders_for_an_order_without_a_payment(): void
    {
        Notification::fake();
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);

        $order = new CreateOrderAction($cart)->execute();

        $html = new NewOrderNotification($order)->toMail($cart->user)->render();
        $this->assertStringContainsString($order->reference, $html);
    }

    #[Test]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function a_failing_new_order_mail_is_reported_without_breaking_placement(string $paymentMethod): void
    {
        Exceptions::fake();
        $this->mock(MailChannel::class)->shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));
        $this->setStoreStatus();
        $cart = $this->checkoutCart($paymentMethod);
        $this->app['env'] = 'production';

        $response = $this->withSession(['_token' => 'checkout-token'])->post(route('store.order.send'), [
            '_token' => 'checkout-token',
            'quoted_total' => $cart->quote()->total,
        ]);

        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertFalse(session()->has('cart'));
        Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'SMTP down');
        $this->assertNull($order->notified_at);
    }

    #[Test]
    public function bank_transfer_places_one_order_with_items_and_an_unpaid_payment(): void
    {
        $cart = $this->checkoutCart();

        $order = (new BankTransfer($cart))->placeOrder();

        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame(2, $order->order_items()->count());
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method_id' => $cart->payment_method_id,
            'gateway_order' => null,
            'gateway_payer' => null,
        ]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::Sent->value]);
        $this->assertFalse(session()->has('cart'));
    }

    #[Test]
    public function the_order_saves_the_checkout_quote_lines(): void
    {
        config(['eraCms.store.vat.apply' => true, 'eraCms.store.vat.provider' => 'flat', 'eraCms.store.vat.percentage' => 23]);
        $cart = $this->checkoutCart();
        $cart->payment_method->update(['fee' => 2.5]);
        $cart->addShippingMethod($this->createShippingMethod(['fee' => 7.5, 'free_shipping_from' => 1000])->id);

        $order = new BankTransfer($cart)->placeOrder();

        $this->assertEquals(80, $order->products_cost);
        $this->assertEquals(7.5, $order->shipping_cost);
        $this->assertEquals(2.5, $order->payment_fee);
        $this->assertEquals(20.7, $order->vat_cost);
        $this->assertEquals(110.7, $order->total_cost);
    }

    #[Test]
    public function cash_places_one_order_with_items_and_a_payment(): void
    {
        $cart = $this->checkoutCart();

        $order = (new CashPayment($cart))->placeOrder();

        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame(2, $order->order_items()->count());
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'gateway_order' => null, 'gateway_payer' => null]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::Sent->value]);
    }

    #[Test]
    public function a_completed_paypal_capture_places_an_order_with_a_paid_payment(): void
    {
        $cart = $this->paypalReturnCart();
        $this->mockPayPalReturn($this->approvedPayPalOrder($cart), $this->completedPayPalCapture());

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertSame(2, $order->order_items()->count());
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'is_paid' => 1,
            'transaction' => 'CAPTURE-1',
            'gateway_order' => 'paypal-token',
            'gateway_payer' => 'PAYER-1',
            'notes' => null,
        ]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::Sent->value]);
    }

    #[Test]
    public function a_coupon_spent_before_the_paypal_return_returns_to_the_summary_without_capturing(): void
    {
        $cart = $this->paypalReturnCart();
        $discount = Discount::factory()->create(['uses' => 1]);
        $cart->addDiscount($discount->code);
        $this->mockPayPalReturn($this->approvedPayPalOrder($cart));
        Order::factory()->create([
            'discount_code' => $discount->code,
            'cart_id' => Cart::factory()->create()->id,
            'billing_address_id' => $cart->shipping_address_id,
            'shipping_address_id' => $cart->shipping_address_id,
        ]);

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $response->assertRedirect(url_locale('/cart/resume'));
        $response->assertSessionHas('message', __('store.alerts.total_changed'));
        $this->assertDatabaseMissing('orders', ['cart_id' => $cart->id]);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    /**
     * @param  array<string, mixed>  $mismatch
     */
    #[Test]
    #[TestWith([['purchase_units' => [['custom_id' => 'another-cart-token']]]])]
    #[TestWith([['status' => 'CREATED']])]
    #[TestWith([['purchase_units' => [['amount' => ['currency_code' => 'USD']]]]])]
    public function a_paypal_order_not_matching_the_cart_returns_to_the_summary_without_capturing(array $mismatch): void
    {
        $cart = $this->paypalReturnCart();
        $this->mockPayPalReturn($this->approvedPayPalOrder($cart, $mismatch));

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $response->assertRedirect(url_locale('/cart/resume'));
        $response->assertSessionHas('message', __('store.alerts.payment_fail'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function a_capture_refused_by_paypal_places_no_order_and_returns_to_the_cancel_page(): void
    {
        $cart = $this->paypalReturnCart();
        $this->mockPayPalReturn($this->approvedPayPalOrder($cart), ['message' => 'Instrument declined']);

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $response->assertRedirect(url_locale('/order-payment-cancel/'.$cart->token));
        $response->assertSessionHas('error', 'Instrument declined');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function a_placement_failing_after_the_capture_rolls_back_and_logs_the_charge_for_a_refund(): void
    {
        $cart = $this->checkoutCart();
        $paypalOrder = $this->approvedPayPalOrder($cart);
        $this->mockPayPalReturn($paypalOrder, $this->completedPayPalCapture());
        $storeLog = Mockery::spy(Logger::class);
        Log::shouldReceive('channel')->with('store')->andReturn($storeLog);
        Payment::creating(fn () => throw new RuntimeException('payment failure'));

        try {
            PayPalHelper::confirmPayment(['token' => 'paypal-token']);
            $this->fail('Order placement should have failed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('payment failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
        $storeLog->shouldHaveReceived('error')->once()->with('PayPal capture completed but the order was not placed: refund it manually.', [
            'cart' => $cart->id,
            'paypal_order' => 'paypal-token',
            'transaction' => 'CAPTURE-1',
            'amount' => $paypalOrder['purchase_units'][0]['amount'],
        ]);
    }

    #[Test]
    public function a_retry_resolves_to_the_existing_order_without_duplicating_items_or_payments(): void
    {
        $cart = $this->checkoutCart();

        $first = (new BankTransfer($cart))->placeOrder();
        $second = (new BankTransfer($cart))->placeOrder();

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function a_placement_racing_an_already_committed_order_resolves_to_that_order(): void
    {
        $cart = $this->checkoutCart();
        $staleCart = Cart::find($cart->id);
        (new CashPayment($cart))->placeOrder();

        $order = (new CashPayment($staleCart))->placeOrder();

        $this->assertSame(Order::where('cart_id', $cart->id)->value('id'), $order->id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function the_database_rejects_a_second_order_for_the_same_cart(): void
    {
        $cart = $this->checkoutCart();
        Order::factory()->create($this->orderAttributes($cart));

        $this->expectException(UniqueConstraintViolationException::class);

        Order::factory()->create($this->orderAttributes($cart));
    }

    #[Test]
    public function an_order_item_failure_rolls_back_the_order_and_leaves_the_cart_active(): void
    {
        $cart = $this->checkoutCart();
        OrderItem::creating(fn () => throw new RuntimeException('order item failure'));

        $this->assertPlacementFails($cart);
    }

    #[Test]
    public function a_payment_failure_rolls_back_the_order_items_and_cart_transition(): void
    {
        $cart = $this->checkoutCart();
        $otherCart = Cart::factory()->create(['user_id' => $cart->user_id, 'status' => CartStatus::New->value]);
        Payment::creating(fn () => throw new RuntimeException('payment failure'));

        $this->assertPlacementFails($cart);
        $this->assertDatabaseHas('carts', ['id' => $otherCart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function placing_an_order_disables_the_owners_other_new_carts(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $abandonedCart = Cart::factory()->create(['user_id' => $cart->user_id, 'status' => CartStatus::New->value]);
        $sentCart = Cart::factory()->create(['user_id' => $cart->user_id, 'status' => CartStatus::Sent->value]);

        $order = new BankTransfer($cart)->placeOrder();

        $this->assertSame(2, $order->order_items()->count());
        $this->assertDatabaseHas('carts', ['id' => $abandonedCart->id, 'status' => CartStatus::Disabled->value]);
        $this->assertDatabaseHas('carts', ['id' => $sentCart->id, 'status' => CartStatus::Sent->value]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::Sent->value]);
    }

    #[Test]
    public function placing_an_order_without_a_login_disables_the_owners_new_carts(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $abandonedCart = Cart::factory()->create(['user_id' => $cart->user_id, 'status' => CartStatus::New->value]);
        auth()->logout();

        new CreateOrderAction($cart)->execute();

        $this->assertDatabaseHas('carts', ['id' => $abandonedCart->id, 'status' => CartStatus::Disabled->value]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::Sent->value]);
    }

    #[Test]
    public function placing_an_order_leaves_the_new_carts_of_another_logged_in_user_untouched(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $abandonedCart = Cart::factory()->create(['user_id' => $cart->user_id, 'status' => CartStatus::New->value]);
        $otherUser = User::factory()->create();
        $otherUsersCart = Cart::factory()->create(['user_id' => $otherUser->id, 'status' => CartStatus::New->value]);
        $this->actingAs($otherUser);

        new CreateOrderAction($cart)->execute();

        $this->assertDatabaseHas('carts', ['id' => $abandonedCart->id, 'status' => CartStatus::Disabled->value]);
        $this->assertDatabaseHas('carts', ['id' => $otherUsersCart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function a_retry_does_not_disable_carts_created_after_the_order(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        new BankTransfer($cart)->placeOrder();
        $laterCart = Cart::factory()->create(['user_id' => $cart->user_id, 'status' => CartStatus::New->value]);

        new BankTransfer($cart)->placeOrder();

        $this->assertDatabaseHas('carts', ['id' => $laterCart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    #[TestWith(['quantity'])]
    #[TestWith(['coupon'])]
    public function shipping_on_the_order_follows_changes_after_the_summary(string $change): void
    {
        config(['eraCms.store.vat.apply' => false]);
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $cart->payment_method->update(['fee' => 0]);
        $cart->addShippingMethod($this->createShippingMethod(['fee' => 7.5, 'free_shipping_from' => 80])->id);
        $this->assertSame(0.0, $cart->quote()->shipping);

        if ($change === 'quantity') {
            $item = $cart->cart_items()->first();
            StoreHelper::updateItemQuantity(['id' => $item->id, 'quantity' => 1]);
        } else {
            $this->createCoupon(['amount' => 20]);
            $cart->addDiscount('TESTAMOUNT');
        }

        $cart = $cart->fresh();
        $this->assertSame(7.5, $cart->quote()->shipping);
        $order = new BankTransfer($cart)->placeOrder();

        $this->assertEquals(7.5, $order->shipping_cost);
        $this->assertEquals(67.5, $order->total_cost);
    }

    #[Test]
    #[TestWith([PaymentMethod::PAYPAL])]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function refused_shipping_blocks_checkout_before_payment(string $paymentMethod): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart($paymentMethod);
        $module = Mockery::mock(ShippingRate::class);
        $module->shouldReceive('rate')->once()->andReturn(ShippingRateResult::refused('Destination not served'));
        $this->registerShippingModule('carrier', $module);
        $cart->addShippingMethod($this->createShippingMethod(['module' => 'carrier'])->id);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->post(route('store.order.send'));

        $response->assertRedirect(url_locale('/cart/payment'));
        $response->assertSessionHas('message', __('store.alerts.shipping_method_unavailable', ['ERROR' => 'Destination not served']));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    #[TestWith([PaymentMethod::PAYPAL])]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function a_missing_address_blocks_checkout_before_payment(string $paymentMethod): void
    {
        $this->setStoreStatus();
        config(['eraCms.store.vat.apply' => true, 'eraCms.store.vat.provider' => 'by_country']);
        $cart = $this->checkoutCart($paymentMethod);
        $cart->update(['shipping_address_id' => null]);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->post(route('store.order.send'));

        $response->assertRedirect(url_locale('/cart/address'));
        $response->assertSessionHas('message', __('store.alerts.shipping_address_missing'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function refused_shipping_also_blocks_direct_order_placement(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $module = Mockery::mock(ShippingRate::class);
        $module->shouldReceive('rate')->once()->andReturn(ShippingRateResult::refused('Destination not served'));
        $this->registerShippingModule('carrier', $module);
        $cart->addShippingMethod($this->createShippingMethod(['module' => 'carrier'])->id);

        try {
            new BankTransfer($cart)->placeOrder();
            $this->fail('Refused shipping must prevent placement.');
        } catch (ValidationException $exception) {
            $this->assertSame(['shipping' => ['Destination not served']], $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
        $this->assertTrue(session()->has('cart'));
    }

    #[Test]
    public function shipping_refused_on_the_paypal_callback_prevents_capture(): void
    {
        $cart = $this->checkoutCart(PaymentMethod::PAYPAL);
        $module = Mockery::mock(ShippingRate::class);
        $module->shouldReceive('rate')->twice()->andReturn(
            ShippingRateResult::available(7.5),
            ShippingRateResult::refused('Destination not served'),
        );
        $this->registerShippingModule('carrier', $module);
        $cart->addShippingMethod($this->createShippingMethod(['module' => 'carrier'])->id);
        $this->assertSame(7.5, $cart->quote()->shipping);
        $this->app->forgetScopedInstances();
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $client->shouldNotReceive('capturePaymentOrder');
        $this->app->instance(PayPalClient::class, $client);

        $result = PayPalHelper::confirmPayment(['token' => 'paypal-token']);

        $this->assertSame(__('store.alerts.shipping_method_unavailable', ['ERROR' => 'Destination not served']), $result);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function shipping_refused_under_the_lock_on_the_paypal_return_returns_to_the_summary_without_capturing(): void
    {
        $cart = $this->paypalReturnCart();
        $outerTransaction = DB::transactionLevel();
        $this->registerShippingModule('carrier', new FakeShippingModule(fn (): ShippingRateResult => DB::transactionLevel() > $outerTransaction
            ? ShippingRateResult::refused('Destination not served')
            : ShippingRateResult::available(7.5)));
        $cart->addShippingMethod($this->createShippingMethod(['module' => 'carrier'])->id);
        $this->mockPayPalReturn($this->approvedPayPalOrder($cart));
        Cart::retrieved(function () use ($cart, $outerTransaction): void {
            if (DB::transactionLevel() > $outerTransaction) {
                CartItem::whereKey($cart->cart_items->first()->id)->update(['quantity' => 1]);
            }
        });

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $response->assertRedirect(url_locale('/cart/resume'));
        $response->assertSessionHas('message', 'Destination not served');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function the_paypal_callback_without_a_session_cart_redirects_to_the_cart(): void
    {
        $this->setStoreStatus();
        $this->actingAs(User::factory()->create());
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('capturePaymentOrder');
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $response->assertRedirect(url_locale('/cart'));
        $response->assertSessionHas('error', __('store.alerts.cart_invalid'));
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function the_total_shown_in_the_summary_places_the_order_with_the_quote_lines(): void
    {
        $cart = $this->cartWithDerivedShipping(PaymentMethod::BANK_TRANSFER);
        $shownTotal = $this->totalShownInTheSummary();

        $response = $this->post(route('store.order.send'), ['quoted_total' => $shownTotal]);

        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertEquals($shownTotal, $order->total_cost);
        $this->assertEquals(0, $order->shipping_cost);
    }

    #[Test]
    #[TestWith([PaymentMethod::PAYPAL])]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function a_total_changed_after_the_summary_returns_to_the_summary_without_placing_the_order(string $paymentMethod): void
    {
        $cart = $this->cartWithDerivedShipping($paymentMethod);
        $shownTotal = $this->totalShownInTheSummary();
        StoreHelper::updateItemQuantity(['id' => $cart->cart_items()->first()->id, 'quantity' => 1]);
        $this->assertSame(7.5, $cart->fresh()->quote()->shipping);
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('getAccessToken');
        $this->app->instance(PayPalClient::class, $client);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $shownTotal, 'notes' => 'Please ring the bell.']);

        $response->assertRedirect(url_locale('/cart/resume'));
        $this->assertSame('Please ring the bell.', $cart->fresh()->notes);
        $response->assertSessionHas('message', __('store.alerts.total_changed'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
        $this->assertTrue(session()->has('cart'));
    }

    #[Test]
    public function a_cart_changed_by_another_request_is_not_placed_at_the_compared_total(): void
    {
        $cart = $this->cartWithDerivedShipping(PaymentMethod::BANK_TRANSFER);
        $comparedTotal = $cart->quote()->total;
        CartItem::whereKey($cart->cart_items->first()->id)->update(['quantity' => 1]);

        try {
            new BankTransfer($cart)->placeOrder($comparedTotal);
            $this->fail('A changed total must prevent placement.');
        } catch (ValidationException $exception) {
            $this->assertSame(['total' => [__('store.alerts.total_changed')]], $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    #[TestWith([PaymentMethod::BANK_TRANSFER])]
    #[TestWith([PaymentMethod::CASH_ON_DELIVERY])]
    public function a_cart_changed_during_placement_returns_to_the_summary(string $paymentMethod): void
    {
        $cart = $this->cartWithDerivedShipping($paymentMethod);
        $shownTotal = $cart->quote()->total;
        $outerTransaction = DB::transactionLevel();
        Cart::retrieved(function () use ($cart, $outerTransaction): void {
            if (DB::transactionLevel() > $outerTransaction) {
                CartItem::whereKey($cart->cart_items->first()->id)->update(['quantity' => 1]);
            }
        });

        $response = $this->post(route('store.order.send'), ['quoted_total' => $shownTotal]);

        $response->assertRedirect(url_locale('/cart/resume'));
        $response->assertSessionHas('message', __('store.alerts.total_changed'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    public function a_send_without_the_shown_total_places_no_order(): void
    {
        $cart = $this->cartWithDerivedShipping(PaymentMethod::BANK_TRANSFER);

        $response = $this->post(route('store.order.send'));

        $response->assertRedirect(url_locale('/cart/resume'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    #[Test]
    #[TestWith(['80garbage'])]
    #[TestWith([['80']])]
    public function a_malformed_shown_total_returns_to_the_summary_without_placing_an_order(mixed $quotedTotal): void
    {
        $cart = $this->cartWithDerivedShipping(PaymentMethod::BANK_TRANSFER);

        $response = $this->post(route('store.order.send'), [
            'quoted_total' => $quotedTotal,
            'notes' => 'Please ring the bell.',
        ]);

        $response->assertRedirect(url_locale('/cart/resume'));
        $response->assertSessionHas('message', __('store.alerts.total_changed'));
        $this->assertSame('Please ring the bell.', $cart->fresh()->notes);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
        $this->assertTrue(session()->has('cart'));
    }

    #[Test]
    public function the_summary_shows_the_total_changed_alert(): void
    {
        $this->cartWithDerivedShipping(PaymentMethod::BANK_TRANSFER);

        $html = $this->withSession(['message' => __('store.alerts.total_changed')])
            ->get(route('store.cart.resume'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, e(__('store.alerts.total_changed'))));
    }

    private function assertPlacementFails(Cart $cart): void
    {
        try {
            (new BankTransfer($cart))->placeOrder();
            $this->fail('Order placement should have failed.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
        $this->assertTrue(session()->has('cart'));
    }

    /**
     * Two items for 80 with shipping free from 80: lowering a quantity makes shipping 7.5.
     */
    private function cartWithDerivedShipping(string $paymentMethod): Cart
    {
        $this->setStoreStatus();
        config(['eraCms.store.vat.apply' => false]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $cart = $this->checkoutCart($paymentMethod);
        $cart->payment_method->update(['fee' => 0]);
        $cart->addShippingMethod($this->createShippingMethod(['fee' => 7.5, 'free_shipping_from' => 80])->id);

        return $cart->fresh();
    }

    private function totalShownInTheSummary(): string
    {
        $html = $this->get(route('store.cart.resume'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/name="quoted_total" value="([^"]*)"/', $html, $match));

        return $match[1];
    }

    /**
     * Takes ids 1-3, which payment methods historically had, so the method under test gets an id outside 1-3.
     */
    private function occupyTheHistoricalPaymentMethodIds(): void
    {
        PaymentMethod::factory()->count(3)->sequence(fn (Sequence $sequence): array => ['code' => 'other_'.$sequence->index])->create();
    }

    #[Test]
    #[TestWith(['expired'])]
    #[TestWith(['exhausted'])]
    #[TestWith(['disabled'])]
    public function placing_an_order_with_an_invalid_coupon_does_not_record_it_or_consume_a_use(string $reason): void
    {
        $this->freezeTime();
        $this->setStoreStatus();
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $discount = Discount::factory()->create(['uses' => 2]);
        $cart->addDiscount($discount->code);
        Order::factory()->create([
            'discount_code' => $discount->code,
            'cart_id' => Cart::factory()->create()->id,
            'billing_address_id' => $cart->shipping_address_id,
            'shipping_address_id' => $cart->shipping_address_id,
        ]);
        $discount->update(match ($reason) {
            'expired' => ['date_end' => today()->subDay()],
            'disabled' => ['is_active' => false],
            'exhausted' => ['uses' => 1],
        });
        $available = $discount->available_display;
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertNull($order->discount_code);
        $this->assertSame(0.0, (float) $order->discount_amount);
        $this->assertSame($available, $discount->fresh()->available_display);
    }

    #[Test]
    #[TestWith([10.0, 'TESTAMOUNT', 1])]
    #[TestWith([0.0, null, 2])]
    public function a_valid_coupon_is_shown_and_only_an_applied_discount_consumes_a_use(float $amount, ?string $savedCode, int $remaining): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $discount = Discount::factory()->create(['amount' => $amount, 'uses' => 2]);
        $cart->addDiscount($discount->code);
        $data = new CartResource($cart)->resolve();
        $this->assertTrue($data['discount_is_valid']);
        $this->assertSame('TESTAMOUNT', $data['discount_label']);
        $this->assertSame($amount, $data['quote']['discount']);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $order = Order::where('cart_id', $cart->id)->sole();
        $response->assertRedirect(url_locale('/order-confirm/'.$order->token));
        $this->assertSame($savedCode, $order->discount_code);
        $this->assertSame($amount, (float) $order->discount_amount);
        $this->assertSame($remaining, $discount->fresh()->available_display);
    }

    #[Test]
    public function a_single_use_coupon_spent_by_another_order_after_the_summary_returns_to_the_summary(): void
    {
        $this->setStoreStatus();
        $cart = $this->checkoutCart(PaymentMethod::BANK_TRANSFER);
        $discount = Discount::factory()->create(['uses' => 1]);
        $cart->addDiscount($discount->code);
        $shownTotal = $cart->quote()->total;
        Order::factory()->create([
            'discount_code' => $discount->code,
            'cart_id' => Cart::factory()->create()->id,
            'billing_address_id' => $cart->shipping_address_id,
            'shipping_address_id' => $cart->shipping_address_id,
        ]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $shownTotal]);

        $response->assertRedirect(url_locale('/cart/resume'));
        $response->assertSessionHas('message', __('store.alerts.total_changed'));
        $this->assertDatabaseMissing('orders', ['cart_id' => $cart->id]);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'status' => CartStatus::New->value]);
    }

    private function checkoutCart(string $paymentMethod = PaymentMethod::PAYPAL): Cart
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->createCartItemWithOutMeta();
        $this->createCartItemWithOutMeta();
        $country = Country::factory()->create();
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update([
            'user_id' => $user->id,
            'shipping_address_id' => $address->id,
            'shipping_method_id' => $this->createShippingMethod()->id,
            'payment_method_id' => PaymentMethod::factory()->create(['code' => $paymentMethod])->id,
        ]);

        return $cart;
    }

    /**
     * @return array<string, mixed>
     */
    private function orderAttributes(Cart $cart): array
    {
        return [
            'user_id' => $cart->user_id,
            'cart_id' => $cart->id,
            'billing_address_id' => $cart->shipping_address_id,
            'shipping_address_id' => $cart->shipping_address_id,
        ];
    }

    private function paypalReturnCart(): Cart
    {
        $this->setStoreStatus();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        return $this->checkoutCart();
    }

    /**
     * The PayPal order the customer approved, created from the Cart's Checkout Quote.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function approvedPayPalOrder(Cart $cart, array $overrides = []): array
    {
        return array_replace_recursive([
            'id' => 'paypal-token',
            'status' => 'APPROVED',
            'purchase_units' => [[
                'custom_id' => $cart->token,
                'amount' => ['currency_code' => 'EUR', 'value' => number_format($cart->quote()->total, 2, '.', '')],
            ]],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function completedPayPalCapture(): array
    {
        return [
            'id' => 'paypal-token',
            'status' => 'COMPLETED',
            'payer' => ['payer_id' => 'PAYER-1'],
            'purchase_units' => [['payments' => ['captures' => [['id' => 'CAPTURE-1']]]]],
        ];
    }

    /**
     * @param  array<string, mixed>  $response  what the PayPal client returns for the order creation
     */
    private function mockPayPalCreation(array $response): void
    {
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldReceive('getAccessToken')->once();
        $client->shouldReceive('createOrder')->once()->andReturn($response);
        $this->app->instance(PayPalClient::class, $client);
    }

    /**
     * @param  array<string, mixed>  $orderDetails
     * @param  array<string, mixed>|null  $captureResponse  null when the return must not capture
     */
    private function mockPayPalReturn(array $orderDetails, ?array $captureResponse = null): void
    {
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldReceive('setApiCredentials')->once();
        $client->shouldReceive('getAccessToken')->once();
        $client->shouldReceive('showOrderDetails')->once()->with('paypal-token')->andReturn($orderDetails);
        if ($captureResponse === null) {
            $client->shouldNotReceive('capturePaymentOrder');
        } else {
            $client->shouldReceive('capturePaymentOrder')->once()->with('paypal-token')->andReturn($captureResponse);
        }
        $this->app->instance(PayPalClient::class, $client);
    }
}
