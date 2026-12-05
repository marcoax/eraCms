<?php

namespace Tests\Feature\Website;

use App\eraCms\Domain\Product\ProductViewModel;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function unpublished_product_page_is_not_shown(): void
    {
        $unpublished = Product::factory()->create(['is_active' => 0]);
        $published = Product::factory()->create(['is_active' => 1]);
        $viewModel = new ProductViewModel;

        $this->assertInstanceOf(RedirectResponse::class, $viewModel->show($unpublished->slug));
        $this->assertInstanceOf(View::class, $viewModel->show($published->slug));
    }

    #[Test]
    public function the_category_and_product_pages_show_an_uncoded_product_when_only_the_reserved_area_is_off(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        config(['eraCms.capabilities.store' => true, 'eraCms.capabilities.reserved-area' => false]);
        Cache::store('file')->flush();
        Widget::factory()->create(['code' => 'shop-banner', 'is_active' => false]);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'code' => null]);

        $this->get("/products/{$category->slug}")->assertOk()->assertSee($product->title);
        $this->get("/products/{$category->slug}/{$product->slug}")
            ->assertOk()
            ->assertViewHas('product', fn (Product $shown): bool => $shown->is($product));
    }

    #[Test]
    public function catalogue_search_matches_a_product_code_and_keeps_visibility_filters(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $product = Product::factory()->create(['code' => 'PRD&A-007', 'title' => 'Matching product']);
        Product::factory()->create(['code' => 'PRD&A-008', 'is_active' => 0]);
        Product::factory()->create(['code' => 'OTHER-009']);

        $response = $this->getJson('/api/catalogue?'.http_build_query(['word' => 'PRD&A']));

        $response->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id);
    }

    #[Test]
    #[TestWith(['0', 'CODE-01', 'OTHER'])]
    #[TestWith(['SKU@@12', 'SKU@@12', 'SKU#12'])]
    public function catalogue_search_preserves_the_entered_code(string $word, string $matchingCode, string $otherCode): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $matching = Product::factory()->create(['code' => $matchingCode, 'title' => 'Matching product']);
        Product::factory()->create(['code' => $otherCode, 'title' => 'Other product']);

        $this->getJson('/api/catalogue?'.http_build_query(['word' => $word]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    #[Test]
    public function private_catalogue_prices_are_sent_only_to_signed_in_customers(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        config(['eraCms.store.private_prices' => true]);
        Product::factory()->create(['price' => 40]);

        $this->getJson('/api/catalogue')->assertOk()->assertJsonPath('data.0.price', null);
        $this->actingAs(User::factory()->create())
            ->getJson('/api/catalogue')->assertOk()->assertJsonPath('data.0.price', '€ 40,00');
    }

    #[Test]
    public function search_disables_the_price_and_cart_columns_when_the_store_is_off(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        $this->setStoreStatus(false);

        $this->get('/search')->assertOk()
            ->assertSee(':store-enabled="false"', false)
            ->assertSee(':show-prices="false"', false);
    }

    #[Test]
    public function the_product_page_has_no_container_page(): void
    {
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        Cache::store('file')->flush();
        Widget::factory()->create(['code' => 'shop-banner', 'is_active' => false]);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        Article::factory()->create(['slug' => $product->slug]);

        $this->get("/products/{$category->slug}/{$product->slug}")
            ->assertOk()
            ->assertViewHas('product', fn (Product $shown): bool => $shown->is($product))
            ->assertViewHas('article', fn (?Article $article): bool => $article === null);
    }

    #[Test]
    public function the_product_page_lists_the_other_visible_products_of_its_category_as_related(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'sort' => 1]);
        $second = Product::factory()->create(['category_id' => $category->id, 'sort' => 3]);
        $first = Product::factory()->create(['category_id' => $category->id, 'sort' => 2]);
        Product::factory()->create(['category_id' => $category->id, 'is_active' => 0]);
        Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $view = new ProductViewModel()->show($product->slug);

        $this->assertSame([$first->id, $second->id], $view->relatedProducts->pluck('id')->all());
    }

    #[Test]
    public function the_related_products_are_capped_by_the_configured_limit(): void
    {
        config(['eraCms.website.option.catalog.related_products' => 2]);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        Product::factory()->count(3)->create(['category_id' => $category->id]);

        $view = new ProductViewModel()->show($product->slug);

        $this->assertCount(2, $view->relatedProducts);
    }
}
