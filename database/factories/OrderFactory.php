<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $productsCost = $this->faker->randomFloat(2, 10, 500);
        $shippingCost = $this->faker->randomFloat(2, 0, 20);

        return [
            'user_id' => User::factory(),
            'status_id' => 1,
            'reference' => Str::uuid()->toString(),
            'products_cost' => $productsCost,
            'shipping_cost' => $shippingCost,
            'total_cost' => $productsCost + $shippingCost,
            'token' => Str::uuid()->toString(),
        ];
    }
}
