<?php

namespace Tests\Unit;

use App\Models\ProductAttributeGroup;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class ProductAttributeGroupTest extends TestCase
{
    use ProductHelper;
    use RefreshDatabase;

    #[Test]
    public function a_product_attribute_group_can_not_be_created_without_type_id()
    {
        $this->expectException(QueryException::class);
        ProductAttributeGroup::factory()->create(['type_id' => null]);
    }

    #[Test]
    public function a_product_attribute_group_can_have_multiple_associated_values()
    {
        $productAttributeGroup = ProductAttributeGroup::factory()->create();
        $productAttributeGroup->values()->create([]);
        $productAttributeGroup->values()->create([]);
        $this->assertDatabaseCount('product_attributes', 2);
    }
}
