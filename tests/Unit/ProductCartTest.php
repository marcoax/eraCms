<?php

namespace Tests\Unit;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\CartItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ProductCartTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;

    #[Test]
    public function adding_the_same_product_twice_increases_quantity_without_duplicate_rows(): void
    {
        $this->addSameProductTwice();

        $cartItems = StoreHelper::getSessionCart()->cart_items;

        $this->assertCount(1, $cartItems);
        $this->assertSame(4, $cartItems->first()->quantity);
    }

    #[Test]
    public function distinct_variants_of_the_same_product_are_separate_cart_lines(): void
    {
        $product = $this->createProduct(['price' => 20]);
        $variants = collect([
            $product->variants()->create(['price' => 10, 'quantity' => 1, 'is_active' => 1]),
            $product->variants()->create(['price' => 20, 'quantity' => 1, 'is_active' => 1]),
        ]);

        StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1, 'product_variant_id' => $variants[0]->id]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 5, 'product_variant_id' => $variants[1]->id]);

        $lines = CartItem::query()->get();

        $this->assertSame($variants->pluck('id')->sort()->values()->all(), $lines->pluck('product_variant_id')->sort()->values()->all());
        $this->assertSame(6, $lines->sum('quantity'));
    }

    private function addSameProductTwice(): void
    {
        $product = $this->createProduct(['price' => 20]);

        StoreHelper::cartCreate();
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 3]);
    }
}
