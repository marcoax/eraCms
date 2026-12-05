<?php

namespace Tests\Feature;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CartItemValidationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith([-1], 'negative quantity')]
    #[TestWith([0], 'zero quantity')]
    #[TestWith([2.5], 'fractional quantity')]
    public function adding_invalid_quantity_returns_422_without_changing_cart(int|float $quantity): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create();
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 3]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => $quantity])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertSame(3, $cart->cart_items()->first()->quantity);
        $this->assertDatabaseCount('cart_items', 1);
    }

    #[Test]
    public function adding_an_inactive_product_returns_422_without_creating_a_line(): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create(['is_active' => 0, 'code' => 'inactive-sku']);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('errors.product_id.0', __('store.alerts.add_fail'));

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    public function readding_an_inactive_product_returns_422_without_changing_its_quantity(): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create(['is_active' => 0, 'code' => 'inactive-sku']);
        $item = CartItem::factory()->for($product)->create(['quantity' => 3]);
        $this->withSession(['cart' => $item->cart_id]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('errors.product_id.0', __('store.alerts.add_fail'));

        $this->assertSame(3, $item->refresh()->quantity);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('carts', 1);
    }

    #[Test]
    public function adding_another_products_variant_returns_422_without_creating_a_line(): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create();

        $this->postJson('/api/store/cart-item-add', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertUnprocessable()->assertJsonPath('errors.product_variant_id', [
            __('validation.exists', ['attribute' => 'product variant id']),
        ]);

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    public function adding_a_variant_with_an_array_id_returns_only_the_integer_error(): void
    {
        $this->withoutMiddleware();
        $variant = ProductVariant::factory()->create(['quantity' => 0]);

        $this->postJson('/api/store/cart-item-add', [
            'product_id' => $variant->product_id,
            'product_variant_id' => [$variant->id],
            'quantity' => 1,
        ])->assertUnprocessable()->assertJsonPath('errors.product_variant_id', [
            __('validation.integer', ['attribute' => 'product variant id']),
        ]);

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    public function cart_item_add_reports_both_invalid_quantity_and_non_orderable_variant(): void
    {
        $variant = ProductVariant::factory()->create(['quantity' => 0]);

        try {
            StoreHelper::cartItemAdd(['product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'quantity' => 0]);
            $this->fail('Cart validation should have failed.');
        } catch (ValidationException $exception) {
            $this->assertSame([
                'quantity' => [__('validation.min.numeric', ['attribute' => 'quantity', 'min' => 1])],
                'product_variant_id' => [__('store.alerts.add_fail')],
            ], $exception->errors());
        }

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    public function cart_item_add_rejects_blank_variant_id_without_http_normalization(): void
    {
        $product = Product::factory()->create();

        try {
            StoreHelper::cartItemAdd(['product_id' => $product->id, 'product_variant_id' => ' ']);
            $this->fail('Cart validation should have failed.');
        } catch (ValidationException $exception) {
            $this->assertSame(['product_variant_id' => [__('store.alerts.add_fail')]], $exception->errors());
        }

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    #[TestWith([['is_active' => false]], 'inactive')]
    #[TestWith([['available_for_order' => false]], 'not available for order')]
    #[TestWith([['quantity' => 0]], 'out of stock')]
    public function adding_a_non_orderable_variant_returns_422_without_creating_a_line(array $attributes): void
    {
        $this->withoutMiddleware();
        $variant = ProductVariant::factory()->create($attributes + ['quantity' => 10]);

        $this->postJson('/api/store/cart-item-add', [
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertUnprocessable()->assertJsonPath('errors.product_variant_id.0', __('store.alerts.add_fail'));

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    public function adding_a_product_with_variants_without_a_variant_returns_422_without_creating_a_line(): void
    {
        $this->withoutMiddleware();
        $variant = ProductVariant::factory()->create(['max_quantity' => 4]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $variant->product_id, 'quantity' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product_variant_id');

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('carts', 0);
    }

    #[Test]
    #[TestWith([-1, 'increment', 'quantity'], 'negative quantity')]
    #[TestWith([0, 'decrement', 'quantity'], 'zero quantity')]
    #[TestWith([2.5, 'increment', 'quantity'], 'fractional quantity')]
    #[TestWith([1, 'unknown', 'action'], 'unknown action')]
    public function invalid_stepper_input_returns_422_without_changing_cart(int|float $quantity, string $action, string $field): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create();
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 3]);
        $item = $cart->cart_items()->first();

        $this->postJson('/api/store/cart-item-update-stepper', ['id' => $item->id, 'quantity' => $quantity, 'action' => $action])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(3, $item->refresh()->quantity);
        $this->assertDatabaseCount('cart_items', 1);
    }

    #[Test]
    #[TestWith([-1], 'negative quantity')]
    #[TestWith([0], 'zero quantity')]
    #[TestWith([2.5], 'fractional quantity')]
    public function updating_to_invalid_quantity_returns_422_without_changing_cart(int|float $quantity): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create();
        $cart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 3]);
        $item = $cart->cart_items()->first();

        $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => $quantity])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertSame(3, $item->refresh()->quantity);
    }

    #[Test]
    public function updating_another_carts_line_returns_404_without_changing_it(): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create();
        $otherCart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 3]);
        $item = $otherCart->cart_items()->first();
        StoreHelper::cartCreate();

        $this->postJson('/api/store/cart-item-update', ['id' => $item->id, 'quantity' => 1])
            ->assertNotFound()
            ->assertJsonPath('message', __('api.errors.item_not_found'));

        $this->assertSame(3, $item->refresh()->quantity);
    }

    #[Test]
    public function stepping_another_carts_line_returns_404_without_changing_it(): void
    {
        $this->withoutMiddleware();
        $product = Product::factory()->create();
        $otherCart = StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 3]);
        $item = $otherCart->cart_items()->first();
        $cart = StoreHelper::cartCreate();

        $this->postJson('/api/store/cart-item-update-stepper', ['id' => $item->id, 'quantity' => 1, 'action' => 'increment'])
            ->assertNotFound()
            ->assertJsonPath('message', __('api.errors.item_not_found'));

        $this->assertSame(3, $item->refresh()->quantity);
        $this->assertSame(0, $cart->cart_items()->count());
    }
}
