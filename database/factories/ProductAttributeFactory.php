<?php

namespace Database\Factories;

use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductAttribute>
 */
class ProductAttributeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_attribute_group_id' => ProductAttributeGroup::factory(),
            'name' => $this->faker->word(),
            'color' => $this->faker->hexColor(),
            'sort' => $this->faker->randomDigit(),
        ];
    }
}
