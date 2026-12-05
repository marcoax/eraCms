<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Helpers\AdminModalDataMapper;
use App\eraCms\Domain\Store\Shipping\StandardShippingRate;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Country;
use App\Models\Role;
use App\Models\ShipmentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CartHelper;
use Tests\Support\FakeShippingModule;
use Tests\Support\ProductHelper;
use Tests\TestCase;

/**
 * A ShipmentMethod is created and edited only through the Vue modal: its module and options travel through
 * `admin.crud.create` / `admin.crud.update` and are read back through the modal's edit endpoint.
 */
class ShipmentMethodAdminTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->getAdminOptionSetUp();
        $admin = AdminUser::factory()->create(['locale' => 'it']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 100]));
        $this->actingAs($admin, 'admin');
        $this->registerShippingModule('carrier', FakeShippingModule::chargingTheRateOption());
    }

    #[Test]
    public function a_method_saved_with_a_registered_module_reads_back_its_module_and_options(): void
    {
        $this->postJson(route('admin.crud.create', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod']), $this->payload([
            'module' => 'carrier',
            'options' => "{\n  \"rate\": 12.5\n}",
        ]))->assertSuccessful();

        $method = ShipmentMethod::query()->sole();
        $this->getJson("admin-era/api/edit/ShipmentMethod/{$method->id}?section=shipmentmethods")
            ->assertOk()
            ->assertJsonPath('data.module', 'carrier')
            ->assertJsonPath('data.options', ['rate' => 12.5]);
    }

    #[Test]
    public function checkout_prices_a_method_with_the_module_and_options_saved_in_the_admin(): void
    {
        config(['eraCms.store.vat.apply' => false, 'eraCms.store.min_order_amount' => 0]);
        $method = $this->createShippingMethod(['fee' => 7.5, 'free_shipping_from' => null]);
        $this->postJson(route('admin.crud.update', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod', 'id' => $method->id]), $this->payload([
            'module' => 'carrier',
            'options' => '{"rate": 12.345}',
        ]))->assertSuccessful();

        $customer = User::factory()->create();
        $this->actingAs($customer);
        StoreHelper::cartItemAdd(['product_id' => $this->createProduct(['price' => 20])->id, 'quantity' => 2]);
        $cart = StoreHelper::getSessionCart();
        $cart->update([
            'user_id' => $customer->id,
            'shipping_address_id' => Address::factory()->create(['country_id' => Country::factory()->create()->id, 'user_id' => $customer->id])->id,
        ]);
        $cart->addShippingMethod($method->id);

        $this->assertSame(12.35, $cart->fresh()->quote()->shipping);
    }

    #[Test]
    #[TestWith(['ups'])]
    #[TestWith([StandardShippingRate::class])]
    #[TestWith(['system("id")'])]
    #[TestWith([''])]
    public function only_a_registered_module_is_accepted(string $module): void
    {
        $method = $this->createShippingMethod();

        $this->postJson(route('admin.crud.create', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod']), $this->payload(['module' => $module]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('module');
        $this->postJson(route('admin.crud.update', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod', 'id' => $method->id]), $this->payload(['module' => $module]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('module');

        $this->assertSame(['standard'], ShipmentMethod::query()->pluck('module')->all());
    }

    #[Test]
    #[TestWith(['carrier', '{"rate": 4'], 'not JSON')]
    #[TestWith(['carrier', '4'], 'not an object')]
    #[TestWith(['carrier', '{}'], 'missing a required option')]
    #[TestWith(['carrier', '{"rate": "cheap"}'], 'an option of the wrong type')]
    #[TestWith(['carrier', '{"rate": 4, "api_key": "sk_live_secret"}'], 'an option the module does not declare')]
    #[TestWith(['standard', '{"rate": 4}'], 'options for a module that takes none')]
    public function options_the_chosen_module_does_not_accept_are_rejected(string $module, string $options): void
    {
        $method = $this->createShippingMethod();

        $this->postJson(route('admin.crud.create', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod']), $this->payload(['module' => $module, 'options' => $options]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options');
        $this->postJson(route('admin.crud.update', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod', 'id' => $method->id]), $this->payload(['module' => $module, 'options' => $options]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('options');

        $this->assertSame([null], ShipmentMethod::query()->pluck('options')->all());
    }

    #[Test]
    public function a_standard_method_is_saved_without_options(): void
    {
        $method = $this->createShippingMethod(['module' => 'carrier', 'options' => ['rate' => 4]]);

        $this->postJson(route('admin.crud.update', ['section' => 'shipmentmethods', 'model' => 'ShipmentMethod', 'id' => $method->id]), $this->payload(['module' => 'standard', 'options' => '']))
            ->assertSuccessful();

        $this->getJson("admin-era/api/edit/ShipmentMethod/{$method->id}?section=shipmentmethods")
            ->assertJsonPath('data.module', 'standard')
            ->assertJsonPath('data.options', null);
    }

    #[Test]
    public function the_modal_offers_the_registered_modules_and_proposes_standard_for_a_new_method(): void
    {
        $module = new AdminModalDataMapper(new ShipmentMethod)->mapper()['module'];

        $this->assertSame('standard', $module['default_value']);
        $this->assertSame([['id' => 'standard', 'title' => 'Standard'], ['id' => 'carrier', 'title' => 'carrier']], $module['options']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Express',
            'description' => 'Next day',
            'fee' => 10,
            'free_shipping_from' => '',
            'sort' => 1,
            'is_active' => 1,
            'has_notes' => 0,
            ...$overrides,
        ];
    }
}
