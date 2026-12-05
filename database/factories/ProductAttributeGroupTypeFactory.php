<?php

namespace Database\Factories;

use App\Models\ProductAttributeGroupType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductAttributeGroupType>
 */
class ProductAttributeGroupTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->word(),
            'title' => $this->faker->word(),
        ];
    }
}
