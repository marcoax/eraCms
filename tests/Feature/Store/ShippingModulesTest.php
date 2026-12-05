<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Payment\BankTransfer;
use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\PaymentMethod;
use App\Models\ShipmentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\CartHelper;
use Tests\Support\FakeShippingModule;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ShippingModulesTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.store.vat.apply' => false, 'eraCms.store.min_order_amount' => 0]);
    }

    #[Test]
    public function two_modules_price_their_own_methods_in_the_same_checkout(): void
    {
        $this->registerShippingModule('carrier', FakeShippingModule::chargingTheRateOption());
        $standard = $this->createShippingMethod(['fee' => 7.5, 'free_shipping_from' => null]);
        $carrier = $this->createShippingMethod(['module' => 'carrier', 'options' => ['rate' => 12.345]]);
        $cart = $this->checkoutCart();
        $cart->addShippingMethod($standard->id);

        $this->assertSame(7.5, $cart->quote()->shipping);
        $this->assertSame(12.35, $cart->shippingRateFor($carrier)->amount);
        $this->assertSame($standard->id, $cart->fresh()->shipping_method_id);

        $cart->addShippingMethod($carrier->id);
        $cart = $cart->fresh();
        $this->assertSame(12.35, $cart->quote()->shipping);
        $order = new BankTransfer($cart)->placeOrder();

        $this->assertEquals(12.35, $order->shipping_cost);
        $this->assertEquals(52.35, $order->total_cost);
    }

    #[Test]
    public function one_module_prices_two_methods_by_their_own_options_without_changing_the_cart(): void
    {
        $this->registerShippingModule('carrier', FakeShippingModule::chargingTheRateOption());
        $economy = $this->createShippingMethod(['module' => 'carrier', 'options' => ['rate' => 4]]);
        $express = $this->createShippingMethod(['module' => 'carrier', 'options' => ['rate' => 9]]);
        $cart = $this->checkoutCart();
        $cart->addShippingMethod($economy->id);

        $this->assertSame(9.0, $cart->shippingRateFor($express)->amount);
        $this->assertSame(4.0, $cart->shippingRateFor($economy)->amount);
        $this->assertSame(4.0, $cart->quote()->shipping);
        $this->assertSame($economy->id, $cart->fresh()->shipping_method_id);
    }

    #[Test]
    #[TestWith(['refusing', 'Destination not served'])]
    #[TestWith(['failing', null])]
    #[TestWith(['unregistered', null])]
    public function an_unavailable_module_makes_only_its_method_unavailable_never_free_or_standard(string $module, ?string $reason): void
    {
        $this->registerShippingModule('refusing', FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')));
        $this->registerShippingModule('failing', new FakeShippingModule(fn () => throw new RuntimeException('Carrier API 401 for key sk_live_secret')));
        $unavailable = $this->createShippingMethod(['module' => $module, 'fee' => 7.5, 'free_shipping_from' => null]);
        $standard = $this->createShippingMethod(['fee' => 5, 'free_shipping_from' => null]);
        $cart = $this->checkoutCart();
        $cart->addShippingMethod($unavailable->id);

        $quote = $cart->fresh()->quote();

        $this->assertNull($quote->shipping);
        $this->assertSame($reason ?? __('store.shipping.unavailable'), $quote->shippingRefusal);
        $this->assertSame(40.0, $quote->total);
        $this->assertSame(5.0, $cart->shippingRateFor($standard)->amount);
        $cart->addShippingMethod($standard->id);
        $this->assertSame(5.0, $cart->fresh()->quote()->shipping);
    }

    #[Test]
    #[TestWith(['options', 9.0])]
    #[TestWith(['module', 6.0])]
    #[TestWith(['address', 5.0])]
    public function a_changed_option_module_or_address_is_priced_again_within_the_request(string $change, float $expected): void
    {
        $this->registerShippingModule('carrier', new FakeShippingModule(fn (Cart $cart, ShipmentMethod $method): ShippingRateResult => ShippingRateResult::available(
            $method->options['rate'] + ($cart->shipping_address->zip_code === '00100' ? 1 : 0)
        )));
        $this->registerShippingModule('other', FakeShippingModule::answering(ShippingRateResult::available(6)));
        $method = $this->createShippingMethod(['module' => 'carrier', 'options' => ['rate' => 4]]);
        $cart = $this->checkoutCart();
        $cart->shipping_address->update(['zip_code' => '20100']);
        $cart->addShippingMethod($method->id);
        $this->assertSame(4.0, $cart->fresh()->quote()->shipping);

        match ($change) {
            'options' => $method->forceFill(['options' => ['rate' => 9]])->save(),
            'module' => $method->forceFill(['module' => 'other'])->save(),
            'address' => $cart->shipping_address->update(['zip_code' => '00100']),
        };

        $this->assertSame($expected, $cart->fresh()->quote()->shipping);
    }

    private function checkoutCart(): Cart
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $product = $this->createProduct(['price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        $cart = StoreHelper::getSessionCart();
        $cart->update([
            'user_id' => $user->id,
            'shipping_address_id' => Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $user->id])->id,
            'payment_method_id' => PaymentMethod::factory()->create(['fee' => 0, 'code' => PaymentMethod::BANK_TRANSFER])->id,
        ]);

        return $cart;
    }
}
