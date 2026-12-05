<?php

namespace Database\Factories;

use App\Models\Block;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Block>
 */
class BlockFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Block $block) {
            $block->setRawAttributes([
                ...$block->getAttributes(),
                'title' => $block->title,
                'subtitle' => $block->subtitle,
            ]);
        });
    }

    public function definition(): array
    {
        return [
            'model_type' => 'App\Models\Article',
            'model_id' => 1,
            'title' => $this->faker->sentence(3),
            'subtitle' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
