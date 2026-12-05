<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Payment\BankTransfer;
use App\eraCms\Domain\Store\Payment\PayPal\PayPalHelper;
use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Domain\Store\View\Components\CartProductsWidget;
use App\eraCms\Resources\CartResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Discount;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CartHelper;
use Tests\Support\FakeShippingModule;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class CheckoutQuoteTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'eraCms.store.vat.apply' => true,
            'eraCms.store.vat.provider' => 'flat',
            'eraCms.store.vat.percentage' => 23,
        ]);
    }

    #[Test]
    public function lines_are_rounded_to_two_decimals_and_the_total_is_their_sum(): void
    {
        $cart = $this->checkoutCart(price: 20.25, paymentFee: 0);

        $quote = $cart->quote();

        $this->assertSame(40.5, $quote->products);
        $this->assertSame(9.32, $quote->tax);
        $this->assertSame(49.82, $quote->total);
    }

    #[Test]
    public function a_tax_over_a_thousand_stays_numeric_on_the_quote_and_the_order(): void
    {
        $cart = $this->checkoutCart(price: 2500);

        $quote = $cart->quote();
        $order = new BankTransfer($cart)->placeOrder();

        $this->assertSame(1152.3, $quote->tax);
        $this->assertSame(6162.3, $quote->total);
        $this->assertEquals(1152.3, $order->vat_cost);
        $this->assertEquals(6162.3, $order->total_cost);
    }

    #[Test]
    public function an_amount_discount_is_capped_to_the_products_on_the_quote_and_the_order(): void
    {
        config(['eraCms.store.vat.apply' => false]);
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $this->createCoupon(['amount' => 100]);
        $cart->addDiscount('TESTAMOUNT');

        $quote = $cart->quote();
        $order = new BankTransfer($cart)->placeOrder();

        $this->assertSame(40.0, $quote->discount);
        $this->assertSame(0.0, $quote->total);
        $this->assertEquals(40, $order->discount_amount);
        $this->assertEquals(0, $order->total_cost);
    }

    #[Test]
    public function with_shipping_disabled_the_summary_shows_the_total_the_order_saves(): void
    {
        config(['eraCms.store.shipping.enabled' => false]);
        $cart = $this->checkoutCart(price: 20);

        $html = Blade::renderComponent(new CartProductsWidget($cart));
        $order = new BankTransfer($cart)->placeOrder();

        $this->assertEquals(61.5, $order->total_cost);
        $this->assertStringContainsString(StoreHelper::formatPrice(61.5), $html);
    }

    #[Test]
    public function the_paypal_payload_carries_the_quote_total_with_two_decimals(): void
    {
        $cart = $this->checkoutCart(price: 2500);

        $payload = PayPalHelper::payload($cart);

        $this->assertSame('6162.30', $payload['purchase_units'][0]['amount']['value']);
    }

    #[Test]
    #[TestWith([null, 7.5, 7.5])]
    #[TestWith([0, 7.5, 7.5])]
    #[TestWith([40, 7.5, 0.0])]
    #[TestWith([41, 7.5, 7.5])]
    #[TestWith([20, 7.5, 0.0])]
    #[TestWith([null, 0.0, 0.0])]
    public function shipping_follows_the_standard_rule(?float $threshold, float $fee, float $expected): void
    {
        config(['eraCms.store.vat.apply' => false]);
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $cart->addShippingMethod($this->createShippingMethod(['fee' => $fee, 'free_shipping_from' => $threshold])->id);

        $quote = $cart->quote();

        $this->assertSame($expected, $quote->shipping);
    }

    #[Test]
    public function without_a_shipping_method_the_line_is_absent(): void
    {
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);

        $quote = $cart->quote();

        $this->assertNull($quote->shipping);
        $this->assertNull($quote->shippingRefusal);
        $this->assertSame(49.2, $quote->total);
    }

    #[Test]
    public function disabled_shipping_does_not_call_the_module_even_with_a_method(): void
    {
        config(['eraCms.store.shipping.enabled' => false]);
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $module = $this->methodPricedBy(FakeShippingModule::answering(ShippingRateResult::available(12.345)), $cart);

        $this->assertNull($cart->quote()->shipping);
        $this->assertSame(0, $module->calls);
    }

    #[Test]
    public function a_module_is_called_once_per_request_for_unchanged_inputs(): void
    {
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $module = $this->methodPricedBy(FakeShippingModule::answering(ShippingRateResult::available(12.345)), $cart);

        $this->assertSame(12.35, $cart->quote()->shipping);
        $this->assertSame(12.35, $cart->fresh()->quote()->shipping);
        $cart->update(['notes' => 'Ring the bell']);
        $this->assertSame(12.35, $cart->quote()->shipping);
        $this->assertSame(1, $module->calls);
        $this->app->forgetScopedInstances();
        $this->assertSame(12.35, $cart->quote()->shipping);
        $this->assertSame(2, $module->calls);
    }

    #[Test]
    public function a_refusal_is_visible_and_not_a_free_shipping_line(): void
    {
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $module = $this->methodPricedBy(FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')), $cart);

        $quote = $cart->quote();
        $html = Blade::renderComponent(new CartProductsWidget($cart));

        $this->assertNull($quote->shipping);
        $this->assertSame('Destination not served', $quote->shippingRefusal);
        $this->assertStringContainsString('Destination not served', $html);
        $this->assertStringNotContainsString(__('store.shipping.free_label'), $html);
        $this->assertSame(1, $module->calls);
    }

    #[Test]
    #[TestWith([null, 7.5, 7.5])]
    #[TestWith([0, 7.5, 7.5])]
    #[TestWith([40, 7.5, 0.0])]
    #[TestWith([41, 7.5, 7.5])]
    #[TestWith([null, 0.0, 0.0])]
    public function shipping_and_its_label_agree(?float $threshold, float $fee, float $expected): void
    {
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $method = $this->createShippingMethod(['fee' => $fee, 'free_shipping_from' => $threshold]);
        $cart->addShippingMethod($method->id);

        $label = $method->title.' - '.match (true) {
            $expected === 0.0 => __('store.shipping.free'),
            $threshold > 0 => StoreHelper::formatPrice($expected).' ('.__('store.shipping.free_from', ['amount' => StoreHelper::formatPrice($threshold)]).')',
            default => StoreHelper::formatPrice($expected),
        };
        $this->assertSame($label, $method->choiceLabel($cart->shippingRateFor($method)));
        $html = view('eracms_store::partials.shipping_cost', ['amount' => $cart->quote()->shipping])->render();
        $costLabel = $expected === 0.0 ? __('store.shipping.free_label') : StoreHelper::formatPrice($expected);
        $this->assertStringContainsString($costLabel, $html);
    }

    #[Test]
    public function by_country_tax_is_unknown_and_left_out_of_the_total_until_the_cart_has_an_address(): void
    {
        config(['eraCms.store.vat.provider' => 'by_country']);
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $cart->update(['shipping_address_id' => null]);

        $quote = $cart->quote();

        $this->assertNull($quote->tax);
        $this->assertSame(40.0, $quote->total);
    }

    #[Test]
    public function the_address_step_shows_by_country_tax_as_calculated_at_the_next_step(): void
    {
        config(['eraCms.store.vat.provider' => 'by_country']);
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $cart->update(['shipping_address_id' => null]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $response = $this->withSession(['cart' => $cart->id])->get(route('store.cart.step_1'));

        $response->assertOk();
        $response->assertSee(__('store.order.tax_next_step'));
    }

    #[Test]
    #[TestWith(['expired'])]
    #[TestWith(['exhausted'])]
    #[TestWith(['disabled'])]
    public function an_invalid_coupon_stays_in_the_cart_without_a_discount_and_is_shown_as_invalid(string $reason): void
    {
        $this->freezeTime();
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $discount = Discount::factory()->create(['type' => Discount::PERCENT, 'amount' => 25, 'uses' => 2]);
        $cart->addDiscount($discount->code);
        $this->assertSame(10.0, $cart->quote()->discount);
        $discount->update(match ($reason) {
            'expired' => ['date_end' => today()->subDay()],
            'disabled' => ['is_active' => false],
            'exhausted' => ['uses' => 1],
        });
        if ($reason === 'exhausted') {
            Order::factory()->create([
                'discount_code' => $discount->code,
                'cart_id' => Cart::factory()->create()->id,
                'billing_address_id' => $cart->shipping_address_id,
                'shipping_address_id' => $cart->shipping_address_id,
            ]);
        }
        $original = $cart->fresh()->getAttributes();

        $quote = $cart->quote();
        $data = new CartResource($cart)->resolve();

        $this->assertSame(0.0, $quote->discount);
        $this->assertFalse($data['discount_is_valid']);
        $this->assertStringContainsString(__('store.order.discount.invalid'), $data['discount_label']);
        $this->assertStringContainsString($discount->code, $data['discount_label']);
        $this->assertSame($original, $cart->fresh()->getAttributes());
    }

    #[Test]
    public function an_expired_coupon_is_visible_in_the_summary_with_a_removal_command(): void
    {
        $this->freezeTime();
        $cart = $this->checkoutCart(price: 20, paymentFee: 0);
        $discount = Discount::factory()->create(['date_end' => today()->subDay()]);
        $cart->addDiscount($discount->code);

        $html = Blade::renderComponent(new CartProductsWidget($cart));

        $this->assertStringContainsString($discount->code, $html);
        $this->assertStringContainsString(__('store.order.discount.invalid'), $html);
        $this->assertStringContainsString('<coupon-component remove-only', $html);
    }

    private function methodPricedBy(FakeShippingModule $module, Cart $cart): FakeShippingModule
    {
        $this->registerShippingModule('carrier', $module);
        $cart->addShippingMethod($this->createShippingMethod(['module' => 'carrier'])->id);

        return $module;
    }

    private function checkoutCart(float $price, float $paymentFee = 10): Cart
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $product = $this->createProduct(['price' => $price]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        $address = Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $user->id]);
        $cart = StoreHelper::getSessionCart();
        $cart->update([
            'user_id' => $user->id,
            'shipping_address_id' => $address->id,
            'payment_method_id' => PaymentMethod::factory()->create(['fee' => $paymentFee])->id,
        ]);

        return $cart;
    }
}
