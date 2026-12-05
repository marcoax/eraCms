<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class HpSliderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->text(20),
            'description' => $this->faker->sentence(),
            'icon' => $this->faker->text(5),
            'image' => $this->faker->imageUrl($width = 400, $height = 400),
            'btn_title' => 'Link title',
            'link' => $this->faker->text(5),
            'sort' => 10,
            'is_active' => 1,
        ];
    }
}
