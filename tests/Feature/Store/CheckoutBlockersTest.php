<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Cart\CheckoutBlocker;
use App\eraCms\Domain\Store\Cart\CheckoutStep;
use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Discount;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Tests\Support\CartHelper;
use Tests\Support\FakeShippingModule;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class CheckoutBlockersTest extends TestCase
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
    public function a_cart_with_only_products_is_blocked_from_payment_onwards(): void
    {
        $cart = $this->cartWithProducts();

        $this->assertSame([], $cart->checkoutBlockers(CheckoutStep::Address));
        $this->assertSame([CheckoutBlocker::MissingAddress], $cart->checkoutBlockers(CheckoutStep::Payment));
        $this->assertSame([
            CheckoutBlocker::MissingAddress,
            CheckoutBlocker::MissingShippingMethod,
            CheckoutBlocker::MissingPaymentMethod,
        ], $cart->checkoutBlockers(CheckoutStep::Summary));
        $this->assertSame($cart->checkoutBlockers(CheckoutStep::Summary), $cart->checkoutBlockers(CheckoutStep::Placement));
    }

    #[Test]
    public function an_empty_cart_is_blocked_at_every_step(): void
    {
        $this->actingAs(User::factory()->create());
        $cart = StoreHelper::cartCreate();

        foreach (CheckoutStep::cases() as $step) {
            $this->assertSame(CheckoutBlocker::EmptyCart, $cart->checkoutBlockers($step)[0]);
        }
    }

    #[Test]
    public function a_complete_cart_is_not_blocked(): void
    {
        $cart = $this->completeCart();

        foreach (CheckoutStep::cases() as $step) {
            $this->assertSame([], $cart->checkoutBlockers($step));
        }
    }

    #[Test]
    public function with_shipping_disabled_the_shipping_method_is_not_required(): void
    {
        config(['eraCms.store.shipping.enabled' => false]);
        $cart = $this->completeCart();
        $cart->update(['shipping_method_id' => null]);

        $this->assertSame([], $cart->checkoutBlockers(CheckoutStep::Placement));
    }

    #[Test]
    public function shipping_refused_by_the_shipping_rate_blocks_the_summary(): void
    {
        $cart = $this->completeCart();
        $this->registerShippingModule('carrier', FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')));
        $cart->update(['shipping_method_id' => $this->createShippingMethod(['module' => 'carrier'])->id]);

        $this->assertSame([], $cart->checkoutBlockers(CheckoutStep::Payment));
        $this->assertSame([CheckoutBlocker::ShippingUnavailable], $cart->checkoutBlockers(CheckoutStep::Summary));
        $this->assertSame([CheckoutBlocker::ShippingUnavailable], $cart->checkoutBlockers(CheckoutStep::Placement));
    }

    #[Test]
    public function a_line_above_a_lowered_maximum_returns_to_the_cart_without_creating_an_order(): void
    {
        $this->checkoutOverHttp();
        $cart = $this->completeCart();
        $cart->cart_items()->sole()->product->update(['max_quantity' => 1]);
        $cart = $cart->fresh();

        $this->assertSame([], $cart->checkoutBlockers(CheckoutStep::Payment));
        $this->assertSame([CheckoutBlocker::QuantityOutOfLimits], $cart->checkoutBlockers(CheckoutStep::Summary));
        $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total])
            ->assertRedirect(url_locale('/cart'))
            ->assertSessionHas('message', __('store.alerts.quantity_out_of_limits'));
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function placing_an_order_below_the_minimum_returns_to_the_cart_without_creating_an_order(): void
    {
        $this->checkoutOverHttp();
        config(['eraCms.store.has_min_order_amount' => true, 'eraCms.store.min_order_amount' => 100]);
        $cart = $this->completeCart();

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $response->assertRedirect(url_locale('/cart'));
        $response->assertSessionHas('message', __('store.alerts.below_minimum_order', ['MINIMUM' => 100]));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function a_coupon_below_the_minimum_blocks_placement_but_not_checkout_steps_or_captures(): void
    {
        $this->checkoutOverHttp();
        config(['eraCms.store.has_min_order_amount' => true, 'eraCms.store.min_order_amount' => 35]);
        $cart = $this->completeCart();
        $discount = Discount::factory()->create(['type' => Discount::AMOUNT, 'amount' => 10]);
        $cart->update(['discount_code' => $discount->code]);
        $this->mock(PayPalClient::class)->shouldNotReceive('getAccessToken');

        foreach ([CheckoutStep::Address, CheckoutStep::Payment, CheckoutStep::Summary] as $step) {
            $this->assertSame([], $cart->checkoutBlockers($step));
        }
        $this->assertSame([CheckoutBlocker::BelowMinimumOrder], $cart->checkoutBlockers(CheckoutStep::Placement));
        $this->get(route('store.cart.resume'))->assertOk();
        $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total])
            ->assertRedirect(url_locale('/cart'))->assertSessionHas('message', __('store.alerts.below_minimum_order', ['MINIMUM' => 35]));
        $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']))
            ->assertRedirect(url_locale('/cart'))->assertSessionHas('message', __('store.alerts.below_minimum_order', ['MINIMUM' => 35]));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function placing_an_order_without_a_session_cart_returns_to_the_cart(): void
    {
        $this->checkoutOverHttp();
        $this->actingAs(User::factory()->create());

        $response = $this->post(route('store.order.send'), []);

        $response->assertRedirect(url_locale('/cart'));
        $response->assertSessionHas('message', __('store.alerts.cart_empty'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function posting_payment_and_placing_an_order_without_an_address_return_to_the_address_step(): void
    {
        $this->checkoutOverHttp();
        $cart = $this->completeCart();
        $paymentMethodId = $cart->payment_method_id;
        $cart->update(['shipping_address_id' => null, 'payment_method_id' => null]);

        $payment = $this->post(route('store.cart.payment'), [
            'shipping_method_id' => $cart->shipping_method_id,
            'payment_method_id' => $paymentMethodId,
        ]);
        $placement = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        foreach ([$payment, $placement] as $response) {
            $response->assertRedirect(url_locale('/cart/address'));
            $response->assertSessionHas('message', __('store.alerts.shipping_address_missing'));
        }
        $this->assertNull($cart->fresh()->payment_method_id);
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function a_missing_shipping_method_blocks_the_summary_and_placement(): void
    {
        $this->checkoutOverHttp();
        $cart = $this->completeCart();
        $cart->update(['shipping_method_id' => null]);

        $summary = $this->get(route('store.cart.resume'));
        $placement = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        foreach ([$summary, $placement] as $response) {
            $response->assertRedirect(url_locale('/cart/payment'));
            $response->assertSessionHas('message', __('store.alerts.shipping_method_missing'));
        }
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function shipping_refused_by_the_shipping_rate_blocks_the_summary_and_placement(): void
    {
        $this->checkoutOverHttp();
        $cart = $this->completeCart();
        $this->registerShippingModule('carrier', FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')));
        $cart->update(['shipping_method_id' => $this->createShippingMethod(['module' => 'carrier'])->id]);

        $summary = $this->get(route('store.cart.resume'));
        $placement = $this->post(route('store.order.send'), ['quoted_total' => 0]);

        foreach ([$summary, $placement] as $response) {
            $response->assertRedirect(url_locale('/cart/payment'));
            $response->assertSessionHas('message', __('store.alerts.shipping_method_unavailable', ['ERROR' => 'Destination not served']));
        }
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function a_blocked_cart_posting_invalid_payment_data_is_redirected_not_validated(): void
    {
        $this->checkoutOverHttp();
        $this->cartWithProducts();

        $payment = $this->post(route('store.cart.payment'), []);

        $payment->assertRedirect(url_locale('/cart/address'));
        $payment->assertSessionHas('message', __('store.alerts.shipping_address_missing'));
        $payment->assertSessionHasNoErrors();
    }

    #[Test]
    public function a_blocked_cart_on_the_paypal_callback_returns_to_its_step_with_the_message_once(): void
    {
        $this->checkoutOverHttp();
        $cart = $this->completeCart();
        $cart->update(['shipping_method_id' => null]);

        $response = $this->get(route('store.order.payment.confirm', ['token' => 'paypal-token']));

        $response->assertRedirect(url_locale('/cart/payment'));
        $response->assertSessionHas('message', __('store.alerts.shipping_method_missing'));
        $response->assertSessionMissing('error');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function a_missing_payment_method_blocks_placement(): void
    {
        $this->checkoutOverHttp();
        $cart = $this->completeCart();
        $cart->update(['payment_method_id' => null]);

        $response = $this->post(route('store.order.send'), ['quoted_total' => $cart->quote()->total]);

        $response->assertRedirect(url_locale('/cart/payment'));
        $response->assertSessionHas('message', __('store.alerts.payment_method_missing'));
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function the_address_step_of_an_empty_cart_returns_to_the_cart(): void
    {
        $this->checkoutOverHttp();
        $this->actingAs(User::factory()->create());
        StoreHelper::cartCreate();

        foreach ([
            $this->get(route('store.cart.step_1')),
            $this->post(route('store.cart.step_1'), $this->addressInput()),
            $this->post(route('store.cart.step_1'), []),
        ] as $response) {
            $response->assertRedirect(url_locale('/cart'));
            $response->assertSessionHas('message', __('store.alerts.cart_empty'));
            $response->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('addresses', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function addressInput(): array
    {
        return [
            'firstname' => 'Mario',
            'lastname' => 'Rossi',
            'street' => 'Via Roma',
            'number' => '1',
            'zip_code' => '20100',
            'city' => 'Milano',
            'province' => 'MI',
            'phone' => '0212345',
            'country_id' => Country::factory()->create()->id,
        ];
    }

    private function checkoutOverHttp(): void
    {
        $this->setStoreStatus();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
    }

    private function completeCart(): Cart
    {
        $cart = $this->cartWithProducts();
        $user = auth()->user();
        $cart->update([
            'user_id' => $user->id,
            'shipping_address_id' => Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $user->id])->id,
            'shipping_method_id' => $this->createShippingMethod()->id,
            'payment_method_id' => PaymentMethod::factory()->create(['code' => PaymentMethod::BANK_TRANSFER])->id,
        ]);

        return $cart;
    }

    private function cartWithProducts(): Cart
    {
        $this->actingAs(User::factory()->create());
        $this->createCartItemWithOutMeta();

        return StoreHelper::getSessionCart();
    }
}
