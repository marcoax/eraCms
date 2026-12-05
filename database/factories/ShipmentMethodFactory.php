<?php

namespace Database\Factories;

use App\Models\ShipmentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentMethodFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ShipmentMethod::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'title' => 'express',
            'fee' => 10.5,
            'free_shipping_from' => '100',
            'module' => 'standard',
        ];
    }
}
