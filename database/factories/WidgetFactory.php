<?php

namespace Database\Factories;

use App\Models\Widget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Widget>
 */
class WidgetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->word(),
            'title' => $this->faker->sentence(3),
            'subtitle' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'is_active' => $this->faker->boolean(),
            'sort' => $this->faker->randomDigit(),
        ];
    }

    /**
     * The `title` column is translatable, so it is never written on the widgets
     * table by fill(). Mirror it on the base column, which is not nullable.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Widget $widget): void {
            $widget->setRawAttributes(array_merge($widget->getAttributes(), [
                'title' => (string) $widget->title,
            ]));
        });
    }
}
