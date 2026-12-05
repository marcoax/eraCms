<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class CartLineUniquenessTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;

    #[Test]
    public function a_concurrent_add_of_a_product_without_variant_ends_on_one_line(): void
    {
        $product = $this->createProduct(['price' => 20]);
        $cart = StoreHelper::cartCreate();

        $this->competingAddCommitsFirst($cart, $product->id, null, 2);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1]);

        $lines = CartItem::where('cart_id', $cart->id)->get();
        $this->assertCount(1, $lines);
        $this->assertSame(3, $lines->first()->quantity);
    }

    #[Test]
    public function a_concurrent_add_of_a_product_variant_ends_on_one_line(): void
    {
        $product = $this->createProduct(['price' => 20]);
        $variant = $product->variants()->create(['price' => 10, 'quantity' => 1, 'is_active' => 1]);
        $cart = StoreHelper::cartCreate();

        $this->competingAddCommitsFirst($cart, $product->id, $variant->id, 2);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1, 'product_variant_id' => $variant->id]);

        $lines = CartItem::where('cart_id', $cart->id)->get();
        $this->assertCount(1, $lines);
        $this->assertSame(3, $lines->first()->quantity);
    }

    private function insertLine(Cart $cart, int $productId, ?int $variantId, int $quantity): void
    {
        DB::table('cart_items')->insert([
            'cart_id' => $cart->id,
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'quantity' => $quantity,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Insert the competing request's line right after this request's first select on cart_items,
     * i.e. after it looked for the line and found none.
     */
    private function competingAddCommitsFirst(Cart $cart, int $productId, ?int $variantId, int $quantity): void
    {
        $hasCompeted = false;
        DB::listen(function (QueryExecuted $query) use (&$hasCompeted, $cart, $productId, $variantId, $quantity): void {
            if ($hasCompeted || ! preg_match('/^select [^(]*\bfrom \W?cart_items\b/i', $query->sql)) {
                return;
            }
            $hasCompeted = true;
            $this->insertLine($cart, $productId, $variantId, $quantity);
        });
    }
}
