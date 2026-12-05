<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Product\Resources\ProductResource as CatalogueProductResource;
use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Domain\Store\View\Components\CartProductsWidget;
use App\eraCms\Domain\Store\Wishlist\Resources\WishlistItemsResource;
use App\eraCms\Resources\CartResource;
use App\eraCms\Resources\ProductResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Country;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SpecialPrice;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CustomerPriceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['TRADE', 12.5])]
    #[TestWith(['', 40.0])]
    #[TestWith([null, 40.0])]
    public function single_product_resource_exposes_the_customer_price(?string $listCode, float $expected): void
    {
        if ($listCode !== null) {
            $this->actingAs(User::factory()->create(['list_code' => $listCode]));
        }
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'code' => 'CUP', 'price' => 40, 'full_price' => 60,
        ]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);

        $payload = new ProductResource($product)->resolve();

        $this->assertSame($expected, (float) $payload['price']);
        $this->assertSame(60.0, (float) $payload['full_price']);
        $this->assertSame(40.0, (float) $product->price);
    }

    #[Test]
    #[TestWith(['TRADE', '€ 12,50'])]
    #[TestWith(['', '€ 40,00'])]
    #[TestWith([null, '€ 40,00'])]
    public function catalogue_product_resource_collection_exposes_the_customer_price(?string $listCode, string $expected): void
    {
        if ($listCode !== null) {
            $this->actingAs(User::factory()->create(['list_code' => $listCode]));
        }
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'code' => 'CUP', 'price' => 40,
        ]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);

        $payload = CatalogueProductResource::collection([$product])->response()->getData(true);

        $this->assertSame($expected, $payload['data'][0]['price']);
        $this->assertSame(40.0, (float) $product->price);
    }

    #[Test]
    #[TestWith(['TRADE', 12.5])]
    #[TestWith(['', 40.0])]
    #[TestWith([null, 40.0])]
    public function wishlist_resource_exposes_the_customer_price(?string $listCode, float $expected): void
    {
        if ($listCode !== null) {
            $this->actingAs(User::factory()->create(['list_code' => $listCode]));
        }
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'code' => 'CUP', 'price' => 40,
        ]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);
        $item = WishlistItem::factory()->make()->setRelation('product', $product)->setRelation('variant', null);

        $payload = new WishlistItemsResource($item)->resolve();

        $this->assertSame($expected, (float) $payload['price']);
        $this->assertSame(40.0, (float) $product->price);
    }

    #[Test]
    #[TestWith(['TRADE', [12.5, 8.5], 50.5, ['€ 25,00', '€ 25,50', '€ 50,50']])]
    #[TestWith(['', [40.0, 30.0], 170.0, ['€ 80,00', '€ 90,00', '€ 170,00']])]
    public function cart_lines_totals_vue_payload_and_blade_display_use_the_customer_price(string $listCode, array $prices, float $total, array $formattedTotals): void
    {
        $user = User::factory()->create(['list_code' => $listCode]);
        $this->actingAs($user);
        $cart = $this->createPricedCart($user);
        StoreHelper::setSessionCart($cart);
        $items = StoreHelper::loadCartItems($cart);

        $this->assertSame($prices, $items->sortBy('id')->pluck('price')->all());
        $this->assertSame($total, $cart->quote()->products);
        $payload = new CartResource($cart)->response()->getData(true);
        $this->assertSame($prices, array_map('floatval', array_column($payload['data']['cart_items'], 'price')));
        $this->assertSame(60.0, (float) $payload['data']['cart_items'][0]['full_price']);
        $this->assertSame($prices[0], (float) $payload['data']['cart_items'][0]['product']['price']);
        config(['eraCms.store.shipping.enabled' => false]);
        $html = Blade::renderComponent(new CartProductsWidget($cart));
        foreach ($formattedTotals as $formattedTotal) {
            $this->assertStringContainsString($formattedTotal, $html);
        }
        $this->assertStringNotContainsString('€ 0,00', $html);
        $this->assertStringNotContainsString('<del', $html);
    }

    #[Test]
    #[TestWith([1])]
    #[TestWith([4])]
    public function a_listing_of_products_and_variants_reuses_one_customer_list_query(int $size): void
    {
        $this->actingAs(User::factory()->create(['list_code' => 'TRADE']));
        $category = Category::factory()->create();
        $articles = [];
        for ($index = 0; $index < $size; $index++) {
            $product = Product::factory()->create(['category_id' => $category->id, 'code' => 'CUP-'.$index, 'price' => 40]);
            $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'code' => 'RED-'.$index, 'price' => 30]);
            SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => $product->code, 'price' => 12.5]);
            SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => $variant->code, 'price' => 8.5]);
            $articles[] = $product;
            $articles[] = $variant;
        }

        DB::enableQueryLog();
        try {
            $html = Blade::render('@foreach ($articles as $article)<x-eracms_store-product-display-price :product="$article" type="card" />@endforeach', ['articles' => $articles]);
            foreach ($articles as $article) {
                $article->customer_price;
            }
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertSame($size, substr_count($html, '€ 12,50'));
        $this->assertSame($size, substr_count($html, '€ 8,50'));
        $this->assertCount(1, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "special_prices"')));
    }

    #[Test]
    #[TestWith([true, 'TRADE', 'CUP', true, 30.0, 0])]
    #[TestWith([false, '', 'CUP', true, 30.0, 0])]
    #[TestWith([false, 'TRADE', null, true, 30.0, 0])]
    #[TestWith([false, 'TRADE', '', true, 30.0, 0])]
    #[TestWith([false, 'TRADE', 'MISSING', false, 30.0, 1])]
    #[TestWith([false, 'TRADE', 'CUP', true, 0.0, 1])]
    public function customer_prices_fall_back_to_catalogue_prices_or_accept_a_zero_special_price(bool $guest, string $listCode, ?string $code, bool $matchingPrice, float $expected, int $queryCount): void
    {
        if (! $guest) {
            $this->actingAs(User::factory()->create(['list_code' => $listCode]));
        }
        $product = Product::factory()->make(['code' => $code, 'price' => 30]);
        $variant = ProductVariant::factory()->make(['product_id' => 1, 'code' => $code, 'price' => 30]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => $matchingPrice ? 'CUP' : 'OTHER', 'price' => 0]);

        DB::enableQueryLog();
        try {
            $this->assertSame($expected, $product->customer_price);
            $this->assertSame($expected, $variant->customer_price);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertCount($queryCount, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "special_prices"')));
    }

    #[Test]
    public function customer_prices_are_calculated_once_per_model_instance(): void
    {
        $this->actingAs(User::factory()->create(['list_code' => 'TRADE']));
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);
        $product = Product::factory()->make(['code' => 'CUP', 'price' => 40]);
        $variant = ProductVariant::factory()->make(['product_id' => 1, 'code' => 'CUP', 'price' => 30]);

        $this->assertSame(12.5, $product->customer_price);
        $this->assertSame(12.5, $variant->customer_price);
        $product->code = 'MISSING';
        $variant->code = 'MISSING';
        $this->assertSame(12.5, $product->customer_price);
        $this->assertSame(12.5, $variant->customer_price);
    }

    #[Test]
    #[TestWith(['TRADE', [12.5, 8.5], [25.0, 25.5], 50.5, 1])]
    #[TestWith(['', [40.0, 30.0], [80.0, 90.0], 170.0, 0])]
    public function order_items_and_product_cost_use_customer_prices_without_reloading_the_list(string $listCode, array $prices, array $lineTotals, float $total, int $queryCount): void
    {
        $user = User::factory()->create(['list_code' => $listCode]);
        $this->actingAs($user);
        $cart = $this->createPricedCart($user);
        $address = Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $user->id]);
        $cart->update(['shipping_address_id' => $address->id, 'payment_method_id' => PaymentMethod::factory()->create(['fee' => 0])->id]);

        DB::enableQueryLog();
        try {
            $order = new CreateOrderAction($cart)->execute();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $items = $order->order_items->sortBy('cartitem_id');
        $this->assertSame($prices, $items->pluck('price')->map(fn ($price): float => (float) $price)->values()->all());
        $this->assertSame($prices, $items->pluck('final_price')->map(fn ($price): float => (float) $price)->values()->all());
        $this->assertSame($lineTotals, $items->pluck('total_price')->map(fn ($price): float => (float) $price)->values()->all());
        $this->assertSame([2, 3], $items->pluck('quantity')->values()->all());
        $this->assertSame($total, (float) $order->products_cost);
        $this->assertCount($queryCount, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "special_prices"')));
    }

    #[Test]
    #[TestWith([false, 40.0, 12.5])]
    #[TestWith([true, 30.0, 8.5])]
    public function wishlist_rows_keep_catalogue_prices_while_cart_rows_apply_customer_prices(bool $hasVariant, float $cataloguePrice, float $customerPrice): void
    {
        $this->actingAs(User::factory()->create(['list_code' => 'TRADE']));
        $product = Product::factory()->make(['code' => 'CUP', 'price' => 40]);
        $variant = $hasVariant ? ProductVariant::factory()->make(['product_id' => 1, 'code' => 'CUP-RED', 'price' => 30]) : null;
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP-RED', 'price' => 8.5]);
        $cartItem = CartItem::factory()->make(['cart_id' => 1, 'product_id' => 1])->setRelation('product', $product)->setRelation('variant', $variant);
        $wishlistItem = WishlistItem::factory()->make()->setRelation('product', $product)->setRelation('variant', $variant);

        $this->assertSame($customerPrice, $cartItem->price);
        $this->assertSame($cataloguePrice, (float) $wishlistItem->price);
    }

    #[Test]
    public function each_cart_request_reloads_its_customer_list_without_leaking_between_customers(): void
    {
        $user = User::factory()->create(['list_code' => 'TRADE']);
        $this->actingAs($user);
        $cart = $this->createPricedCart($user);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        $this->assertCartRequestPrices($cart, [12.5, 8.5]);
        SpecialPrice::where('list_code', 'TRADE')->where('product_code', 'CUP')->update(['price' => 18.5]);
        $this->assertCartRequestPrices($cart, [18.5, 8.5]);
        $this->actingAs(User::factory()->create(['list_code' => 'OTHER']));
        $this->assertCartRequestPrices($cart, [40.0, 30.0]);
    }

    private function assertCartRequestPrices(Cart $cart, array $prices): void
    {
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
        $this->assertSame($prices, array_map('floatval', array_column($data['cart_items'], 'price')));
        $this->assertCount(1, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "special_prices"')));
    }

    private function createPricedCart(User $user): Cart
    {
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'code' => 'CUP', 'price' => 40, 'full_price' => 60,
        ]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'code' => 'CUP-RED', 'price' => 30]);
        $cart = Cart::factory()->create(['user_id' => $user->id]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2, 'created_at' => now()->subMinute()]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 3]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP-RED', 'price' => 8.5]);

        return $cart;
    }

    #[Test]
    public function products_and_variants_apply_the_customer_list_without_changing_catalogue_prices(): void
    {
        $this->actingAs(User::factory()->create(['list_code' => 'TRADE']));
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'code' => 'CUP', 'price' => 40, 'full_price' => 60,
        ]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'code' => 'CUP-RED', 'price' => 30]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP-RED', 'price' => 8.5]);
        SpecialPrice::create(['list_code' => 'OTHER', 'product_code' => 'CUP', 'price' => 1]);

        $this->assertSame(12.5, $product->customer_price);
        $this->assertSame(8.5, $variant->customer_price);
        $this->assertSame(40.0, (float) $product->price);
        $this->assertSame(60.0, (float) $product->full_price);
        $this->assertSame(30.0, (float) $variant->price);
    }
}
