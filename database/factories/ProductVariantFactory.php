<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'code' => $this->faker->unique()->numerify('VAR-#####'),
            'ean13' => $this->faker->unique()->ean13(),
            'quantity' => $this->faker->numberBetween(1, 100),
            'quantity_step' => null,
            'min_quantity' => null,
            'price' => $this->faker->randomFloat(2, 1, 500),
            'is_default' => false,
            'is_active' => true,
            'available_for_order' => true,
            'sort' => $this->faker->randomDigit(),
        ];
    }
}
