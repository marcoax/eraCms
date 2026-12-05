<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Company;
use App\Models\Country;
use App\Models\Discount;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The `is_unique` field spec marker guards both admin submit paths: the blade
 * form posting to `admin_store` / `admin_update`, and the Vue modal posting to
 * `admin.crud.create` / `admin.crud.update`.
 */
class AdminUniqueFieldValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->getAdminOptionSetUp();
        $admin = AdminUser::factory()->create(['locale' => 'it']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }

    #[Test]
    public function the_blade_form_rejects_a_duplicate_value(): void
    {
        Discount::factory()->create(['code' => 'TAKEN']);

        $this->post(route('admin_store', ['section' => 'discounts']), $this->discountPayload(['code' => 'TAKEN']))
            ->assertSessionHasErrors('code');
    }

    #[Test]
    public function the_blade_form_accepts_a_free_value(): void
    {
        Discount::factory()->create(['code' => 'TAKEN']);

        $this->post(route('admin_store', ['section' => 'discounts']), $this->discountPayload(['code' => 'FREE']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('discounts', ['code' => 'FREE', 'amount' => 10]);
    }

    #[Test]
    public function the_blade_form_lets_a_record_keep_its_own_value(): void
    {
        $discount = Discount::factory()->create(['code' => 'MINE', 'amount' => 10]);

        $this->post(
            route('admin_update', ['section' => 'discounts', 'id' => $discount->id]),
            $this->discountPayload(['code' => 'MINE', 'amount' => 37])
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('discounts', ['id' => $discount->id, 'code' => 'MINE', 'amount' => 37]);
    }

    #[Test]
    public function the_modal_rejects_a_duplicate_value(): void
    {
        Discount::factory()->create(['code' => 'TAKEN']);

        $this->postJson(route('admin.crud.create', ['section' => 'discounts', 'model' => 'Discount']), $this->discountPayload(['code' => 'TAKEN']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    #[Test]
    public function the_modal_accepts_a_free_value(): void
    {
        Discount::factory()->create(['code' => 'TAKEN']);

        $this->postJson(route('admin.crud.create', ['section' => 'discounts', 'model' => 'Discount']), $this->discountPayload(['code' => 'FREE']))
            ->assertSuccessful();

        $this->assertDatabaseHas('discounts', ['code' => 'FREE', 'amount' => 10]);
    }

    #[Test]
    public function the_modal_lets_a_record_keep_its_own_value(): void
    {
        $discount = Discount::factory()->create(['code' => 'MINE', 'amount' => 10]);

        $this->postJson(
            route('admin.crud.update', ['section' => 'discounts', 'model' => 'Discount', 'id' => $discount->id]),
            $this->discountPayload(['code' => 'MINE', 'amount' => 37])
        )->assertSuccessful();

        $this->assertDatabaseHas('discounts', ['id' => $discount->id, 'code' => 'MINE', 'amount' => 37]);
    }

    #[Test]
    public function the_modal_rejects_a_duplicate_country_code(): void
    {
        $this->actingAsSuperUser();
        Country::factory()->create(['iso_code' => 'IT']);

        $this->postJson(route('admin.crud.create', ['section' => 'countries', 'model' => 'Country']), [
            'name' => 'Italia',
            'iso_code' => 'IT',
            'vat' => 22,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('iso_code');
    }

    /**
     * `ProductVariant` declares the marker inside a pipe-delimited string
     * (`nullable|is_unique`) instead of an array of rules.
     */
    #[Test]
    public function the_marker_is_honoured_inside_a_pipe_delimited_string(): void
    {
        $variant = ProductVariant::factory()->create(['code' => 'VAR-TAKEN']);

        $this->postJson(route('admin.crud.create', ['section' => 'productvariants', 'model' => 'ProductVariant']), [
            'product_id' => $variant->product_id,
            'price' => 10,
            'code' => 'VAR-TAKEN',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    #[Test]
    public function a_pipe_delimited_marker_keeps_its_sibling_rules(): void
    {
        $variant = ProductVariant::factory()->create(['code' => 'VAR-TAKEN']);

        $this->postJson(route('admin.crud.create', ['section' => 'productvariants', 'model' => 'ProductVariant']), [
            'product_id' => $variant->product_id,
            'price' => 10,
            'code' => null,
            'quantity' => 10,
            'quantity_step' => 1,
            'min_quantity' => 1,
        ])->assertSuccessful()->assertJsonMissingValidationErrors('code');

        $this->assertDatabaseHas('product_variants', ['product_id' => $variant->product_id, 'price' => 10, 'code' => null]);
    }

    #[Test]
    public function the_admin_can_create_and_update_companies_without_a_code(): void
    {
        $this->postJson(route('admin.crud.create', ['section' => 'companies', 'model' => 'Company']), [
            'title' => 'Sponsor',
            'code' => '',
        ])->assertSuccessful();

        $company = Company::where('title', 'Sponsor')->firstOrFail();
        $this->assertNull($company->code);

        $this->postJson(route('admin.crud.update', ['section' => 'companies', 'model' => 'Company', 'id' => $company->id]), [
            'title' => 'Sponsor updated',
            'code' => '',
        ])->assertSuccessful();
        $this->assertNull($company->fresh()->code);
        $this->assertSame('Sponsor updated', $company->fresh()->title);
    }

    #[Test]
    public function the_admin_can_create_and_update_products_without_a_code(): void
    {
        $payload = [
            'code' => '',
            'title' => 'Display only',
            'price' => 10,
            'category_id' => 1,
            'quantity' => 10,
            'quantity_step' => 1,
            'min_quantity' => 1,
        ];

        $this->postJson(route('admin.crud.create', ['section' => 'products', 'model' => 'Product']), $payload)->assertSuccessful();
        $product = Product::latest('id')->firstOrFail();
        $this->assertNull($product->code);

        $product->update(['code' => 'OLD-CODE']);
        $payload['title'] = 'Display updated';
        $this->postJson(route('admin.crud.update', ['section' => 'products', 'model' => 'Product', 'id' => $product->id]), $payload)
            ->assertSuccessful();
        $this->assertNull($product->fresh()->code);
        $this->assertSame('Display updated', $product->fresh()->title);
    }

    #[Test]
    public function the_product_ean13_is_saved_by_the_admin_form(): void
    {
        $product = Product::factory()->create(['ean13' => null]);

        $this->postJson(route('admin.crud.update', ['section' => 'products', 'model' => 'Product', 'id' => $product->id]), [
            'code' => $product->code,
            'ean13' => '1234567890123',
            'title' => $product->title,
            'price' => 10,
            'category_id' => $product->category_id,
            'quantity' => 10,
            'quantity_step' => 1,
            'min_quantity' => 1,
        ])->assertSuccessful();

        $this->assertSame('1234567890123', $product->fresh()->ean13);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[Test]
    #[DataProvider('uniqueColumns')]
    public function every_unique_column_of_the_admin_is_validated(string $model, string $column, string $value): void
    {
        $this->actingAsSuperUser();
        $existing = $model::factory()->create([$column => $value]);
        $count = $model::count();
        $payload = match ($model) {
            Company::class, Widget::class => ['title' => 'New record', 'code' => 'NEW'],
            PaymentMethod::class => ['title' => 'New method', 'description' => 'New description', 'code' => 'NEW'],
            Product::class => ['title' => 'New product', 'code' => 'NEW', 'price' => 10, 'category_id' => $existing->category_id, 'quantity' => 10, 'quantity_step' => 1, 'min_quantity' => 1],
            ProductVariant::class => ['product_id' => $existing->product_id, 'price' => 10, 'code' => 'NEW', 'quantity' => 10, 'quantity_step' => 1, 'min_quantity' => 1],
            Role::class => ['name' => 'new-role', 'display_name' => 'New role', 'level' => 1],
        };
        $payload[$column] = $value;

        $response = $this->postJson(route('admin.crud.create', ['section' => Str::plural(Str::lower(class_basename($model))), 'model' => class_basename($model)]), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($column);

        $this->assertSame([$column], array_keys($response->json('errors')));
        $this->assertSame($count, $model::count());
    }

    /**
     * @return array<string, array{class-string, string, string}>
     */
    public static function uniqueColumns(): array
    {
        return [
            'company code' => [Company::class, 'code', 'ACME'],
            'payment method code' => [PaymentMethod::class, 'code', 'wire'],
            'widget code' => [Widget::class, 'code', 'footer'],
            'product code' => [Product::class, 'code', 'SKU-1'],
            'product ean13' => [Product::class, 'ean13', '1234567890123'],
            'variant ean13' => [ProductVariant::class, 'ean13', '1234567890123'],
            'variant upc' => [ProductVariant::class, 'upc', '123456789012'],
            'role name' => [Role::class, 'name', 'editor'],
        ];
    }

    private function actingAsSuperUser(): void
    {
        $operator = AdminUser::factory()->create(['locale' => 'it']);
        $operator->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 100]));
        $this->actingAs($operator, 'admin');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function discountPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'FREE',
            'amount' => 10,
            'type' => 'amount',
        ], $overrides);
    }
}
