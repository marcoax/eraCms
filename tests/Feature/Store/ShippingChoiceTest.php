<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Shipping\ShippingRateResult;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CartHelper;
use Tests\Support\FakeShippingModule;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ShippingChoiceTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.store.vat.apply' => false, 'eraCms.store.min_order_amount' => 0]);
        $this->setStoreStatus();
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
    }

    #[Test]
    public function every_listed_method_shows_the_cost_of_its_module_and_the_saved_choice_is_kept(): void
    {
        $this->registerShippingModule('carrier', FakeShippingModule::chargingTheRateOption());
        $this->registerShippingModule('refusing', FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')));
        $standard = $this->createShippingMethod(['title' => 'Standard', 'fee' => 7.5, 'free_shipping_from' => 100, 'sort' => 1]);
        $express = $this->createShippingMethod(['title' => 'Express', 'module' => 'carrier', 'options' => ['rate' => 12.345], 'has_notes' => true, 'sort' => 2]);
        $pickup = $this->createShippingMethod(['title' => 'Pickup', 'module' => 'carrier', 'options' => ['rate' => 0], 'sort' => 3]);
        $abroad = $this->createShippingMethod(['title' => 'Abroad', 'module' => 'refusing', 'sort' => 4]);
        $this->createShippingMethod(['title' => 'Retired', 'is_active' => false, 'sort' => 5]);
        $cart = $this->checkoutCart();
        $cart->addShippingMethod($standard->id);

        $methods = $this->shippingChoices($this->get(route('store.cart.payment')));

        $this->assertSame([
            [$standard->id, 'Standard - '.StoreHelper::formatPrice(7.5).' ('.__('store.shipping.free_from', ['amount' => StoreHelper::formatPrice(100)]).')', null],
            [$express->id, 'Express - '.StoreHelper::formatPrice(12.35), null],
            [$pickup->id, 'Pickup - '.__('store.shipping.free'), null],
            [$abroad->id, 'Abroad', 'Destination not served'],
        ], array_map(fn (array $method): array => [$method['id'], $method['cart_label'], $method['unavailable']], $methods));
        $this->assertSame($standard->id, $cart->fresh()->shipping_method_id);
    }

    #[Test]
    public function the_chosen_method_costs_the_same_on_the_choice_and_in_the_summary(): void
    {
        $this->registerShippingModule('carrier', FakeShippingModule::chargingTheRateOption());
        $this->registerShippingModule('refusing', FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')));
        $this->createShippingMethod(['module' => 'refusing']);
        $express = $this->createShippingMethod(['title' => 'Express', 'module' => 'carrier', 'options' => ['rate' => 12.345]]);
        $cart = $this->checkoutCart();

        $this->post(route('store.cart.payment'), [
            'shipping_method_id' => $express->id,
            'payment_method_id' => $cart->payment_method_id,
        ])->assertRedirect(url_locale('/cart/resume'));
        $summary = $this->get(route('store.cart.resume'));

        $this->assertSame($express->id, $cart->fresh()->shipping_method_id);
        $this->assertContains('Express - '.StoreHelper::formatPrice(12.35), array_column($this->shippingChoices($this->get(route('store.cart.payment'))), 'cart_label'));
        $this->assertSame(12.35, $cart->fresh()->quote()->shipping);
        $this->assertMatchesRegularExpression('/cart-ship.*?'.preg_quote(e(StoreHelper::formatPrice(12.35)), '/').'/s', $summary->assertOk()->getContent());
    }

    #[Test]
    #[TestWith(['unavailable', 'Destination not served'])]
    #[TestWith(['inactive', null])]
    #[TestWith(['nonexistent', null])]
    public function a_method_that_cannot_be_chosen_is_refused_on_a_direct_request(string $case, ?string $reason): void
    {
        $this->registerShippingModule('refusing', FakeShippingModule::answering(ShippingRateResult::refused('Destination not served')));
        $standard = $this->createShippingMethod();
        $cart = $this->checkoutCart();
        $cart->addShippingMethod($standard->id);
        $methodId = match ($case) {
            'unavailable' => $this->createShippingMethod(['module' => 'refusing'])->id,
            'inactive' => $this->createShippingMethod(['is_active' => false])->id,
            'nonexistent' => $standard->id + 100,
        };

        $response = $this->from(route('store.cart.payment'))->post(route('store.cart.payment'), [
            'shipping_method_id' => $methodId,
            'payment_method_id' => $cart->payment_method_id,
        ]);

        $response->assertRedirect(route('store.cart.payment'));
        $response->assertSessionHasErrors('shipping_method_id');
        if ($reason !== null) {
            $response->assertSessionHasErrors(['shipping_method_id' => $reason]);
        }
        $this->assertSame($standard->id, $cart->fresh()->shipping_method_id);
    }

    /**
     * The shipping methods handed to the shipping choice on the payment step.
     *
     * @return list<array<string, mixed>>
     */
    private function shippingChoices(TestResponse $response): array
    {
        $response->assertOk();
        $this->assertMatchesRegularExpression('/:shipping-methods="([^"]*)"/', $response->getContent());
        preg_match('/:shipping-methods="([^"]*)"/', $response->getContent(), $prop);

        return json_decode(html_entity_decode($prop[1]), true);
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
