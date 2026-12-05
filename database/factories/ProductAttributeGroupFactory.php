<?php

namespace Database\Factories;

use App\Models\ProductAttributeGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductAttributeGroupFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProductAttributeGroup::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'type_id' => 1,
        ];
    }
}
