<?php

namespace Tests\Feature;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\PriceRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ApiCartTest extends TestCase
{
    use CartHelper, ProductHelper;
    use RefreshDatabase;
    use WithoutMiddleware;

    #[Test]
    public function its_possible_add_item_from_cart()
    {
        $cart = StoreHelper::cartCreate();
        $product = $this->createProduct(['price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        $response = $this->json('POST', 'api/store/cart-item-add', ['Accept' => 'application/json', 'product_id' => $product->id, 'quantity' => 4]);
        $response->assertStatus(200);
        $this->assertEquals(1, $cart->cart_items->count());
    }

    #[Test]
    public function its_possible_delete_item_from_cart()
    {
        $product = $this->createProduct(['price' => 20]);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->post('api/store/cart-item-remove', ['id' => 1]);
        $response->assertStatus(200);

        $cart->loadCount('cart_items');
        $this->assertEquals(0, $cart->cart_items_count);
    }

    #[Test]
    public function its_possible_update_product_quantity()
    {
        $product = $this->createProduct(['price' => 20]);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->post('api/store/cart-item-update', ['id' => 1, 'quantity' => 5]);
        $response->assertStatus(200);

        $this->assertEquals(5, $cart->cart_items()->where('product_id', $product->id)->first()->quantity);
    }

    #[Test]
    public function the_cart_payload_exposes_the_quoted_shipping_cost()
    {
        $product = $this->createProduct(['price' => 20]);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        $cart->addShippingMethod($this->createShippingMethod(['fee' => 7.5, 'free_shipping_from' => 100])->id);

        $response = $this->post('api/store/cart-item-update', ['id' => 1, 'quantity' => 3]);

        $response->assertJsonPath('data.cart.quote.shipping', 7.5);
    }

    #[Test]
    public function removing_an_item_returns_the_updated_cart_quote()
    {
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 20])->id, 'quantity' => 2]);
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 15])->id, 'quantity' => 1]);
        $removed = $cart->cart_items()->orderBy('id')->first();

        $response = $this->post('api/store/cart-item-remove', ['id' => $removed->id]);

        $response->assertOk()
            ->assertJsonCount(1, 'data.cart.cart_items')
            ->assertJsonPath('data.cart.quote.products', 15)
            ->assertJsonPath('data.cart.quote.total', 15)
            ->assertJsonPath('data.cart_count', 1);
    }

    #[Test]
    public function the_cart_payload_exposes_by_country_tax_as_unknown_until_the_cart_has_an_address()
    {
        config(['eraCms.store.vat.apply' => true, 'eraCms.store.vat.provider' => 'by_country']);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 20])->id, 'quantity' => 2]);

        $response = $this->post('api/store/cart-item-update', ['id' => $cart->cart_items()->first()->id, 'quantity' => 3]);

        $response->assertJsonPath('data.cart.quote.tax', null)
            ->assertJsonPath('data.cart.quote.total', 60);
    }

    #[Test]
    public function the_cart_payload_exposes_the_price_rule_reduction_label_and_totals_of_each_line()
    {
        $cart = StoreHelper::cartCreate();
        $tiered = $this->createProduct(['code' => 'TIER', 'price' => 10]);
        PriceRule::factory()->create(['code' => 'TIER', 'type' => PriceRule::QUANTITY_TIER, 'from_quantity' => 5, 'amount' => 22]);
        $threeForTwo = $this->createProduct(['code' => 'TFT', 'price' => 15]);
        PriceRule::factory()->create(['code' => 'TFT', 'type' => PriceRule::THREE_FOR_TWO]);
        $plain = $this->createProduct(['code' => 'PLAIN', 'price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $tiered->id, 'quantity' => 5]);
        StoreHelper::cartItemAdd(['product_id' => $threeForTwo->id, 'quantity' => 3]);
        StoreHelper::cartItemAdd(['product_id' => $plain->id, 'quantity' => 1]);

        $response = $this->post('api/store/cart-item-update', ['id' => $cart->cart_items()->where('product_id', $plain->id)->first()->id, 'quantity' => 2]);

        $response->assertJsonPath('data.cart.cart_items.0.reduction_amount', 11)
            ->assertJsonPath('data.cart.cart_items.0.reduction_label', '−22%')
            ->assertJsonPath('data.cart.cart_items.0.full_total', 50)
            ->assertJsonPath('data.cart.cart_items.0.total', 39)
            ->assertJsonPath('data.cart.cart_items.1.reduction_amount', 15)
            ->assertJsonPath('data.cart.cart_items.1.reduction_label', '3x2')
            ->assertJsonPath('data.cart.cart_items.2.reduction_amount', 0)
            ->assertJsonPath('data.cart.cart_items.2.reduction_label', null)
            ->assertJsonPath('data.cart.cart_items.2.full_total', 40)
            ->assertJsonPath('data.cart.cart_items.2.total', 40);
    }
}
