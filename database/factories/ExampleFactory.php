<?php

namespace Database\Factories;

use App\Models\Example;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Example>
 */
class ExampleFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Example $example) {
            $example->setRawAttributes([...$example->getAttributes(), 'slug' => $example->slug]);
        });
    }

    public function definition(): array
    {
        $title = $this->faker->unique()->text(20);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => $this->faker->paragraph(),
            'date' => $this->faker->date(),
            'sort' => $this->faker->randomDigit(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
