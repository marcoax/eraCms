<?php

namespace Database\Factories;

use App\Models\Metric;
use Illuminate\Database\Eloquent\Factories\Factory;

class MetricFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Metric::class;

    /**
     * `metrics.title` is NOT NULL on the parent table, but `title` is a
     * translated attribute, so the Translatable trait writes it to the
     * translation row and leaves the shadow column unset.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Metric $metric) {
            $metric->setRawAttributes([
                ...$metric->getAttributes(),
                'title' => $metric->title,
            ]);
        });
    }

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->text(20),
            'value' => $this->faker->numberBetween(10, 1000),
            'sort' => $this->faker->randomDigit(),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
