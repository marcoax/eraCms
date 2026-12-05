<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Company;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CartQueryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith([1, 10, true])]
    #[TestWith([1, 11, false])]
    #[TestWith([4, 85, true])]
    #[TestWith([4, 86, false])]
    public function display_preserves_items_and_loads_the_product_graph_once(int $size, int $minimum, bool $placeable): void
    {
        [$cart, $items] = $this->createCart($size);
        config(['eraCms.store.min_order_amount' => $minimum]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        DB::enableQueryLog();
        try {
            $response = $this->withSession(['cart' => $cart->id])->get(route('store.cart'));
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertOk();
        preg_match('/:cart-data="([^"]+)"/', $response->getContent(), $matches);
        $data = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(array_reverse($items), array_column($data['cart_items'], 'id'));
        $this->assertSame($placeable, $data['order_is_placeable']);
        $variant = $data['cart_items'][$size - 1];
        $this->assertSame('Cup 0 - Color: Red', $variant['label']);
        $this->assertSame(10, $variant['price']);
        $this->assertSame('Cup 0', $variant['product']['title']);
        $this->assertSame(40, $variant['product']['price']);
        $this->assertSame([1], array_unique(array_column($data['cart_items'], 'quantity')));
        $this->assertProductGraphLoadedOnce($queries);
    }

    #[Test]
    #[TestWith([1, 20])]
    #[TestWith([4, 95])]
    public function quantity_update_returns_fresh_items_without_duplicate_graphs(int $size, int $total): void
    {
        [$cart, $items] = $this->createCart($size);
        config(['eraCms.store.min_order_amount' => $total]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        DB::enableQueryLog();
        try {
            $response = $this->withSession(['cart' => $cart->id])->postJson(route('store.api.store.cart-item-update'), ['id' => $items[0], 'quantity' => 2]);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertOk()
            ->assertJsonPath('data.cart.order_is_placeable', true)
            ->assertJsonPath('data.cart.cart_items.'.($size - 1).'.quantity', 2)
            ->assertJsonPath('data.cart.cart_items.'.($size - 1).'.price', 10)
            ->assertJsonPath('data.cart.cart_items.'.($size - 1).'.label', 'Cup 0 - Color: Red')
            ->assertJsonPath('data.cart_count', $size);
        $this->assertSame(array_reverse($items), array_column($response->json('data.cart.cart_items'), 'id'));
        $this->assertDatabaseHas('cart_items', ['id' => $items[0], 'quantity' => 2]);
        $duplicates = collect($queries)->groupBy(fn (array $query): string => $query['query'].json_encode($query['bindings']))->filter(fn ($group): bool => $group->count() > 1);
        $this->assertLessThanOrEqual(2, $duplicates->count());
        $this->assertProductGraphLoadedOnce($queries);
    }

    #[Test]
    #[TestWith([1])]
    #[TestWith([4])]
    public function stepper_returns_updated_items_with_one_product_graph(int $size): void
    {
        [$cart, $items] = $this->createCart($size);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        DB::enableQueryLog();
        try {
            $response = $this->withSession(['cart' => $cart->id])->postJson(route('store.api.store.cart-item-update-stepper'), ['id' => $items[0], 'quantity' => 2, 'action' => 'increment']);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertOk()
            ->assertJsonPath('data.cart_items.'.($size - 1).'.quantity', 3)
            ->assertJsonPath('data.cart_items.'.($size - 1).'.label', 'Cup 0 - Color: Red')
            ->assertJsonPath('data.cart_count', $size);
        $this->assertSame(array_reverse($items), array_column($response->json('data.cart_items'), 'id'));
        $this->assertDatabaseHas('cart_items', ['id' => $items[0], 'quantity' => 3]);
        $this->assertProductGraphLoadedOnce($queries);
    }

    #[Test]
    public function stepper_removes_deleted_items_from_the_response_and_subsequent_display(): void
    {
        [$cart, $items] = $this->createCart(4);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        config(['eraCms.store.product_counter' => 'quantity']);

        $response = $this->withSession(['cart' => $cart->id])->postJson(route('store.api.store.cart-item-update-stepper'), ['id' => $items[0], 'quantity' => 1, 'action' => 'decrement']);

        $response->assertOk()->assertJsonCount(3, 'data.cart_items')->assertJsonPath('data.cart_count', 3);
        $this->assertSame(array_reverse(array_slice($items, 1)), array_column($response->json('data.cart_items'), 'id'));
        $this->assertDatabaseMissing('cart_items', ['id' => $items[0]]);
        $this->get(route('store.cart'))->assertOk()->assertDontSee('Cup 0 - Color: Red');
    }

    #[Test]
    #[TestWith(['store.cart'])]
    #[TestWith(['store.api.store.cart-item-update'])]
    #[TestWith(['store.api.store.cart-item-update-stepper'])]
    public function query_count_does_not_grow_from_one_to_four_items(string $route): void
    {
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $counts = [];
        foreach ([1, 4] as $size) {
            [$cart, $items] = $this->createCart($size);
            DB::enableQueryLog();
            try {
                $this->withSession(['cart' => $cart->id]);
                $response = $route === 'store.cart'
                    ? $this->get(route($route))
                    : $this->postJson(route($route), ['id' => $items[0], 'quantity' => 2, 'action' => 'increment']);
                $counts[] = count(DB::getQueryLog());
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            $response->assertOk();
        }

        $this->assertSame($counts[0], $counts[1], 'Adding cart items must not add queries');
    }

    #[Test]
    public function display_preserves_translated_variant_labels(): void
    {
        [$cart] = $this->createCart(4);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        app()->setLocale('it');

        $this->withSession(['cart' => $cart->id])->get(route('store.cart'))
            ->assertOk()->assertSee('Tazza 0 - Colore: Rosso');
    }

    #[Test]
    public function cart_banner_and_vue_flag_use_the_company_minimum(): void
    {
        [$cart] = $this->createCart(1);
        $company = Company::factory()->create(['min_order_amount' => 9]);
        $this->actingAs(User::factory()->create(['company_code' => $company->code]));
        config(['eraCms.store.has_min_order_amount' => true, 'eraCms.store.min_order_amount' => 100]);
        Widget::factory()->create(['code' => 'min-order-amount-banner', 'title' => 'Minimum', 'is_active' => true]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $response = $this->withSession(['cart' => $cart->id])->get(route('store.cart'));

        $response->assertSee('Minimum 9 '.config('eraCms.store.currency_symbol'));
        preg_match('/:cart-data="([^"]+)"/', $response->getContent(), $matches);
        $data = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($data['order_is_placeable']);
    }

    #[Test]
    public function a_coupon_below_the_minimum_disables_the_vue_checkout_flag(): void
    {
        [$cart] = $this->createCart(1);
        $discount = Discount::factory()->create(['type' => Discount::AMOUNT, 'amount' => 6]);
        $cart->update(['discount_code' => $discount->code]);
        config(['eraCms.store.has_min_order_amount' => true, 'eraCms.store.min_order_amount' => 5]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $response = $this->withSession(['cart' => $cart->id])->postJson(route('store.api.store.cart-item-update'), ['id' => $cart->cart_items->first()->id, 'quantity' => 1]);

        $response->assertOk()->assertJsonPath('data.cart.order_is_placeable', false);
    }

    /** @return array{Cart, list<int>} */
    private function createCart(int $size): array
    {
        $cart = Cart::factory()->create(['user_id' => null]);
        $category = Category::factory()->create(['title' => 'Cups', 'image' => null]);
        $group = $this->createAttributeGroup(['en' => 'Color', 'it' => 'Colore'], 1);
        $attribute = $this->createAttribute(['en' => 'Red', 'it' => 'Rosso'], $group);
        $items = [];
        for ($index = 0; $index < $size; $index++) {
            $product = Product::factory()->create([
                'title' => 'Cup '.$index,
                'price' => 40,
                'category_id' => $category->id,
                'image' => null,
            ]);
            $product->translateOrNew('it')->title = 'Tazza '.$index;
            $product->save();
            $variant = null;
            if ($index < 3) {
                $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price' => 10 + $index * 5]);
                $variant->combinations()->attach($attribute);
            }
            $items[] = CartItem::factory()->create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => 1,
                'created_at' => now()->subMinutes($index),
            ])->id;
        }

        return [$cart, $items];
    }

    /** @param list<array{query: string, bindings: array, time: float}> $queries */
    private function assertProductGraphLoadedOnce(array $queries): void
    {
        foreach (['products', 'product_translations', 'product_variants', 'product_attributes', 'product_attribute_translations', 'product_attribute_groups', 'product_attribute_group_translations'] as $table) {
            $reads = array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "'.$table.'"'));
            $this->assertCount(1, $reads, $table.' should be fetched once per operation');
        }
        foreach (['categories', 'category_translations'] as $table) {
            $reads = array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "'.$table.'"'));
            $this->assertCount(0, $reads, $table.' must not be queried by cart operations');
        }
    }
}
