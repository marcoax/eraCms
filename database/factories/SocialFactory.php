<?php

namespace Database\Factories;

use App\Models\Social;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Social>
 */
class SocialFactory extends Factory
{
    protected $model = Social::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->word(),
            'description' => $this->faker->sentence(),
            'icon' => $this->faker->word(),
            'link' => $this->faker->url(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
