<?php

namespace Tests\Support;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

trait ProductHelper
{
    public function addProducts($numberOfItems)
    {
        return Product::factory($numberOfItems)->create();
    }

    protected function createProduct(array $parameters = []): Model
    {
        return Product::factory()->create($parameters);
    }
}
