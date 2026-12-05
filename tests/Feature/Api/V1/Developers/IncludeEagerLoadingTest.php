<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Article;
use App\Models\Category;
use App\Models\PriceRule;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * R38. The assertion is on the query count: no assertion on the payload can
 * see an N+1. It guards the growth, not who loads: the JSON:API collection
 * also batches the requested first-level relations it finds missing, so the
 * count can stay flat without the controller's eager loads, and removing those
 * does not necessarily fail here. What fails is any relation read per record
 * that no batch covers.
 */
class IncludeEagerLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    private function publishProjects(int $count): void
    {
        $tag = Tag::factory()->create();

        foreach (range(1, $count) as $i) {
            Project::factory()->create(['is_active' => 1, 'sort' => $i])->tags()->attach($tag);
        }
    }

    private function publishArticles(int $count): void
    {
        Article::factory()->count($count)->create(['is_active' => 1]);
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->getJson($url)->assertStatus(200);

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    #[Test]
    public function including_a_relationship_costs_the_same_for_2_records_as_for_10(): void
    {
        $this->publishProjects(2);
        $small = $this->countQueries('/api/v1/projects?include=tags');

        Project::query()->delete();
        $this->publishProjects(10);
        $large = $this->countQueries('/api/v1/projects?include=tags');

        $this->assertSame(
            $small,
            $large,
            "Query count grew with the number of records: {$small} for 2, {$large} for 10."
        );
    }

    #[Test]
    public function a_relationship_that_was_not_requested_is_not_loaded(): void
    {
        $this->publishProjects(3);

        $this->assertLessThan(
            $this->countQueries('/api/v1/projects?include=tags'),
            $this->countQueries('/api/v1/projects'),
            'Without ?include= the relationship must not be paid for.'
        );
    }

    #[Test]
    public function an_undeclared_relationship_is_never_eager_loaded(): void
    {
        $this->publishProjects(3);

        // `category` exists on the model but is not declared in $relationships:
        // the include is raw user input and must not reach with().
        $plain = $this->countQueries('/api/v1/projects');
        $forged = $this->countQueries('/api/v1/projects?include=category');

        $this->assertSame($plain, $forged);
    }

    #[Test]
    public function a_nested_include_does_not_load_relations_of_the_included_resource(): void
    {
        $this->publishProjects(3);

        $root = $this->countQueries('/api/v1/projects?include=tags');
        $nested = $this->countQueries('/api/v1/projects?include=tags.news');

        $this->assertSame(
            $root,
            $nested,
            'Nested includes must be inert and must not load Tag::news.'
        );
    }

    #[Test]
    public function including_article_children_costs_the_same_for_2_records_as_for_10(): void
    {
        $this->publishArticles(2);
        $small = $this->countQueries('/api/v1/articles?include=children');

        Article::query()->delete();
        $this->publishArticles(10);
        $large = $this->countQueries('/api/v1/articles?include=children');

        $this->assertSame(
            $small,
            $large,
            "Query count grew with the number of articles: {$small} for 2, {$large} for 10."
        );
    }

    #[Test]
    public function including_product_category_costs_the_same_for_2_records_as_for_10(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(2)->create(['category_id' => $category->id]);
        $small = $this->countQueries('/api/v1/product?include=category');

        Product::query()->delete();
        Product::factory()->count(10)->create(['category_id' => $category->id]);
        $large = $this->countQueries('/api/v1/product?include=category');

        $this->assertSame(
            $small,
            $large,
            "Query count grew with the number of products: {$small} for 2, {$large} for 10."
        );
    }

    /**
     * Each product carries a Price Rule and two variants combining two attributes of two
     * groups, so every relation the variant payload reads (combinations, groups, group
     * types, the customer price list, the Price Rule badge) is exercised per record.
     */
    #[Test]
    public function including_product_variants_costs_the_same_for_2_records_as_for_10(): void
    {
        Sanctum::actingAs(User::factory()->create(['list_code' => 'TRADE']));
        $this->createAttributeGroupType();
        $attributes = [
            $this->createAttribute(['en' => 'Red'], $this->createAttributeGroup(['en' => 'Colour'], 1)),
            $this->createAttribute(['en' => 'Large'], $this->createAttributeGroup(['en' => 'Size'], 2)),
        ];

        $this->publishProductsWithVariants(2, $attributes);
        $small = $this->countQueries('/api/v1/product?include=variants');

        Product::query()->delete();
        $this->publishProductsWithVariants(10, $attributes);
        $large = $this->countQueries('/api/v1/product?include=variants');

        $this->assertSame(
            $small,
            $large,
            "Query count grew with the number of products: {$small} for 2, {$large} for 10."
        );
    }

    #[Test]
    public function listing_products_with_their_price_rule_badge_costs_the_same_for_2_records_as_for_10(): void
    {
        $this->publishProductsWithVariants(2, []);
        $small = $this->countQueries('/api/v1/product');

        Product::query()->delete();
        $this->publishProductsWithVariants(10, []);
        $large = $this->countQueries('/api/v1/product');

        $this->assertSame(
            $small,
            $large,
            "Query count grew with the number of products: {$small} for 2, {$large} for 10."
        );
    }

    /**
     * @param  list<ProductAttribute>  $attributes
     */
    private function publishProductsWithVariants(int $count, array $attributes): void
    {
        foreach (range(1, $count) as $i) {
            $product = Product::factory()->create(['code' => "P{$count}-{$i}"]);
            PriceRule::factory()->create(['code' => $product->code, 'type' => PriceRule::THREE_FOR_TWO]);
            foreach (['A', 'B'] as $suffix) {
                ProductVariant::factory()->for($product)->create(['code' => "{$product->code}-{$suffix}"])
                    ->combinations()->attach(array_map(fn (ProductAttribute $attribute): int => $attribute->id, $attributes));
            }
        }
    }
}
