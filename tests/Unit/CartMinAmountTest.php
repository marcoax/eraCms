<?php

namespace Tests\Unit;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class CartMinAmountTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('eraCms.store.has_min_order_amount', true);
        config()->set('eraCms.store.min_order_amount', 100);
        $this->cart = StoreHelper::cartCreate();
        $this->addProductToCart(); // 60 euro
    }

    #[Test]
    public function order_can_be_placed_if_min_total_amount_is_reached()
    {
        $this->addProductToCart();
        $this->assertTrue($this->cart->isPlaceable);
    }

    #[Test]
    public function order_can_not_be_placed_if_min_total_amount_is_not_reached()
    {
        $this->assertFalse($this->cart->isPlaceable);
    }

    #[Test]
    #[TestWith([null, false])]
    #[TestWith([0, true])]
    #[TestWith([60, true])]
    #[TestWith([61, false])]
    public function the_company_minimum_overrides_config_only_when_set(?int $minimum, bool $placeable): void
    {
        $company = Company::factory()->create(['min_order_amount' => $minimum]);
        $user = User::factory()->create(['company_code' => $company->code]);
        $this->cart->update(['user_id' => $user->id]);

        $this->assertSame($placeable, $this->cart->isPlaceable);
    }

    #[Test]
    public function order_can_be_placed_below_the_min_total_amount_when_the_check_is_disabled(): void
    {
        config()->set('eraCms.store.has_min_order_amount', false);

        $this->assertTrue($this->cart->isPlaceable);
    }
}
