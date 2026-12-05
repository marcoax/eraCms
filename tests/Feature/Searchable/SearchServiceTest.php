<?php

namespace Tests\Feature\Searchable;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\SearchService;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function sorting_categories_by_translated_title_preserves_product_counts(): void
    {
        $beta = Category::factory()->create(['en' => ['title' => 'Beta']]);
        $alpha = Category::factory()->create(['en' => ['title' => 'Alpha']]);
        Product::factory()->count(2)->for($alpha)->create();
        $service = new SearchService(new Category, AdminSectionConfig::fromArray([
            'field' => ['title' => ['orderable' => true, 'order_field' => 'title']],
            'withCount' => ['products'],
        ]));

        $results = $service->handle(Request::create('/', 'GET', ['orderBy' => 'title', 'orderType' => 'asc']))->get();

        $this->assertSame([$alpha->id, $beta->id], $results->modelKeys());
        $this->assertSame([2, 0], $results->pluck('products_count')->all());
    }

    #[Test]
    public function sorting_by_translated_title_preserves_a_configured_subquery(): void
    {
        Category::factory()->create(['id' => 10, 'en' => ['title' => 'Alpha']]);
        $section = AdminSectionConfig::fromArray([
            'field' => ['title' => ['orderable' => true, 'order_field' => 'title']],
            'addSelect' => ['categories.*'],
            'selectSub' => ['query' => 'select 42', 'field' => 'derived_value'],
        ]);
        $service = new SearchService(new Category, $section);

        $result = $service->handle(Request::create('/', 'GET', ['orderBy' => 'title', 'orderType' => 'asc']))->firstOrFail();

        $this->assertSame(10, $result->id);
        $this->assertSame(42, $result->derived_value);
    }
}
