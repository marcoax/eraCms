<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'is_paid' => $this->faker->boolean(),
            'code' => Str::uuid()->toString(),
            'transaction' => Str::uuid()->toString(),
            'notes' => $this->faker->sentence(),
        ];
    }
}
