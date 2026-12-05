<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Category\CategoryViewModel;
use App\eraCms\Domain\Product\ProductViewModel;
use App\Models\Category;
use App\Models\PriceRule;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PriceRuleBadgeTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('it');
        $this->category = Category::factory()->create();
    }

    #[Test]
    public function the_category_page_shows_the_compact_badge_of_the_active_rules_only(): void
    {
        $threeForTwo = $this->product('Product with 3x2');
        $this->threeForTwo($threeForTwo);
        $tiered = $this->product('Product with tiers');
        $this->tier($tiered, from: 10, to: null, percent: 22);
        $this->tier($tiered, from: 5, to: 9, percent: 10);
        $inactive = $this->product('Product with an inactive rule');
        $this->threeForTwo($inactive, active: false);

        $html = $this->categoryPage();

        $this->assertSame(1, substr_count($html, 'data-price-rule-badge>3x2<'));
        $this->assertSame(1, substr_count($html, 'data-price-rule-badge>sconti quantità<'));
        $this->assertStringNotContainsString('pezzi', $html);
    }

    #[Test]
    public function the_product_page_lists_the_active_quantity_tiers_ordered_by_from(): void
    {
        $product = $this->product('Product with tiers');
        $this->tier($product, from: 50, to: null, percent: 30);
        $this->tier($product, from: 10, to: 49, percent: 22.5);
        $this->tier($product, from: 2, to: 9, percent: 5, active: false);

        $html = $this->productPage($product);

        $this->assertMatchesRegularExpression('/da 10 a 49 pezzi −22,5%.*da 50 pezzi −30%/s', $html);
        $this->assertStringNotContainsString('da 2 a 9 pezzi', $html);
        $this->assertStringNotContainsString('data-price-rule-badge', $html);
    }

    #[Test]
    public function a_tier_shows_the_same_percentage_on_the_product_page_and_on_a_discounted_line(): void
    {
        $product = $this->product('Product with tiers');
        $tier = $this->tier($product, from: 10, to: null, percent: 22.26);

        $this->assertStringContainsString('da 10 pezzi −22,3%', $this->productPage($product));
        $this->assertSame('−22,3%', $tier->fresh()->reduction_label);
    }

    #[Test]
    public function the_product_page_shows_the_three_for_two_badge_of_an_active_rule_only(): void
    {
        $active = $this->product('Product with 3x2');
        $this->threeForTwo($active);
        $inactive = $this->product('Product with an inactive 3x2');
        $this->threeForTwo($inactive, active: false);

        $this->assertStringContainsString('data-price-rule-badge>3x2<', $this->productPage($active));
        $this->assertStringNotContainsString('3x2', $this->productPage($inactive));
    }

    #[Test]
    public function the_category_page_loads_the_rules_of_all_its_products_in_one_query(): void
    {
        foreach (range(1, 3) as $index) {
            $this->threeForTwo($this->product('Product '.$index));
        }

        $queries = $this->priceRuleQueries(fn (): string => $this->categoryPage());

        $this->assertSame(1, $queries);
    }

    #[Test]
    public function the_search_results_expose_the_compact_badge_of_the_active_rules_only(): void
    {
        $this->refreshApplicationForWebsiteUri('/it/api/catalogue?word=Product');
        $this->threeForTwo($this->product('Product with 3x2'));
        $this->tier($this->product('Product with tiers'), from: 10, to: 49, percent: 22);
        $this->tier($this->product('Product with an inactive rule'), from: 10, to: null, percent: 22, active: false);

        $response = $this->getJson('/it/api/catalogue?word=Product');

        $badges = array_column($response->assertOk()->json('data'), 'price_rule_badge', 'title');
        $this->assertSame([
            'Product with 3x2' => '3x2',
            'Product with tiers' => 'sconti quantità',
            'Product with an inactive rule' => null,
        ], $badges);
    }

    #[Test]
    public function the_search_results_load_the_rules_of_all_their_products_in_one_query(): void
    {
        $this->refreshApplicationForWebsiteUri('/it/api/catalogue');
        foreach (range(1, 3) as $index) {
            $this->threeForTwo($this->product('Product '.$index));
        }

        $queries = $this->priceRuleQueries(fn (): string => $this->getJson('/it/api/catalogue')->getContent(), badge: '"price_rule_badge":"3x2"');

        $this->assertSame(1, $queries);
    }

    #[Test]
    public function the_latest_products_load_the_rules_of_all_their_products_in_one_query(): void
    {
        foreach (range(1, 3) as $index) {
            $this->threeForTwo($this->product('Product '.$index));
        }

        $queries = $this->priceRuleQueries(fn (): string => Blade::render('<x-website.products.latest />'));

        $this->assertSame(1, $queries);
    }

    /**
     * Automatic eager loading is off while measuring: the list must load the rules itself.
     * Lazy loading is allowed so that the other relations of the card do not throw; only
     * the price_rules queries are counted, once the three badges are in the output.
     *
     * @param  callable(): string  $render
     */
    private function priceRuleQueries(callable $render, string $badge = 'data-price-rule-badge>3x2<'): int
    {
        Model::automaticallyEagerLoadRelationships(false);
        Model::preventLazyLoading(false);
        DB::enableQueryLog();
        try {
            $output = $render();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
            Model::automaticallyEagerLoadRelationships();
            Model::preventLazyLoading();
        }
        $this->assertSame(3, substr_count($output, $badge));

        return count(array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "price_rules"')));
    }

    /**
     * The cards of the category page, rendered from the products its view model loads.
     * The whole page is not rendered: its layout needs the shop-banner widget and the menu.
     */
    private function categoryPage(): string
    {
        $products = new CategoryViewModel()->show($this->category->slug)->getData()['products'];

        return Blade::render('@foreach ($products as $product)<x-website.products.item :product="$product" />@endforeach', ['products' => $products]);
    }

    /**
     * The Price Rule block the product page passes to the product card, for the product its view model loads.
     */
    private function productPage(Product $product): string
    {
        $product = new ProductViewModel()->show($product->slug)->getData()['product'];

        return Blade::render('<x-website.products.price-rules :product="$product" />', ['product' => $product]);
    }

    private function product(string $title): Product
    {
        return Product::factory()->create([
            'category_id' => $this->category->id,
            'code' => 'P'.fake()->unique()->randomNumber(6),
            'title' => $title,
        ]);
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
}
