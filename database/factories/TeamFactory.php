<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'role' => $this->faker->jobTitle(),
            'description' => $this->faker->paragraph(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
