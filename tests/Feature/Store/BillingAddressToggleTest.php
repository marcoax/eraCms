<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class BillingAddressToggleTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.store.min_order_amount' => 0]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $this->actingAs(User::factory()->create());
        $this->createCartItemWithOutMeta();
    }

    #[Test]
    public function the_billing_box_is_closed_when_the_cart_has_no_billing_address(): void
    {
        $response = $this->get(route('store.cart.step_1'))->assertOk();

        $this->assertBillingBox($response, open: false);
    }

    #[Test]
    public function a_failed_billing_validation_reopens_the_billing_box_with_its_errors(): void
    {
        $response = $this->from(route('store.cart.step_1'))
            ->followingRedirects()
            ->post(route('store.cart.step_1'), [...$this->shippingAddress(), 'shippingAsBilling' => '1']);

        $this->assertBillingBox($response, open: true);
        $response->assertSee('is-invalid', false);
    }

    #[Test]
    public function a_failed_shipping_validation_keeps_the_billing_box_closed_when_unchecked(): void
    {
        $billingAddress = Address::factory()->for(auth()->user())->for(Country::factory())->create();
        StoreHelper::getSessionCart()->update(['billing_address_id' => $billingAddress->id]);
        $url = route('store.cart.step_1');
        $this->assertBillingBox($this->get($url)->assertOk(), open: true);

        $this->from($url)->post($url, [...$this->shippingAddress(), 'firstname' => ''])
            ->assertRedirect($url)
            ->assertSessionHasErrors('firstname');

        $this->assertBillingBox($this->get($url)->assertOk(), open: false);
    }

    #[Test]
    public function returning_to_the_address_step_preserves_the_current_shipping_address(): void
    {
        $customer = auth()->user();
        $country = Country::factory()->create();
        $previousAddress = Address::factory()->for($customer)->for($country)->create();
        $currentAddress = Address::factory()->for($customer)->for($country)->create();
        Order::factory()->for($customer)->create([
            'cart_id' => Cart::factory()->for($customer)->create()->id,
            'shipping_address_id' => $previousAddress->id,
            'billing_address_id' => $previousAddress->id,
        ]);
        $cart = StoreHelper::getSessionCart();
        $cart->update(['shipping_address_id' => $currentAddress->id]);

        $this->get(route('store.cart.step_1'))->assertOk();

        $this->assertSame($currentAddress->id, $cart->refresh()->shipping_address_id);
    }

    #[Test]
    public function the_checkout_summary_counts_units_instead_of_product_lines(): void
    {
        $response = $this->get(route('store.cart.step_1'))->assertOk();

        $response->assertSee(' · 2 '.__('store.cart.number_of_items'));
    }

    /** @return array<string, string|int> */
    private function shippingAddress(): array
    {
        return [
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'street' => 'Via Roma',
            'number' => '1',
            'zip_code' => '20100',
            'city' => 'Milano',
            'province' => 'MI',
            'country_id' => Country::factory()->create()->id,
            'phone' => '0212345678',
            'email' => 'ada@example.com',
        ];
    }

    private function assertBillingBox(TestResponse $response, bool $open): void
    {
        $html = $response->getContent();

        preg_match('/<input[^>]*id="shippingAsBilling"[^>]*>/', $html, $checkbox);
        preg_match('/<div id="billing_address_box"[^>]*>/', $html, $box);

        $this->assertSame($open, (bool) preg_match('/\schecked[\s\/>="]/', $checkbox[0]));
        $this->assertSame($open, ! str_contains($box[0], 'display:none'));
    }
}
