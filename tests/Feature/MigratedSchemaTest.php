<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Country;
use App\Models\Product;
use App\Models\Province;
use App\Models\Role;
use App\Models\ShipmentMethod;
use App\Models\SpecialPrice;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The migrations are the only schema the test suite has, so a table that lives
 * only in db/era_install.sql breaks every installation built from them.
 */
class MigratedSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_database_cache_store_writes_and_reads(): void
    {
        Cache::store('database')->put('era-cms', 'value', 60);

        $this->assertSame('value', Cache::store('database')->get('era-cms'));
    }

    #[Test]
    public function the_database_cache_store_acquires_a_lock(): void
    {
        $lock = Cache::store('database')->lock('era-cms', 10);

        $this->assertTrue($lock->get());

        $lock->release();
    }

    #[Test]
    public function special_prices_can_be_queried(): void
    {
        SpecialPrice::create([
            'product_code' => 'ABC123',
            'list_code' => 'VIP',
            'price' => 9.99,
        ]);

        $this->assertSame(9.99, SpecialPrice::where('list_code', 'VIP')->where('product_code', 'ABC123')->first()->price);
    }

    /** The model has a `name` accessor, so only a raw read proves the generated column is there. */
    #[Test]
    public function the_users_name_column_concatenates_the_first_and_last_name(): void
    {
        $user = User::factory()->create(['firstname' => 'Pino', 'lastname' => 'Scotto']);

        $this->assertSame('Pino Scotto', DB::table('users')->where('id', $user->id)->value('name'));
    }

    #[Test]
    public function a_province_resolves_its_country(): void
    {
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_iso_code' => $country->iso_code]);

        $this->assertTrue($province->country->is($country));
    }

    /** The nullable password lives only in the migrations, so only a migrated schema proves the admin form still writes a new administrator. */
    #[Test]
    public function an_admin_user_is_created_from_the_backend(): void
    {
        $role = Role::query()->create(['name' => 'admin', 'display_name' => 'Admin', 'level' => 1]);
        $superUser = AdminUser::factory()->create(['locale' => 'en']);
        $superUser->roles()->attach(
            Role::query()->create(['name' => 'su', 'display_name' => 'Su', 'level' => 1])
        );

        $this->actingAs($superUser, 'admin')
            ->post(route('admin_store', ['section' => 'adminusers']), [
                'first_name' => 'Nuovo',
                'last_name' => 'Amministratore',
                'email' => 'nuovo@eracms.test',
                'locale' => 'en',
                'role' => [$role->id],
                'password' => 'Nuov0-Amministratore!',
                'password_confirmation' => 'Nuov0-Amministratore!',
            ])
            ->assertSessionHasNoErrors();

        $adminUser = AdminUser::query()->where('email', 'nuovo@eracms.test')->sole();

        $this->assertSame('en', $adminUser->locale);
        $this->assertTrue($adminUser->roles->contains($role));
    }

    /** seo_no_index is a boolean on an installed database and was a string in the migrations, so only a write and a raw read prove both schemas agree. */
    #[Test]
    public function a_product_translation_stores_and_reads_back_its_seo_fields(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $translation = $product->translateOrNew('it');
        $translation->title = 'Prodotto';
        $translation->seo_title = 'Titolo SEO';
        $translation->seo_description = 'Descrizione SEO';
        $translation->seo_no_index = true;
        $product->save();

        $stored = DB::table('product_translations')->where('product_id', $product->id)->where('locale', 'it')->sole();

        $this->assertSame('Titolo SEO', $stored->seo_title);
        $this->assertSame('Descrizione SEO', $stored->seo_description);
        $this->assertEquals(1, $stored->seo_no_index);
    }

    /** Shipment methods created before shipping modules existed keep their tariff and are priced by the standard module. */
    #[Test]
    public function existing_shipment_methods_are_assigned_the_standard_module(): void
    {
        Schema::table('shipment_methods', fn (Blueprint $table) => $table->dropColumn(['module', 'options']));
        $id = DB::table('shipment_methods')->insertGetId(['fee' => 10.5, 'free_shipping_from' => 50, 'sort' => 20, 'is_active' => 1]);

        (require database_path('migrations/2026_10_03_194055_add_module_to_shipment_methods_table.php'))->up();

        $method = ShipmentMethod::findOrFail($id);
        $this->assertSame('standard', $method->module);
        $this->assertNull($method->options);
        $this->assertEquals(10.5, $method->fee);
        $this->assertEquals(50, $method->free_shipping_from);
    }

    /** Carts filled before Cart lines were unique keep one line per product and variant, holding the summed quantity. */
    #[Test]
    public function existing_duplicate_cart_lines_are_merged_into_one(): void
    {
        Schema::table('cart_items', fn (Blueprint $table) => $table->dropUnique('cart_items_line_unique'));
        Schema::table('cart_items', fn (Blueprint $table) => $table->dropColumn('product_variant_key'));
        $product = Product::factory()->create();
        $variant = $product->variants()->create(['price' => 10, 'quantity' => 1, 'is_active' => 1]);
        $cart = Cart::factory()->create();
        $otherCart = Cart::factory()->create();
        DB::table('cart_items')->insert([
            ['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 1],
            ['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 2],
            ['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 3],
            ['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 4],
            ['cart_id' => $otherCart->id, 'product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 5],
        ]);

        (require database_path('migrations/2026_10_05_200026_add_unique_line_to_cart_items_table.php'))->up();

        $lines = CartItem::where('cart_id', $cart->id)->orderBy('id')->get();
        $this->assertSame([[null, 3], [$variant->id, 7]], $lines->map(fn (CartItem $line) => [$line->product_variant_id, $line->quantity])->all());
        $this->assertSame(5, CartItem::where('cart_id', $otherCart->id)->sole()->quantity);
    }
}
