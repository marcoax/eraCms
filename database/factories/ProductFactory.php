<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $title = $this->faker->text(20);
        $slug = Str::slug($title, '-');

        return [
            'code' => $this->faker->unique()->randomNumber(5),
            'title' => $title,
            'description' => $this->faker->sentence(),
            'slug' => $slug,
            'sort' => $this->faker->randomDigit() + 1,
            'is_active' => 1,
            'category_id' => 1,
        ];
    }
}
