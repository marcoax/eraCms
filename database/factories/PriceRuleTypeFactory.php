<?php

namespace Database\Factories;

use App\Models\PriceRuleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceRuleType>
 */
class PriceRuleTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->randomNumber(5),
            'title' => '',
            'description' => $this->faker->sentence(),
            'is_active' => 1,
        ];
    }
}
