<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [

            'domain' => 'Test',
            'title' => $this->faker->text(20),
            'sort' => $this->faker->randomDigit(),
            'is_active' => 1,
        ];
    }
}
