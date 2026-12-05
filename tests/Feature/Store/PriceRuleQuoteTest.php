<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Country;
use App\Models\Discount;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\PriceRule;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShipmentMethod;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PriceRuleQuoteTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Cart $cart;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.store.vat.apply' => false]);
        $this->customer = User::factory()->create();
        $this->actingAs($this->customer);
        $this->cart = Cart::factory()->create(['user_id' => $this->customer->id]);
    }

    #[Test]
    #[TestWith([4, 40.0])]
    #[TestWith([5, 45.0])]
    #[TestWith([9, 81.0])]
    #[TestWith([10, 80.0])]
    #[TestWith([100, 800.0])]
    public function a_quantity_tier_takes_its_percentage_off_within_its_inclusive_range(int $quantity, float $products): void
    {
        $product = $this->product(price: 10);
        $this->tier($product, from: 5, to: 9, percent: 10);
        $this->tier($product, from: 10, to: null, percent: 20);
        $this->addToCart($product, $quantity);

        $this->assertSame($products, $this->cart->quote()->products);
    }

    #[Test]
    public function a_quantity_tier_counts_the_variants_of_the_product_together(): void
    {
        $product = $this->product(price: 10);
        $this->tier($product, from: 6, to: null, percent: 25);
        $this->addToCart($product, 3, $this->variant($product, price: 10)->id);
        $this->addToCart($product, 3, $this->variant($product, price: 20)->id);

        $this->assertSame(67.5, $this->cart->quote()->products);
    }

    #[Test]
    public function a_three_for_two_frees_the_cheapest_pieces_across_variants(): void
    {
        $product = $this->product(price: 50);
        $this->threeForTwo($product);
        $this->addToCart($product, 5, $this->variant($product, price: 30)->id);
        $this->addToCart($product, 1, $this->variant($product, price: 10)->id);

        $this->assertSame(120.0, $this->cart->quote()->products);
    }

    #[Test]
    public function an_inactive_rule_takes_nothing_off(): void
    {
        $tiered = $this->product(price: 10);
        $this->tier($tiered, from: 1, to: null, percent: 50, active: false);
        $this->addToCart($tiered, 3);
        $bundled = $this->product(price: 20);
        $this->threeForTwo($bundled, active: false);
        $this->addToCart($bundled, 3);

        $this->assertSame(90.0, $this->cart->quote()->products);
    }

    #[Test]
    public function a_quantity_tier_applies_on_top_of_the_customer_price_list(): void
    {
        $this->customer->update(['list_code' => 'TRADE']);
        $product = $this->product(price: 10);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => $product->code, 'price' => 8]);
        $this->tier($product, from: 1, to: null, percent: 50);
        $this->addToCart($product, 2);

        $this->assertSame(8.0, $this->cart->quote()->products);
    }

    #[Test]
    public function a_percent_coupon_applies_on_the_discounted_products(): void
    {
        $product = $this->product(price: 10);
        $this->tier($product, from: 10, to: null, percent: 20);
        $this->addToCart($product, 10);
        $this->cart->addDiscount(Discount::factory()->create(['type' => Discount::PERCENT, 'amount' => 10])->code);

        $quote = $this->cart->quote();

        $this->assertSame(80.0, $quote->products);
        $this->assertSame(8.0, $quote->discount);
        $this->assertSame(72.0, $quote->total);
    }

    #[Test]
    public function an_amount_coupon_is_capped_to_the_discounted_products(): void
    {
        $product = $this->product(price: 10);
        $this->threeForTwo($product);
        $this->addToCart($product, 3);
        $this->cart->addDiscount(Discount::factory()->create(['type' => Discount::AMOUNT, 'amount' => 25])->code);

        $this->assertSame(20.0, $this->cart->quote()->discount);
    }

    #[Test]
    public function the_free_shipping_threshold_measures_the_discounted_products(): void
    {
        $product = $this->product(price: 10);
        $this->tier($product, from: 10, to: null, percent: 20);
        $this->addToCart($product, 10);
        $this->cart->addShippingMethod(ShipmentMethod::factory()->create(['fee' => 7.5, 'free_shipping_from' => 90])->id);

        $this->assertSame(7.5, $this->cart->quote()->shipping);
    }

    #[Test]
    public function the_minimum_order_measures_the_discounted_products(): void
    {
        config(['eraCms.store.has_min_order_amount' => true, 'eraCms.store.min_order_amount' => 90]);
        $product = $this->product(price: 10);
        $this->tier($product, from: 10, to: null, percent: 20);
        $this->addToCart($product, 10);

        $this->assertFalse($this->cart->is_placeable);
    }

    #[Test]
    #[TestWith([1])]
    #[TestWith([3])]
    public function the_price_rules_load_with_the_cart_products_in_one_query(int $products): void
    {
        for ($index = 0; $index < $products; $index++) {
            $product = $this->product(price: 10);
            $this->tier($product, from: 2, to: null, percent: 10);
            $this->addToCart($product, 2);
        }

        Model::automaticallyEagerLoadRelationships(false);
        DB::enableQueryLog();
        try {
            $quote = Cart::find($this->cart->id)->quote();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
            Model::automaticallyEagerLoadRelationships();
        }

        $this->assertSame(18.0 * $products, $quote->products);
        $this->assertCount(1, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "price_rules"')));
    }

    #[Test]
    public function the_order_lines_record_the_customer_price_the_line_reduction_and_the_discounted_total(): void
    {
        $product = $this->product(price: 50);
        $this->threeForTwo($product);
        $expensive = $this->addToCart($product, 5, $this->variant($product, price: 30)->id);
        $cheap = $this->addToCart($product, 1, $this->variant($product, price: 10)->id);
        $this->readyForPlacement();

        $order = new CreateOrderAction($this->cart)->execute();

        $lines = $order->order_items->keyBy('cartitem_id');
        $this->assertLine([30, 5, 30, 120, 24], $lines[$expensive->id]);
        $this->assertLine([10, 1, 10, 0, 0], $lines[$cheap->id]);
        $this->assertEquals(120, $order->products_cost);
        $this->assertEquals(120, $order->total_cost);
    }

    #[Test]
    public function the_products_cost_is_the_sum_of_the_rounded_order_lines(): void
    {
        foreach (range(1, 3) as $line) {
            $this->addToCart($this->product(price: 0.335), 1);
        }
        $this->readyForPlacement();

        $order = new CreateOrderAction($this->cart)->execute();

        $this->assertEquals(1.02, $order->products_cost);
        $this->assertEquals($order->order_items->sum('total_price'), $order->products_cost);
    }

    #[Test]
    public function the_order_lines_record_the_label_of_the_rule_that_reduced_them(): void
    {
        $bundled = $this->product(price: 10);
        $this->threeForTwo($bundled);
        $fourPieces = $this->addToCart($bundled, 4);
        $variants = $this->product(price: 50);
        $this->threeForTwo($variants);
        $expensive = $this->addToCart($variants, 2, $this->variant($variants, price: 30)->id);
        $freeVariant = $this->addToCart($variants, 1, $this->variant($variants, price: 10)->id);
        $tiered = $this->product(price: 10);
        $this->tier($tiered, from: 5, to: null, percent: 22);
        $tier = $this->addToCart($tiered, 5);
        $plain = $this->addToCart($this->product(price: 10), 1);
        $this->readyForPlacement();

        $order = new CreateOrderAction($this->cart)->execute();

        $labels = $order->order_items->keyBy('cartitem_id')->map->reduction_label;
        $this->assertSame('3x2', $labels[$fourPieces->id]);
        $this->assertSame('3x2', $labels[$freeVariant->id]);
        $this->assertNull($labels[$expensive->id]);
        $this->assertSame('−22%', $labels[$tier->id]);
        $this->assertNull($labels[$plain->id]);
    }

    #[Test]
    public function the_checkout_summary_shows_a_discounted_line_with_its_rule_and_both_totals(): void
    {
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        $tiered = $this->product(price: 10);
        $this->tier($tiered, from: 5, to: null, percent: 22);
        $this->addToCart($tiered, 5);
        $this->readyForPlacement();

        $response = $this->withSession(['cart' => $this->cart->id])->get(route('store.cart.step_1'));

        $response->assertSeeInOrder(['€ 10,00', 'x 5', '−22%', '<s ', '€ 50,00', '</s>', '€ 39,00'], false);
    }

    /**
     * @param  array{float, int, float, float, float}  $expected  price, quantity, reduction_amount, total_price, final_price
     */
    private function assertLine(array $expected, OrderItem $line): void
    {
        $this->assertEquals($expected, [$line->price, $line->quantity, $line->reduction_amount, $line->total_price, $line->final_price]);
    }

    private function readyForPlacement(): void
    {
        $address = Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $this->customer->id]);
        $this->cart->update([
            'shipping_address_id' => $address->id,
            'payment_method_id' => PaymentMethod::factory()->create(['fee' => 0])->id,
        ]);
    }

    private function product(float $price): Product
    {
        return Product::factory()->create(['code' => 'P'.fake()->unique()->randomNumber(6), 'price' => $price]);
    }

    private function tier(Product $product, int $from, ?int $to, float $percent, bool $active = true): PriceRule
    {
        return PriceRule::factory()->create([
            'code' => $product->code,
            'type' => PriceRule::QUANTITY_TIER,
            'from_quantity' => $from,
            'to_quantity' => $to,
            'amount' => $percent,
            'is_active' => $active,
        ]);
    }

    private function threeForTwo(Product $product, bool $active = true): PriceRule
    {
        return PriceRule::factory()->create(['code' => $product->code, 'type' => PriceRule::THREE_FOR_TWO, 'is_active' => $active]);
    }

    private function variant(Product $product, float $price): ProductVariant
    {
        return ProductVariant::factory()->create(['product_id' => $product->id, 'code' => 'V'.fake()->unique()->randomNumber(6), 'price' => $price]);
    }

    private function addToCart(Product $product, int $quantity, ?int $variantId = null): CartItem
    {
        return CartItem::factory()->create([
            'cart_id' => $this->cart->id,
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'quantity' => $quantity,
        ]);
    }
}
