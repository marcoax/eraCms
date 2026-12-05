<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The variant box of the product page deletes a variant through `admin.product.variant.destroy`,
 * authorized by the `products` section.
 */
class AdminProductVariantDeleteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_editor_of_the_product_deletes_its_variant(): void
    {
        $this->signInAs('user');
        $variant = ProductVariant::factory()->create();

        $this->deleteJson($this->url($variant->product_id, $variant))
            ->assertOk()
            ->assertJson(['status' => 'OK']);

        $this->assertModelMissing($variant);
    }

    #[Test]
    public function a_variant_of_another_product_is_not_found(): void
    {
        $this->signInAs('admin');
        $variant = ProductVariant::factory()->create();
        $otherProduct = Product::factory()->create();

        $this->deleteJson($this->url($otherProduct->id, $variant))->assertNotFound();

        $this->assertModelExists($variant);
    }

    #[Test]
    public function a_user_without_a_role_on_products_is_forbidden(): void
    {
        config(['eraCms.admin.list.section.products.roles' => ['su']]);
        $this->signInAs('admin');
        $variant = ProductVariant::factory()->create();

        $this->deleteJson($this->url($variant->product_id, $variant))->assertForbidden();

        $this->assertModelExists($variant);
    }

    private function signInAs(string $role): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => $role, 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }

    private function url(int $productId, ProductVariant $variant): string
    {
        return route('admin.product.variant.destroy', ['product_id' => $productId, 'variant' => $variant->id]);
    }
}
