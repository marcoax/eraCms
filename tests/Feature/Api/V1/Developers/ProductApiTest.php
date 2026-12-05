<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Category;
use App\Models\PriceRule;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private const array PRODUCT_ATTRIBUTES = [
        'title', 'subtitle', 'description', 'display_label', 'slug', 'permalink',
        'seo_title', 'seo_description', 'category_id',
        'code', 'replaced_code', 'ean13', 'upc', 'sort',
        'price', 'full_price', 'is_promo', 'on_sale', 'price_rule_badge',
        'quantity', 'available_for_order', 'available_at', 'is_active',
        'image', 'thumbnail', 'suggest_label', 'min', 'max', 'step',
    ];

    private const array VARIANT_ATTRIBUTES = [
        'code', 'ean13', 'upc', 'quantity', 'is_default', 'is_active', 'available_for_order',
        'available_at', 'sort', 'combination_path', 'combination_label', 'display_label',
        'min', 'max', 'step', 'image', 'price', 'is_orderable', 'variant_attributes',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[Test]
    public function index_returns_a_json_api_document(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson('/api/v1/product');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'products');
        $response->assertJsonPath('data.0.id', (string) $product->id);
        $response->assertJsonPath('meta.locale', app()->getLocale());
        $response->assertJsonPath('data.0.attributes.is_active', true);
    }

    #[Test]
    public function index_serves_category_as_an_include(): void
    {
        Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $response = $this->getJson('/api/v1/product?include=category');

        $response->assertOk();
        $response->assertJsonPath('data.0.relationships.category.data.type', 'categories');
    }

    #[Test]
    public function show_returns_a_single_products_document(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/v1/product/{$product->id}");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('data.type', 'products');
        $response->assertJsonPath('data.id', (string) $product->id);
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('data.attributes.is_active', true);
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/v1/product/{$product->id}?fields[products]=title,price");

        $this->assertSame(['title', 'price'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function list_and_detail_serve_the_same_agreed_attributes(): void
    {
        $product = Product::factory()->create([
            'code' => 'CUP',
            'subtitle' => 'A subtitle',
            'description' => '<p>A description</p>',
            'ean13' => '1234567890123',
            'price' => 40,
            'full_price' => 50,
            'quantity' => 7,
        ]);

        $listed = $this->getJson('/api/v1/product')->assertOk()->json('data.0.attributes');
        $detail = $this->getJson("/api/v1/product/{$product->id}")->assertOk()->json('data.attributes');

        $this->assertSame(self::PRODUCT_ATTRIBUTES, array_keys($detail));
        $this->assertSame($listed, $detail);
        $this->assertSame('A subtitle', $detail['subtitle']);
        $this->assertSame('<p>A description</p>', $detail['description']);
        $this->assertSame($product->title, $detail['display_label']);
        $this->assertSame('1234567890123', $detail['ean13']);
        $this->assertSame('€ 40,00', $detail['price']);
        $this->assertSame('€ 50,00', $detail['full_price']);
        $this->assertSame(7, $detail['quantity']);
    }

    #[Test]
    public function full_price_stays_null_without_a_value(): void
    {
        $product = Product::factory()->create(['full_price' => null]);

        $this->getJson("/api/v1/product/{$product->id}")->assertJsonPath('data.attributes.full_price', null);
    }

    #[Test]
    public function show_serves_the_permalink_without_writing_it(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/v1/product/{$product->id}")->assertOk();

        $this->assertStringEndsWith('/'.$product->slug, $response->json('data.attributes.permalink'));
        $this->assertDatabaseHas('product_translations', ['product_id' => $product->id, 'permalink' => null]);
    }

    #[Test]
    public function list_and_detail_with_variants_write_nothing_to_the_database(): void
    {
        $product = Product::factory()->create(['code' => 'CUP']);
        PriceRule::factory()->create(['code' => 'CUP', 'type' => PriceRule::THREE_FOR_TWO, 'is_active' => true]);
        ProductVariant::factory()->for($product)->create();
        $writes = [];
        DB::listen(function (QueryExecuted $query) use (&$writes): void {
            if (! preg_match('/^\s*select\b/i', $query->sql)) {
                $writes[] = $query->sql;
            }
        });

        $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertOk();
        $this->getJson('/api/v1/product?include=variants')->assertOk();

        $this->assertSame([], $writes);
    }

    #[Test]
    public function the_price_rule_badge_is_served_on_list_and_detail(): void
    {
        $product = Product::factory()->create(['code' => 'CUP']);
        PriceRule::factory()->create(['code' => 'CUP', 'type' => PriceRule::THREE_FOR_TWO, 'is_active' => true]);

        $this->getJson('/api/v1/product')->assertJsonPath('data.0.attributes.price_rule_badge', '3x2');
        $this->getJson("/api/v1/product/{$product->id}")->assertJsonPath('data.attributes.price_rule_badge', '3x2');
    }

    #[Test]
    public function index_and_show_serve_the_same_customer_price(): void
    {
        Sanctum::actingAs(User::factory()->create(['list_code' => 'TRADE']));
        $product = Product::factory()->create(['code' => 'CUP', 'price' => 40]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP', 'price' => 12.5]);

        $this->getJson('/api/v1/product')->assertJsonPath('data.0.attributes.price', '€ 12,50');
        $this->getJson("/api/v1/product/{$product->id}")->assertJsonPath('data.attributes.price', '€ 12,50');
    }

    #[Test]
    public function without_an_include_neither_variants_nor_included_appear(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();

        $this->getJson('/api/v1/product')->assertJsonMissingPath('data.0.relationships')->assertJsonMissingPath('included');
        $this->getJson("/api/v1/product/{$product->id}")->assertJsonMissingPath('data.relationships')->assertJsonMissingPath('included');
    }

    #[Test]
    public function variants_are_the_active_ones_default_first_then_by_sort_then_by_id(): void
    {
        $product = Product::factory()->create();
        $second = ProductVariant::factory()->for($product)->create(['sort' => 2]);
        $tieFirst = ProductVariant::factory()->for($product)->create(['sort' => 1]);
        $tieSecond = ProductVariant::factory()->for($product)->create(['sort' => 1]);
        $default = ProductVariant::factory()->for($product)->create(['sort' => 9, 'is_default' => true]);
        ProductVariant::factory()->for($product)->create(['sort' => 0, 'is_active' => false]);

        $response = $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertOk();

        $expected = array_map('strval', [$default->id, $tieFirst->id, $tieSecond->id, $second->id]);
        $this->assertSame($expected, array_column($response->json('data.relationships.variants.data'), 'id'));
        $this->assertSame(['product_variants'], array_values(array_unique(array_column($response->json('included'), 'type'))));
        $this->assertSame($expected, array_column($response->json('included'), 'id'));
    }

    #[Test]
    public function the_in_memory_variant_order_matches_the_constrained_eager_load_with_null_sort(): void
    {
        $product = Product::factory()->create();
        $zero = ProductVariant::factory()->for($product)->create(['sort' => 0]);
        $unsorted = ProductVariant::factory()->for($product)->create(['sort' => null]);
        $one = ProductVariant::factory()->for($product)->create(['sort' => 1]);

        $constrained = Product::with(['variants' => fn ($variants) => Product::constrainToOrderedActiveVariants($variants)])
            ->findOrFail($product->id)->variants->modelKeys();
        $guarded = Product::with('variants')->findOrFail($product->id)->orderedActiveVariants()->modelKeys();

        $this->assertSame([$unsorted->id, $zero->id, $one->id], $constrained);
        $this->assertSame($constrained, $guarded);
    }

    #[Test]
    public function the_list_gives_each_product_its_own_active_variants(): void
    {
        $first = Product::factory()->create(['sort' => 1]);
        $second = Product::factory()->create(['sort' => 2]);
        $firstVariant = ProductVariant::factory()->for($first)->create();
        $secondVariant = ProductVariant::factory()->for($second)->create();
        ProductVariant::factory()->for($second)->create(['is_active' => false]);

        $response = $this->getJson('/api/v1/product?include=variants')->assertOk();

        $variantIdsByProduct = collect($response->json('data'))->mapWithKeys(fn (array $product): array => [
            $product['id'] => array_column($product['relationships']['variants']['data'], 'id'),
        ])->all();
        $this->assertEquals([
            (string) $first->id => [(string) $firstVariant->id],
            (string) $second->id => [(string) $secondVariant->id],
        ], $variantIdsByProduct);
        $this->assertEqualsCanonicalizing([(string) $firstVariant->id, (string) $secondVariant->id], array_column($response->json('included'), 'id'));
    }

    /**
     * The query count cannot see rows a query hydrates and the resource then drops:
     * counting the models Eloquent builds can. Inactive variants are never hydrated,
     * and the parents are the listed products, not a second copy loaded through
     * `ProductVariant::$with`.
     */
    #[Test]
    public function the_variants_include_hydrates_only_the_active_variants_and_no_extra_product(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();
        ProductVariant::factory()->for($product)->count(2)->create(['is_active' => false]);
        $hydrated = [Product::class => 0, ProductVariant::class => 0];
        foreach (array_keys($hydrated) as $model) {
            Event::listen("eloquent.retrieved: {$model}", function () use (&$hydrated, $model): void {
                $hydrated[$model]++;
            });
        }

        $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertOk();
        $this->getJson('/api/v1/product?include=variants')->assertOk();

        $this->assertSame([Product::class => 2, ProductVariant::class => 2], $hydrated);
    }

    #[Test]
    #[TestWith([['available_for_order' => false]], 'not available for order')]
    #[TestWith([['quantity' => 0]], 'out of stock')]
    public function an_active_variant_that_cannot_be_ordered_stays_with_is_orderable_false(array $state): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create($state);

        $this->getJson("/api/v1/product/{$product->id}?include=variants")
            ->assertOk()
            ->assertJsonCount(1, 'included')
            ->assertJsonPath('included.0.attributes.is_orderable', false);
    }

    #[Test]
    public function deleting_an_attribute_group_in_the_database_preserves_the_remaining_variant_combination(): void
    {
        $this->createAttributeGroupType();
        $colour = $this->createAttributeGroup(['en' => 'Colour'], 1);
        $size = $this->createAttributeGroup(['en' => 'Size'], 2);
        $red = $this->createAttribute(['en' => 'Red'], $colour);
        $large = $this->createAttribute(['en' => 'Large'], $size);
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create();
        $variant->combinations()->attach([$red->id, $large->id]);

        DB::table('product_attribute_groups')->where('id', $colour->id)->delete();

        $this->assertDatabaseMissing('product_attributes', ['id' => $red->id]);
        $this->assertDatabaseMissing('product_attribute_product_variant', ['product_attribute_id' => $red->id]);

        foreach (["/api/v1/product/{$product->id}?include=variants", '/api/v1/product?include=variants'] as $url) {
            $this->getJson($url)->assertOk()
                ->assertJsonPath('included.0.id', (string) $variant->id)
                ->assertJsonPath('included.0.attributes.combination_label', 'Size: Large');
        }
    }

    #[Test]
    public function a_variant_serves_the_agreed_attributes(): void
    {
        config(['eraCms.store.cart.max_quantity' => 300]);
        $this->createAttributeGroupType();
        $colour = $this->createAttributeGroup(['en' => 'Colour'], 1);
        $size = $this->createAttributeGroup(['en' => 'Size'], 2);
        $red = $this->createAttribute(['en' => 'Red'], $colour, '#ff0000');
        $large = $this->createAttribute(['en' => 'Large'], $size);
        $product = Product::factory()->create(['min_quantity' => 2, 'quantity_step' => 2, 'max_quantity' => null]);
        $variant = ProductVariant::factory()->for($product)->create([
            'code' => 'CUP-RED',
            'ean13' => '1234567890123',
            'upc' => '123456789012',
            'quantity' => 5,
            'price' => 30,
            'min_quantity' => 4,
            'available_at' => '2026-08-16',
            'is_default' => true,
            'sort' => 3,
        ]);
        $variant->combinations()->attach([$large->id, $red->id]);

        $response = $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertOk();
        $included = $response->json('included.0');

        $this->assertSame((string) $variant->id, $included['id']);
        $this->assertSame(self::VARIANT_ATTRIBUTES, array_keys($included['attributes']));
        $this->assertArrayNotHasKey('relationships', $included);
        $this->assertSame([
            'code' => 'CUP-RED',
            'ean13' => '1234567890123',
            'upc' => '123456789012',
            'quantity' => 5,
            'is_default' => true,
            'is_active' => true,
            'available_for_order' => true,
            'available_at' => '2026-08-16',
            'sort' => 3,
            'combination_path' => "{$red->id}_{$large->id}",
            'combination_label' => 'Colour: Red - Size: Large',
            'display_label' => "{$product->title} - Colour: Red - Size: Large",
            'min' => 4,
            'max' => 300,
            'step' => 2,
            'image' => null,
            'price' => '€ 30,00',
            'is_orderable' => true,
            'variant_attributes' => [
                ['id' => $red->id, 'name' => 'Red', 'color' => '#ff0000', 'sort' => $red->fresh()->sort, 'group' => ['id' => $colour->id, 'label' => 'Colour', 'type' => 'text', 'sort' => 1]],
                ['id' => $large->id, 'name' => 'Large', 'color' => null, 'sort' => $large->fresh()->sort, 'group' => ['id' => $size->id, 'label' => 'Size', 'type' => 'text', 'sort' => 2]],
            ],
        ], $included['attributes']);
    }

    #[Test]
    public function a_variant_whose_image_file_is_missing_serves_no_image(): void
    {
        $this->fakeImageDisks();
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['image' => 'missing.png']);

        $this->getJson("/api/v1/product/{$product->id}?include=variants")
            ->assertOk()
            ->assertJsonPath('included.0.attributes.image', null);
    }

    #[Test]
    public function a_variant_with_its_image_file_serves_it(): void
    {
        $this->fakeImageDisks();
        $this->putPng('images/productvariants/red.png');
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['image' => 'red.png']);

        $image = $this->getJson("/api/v1/product/{$product->id}?include=variants")
            ->assertOk()
            ->json('included.0.attributes.image');

        $this->assertStringContainsString('red', $image);
    }

    #[Test]
    #[TestWith(['TRADE', '€ 8,50'], 'special price on the variant code')]
    #[TestWith(['RETAIL', '€ 30,00'], 'no special price: catalogue price')]
    public function a_variant_price_follows_the_customer_price_list(string $listCode, string $expected): void
    {
        Sanctum::actingAs(User::factory()->create(['list_code' => $listCode]));
        $product = Product::factory()->create(['code' => 'CUP', 'price' => 40]);
        ProductVariant::factory()->for($product)->create(['code' => 'CUP-RED', 'price' => 30]);
        SpecialPrice::create(['list_code' => 'TRADE', 'product_code' => 'CUP-RED', 'price' => 8.5]);

        $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertJsonPath('included.0.attributes.price', $expected);
        $this->getJson('/api/v1/product?include=variants')->assertJsonPath('included.0.attributes.price', $expected);
    }

    #[Test]
    public function variants_are_a_leaf(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();

        $response = $this->getJson("/api/v1/product/{$product->id}?include=variants.product,variants.combinations")->assertOk();

        $this->assertSame(['product_variants'], array_values(array_unique(array_column($response->json('included'), 'type'))));
        $response->assertJsonMissingPath('included.0.relationships');
    }

    #[Test]
    public function without_the_advanced_product_the_variants_include_is_ignored(): void
    {
        config(['eraCms.store.advanced_product' => false]);
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();

        $this->getJson("/api/v1/product/{$product->id}?include=variants")
            ->assertOk()
            ->assertJsonMissingPath('data.relationships')
            ->assertJsonMissingPath('included');
        $this->getJson('/api/v1/product?include=variants')
            ->assertOk()
            ->assertJsonMissingPath('data.0.relationships')
            ->assertJsonMissingPath('included');
    }

    /** R38: the ignored include must not be loaded either, which no payload assertion can see. */
    #[Test]
    public function without_the_advanced_product_the_variants_include_costs_no_query(): void
    {
        config(['eraCms.store.advanced_product' => false]);
        ProductVariant::factory()->for(Product::factory()->create())->create();

        $this->assertSame(
            $this->countListQueries('/api/v1/product'),
            $this->countListQueries('/api/v1/product?include=variants'),
        );
    }

    #[Test]
    #[TestWith(['variant'])]
    #[TestWith(['combinations?attribute_ids=1'])]
    public function the_removed_variant_and_combination_endpoints_answer_404_as_json_api(string $endpoint): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();

        $this->getJson("/api/v1/product/{$product->id}/{$endpoint}")
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    public function show_hides_unpublished_products(): void
    {
        $product = Product::factory()->create(['is_active' => 0]);

        $this->getJson("/api/v1/product/{$product->id}")->assertNotFound()->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    public function store_hides_products_without_a_code(): void
    {
        $product = Product::factory()->create(['code' => null]);

        $this->setStoreStatus(true);
        $this->getJson('/api/v1/product')->assertJsonMissing(['id' => (string) $product->id]);
        $this->getJson("/api/v1/product/{$product->id}")->assertNotFound();
        $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertNotFound();

        $this->setStoreStatus(false);
        $this->getJson('/api/v1/product')->assertJsonPath('data.0.id', (string) $product->id);
        $this->getJson("/api/v1/product/{$product->id}")->assertOk();
        $this->getJson("/api/v1/product/{$product->id}?include=variants")->assertOk();
    }

    #[Test]
    public function show_hides_products_without_the_negotiated_translation(): void
    {
        $product = Product::factory()->create();

        $this->getJson(
            "/api/v1/product/{$product->id}",
            ['Accept-Language' => 'it'],
        )->assertNotFound();
    }

    #[Test]
    public function index_hides_unpublished_products(): void
    {
        Product::factory()->create(['is_active' => 1]);
        Product::factory()->create(['is_active' => 0]);

        $response = $this->getJson('/api/v1/product');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    #[Test]
    public function non_numeric_ids_answer_404_not_500(): void
    {
        $this->getJson('/api/v1/product/abc')->assertNotFound()->assertJsonPath('errors.0.status', '404');
        $this->getJson('/api/v1/product/abc?include=variants')->assertNotFound();
    }

    #[Test]
    public function show_404s_on_a_missing_product(): void
    {
        $this->getJson('/api/v1/product/999?include=variants')->assertNotFound()->assertJsonPath('errors.0.status', '404');
    }

    #[Test]
    public function index_does_not_write_the_permalink_while_serialising(): void
    {
        Product::factory()->create();

        $this->getJson('/api/v1/product')->assertOk();

        $this->assertDatabaseHas('product_translations', ['permalink' => null]);
    }

    /**
     * The selector data that replaces the removed `/combinations`: every attribute
     * the product's active variants combine, each with its group. Not the endpoint's full
     * result: it could also return groups attached only to inactive variants, which the
     * `variants` include deliberately leaves out.
     */
    #[Test]
    public function variant_attributes_carry_every_group_of_the_active_variants(): void
    {
        $this->createAttributeGroupType();
        $colour = $this->createAttributeGroup(['en' => 'Colour'], 1);
        $product = Product::factory()->create();
        foreach (['Red', 'Blue'] as $name) {
            ProductVariant::factory()->for($product)->create()->combinations()->attach($this->createAttribute(['en' => $name], $colour)->id);
        }

        $served = collect($this->getJson("/api/v1/product/{$product->id}?include=variants")->json('included'))
            ->flatMap(fn (array $variant): array => $variant['attributes']['variant_attributes']);

        $this->assertEqualsCanonicalizing(ProductAttribute::query()->pluck('id')->all(), $served->pluck('id')->all());
        $this->assertSame([$colour->id], $served->pluck('group.id')->unique()->values()->all());
    }

    private function countListQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->getJson($url)->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    /** The placeholder exists, so only the resource can keep a stale filename from serving it. */
    private function fakeImageDisks(): void
    {
        Storage::fake('media');
        Storage::fake('images_cache', ['url' => '/media/images/cache']);
        $this->putPng('images/placeholder.png');
    }

    private function putPng(string $path): void
    {
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($image);
        Storage::disk('media')->put($path, ob_get_clean());
    }
}
