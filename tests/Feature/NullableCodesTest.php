<?php

namespace Tests\Feature;

use App\eraCms\Domain\Product\ProductViewModel;
use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Domain\Store\Wishlist\Action\AddItemToWishlist;
use App\Models\CartItem;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NullableCodesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function companies_and_products_accept_multiple_null_codes_but_not_duplicate_present_codes(): void
    {
        Company::factory()->count(2)->create(['code' => null]);
        Product::factory()->count(2)->create(['code' => null]);

        $this->assertSame(2, Company::whereNull('code')->count());
        $this->assertSame(2, Product::whereNull('code')->count());

        Company::factory()->create(['code' => 'company-code']);
        Product::factory()->create(['code' => 'product-code']);

        foreach ([Company::class => 'company-code', Product::class => 'product-code'] as $model => $code) {
            try {
                $model::factory()->create(['code' => $code]);
                $this->fail("Duplicate {$model} code was accepted");
            } catch (QueryException) {
                $this->assertSame(1, $model::where('code', $code)->count());
            }
        }
    }

    #[Test]
    public function product_without_code_cannot_be_added_to_cart_even_by_direct_request(): void
    {
        $product = Product::factory()->create(['code' => null]);

        $this->postJson('/api/store/cart-item-add', ['product_id' => $product->id, 'quantity' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product_id');
        $this->assertSame(0, CartItem::count());

        try {
            StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1]);
            $this->fail('The store service accepted a product without a code');
        } catch (ValidationException) {
            $this->assertSame(0, CartItem::count());
        }
    }

    #[Test]
    public function wishlist_service_rejects_missing_product_code(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['code' => null]);

        try {
            (new AddItemToWishlist($user))->execute(['product_code' => $product->code, 'quantity' => 1]);
            $this->fail('The wishlist accepted a product without a code');
        } catch (ValidationException) {
            $this->assertSame(0, WishlistItem::count());
        }
    }

    #[Test]
    public function store_status_controls_uncoded_product_catalogue_visibility(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/api/catalogue');
        $product = Product::factory()->create(['code' => null]);

        $this->setStoreStatus(true);
        $this->getJson('/en/api/catalogue')->assertOk()->assertJsonMissing(['id' => $product->id]);

        $this->setStoreStatus(false);
        $this->getJson('/en/api/catalogue')->assertOk()->assertJsonFragment(['id' => $product->id]);
    }

    #[Test]
    public function the_catalogue_hides_uncoded_products_when_only_the_reserved_area_is_off(): void
    {
        $this->refreshApplicationForWebsiteUri('/en/api/catalogue');
        $uncodedProduct = Product::factory()->create(['code' => null]);
        $codedProduct = Product::factory()->create();
        config(['eraCms.capabilities.reserved-area' => false]);
        $this->setStoreStatus(true);

        $response = $this->getJson('/en/api/catalogue');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $codedProduct->id]);
        $response->assertJsonMissing(['id' => $uncodedProduct->id]);
    }

    #[Test]
    public function store_status_controls_uncoded_product_page_visibility(): void
    {
        $product = Product::factory()->create(['code' => null]);
        $viewModel = new ProductViewModel;

        $this->setStoreStatus(true);
        $this->assertInstanceOf(RedirectResponse::class, $viewModel->show($product->slug));

        $this->setStoreStatus(false);
        $this->assertInstanceOf(View::class, $viewModel->show($product->slug));
    }
}
