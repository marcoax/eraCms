<?php

namespace Tests\Unit;

use App\eraCms\Domain\Product\Facades\ProductManager;
use App\eraCms\Domain\Product\Facades\ProductVariantManager;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\ProductVariant;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ProductVariantManagerTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;

    #[Test]
    public function it_is_possible_to_fetch_product_variants()
    {
        $product = $this->createProduct(['price' => 20]);
        $product->variants()->create(['price' => $product->price, 'quantity' => 0, 'is_active' => 1]);
        $product->variants()->create(['price' => $product->price, 'quantity' => 0, 'is_active' => 1]);
        $variants = ProductVariantManager::for($product)->getVariants();
        $this->assertCount(2, $variants);
    }

    #[Test]
    public function storefront_omits_inactive_variants_and_their_attributes_but_shows_unavailable_active_variants(): void
    {
        $product = $this->createProduct();
        $this->createAttributeGroupType();
        $group = $this->createAttributeGroup(['en' => 'Colour'], 0);
        $visible = $this->createAttribute(['en' => 'Red'], $group);
        $hidden = $this->createAttribute(['en' => 'Green'], $group);
        $variants = ProductVariant::factory()->for($product)->count(4)->sequence(
            ['is_active' => false, 'is_default' => true, 'quantity' => 5],
            ['quantity' => 5, 'sort' => 1],
            ['quantity' => 5, 'available_for_order' => false, 'sort' => 2],
            ['quantity' => 0, 'sort' => 3],
        )->create();
        foreach ($variants as $index => $variant) {
            $variant->saveCombination([$index === 0 ? $hidden->id : $visible->id]);
        }

        $manager = ProductManager::for($product);
        $storefront = $manager->getDetailedProductInformation(forStorefront: true)['combinations'];

        $this->assertTrue($storefront['has_variants']);
        $this->assertSame($variants->skip(1)->values()->modelKeys(), array_column($storefront['variants'], 'id'));
        $this->assertSame([true, false, false], array_column($storefront['variants'], 'is_orderable'));
        $this->assertSame([$visible->id], array_column($storefront['groups'][0]['attributes'], 'id'));
        $this->assertCount(4, $manager->getDetailedProductInformation()['combinations']['variants']);
        $this->assertCount(4, $manager->getVariants());
    }

    #[Test]
    #[TestWith(['', 30.125], 'catalogue price')]
    #[TestWith(['TST', 1.235], 'price list')]
    public function storefront_and_cart_use_the_same_variant_customer_price(string $listCode, float $expected): void
    {
        $variant = ProductVariant::factory()->create(['price' => 30.125, 'quantity' => 10]);
        SpecialPrice::create(['product_code' => $variant->code, 'list_code' => 'TST', 'price' => 1.235]);
        $this->actingAs(User::factory()->create(['list_code' => $listCode]));

        $manager = ProductManager::for($variant->product);
        $storefront = $manager->getDetailedProductInformation(forStorefront: true)['combinations'];
        $cart = StoreHelper::cartItemAdd(['product_id' => $variant->product_id, 'product_variant_id' => $variant->id])['cart'];

        $this->assertSame($expected, $storefront['variants'][0]['price']);
        $this->assertSame($expected, $cart->cart_items()->sole()->price);
        $this->assertSame(30.125, (float) $manager->getVariants()[0]['price']);
    }

    #[Test]
    public function storefront_distinguishes_hidden_variants_from_a_product_without_variants(): void
    {
        $hidden = ProductVariant::factory()->create(['is_active' => false]);
        $plain = $this->createProduct();

        $combinations = ProductManager::for($hidden->product)->getDetailedProductInformation(forStorefront: true)['combinations'];
        $plainCombinations = ProductManager::for($plain)->getDetailedProductInformation(forStorefront: true)['combinations'];

        $this->assertSame(['groups' => [], 'variants' => [], 'has_variants' => true], $combinations);
        $this->assertSame(['groups' => [], 'variants' => [], 'has_variants' => false], $plainCombinations);
    }

    #[Test]
    public function it_serves_variant_availability_as_an_iso_calendar_date_or_null(): void
    {
        $product = $this->createProduct(['price' => 20]);
        $product->variants()->create([
            'code' => 'DATED',
            'price' => $product->price,
            'available_at' => '2026-03-04',
        ]);
        $product->variants()->create([
            'code' => 'UNDATED',
            'price' => $product->price,
            'available_at' => null,
        ]);

        $variants = collect(ProductVariantManager::for($product)->getVariants())->keyBy('code');

        $this->assertSame('2026-03-04', $variants->get('DATED')['available_at']);
        $this->assertNull($variants->get('UNDATED')['available_at']);
    }

    #[Test]
    public function it_is_not_possible_to_fetch_product_variants_when_no_product_is_specified()
    {
        $this->expectException(\RuntimeException::class);
        ProductVariantManager::getVariants();
    }

    #[Test]
    public function it_is_possible_to_fetch_product_variant_combinations_in_default_position_order()
    {
        $product = $this->createProduct(['price' => 20]);

        $attributeGroupFirst = $this->createAttributeGroup(['en' => 'first group', 'it' => 'primo gruppo'], 20);
        $attributeGroupSecond = $this->createAttributeGroup(['en' => 'second group', 'it' => 'secondo gruppo'], 10);
        $attributeGroupThird = $this->createAttributeGroup(['en' => 'third group', 'it' => 'terzo gruppo'], 30);
        $attributeFirst = $this->createAttribute(['en' => 'first attribute', 'it' => 'primo attributo'], $attributeGroupFirst, '#FFF');
        $attributeFirstDuplicate = $this->createAttribute(['en' => 'first attribute 2', 'it' => 'primo attributo 2'], $attributeGroupFirst, '#000000');
        $attributeSecond = $this->createAttribute(['en' => 'second attribute', 'it' => 'secondo attributo'], $attributeGroupSecond);
        $attributeThird = $this->createAttribute(['en' => 'third attribute', 'it' => 'terzo attributo'], $attributeGroupThird);

        $variant = $product->variants()->create(['price' => $product->price, 'quantity' => 0, 'is_active' => 1]);
        $variant->saveCombination([$attributeThird->id, $attributeSecond->id, $attributeFirstDuplicate->id]);

        $this->assertEquals('3_2_4', $variant->combination_path);
    }

    #[Test]
    public function it_is_possible_to_fetch_product_attribute_groups()
    {
        $product = $this->createProduct(['price' => 20]);
        $this->createAttributeGroupType();

        $attributeGroupFirst = $this->createAttributeGroup(['en' => 'first group', 'it' => 'primo gruppo'], 20);
        $attributeGroupSecond = $this->createAttributeGroup(['en' => 'second group', 'it' => 'secondo gruppo'], 10);
        $attributeFirst = $this->createAttribute(['en' => 'first attribute', 'it' => 'primo attributo'], $attributeGroupFirst, '#FFF');
        $attributeSecond = $this->createAttribute(['en' => 'second attribute', 'it' => 'secondo attributo'], $attributeGroupSecond);

        $variant = $product->variants()->create(['price' => $product->price, 'quantity' => 0, 'is_active' => 1]);
        $variant->saveCombination([$attributeSecond->id, $attributeFirst->id]);
        $variants = ProductVariantManager::for($product)->getAttributeGroups('en');

        $this->assertEquals('second group', data_get($variants, '0.label'));
        $this->assertEquals('first group', data_get($variants, '1.label'));
        $this->assertEquals('second attribute', data_get($variants, '0.attributes.0.name'));
        $this->assertEquals('first attribute', data_get($variants, '1.attributes.0.name'));

        $this->assertDatabaseCount('product_variants', 1);
    }

    #[Test]
    public function it_is_not_possible_to_fetch_product_attribute_groups_when_no_product_is_specified()
    {
        $this->expectException(\RuntimeException::class);
        ProductVariantManager::getAttributeGroups();
    }

    #[Test]
    public function it_is_possible_to_fetch_product_variants_positioned_by_default_attribute()
    {
        $product = $this->createProduct(['price' => 20]);
        $product->variants()->create(['price' => $product->price]);
        $product->variants()->create(['price' => $product->price]);
        $product->variants()->create(['price' => $product->price, 'is_default' => 1]);

        $variants = $product->variantsSortedByDefault()->get();

        $this->assertEquals(1, data_get($variants, '0.is_default'));
    }
}
