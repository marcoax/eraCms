<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\PriceRule;
use App\Models\PriceRuleType;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The product page's combinations and discount tabs read attribute groups, list and generate
 * variants and change Price Rules: each call is authorized like writing the product, on the
 * `products` section, and a missing product or rule is not found. With `advanced_product` off
 * the combinations calls are not found either.
 */
class AdminProductApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private PriceRule $rule;

    private ProductAttribute $attribute;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['code' => 'CUP', 'price' => 10]);
        PriceRuleType::factory()->create(['code' => PriceRule::QUANTITY_TIER, 'title' => 'Quantity']);
        $this->rule = $this->tierOf('CUP', 1, 5);
        $this->attribute = ProductAttribute::factory()->create();
    }

    #[Test]
    public function a_product_operator_reads_generates_and_changes_price_rules(): void
    {
        $this->signInAs('user');

        $this->send('attribute groups')->assertOk()->assertJsonCount(1, 'data');
        $this->send('generate variants')->assertOk()->assertJsonPath('status', 'OK');
        $this->send('list variants')->assertOk()->assertJsonCount(1, 'data');
        $this->send('list rules')->assertOk()->assertJsonPath('price_rules.0.id', $this->rule->id);

        $created = $this->send('create rule')->assertOk()->json('data.id');
        $this->send('update rule')->assertOk();
        $this->assertEquals(20, $this->rule->fresh()->amount);
        $this->send('delete rule')->assertOk();

        $this->assertSame(1, $this->product->variants()->count());
        $this->assertModelMissing($this->rule);
        $this->assertModelExists(PriceRule::query()->findOrFail($created));
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function a_role_without_the_products_section_is_refused_and_changes_nothing(string $endpoint): void
    {
        config(['eraCms.admin.list.section.products.roles' => ['su']]);
        $this->signInAs('admin');

        $this->send($endpoint)->assertForbidden();

        $this->assertUnchanged();
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function an_unauthenticated_request_returns_401_json(string $endpoint): void
    {
        $this->send($endpoint)->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertUnchanged();
    }

    #[Test]
    #[DataProvider('missingReferences')]
    public function a_missing_product_or_rule_is_not_found_and_changes_nothing(string $endpoint): void
    {
        $this->signInAs('su');

        $this->send($endpoint, missing: true)->assertNotFound();

        $this->assertUnchanged();
    }

    #[Test]
    #[TestWith(['attribute groups'])]
    #[TestWith(['generate variants'])]
    public function attribute_group_reads_and_variant_generation_return_404_with_advanced_product_off(string $endpoint): void
    {
        config(['eraCms.store.advanced_product' => false]);
        $this->signInAs('su');

        $this->send($endpoint)->assertNotFound();

        $this->assertUnchanged();
    }

    #[Test]
    public function an_update_stays_on_the_rule_own_product_whatever_product_the_request_names(): void
    {
        Product::factory()->create(['code' => 'MUG']);
        $this->tierOf('MUG', 10, 20);
        $this->signInAs('user');

        $this->send('update rule', payload: ['code' => 'MUG', 'type' => '3x2', 'from_quantity' => 15, 'to_quantity' => 25])->assertOk();

        $this->assertSame(['CUP', PriceRule::QUANTITY_TIER, 15], [$this->rule->fresh()->code, $this->rule->fresh()->type, $this->rule->fresh()->from_quantity]);
    }

    public static function endpoints(): array
    {
        return array_combine(
            $names = ['attribute groups', 'list variants', 'generate variants', 'list rules', 'create rule', 'update rule', 'delete rule'],
            array_map(fn (string $name): array => [$name], $names),
        );
    }

    public static function missingReferences(): array
    {
        return [
            'variants of a missing product' => ['list variants'],
            'generation for a missing product' => ['generate variants'],
            'rules of a missing product' => ['list rules'],
            'update of a missing rule' => ['update rule'],
            'delete of a missing rule' => ['delete rule'],
        ];
    }

    /**
     * @param  bool  $missing  aim the call at a product or rule that does not exist
     * @param  array<string, mixed>  $payload  extra fields for the rule update
     */
    private function send(string $endpoint, bool $missing = false, array $payload = []): TestResponse
    {
        $productId = $missing ? $this->product->id + 999 : $this->product->id;
        $productCode = $missing ? 'NONE' : $this->product->code;
        $ruleId = $missing ? $this->rule->id + 999 : $this->rule->id;
        $tier = ['from_quantity' => 1, 'to_quantity' => 5, 'amount' => 20, 'is_active' => 1];

        return match ($endpoint) {
            'attribute groups' => $this->getJson(route('admin.attributegroup.index')),
            'list variants' => $this->getJson(route('admin.product.variant', ['product_id' => $productId])),
            'generate variants' => $this->postJson(route('admin.product.generate_variant', ['product_id' => $productId]), [
                'options' => [$this->attribute->product_attribute_group_id => [$this->attribute->id]],
            ]),
            'list rules' => $this->getJson(route('api.product-discount.product_rules', ['product_code' => $productCode])),
            'create rule' => $this->postJson(route('api.product-discount.store'), [
                'code' => 'CUP', 'type' => PriceRule::QUANTITY_TIER, 'from_quantity' => 6, 'to_quantity' => null, 'amount' => 15,
            ]),
            'update rule' => $this->postJson(route('api.product-discount.update', ['id' => $ruleId]), [...$tier, ...$payload]),
            'delete rule' => $this->deleteJson(route('api.product-discount.delete', ['id' => $ruleId])),
        };
    }

    /**
     * No variant generated, no rule added, changed or deleted.
     */
    private function assertUnchanged(): void
    {
        $this->assertSame(0, $this->product->variants()->count());
        $this->assertSame(1, PriceRule::query()->count());
        $this->assertSame(['code' => 'CUP', 'amount' => 10.0, 'from_quantity' => 1, 'to_quantity' => 5], [
            'code' => $this->rule->fresh()->code,
            'amount' => (float) $this->rule->fresh()->amount,
            'from_quantity' => $this->rule->fresh()->from_quantity,
            'to_quantity' => $this->rule->fresh()->to_quantity,
        ]);
    }

    private function tierOf(string $code, int $from, int $to): PriceRule
    {
        return PriceRule::factory()->create(['code' => $code, 'type' => PriceRule::QUANTITY_TIER, 'from_quantity' => $from, 'to_quantity' => $to, 'amount' => 10]);
    }

    private function signInAs(string $role): void
    {
        $user = AdminUser::factory()->create(['locale' => 'en']);
        $user->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 1]));
        $this->actingAs($user, 'admin');
    }
}
