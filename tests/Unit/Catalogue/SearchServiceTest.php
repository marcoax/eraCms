<?php

namespace Tests\Unit\Catalogue;

use App\eraCms\Domain\Product\Service\ProductSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class SearchServiceTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function a_product_can_be_searchable()
    {
        $search_parameters = collect(['word' => 'Red']);
        for ($i = 1; $i <= 5; $i++) {
            $title = 'Red paper';
            $product = $this->createProduct(['title' => $title]);
        }
        $result = (new ProductSearchService)->execute($search_parameters);
        $this->assertCount(5, $result->get());
    }

    #[Test]
    public function a_product_not_cannot_be_searchable()
    {
        $search_parameters = collect(['word' => 'Red']);
        for ($i = 1; $i <= 5; $i++) {
            $title = 'Red paper';
            $product = $this->createProduct(['title' => $title, 'is_active' => 0]);
        }
        $result = (new ProductSearchService)->execute($search_parameters);
        $this->assertCount(0, $result->get());
    }

    #[Test]
    public function it_filters_products_by_minimum_price()
    {
        foreach ([10, 20, 50, 80, 100] as $price) {
            $this->createProduct(['title' => 'Red paper', 'price' => $price]);
        }

        $search_parameters = collect(['word' => 'Red', 'price' => 50]);
        $result = (new ProductSearchService)->execute($search_parameters);

        // Floor at 50 keeps only 50, 80, 100.
        $this->assertCount(3, $result->get());
    }
}
