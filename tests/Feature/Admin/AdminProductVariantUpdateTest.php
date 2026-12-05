<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminProductVariantUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();
    }

    public function test_submitted_variants_are_updated_with_their_new_values(): void
    {
        $product = $this->productWithVariants(2);
        [$first, $second] = $product->variants->all();

        $this->updateProduct($product, [
            $first->id => ['price' => '11.50', 'quantity' => '7'],
            $second->id => ['price' => '22.50', 'quantity' => '9'],
        ])->assertStatus(302);

        $this->assertDatabaseHas('product_variants', ['id' => $first->id, 'price' => 11.50, 'quantity' => 7]);
        $this->assertDatabaseHas('product_variants', ['id' => $second->id, 'price' => 22.50, 'quantity' => 9]);
    }

    public function test_code_and_active_state_of_several_variants_are_saved_together(): void
    {
        $product = $this->productWithVariants(3);
        [$first, $second, $third] = $product->variants->all();
        $third->update(['code' => 'KEEP']);

        $this->updateProduct($product, [
            $first->id => ['code' => 'RED-S', 'is_active' => '0'],
            $second->id => ['code' => '', 'is_active' => '1'],
            $third->id => ['code' => 'KEEP', 'is_active' => '1'],
        ])->assertSessionHasNoErrors()->assertStatus(302);

        $this->assertDatabaseHas('product_variants', ['id' => $first->id, 'code' => 'RED-S', 'is_active' => 0]);
        $this->assertDatabaseHas('product_variants', ['id' => $second->id, 'code' => null, 'is_active' => 1]);
        $this->assertDatabaseHas('product_variants', ['id' => $third->id, 'code' => 'KEEP', 'is_active' => 1]);
    }

    public function test_distinct_numeric_and_alphanumeric_codes_are_saved_without_losing_leading_zeroes(): void
    {
        $product = $this->productWithVariants(3);
        [$first, $second, $third] = $product->variants->all();
        $first->update(['code' => '01']);
        $second->update(['code' => '1']);

        $this->updateProduct($product, [
            $first->id => ['code' => '01'],
            $second->id => ['code' => '1'],
            $third->id => ['code' => 'ABC-01'],
        ])->assertSessionHasNoErrors()->assertStatus(302);

        $this->assertDatabaseHas('product_variants', ['id' => $first->id, 'code' => '01']);
        $this->assertDatabaseHas('product_variants', ['id' => $second->id, 'code' => '1']);
        $this->assertDatabaseHas('product_variants', ['id' => $third->id, 'code' => 'ABC-01']);
    }

    public function test_a_code_used_by_another_variant_is_rejected_on_its_field_without_partial_updates(): void
    {
        $product = $this->productWithVariants(2);
        [$first, $second] = $product->variants->all();
        $this->productWithVariants(1)->variants->first()->update(['code' => 'TAKEN']);

        $this->updateProduct($product, [
            $first->id => ['code' => 'FREE', 'price' => '99.00'],
            $second->id => ['code' => 'TAKEN'],
        ])->assertSessionHasErrors(["variant.{$second->id}.code" => 'codice della combinazione è stato già utilizzato.']);

        $this->assertDatabaseHas('product_variants', ['id' => $first->id, 'code' => null, 'price' => 1.0]);
    }

    public function test_a_code_repeated_in_the_same_submission_is_rejected_without_partial_updates(): void
    {
        $product = $this->productWithVariants(2);
        [$first, $second] = $product->variants->all();

        $this->updateProduct($product, [
            $first->id => ['code' => 'SAME'],
            $second->id => ['code' => 'SAME'],
        ])->assertSessionHasErrors(["variant.{$first->id}.code", "variant.{$second->id}.code"]);

        $this->assertSame(0, ProductVariant::query()->where('code', 'SAME')->count());
    }

    public function test_an_active_state_other_than_0_or_1_is_rejected(): void
    {
        $product = $this->productWithVariants(1);
        $variant = $product->variants->first();

        $this->updateProduct($product, [$variant->id => ['is_active' => '2']])
            ->assertSessionHasErrors(["variant.{$variant->id}.is_active" => 'stato della combinazione selezionato non è valido.']);

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'is_active' => 1]);
    }

    public function test_the_variant_lookup_is_a_single_query_whatever_the_number_of_variants(): void
    {
        $this->assertSame(1, $this->countVariantReads(2));
        $this->assertSame(1, $this->countVariantReads(6));
    }

    public function test_a_variant_of_another_product_is_rejected_without_partial_updates(): void
    {
        $product = $this->productWithVariants(1);
        $foreign = $this->productWithVariants(1);
        $own = $product->variants->first();

        $this->updateProduct($product, [
            $own->id => ['price' => '99.00'],
            $foreign->variants->first()->id => ['price' => '99.00'],
        ])->assertStatus(404);

        $this->assertDatabaseHas('product_variants', ['id' => $own->id, 'price' => 1.0]);
        $this->assertDatabaseHas('product_variants', ['id' => $foreign->variants->first()->id, 'price' => 1.0]);
    }

    public function test_an_unknown_variant_identifier_is_rejected_without_partial_updates(): void
    {
        $product = $this->productWithVariants(1);
        $own = $product->variants->first();

        $this->updateProduct($product, [
            $own->id => ['price' => '99.00'],
            999999 => ['price' => '99.00'],
        ])->assertStatus(404);

        $this->assertDatabaseHas('product_variants', ['id' => $own->id, 'price' => 1.0]);
    }

    /**
     * The number of reads on product_variants while updating a product with the given
     * number of variants: the writes are one per variant by definition, the reads are
     * what must stay flat.
     */
    private function countVariantReads(int $variantCount): int
    {
        $product = $this->productWithVariants($variantCount);
        $payload = $product->variants->mapWithKeys(
            fn (ProductVariant $variant): array => [$variant->id => ['price' => '5.00']]
        )->all();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->updateProduct($product, $payload)->assertStatus(302);
        $reads = collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_starts_with($query['query'], 'select') && str_contains($query['query'], 'product_variants'))
            ->count();
        DB::disableQueryLog();

        return $reads;
    }

    /**
     * @param  array<int,array<string,string>>  $variants
     */
    private function updateProduct(Product $product, array $variants): TestResponse
    {
        return $this->post(route('admin_update', ['section' => 'products', 'id' => $product->id]), [
            'code' => $product->code,
            'title' => $product->title,
            'price' => (string) $product->price,
            'category_id' => $product->category_id,
            'quantity' => 10,
            'quantity_step' => 1,
            'min_quantity' => 1,
            'variant' => $variants,
        ]);
    }

    /**
     * @return Product&object{variants: Collection<int,ProductVariant>}
     */
    private function productWithVariants(int $count): Product
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'price' => 1]);

        for ($i = 0; $i < $count; $i++) {
            $product->variants()->create(['price' => 1, 'quantity' => 1, 'is_active' => 1]);
        }

        return $product->load('variants');
    }

    private function signIn(): void
    {
        $user = AdminUser::factory()->create(['locale' => 'it']);
        $user->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));
        $this->actingAs($user, 'admin');
    }
}
