<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The order limits of a cart line: the variant's value, else the product's, else the default
 * (min 1, step 1, max `eraCms.store.cart.max_quantity`); zero counts as not set. Every cart write
 * corrects the quantity with the Vue stepper's rule, and every surface reads the same limits.
 */
class ProductQuantityLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
    }

    #[Test]
    #[TestWith([['min_quantity' => 6], 2, 6], 'below min')]
    #[TestWith([['max_quantity' => 10], 12, 10], 'above max')]
    #[TestWith([['quantity_step' => 5, 'min_quantity' => 5], 7, 10], 'off step')]
    #[TestWith([['max_quantity' => 10, 'quantity_step' => 6], 9, 10], 'rounded above max')]
    public function adding_a_product_corrects_the_quantity_to_its_limits(array $limits, int $quantity, int $expected): void
    {
        $product = Product::factory()->create($limits);

        $response = $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => $quantity]);

        $response->assertOk()->assertJsonPath('data.cart_items.0.quantity', $expected);
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => $expected]);
    }

    #[Test]
    public function adding_a_product_already_in_the_cart_stops_the_sum_at_the_maximum(): void
    {
        $product = Product::factory()->create(['max_quantity' => 10]);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 7]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 7])->assertOk();

        $this->assertSame(10, $cart->cart_items()->sole()->quantity);
    }

    #[Test]
    #[TestWith([4, 4], 'variant max')]
    #[TestWith([0, 20], 'zero variant max inherits the product')]
    #[TestWith([null, 20], 'empty variant max inherits the product')]
    public function adding_a_variant_corrects_the_quantity_to_the_variant_limits(?int $variantMax, int $expected): void
    {
        $product = Product::factory()->create(['max_quantity' => 20]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'max_quantity' => $variantMax]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 50])->assertOk();

        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => $expected]);
    }

    #[Test]
    #[TestWith([1, 3], 'below the variant min')]
    #[TestWith([4, 6], 'off the variant step')]
    public function adding_a_variant_follows_the_variant_minimum_and_step(int $quantity, int $expected): void
    {
        $variant = $this->variantWithOwnMinimumAndStep();

        $this->postJson('/api/store/cart-item-add', ['product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'quantity' => $quantity])->assertOk();

        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => $expected]);
    }

    #[Test]
    public function adding_the_largest_integer_stops_the_line_at_the_maximum(): void
    {
        $product = Product::factory()->create(['max_quantity' => 10]);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => PHP_INT_MAX])->assertOk();

        $this->assertSame(10, $cart->cart_items()->sole()->quantity);
    }

    #[Test]
    #[TestWith(['increment', 9], 'increment')]
    #[TestWith(['decrement', 7], 'decrement')]
    public function stepping_starts_from_the_stored_quantity_not_the_loaded_one(string $action, int $expected): void
    {
        $item = $this->sessionCartLine(['max_quantity' => 20], quantity: 5);
        $changedUnderTheLoadedLine = false;
        CartItem::retrieved(static function (CartItem $loaded) use (&$changedUnderTheLoadedLine): void {
            if (! $changedUnderTheLoadedLine) {
                $changedUnderTheLoadedLine = true;
                CartItem::query()->whereKey($loaded->getKey())->toBase()->update(['quantity' => 8]);
            }
        });

        $response = $this->step($item, 1, $action);

        $response->assertOk()->assertJsonPath('data.cart_items.0.quantity', $expected);
        $this->assertSame($expected, $item->refresh()->quantity);
    }

    #[Test]
    public function a_product_without_a_maximum_stops_at_the_configured_default(): void
    {
        config(['eraCms.store.cart.max_quantity' => 25]);
        $product = Product::factory()->create(['max_quantity' => null]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 40])->assertOk();

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 25]);
    }

    #[Test]
    public function a_store_config_without_the_default_maximum_stops_at_1000(): void
    {
        config(['eraCms.store.cart' => ['icon' => 'shopping-cart']]);
        $product = Product::factory()->create(['max_quantity' => null]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 50])
            ->assertOk()
            ->assertJsonPath('data.cart_items.0.quantity', 50)
            ->assertJsonPath('data.cart_items.0.product.max_quantity', 1000);
    }

    #[Test]
    #[TestWith([0], 'zero')]
    #[TestWith([-5], 'negative')]
    public function a_nonpositive_configured_maximum_falls_back_to_the_minimum(int $configuredMax): void
    {
        config(['eraCms.store.cart.max_quantity' => $configuredMax]);
        $product = Product::factory()->create(['min_quantity' => 2, 'max_quantity' => null]);

        $response = $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 1]);

        $response->assertOk()
            ->assertJsonPath('data.cart_items.0.quantity', 2)
            ->assertJsonPath('data.cart_items.0.product.min_quantity', 2)
            ->assertJsonPath('data.cart_items.0.product.max_quantity', 2);
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 2]);
        $this->assertSame(2, $this->getJson('/api/catalogue')->assertOk()->json('data.0.max'));
    }

    #[Test]
    #[TestWith([1], 'below the min')]
    #[TestWith([3], 'at the inherited max')]
    public function a_variant_minimum_above_the_inherited_maximum_raises_the_maximum_to_it(int $quantity): void
    {
        $product = Product::factory()->create(['max_quantity' => 3]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'min_quantity' => 5, 'max_quantity' => null]);

        $response = $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => $quantity]);

        $response->assertOk()->assertJsonPath('data.cart_items.0.quantity', 5);
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 5]);
        $item = CartItem::query()->sole();
        $this->withSession(['cart' => $item->cart_id])
            ->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => 5])
            ->assertOk()
            ->assertJsonPath('data.cart.cart_items.0.product.min_quantity', 5)
            ->assertJsonPath('data.cart.cart_items.0.product.max_quantity', 5);
    }

    #[Test]
    #[TestWith([2, 6], 'below min')]
    #[TestWith([15, 12], 'above max')]
    #[TestWith([7, 9], 'off step')]
    public function updating_the_quantity_corrects_it_to_the_line_limits(int $quantity, int $expected): void
    {
        $item = $this->sessionCartLine(['min_quantity' => 6, 'max_quantity' => 12, 'quantity_step' => 3], quantity: 6);

        $response = $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => $quantity]);

        $response->assertOk()->assertJsonPath('data.cart.cart_items.0.quantity', $expected);
        $this->assertSame($expected, $item->refresh()->quantity);
    }

    #[Test]
    public function updating_a_variant_line_follows_the_variant_limits(): void
    {
        $product = Product::factory()->create(['max_quantity' => 20]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'max_quantity' => 4]);
        $item = $this->sessionCartLine(product: $product, variant: $variant, quantity: 2);

        $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => 9])->assertOk();

        $this->assertSame(4, $item->refresh()->quantity);
    }

    #[Test]
    public function updating_a_variant_line_follows_the_variant_minimum_and_step(): void
    {
        $variant = $this->variantWithOwnMinimumAndStep();
        $item = $this->sessionCartLine(product: $variant->product, variant: $variant, quantity: 3);

        $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => 4])->assertOk();

        $this->assertSame(6, $item->refresh()->quantity);
    }

    #[Test]
    #[TestWith([5, 'increment', 12], 'above max')]
    #[TestWith([1, 'increment', 12], 'off step')]
    #[TestWith([4, 'decrement', 6], 'positive below min')]
    public function stepping_corrects_the_quantity_to_the_line_limits(int $quantity, string $action, int $expected): void
    {
        $item = $this->sessionCartLine(['min_quantity' => 6, 'max_quantity' => 12, 'quantity_step' => 3], quantity: 9);

        $response = $this->step($item, $quantity, $action);

        $response->assertOk()->assertJsonPath('data.cart_items.0.quantity', $expected);
        $this->assertSame($expected, $item->refresh()->quantity);
    }

    #[Test]
    public function stepping_a_variant_line_follows_the_variant_limits(): void
    {
        $product = Product::factory()->create(['max_quantity' => 20]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'max_quantity' => 4]);
        $item = $this->sessionCartLine(product: $product, variant: $variant, quantity: 2);

        $this->step($item, 5, 'increment')->assertOk();

        $this->assertSame(4, $item->refresh()->quantity);
    }

    #[Test]
    #[TestWith([3, 1, 'increment', 6], 'off the variant step')]
    #[TestWith([6, 5, 'decrement', 3], 'positive below the variant min')]
    public function stepping_a_variant_line_follows_the_variant_minimum_and_step(int $stored, int $quantity, string $action, int $expected): void
    {
        $variant = $this->variantWithOwnMinimumAndStep();
        $item = $this->sessionCartLine(product: $variant->product, variant: $variant, quantity: $stored);

        $this->step($item, $quantity, $action)->assertOk();

        $this->assertSame($expected, $item->refresh()->quantity);
    }

    #[Test]
    public function stepping_a_line_deleted_after_it_was_loaded_does_not_return_it(): void
    {
        $item = $this->sessionCartLine(quantity: 2);
        CartItem::retrieved(static function (CartItem $loaded): void {
            CartItem::query()->whereKey($loaded->getKey())->toBase()->delete();
        });

        $this->step($item, 1, 'increment')
            ->assertOk()
            ->assertJsonCount(0, 'data.cart.cart_items')
            ->assertJsonPath('data.cart_count', 0);

        $this->assertModelMissing($item);
    }

    #[Test]
    public function stepping_up_by_the_largest_integer_stops_the_line_at_the_maximum(): void
    {
        $item = $this->sessionCartLine(['max_quantity' => 10], quantity: 1);

        $this->step($item, PHP_INT_MAX, 'increment')->assertOk();

        $this->assertSame(10, $item->refresh()->quantity);
    }

    #[Test]
    public function stepping_below_one_deletes_the_line_even_with_a_minimum(): void
    {
        $item = $this->sessionCartLine(['min_quantity' => 6], quantity: 6);

        $this->step($item, 6, 'decrement')->assertOk();

        $this->assertModelMissing($item);
    }

    #[Test]
    public function stepping_down_from_the_minimum_deletes_the_line(): void
    {
        $item = $this->sessionCartLine(['min_quantity' => 3, 'quantity_step' => 1], quantity: 3);

        $this->step($item, 1, 'decrement')->assertOk()->assertJsonCount(0, 'data.cart_items');

        $this->assertModelMissing($item);
    }

    #[Test]
    #[TestWith([['min_quantity' => 2, 'max_quantity' => 50, 'quantity_step' => 2], 2, 50, 2], 'values set')]
    #[TestWith([['max_quantity' => null], 1, 300, 1], 'empty max')]
    #[TestWith([['min_quantity' => 0, 'max_quantity' => 0, 'quantity_step' => 0], 1, 300, 1], 'zero values')]
    public function catalogue_developer_api_and_cart_serve_the_same_limits(array $limits, int $min, int $max, int $step): void
    {
        config(['eraCms.store.cart.max_quantity' => 300]);
        $product = Product::factory()->create($limits);
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);

        $catalogue = $this->getJson('/api/catalogue')->assertOk()->json('data.0');
        $cartLine = $this->postJson('/api/store/cart-item-update', ['id' => $cart->cart_items()->sole()->id, 'quantity' => 2])
            ->assertOk()->json('data.cart.cart_items.0.product');
        Sanctum::actingAs(User::factory()->create());
        $developerIndex = $this->getJson('/api/v1/product')->assertOk()->json('data.0.attributes');
        $developerShow = $this->getJson('/api/v1/product/'.$product->id)->assertOk()->json('data.attributes');

        $expected = ['min' => $min, 'max' => $max, 'step' => $step];
        $this->assertSame($expected, ['min' => $catalogue['min'], 'max' => $catalogue['max'], 'step' => $catalogue['step']]);
        foreach ([$developerIndex, $developerShow] as $payload) {
            $this->assertSame($expected, ['min' => $payload['min'], 'max' => $payload['max'], 'step' => $payload['step']]);
        }
        $this->assertSame($expected, ['min' => $cartLine['min_quantity'], 'max' => $cartLine['max_quantity'], 'step' => $cartLine['quantity_step']]);
    }

    #[Test]
    public function a_variant_saved_without_its_own_limits_inherits_the_product_ones(): void
    {
        $product = Product::factory()->create(['min_quantity' => 5, 'max_quantity' => 20, 'quantity_step' => 5]);
        $variant = ProductVariant::query()->create(['product_id' => $product->id, 'price' => 10, 'is_active' => 1, 'quantity' => 20]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 7])
            ->assertOk()
            ->assertJsonPath('data.cart_items.0.quantity', 10)
            ->assertJsonPath('data.cart_items.0.product.min_quantity', 5)
            ->assertJsonPath('data.cart_items.0.product.quantity_step', 5);
    }

    #[Test]
    public function a_cart_line_serves_its_variant_limits(): void
    {
        $product = Product::factory()->create(['min_quantity' => 2, 'max_quantity' => 20, 'quantity_step' => 2]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'min_quantity' => 3, 'max_quantity' => 9, 'quantity_step' => 3]);
        $item = $this->sessionCartLine(product: $product, variant: $variant, quantity: 3);

        $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.cart.cart_items.0.product.min_quantity', 3)
            ->assertJsonPath('data.cart.cart_items.0.product.max_quantity', 9)
            ->assertJsonPath('data.cart.cart_items.0.product.quantity_step', 3);
    }

    #[Test]
    public function decrementing_from_a_maximum_between_steps_never_increases_the_line(): void
    {
        $item = $this->sessionCartLine(['max_quantity' => 10, 'quantity_step' => 6], quantity: 10);

        $this->step($item, 1, 'decrement')->assertOk()->assertJsonPath('data.cart_items.0.quantity', 10);
        $this->assertSame(10, $item->refresh()->quantity);
    }

    #[Test]
    public function saving_a_corrected_minimum_between_steps_preserves_it(): void
    {
        $item = $this->sessionCartLine(['min_quantity' => 3, 'quantity_step' => 2], quantity: 4);

        foreach ([2, 3] as $requested) {
            $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => $requested])
                ->assertOk()->assertJsonPath('data.cart.cart_items.0.quantity', 3);
            $this->assertSame(3, $item->refresh()->quantity);
        }
    }

    #[Test]
    public function repeated_adds_stop_at_the_variant_maximum_even_when_the_product_and_stock_allow_more(): void
    {
        $product = Product::factory()->create(['min_quantity' => 1, 'max_quantity' => 100, 'quantity_step' => 1]);
        $variant = ProductVariant::factory()->for($product)->create(['min_quantity' => 1, 'max_quantity' => 90, 'quantity_step' => 1, 'quantity' => 100]);
        $item = $this->sessionCartLine(product: $product, variant: $variant, quantity: 89);

        foreach ([2, 1] as $added) {
            $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => $added])
                ->assertOk()->assertJsonPath('data.cart_items.0.quantity', 90)
                ->assertJsonPath('data.cart_items.0.product.max_quantity', 90);
            $this->assertSame(90, $item->refresh()->quantity);
        }
    }

    #[Test]
    public function the_catalogue_identifies_products_requiring_variant_selection_and_detail_serves_their_effective_limits(): void
    {
        $simple = Product::factory()->create();
        $product = Product::factory()->create(['min_quantity' => 3, 'max_quantity' => 10, 'quantity_step' => 2]);
        ProductVariant::factory()->for($product)->create(['min_quantity' => 0, 'max_quantity' => null, 'quantity_step' => 6]);

        $rows = collect($this->getJson('/api/catalogue')->assertOk()->json('data'))->keyBy('id');
        $this->assertSame(false, $rows[$simple->id]['has_variants']);
        $this->assertSame(true, $rows[$product->id]['has_variants']);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/product/'.$product->id.'?include=variants')->assertOk()
            ->assertJsonPath('included.0.attributes.min', 3)
            ->assertJsonPath('included.0.attributes.max', 10)
            ->assertJsonPath('included.0.attributes.step', 6);
    }

    #[Test]
    public function the_server_corrects_quantities_like_the_vue_stepper(): void
    {
        $fixture = json_decode((string) file_get_contents(base_path('tests/Fixtures/quantity-limit-cases.json')), true);

        foreach ($fixture['cases'] as ['min' => $min, 'max' => $max, 'step' => $step, 'quantity' => $quantity, 'expected' => $expected]) {
            $product = new Product()->forceFill(['min_quantity' => $min, 'max_quantity' => $max, 'quantity_step' => $step]);

            $this->assertSame($expected, $product->limitQuantity($quantity), "min {$min}, max {$max}, step {$step}, quantity {$quantity}");
        }
    }

    /**
     * A variant whose min 3 and step 3 give a different saved quantity than its product's min 2 and step 2.
     */
    private function variantWithOwnMinimumAndStep(): ProductVariant
    {
        $product = Product::factory()->create(['min_quantity' => 2, 'max_quantity' => 20, 'quantity_step' => 2]);

        return ProductVariant::factory()->create([
            'product_id' => $product->id,
            'min_quantity' => 3,
            'max_quantity' => null,
            'quantity_step' => 3,
        ]);
    }

    /**
     * @param  array<string, int|null>  $limits
     */
    private function sessionCartLine(array $limits = [], ?Product $product = null, ?ProductVariant $variant = null, int $quantity = 1): CartItem
    {
        $product ??= Product::factory()->create($limits);
        $cart = Cart::factory()->create();
        $this->withSession(['cart' => $cart->id]);

        return CartItem::factory()->for($cart)->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $quantity,
        ]);
    }

    private function step(CartItem $item, int $quantity, string $action): TestResponse
    {
        return $this->postJson('/api/store/cart-item-update-stepper', ['id' => $item->id, 'quantity' => $quantity, 'action' => $action]);
    }
}
