<?php

namespace Tests\Feature;

use App\Models\PriceRule;
use App\Models\PriceRuleType;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PriceRuleCreateTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::factory()->create(['code' => 'CUP']);
        PriceRuleType::factory()->create(['code' => PriceRule::QUANTITY_TIER, 'title' => 'Quantity']);
        PriceRuleType::factory()->create(['code' => PriceRule::THREE_FOR_TWO, 'title' => '3x2']);
    }

    #[Test]
    public function a_quantity_tier_without_an_upper_end_is_created(): void
    {
        $response = $this->create(['type' => PriceRule::QUANTITY_TIER, 'amount' => 22, 'from_quantity' => 10, 'to_quantity' => null]);

        $response->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.label', 'Quantity')
            ->assertJsonPath('data.amount', fn ($amount): bool => (float) $amount === 22.0)
            ->assertJsonPath('data.from_quantity', 10)
            ->assertJsonPath('data.to_quantity', null);
    }

    #[Test]
    public function a_three_for_two_is_created_without_fields_and_keeps_none(): void
    {
        $this->create(['type' => PriceRule::THREE_FOR_TWO])->assertOk();
        $this->assertSame([null, null, null], array_values(PriceRule::sole()->only(['amount', 'from_quantity', 'to_quantity'])));

        PriceRule::query()->delete();
        $this->create(['type' => PriceRule::THREE_FOR_TWO, 'amount' => 5, 'from_quantity' => 0, 'to_quantity' => 'x'])->assertOk();
        $this->assertSame([null, null, null], array_values(PriceRule::sole()->only(['amount', 'from_quantity', 'to_quantity'])));
    }

    #[Test]
    #[TestWith(['product_total_amount'])]
    #[TestWith([null])]
    public function a_type_the_store_does_not_apply_is_rejected(?string $type): void
    {
        $this->assertRejected($this->create(['type' => $type, 'amount' => 10, 'from_quantity' => 1]));
    }

    #[Test]
    #[TestWith([['from_quantity' => 0, 'to_quantity' => 5, 'amount' => 10]])]
    #[TestWith([['from_quantity' => null, 'to_quantity' => 5, 'amount' => 10]])]
    #[TestWith([['from_quantity' => 6, 'to_quantity' => 5, 'amount' => 10]])]
    #[TestWith([['from_quantity' => 'many', 'to_quantity' => null, 'amount' => 10]])]
    #[TestWith([['from_quantity' => 1, 'to_quantity' => null, 'amount' => 101]])]
    #[TestWith([['from_quantity' => 1, 'to_quantity' => null, 'amount' => -1]])]
    #[TestWith([['from_quantity' => 1, 'to_quantity' => null, 'amount' => null]])]
    #[TestWith([['from_quantity' => 1, 'to_quantity' => null, 'amount' => 12.55]])]
    public function a_quantity_tier_outside_its_range_or_percentage_is_rejected(array $tier): void
    {
        $this->assertRejected($this->create(['type' => PriceRule::QUANTITY_TIER, ...$tier]));
        $this->assertSame(0, PriceRule::count());
    }

    #[Test]
    #[TestWith([5, 5, 100])]
    #[TestWith([1, 1, 0])]
    #[TestWith([1, 1, 12.5])]
    public function a_quantity_tier_accepts_equal_ends_and_the_whole_percentage_range(int $from, int $to, float $percent): void
    {
        $this->create(['type' => PriceRule::QUANTITY_TIER, 'from_quantity' => $from, 'to_quantity' => $to, 'amount' => $percent])->assertOk();
    }

    #[Test]
    #[TestWith([10, 20, false])]
    #[TestWith([1, 5, false])]
    #[TestWith([1, null, false])]
    #[TestWith([7, 8, false])]
    #[TestWith([1, 4, true])]
    #[TestWith([11, 19, true])]
    #[TestWith([20, 25, false])]
    #[TestWith([30, null, false])]
    public function quantity_tiers_of_the_same_product_do_not_overlap(int $from, ?int $to, bool $accepted): void
    {
        $this->tier(from: 5, to: 10);
        $this->tier(from: 20, to: null);

        $response = $this->create(['type' => PriceRule::QUANTITY_TIER, 'from_quantity' => $from, 'to_quantity' => $to, 'amount' => 10]);

        if ($accepted) {
            $response->assertOk();
        } else {
            $this->assertRejected($response, __('product_rules.overlapping_tier'));
        }
    }

    #[Test]
    public function the_tiers_of_another_product_do_not_count_as_overlapping(): void
    {
        PriceRule::factory()->create(['code' => 'OTHER', 'type' => PriceRule::QUANTITY_TIER, 'from_quantity' => 1, 'to_quantity' => null, 'amount' => 10]);

        $this->create(['type' => PriceRule::QUANTITY_TIER, 'from_quantity' => 1, 'to_quantity' => null, 'amount' => 10])->assertOk();
    }

    #[Test]
    #[TestWith([PriceRule::QUANTITY_TIER, PriceRule::THREE_FOR_TWO])]
    #[TestWith([PriceRule::THREE_FOR_TWO, PriceRule::QUANTITY_TIER])]
    #[TestWith([PriceRule::THREE_FOR_TWO, PriceRule::THREE_FOR_TWO])]
    public function a_product_has_either_quantity_tiers_or_one_three_for_two(string $existing, string $added): void
    {
        $existing === PriceRule::QUANTITY_TIER
            ? $this->tier(from: 1, to: 2)
            : PriceRule::factory()->create(['code' => 'CUP', 'type' => PriceRule::THREE_FOR_TWO]);

        $response = $this->create(['type' => $added, 'from_quantity' => 10, 'to_quantity' => null, 'amount' => 10]);

        $this->assertRejected($response, __('product_rules.single_type'));
    }

    #[Test]
    public function a_quantity_tier_is_updated_without_overlapping_itself(): void
    {
        $rule = $this->tier(from: 5, to: 10);

        $response = $this->update($rule, ['amount' => 15, 'from_quantity' => 4, 'to_quantity' => 10, 'is_active' => false]);

        $response->assertOk()
            ->assertJsonPath('data.amount', fn ($amount): bool => (float) $amount === 15.0)
            ->assertJsonPath('data.from_quantity', 4)
            ->assertJsonPath('data.is_active', 0);
    }

    #[Test]
    public function a_quantity_tier_update_overlapping_another_tier_is_rejected(): void
    {
        $this->tier(from: 1, to: 4);
        $rule = $this->tier(from: 5, to: 10);

        $this->assertRejected($this->update($rule, ['amount' => 10, 'from_quantity' => 4, 'to_quantity' => 10, 'is_active' => true]), __('product_rules.overlapping_tier'));
    }

    #[Test]
    #[TestWith([['amount' => 10, 'from_quantity' => 'many', 'to_quantity' => 10, 'is_active' => true]])]
    #[TestWith([['amount' => 101, 'from_quantity' => 1, 'to_quantity' => 10, 'is_active' => true]])]
    #[TestWith([['amount' => 10, 'from_quantity' => 1, 'to_quantity' => 10]])]
    public function an_invalid_quantity_tier_update_is_rejected(array $data): void
    {
        $this->assertRejected($this->update($this->tier(from: 5, to: 10), $data));
    }

    #[Test]
    public function a_three_for_two_is_switched_off_without_fields(): void
    {
        $rule = PriceRule::factory()->create(['code' => 'CUP', 'type' => PriceRule::THREE_FOR_TWO]);

        $this->update($rule, ['amount' => 'x', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', 0)
            ->assertJsonPath('data.amount', null);
    }

    private function tier(int $from, ?int $to): PriceRule
    {
        return PriceRule::factory()->create(['code' => 'CUP', 'type' => PriceRule::QUANTITY_TIER, 'from_quantity' => $from, 'to_quantity' => $to, 'amount' => 10]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function create(array $data): TestResponse
    {
        return $this->postJson(route('api.product-discount.store'), ['code' => $this->product->code, ...$data]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function update(PriceRule $rule, array $data): TestResponse
    {
        return $this->postJson(route('api.product-discount.update', ['id' => $rule->id]), $data);
    }

    private function assertRejected(TestResponse $response, ?string $error = null): void
    {
        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonPath('status', 'KO')
            ->assertJsonPath('error_code', '20')
            ->assertJsonPath('data', null);
        if ($error !== null) {
            $response->assertJsonPath('error', $error);
        }
    }
}
