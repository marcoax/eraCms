<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Project $project) {
            $project->setRawAttributes([
                ...$project->getAttributes(),
                'title' => $project->title,
                'slug' => $project->slug,
            ]);
        });
    }

    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(3);

        return [
            app()->getLocale() => [
                'title' => $title,
                'slug' => Str::slug($title),
                'subtitle' => $this->faker->sentence(4),
                'description' => $this->faker->paragraph(),
                'created_by' => 1,
                'update_by' => 1,
            ],
            'sort' => $this->faker->randomDigit(),
            'created_by' => 1,
        ];
    }
}
